<?php

namespace Tests\Feature;

use App\Mail\ClientApprovedMail;
use App\Mail\ClientPlanApprovedMail;
use App\Mail\TechnicianJobAssignedMail;
use App\Models\AdminNotification;
use App\Models\Client;
use App\Models\InstallationJob;
use App\Models\SubscriptionRate;
use App\Models\Technician;
use App\Models\TechnicianNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientTwoStageOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_two_stage_client_approval_onboarding_and_notifications(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::create([
            'name'              => 'Test Admin',
            'email'             => 'admin-onboarding-test@example.com',
            'password'          => Hash::make('password123'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);

        $techUser = User::create([
            'name'              => 'Test Tech User',
            'email'             => 'tech-onboarding-test@example.com',
            'password'          => Hash::make('password123'),
            'role'              => 'technician',
            'email_verified_at' => now(),
        ]);

        $technician = Technician::create([
            'name'              => 'Juan Tech',
            'email'             => 'tech-onboarding-test@example.com',
            'phone_number'      => '09171234567',
            'specialization'    => 'installation',
            'status'            => 'available',
            'user_id'           => $techUser->id,
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name'     => 'Fiber Test 50',
            'speed'         => '50 Mbps',
            'plan_type'     => 'Residential',
            'monthly_fee'   => 1499,
            'billing_cycle' => 'Monthly',
            'is_active'     => true,
        ]);

        // 1. Client applies via guest endpoint
        $applyRes = $this->postJson(route('clients.storeGuest'), [
            'name'          => 'Maria Applicant',
            'email'         => 'maria-onboarding-test@example.com',
            'phone_number'  => '09181112222',
            'barangay'      => 'Poblacion',
            'plan_selected' => 'Fiber Test 50 - 50 Mbps',
            'latitude'      => 14.5995,
            'longitude'     => 120.9842,
        ]);

        $applyRes->assertOk()->assertJson(['success' => true]);
        $client = Client::where('email', 'maria-onboarding-test@example.com')->firstOrFail();
        $this->assertSame('pending_approval', $client->status);
        $this->assertSame($rate->id, $client->subscription_rate_id);

        // Stage 2 assign cannot happen before Stage 1 + ID upload
        $blockedAssign = $this->actingAs($admin)->post(route('clients.approveAndAssign', $client), [
            'technician_id'  => $technician->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'job_type'       => 'new_installation',
        ]);
        $blockedAssign->assertSessionHas('error');

        // 2. Admin clicks Approve (Stage 1: Plan Approval -> Gmail with setup link)
        $approveRes = $this->actingAs($admin)->post(route('clients.approve', $client));
        $approveRes->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('pending_setup', $client->status);
        $this->assertNotNull($client->client_user_id);
        $this->assertNotNull($client->magic_login_token);

        Mail::assertSent(ClientPlanApprovedMail::class, function (ClientPlanApprovedMail $mail) use ($client) {
            return $mail->hasTo($client->email)
                && str_contains($mail->setupUrl, '/portal/magic-login/' . $client->magic_login_token)
                && str_contains($mail->loginUrl, '/portal/website-login');
        });

        // 3. Even if admin is still logged in in the same browser, clicking websiteLogin logs out admin and goes to welcome page
        $this->actingAs($admin)->get(route('portal.websiteLogin'))
            ->assertRedirect('/?login=1');
        $this->assertGuest();

        // Clicking magic login while admin is logged in replaces admin session with client user and goes to setup
        $magicRes = $this->actingAs($admin)->get(route('portal.magicLogin', $client->magic_login_token));
        $magicRes->assertRedirect(route('portal.setup'));
        $this->assertSame('client', auth()->user()->role);

        // Visiting /portal directly while pending_setup redirects to /portal/setup
        $this->get(route('portal.dashboard'))->assertRedirect(route('portal.setup'));
        $this->get(route('portal.setup'))->assertOk();

        // 4. Client uploads Valid ID and creates password (valid 1x1 PNG without GD)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $idFile = UploadedFile::fake()->createWithContent('valid-id.png', $pngBytes);
        $setupRes = $this->post(route('portal.setup.store'), [
            'id_photo'              => $idFile,
            'password'              => 'MySecretPass123!',
            'password_confirmation' => 'MySecretPass123!',
        ]);
        $setupRes->assertRedirect(route('portal.dashboard'));

        $client->refresh();
        $clientUser = User::findOrFail($client->client_user_id);
        $this->assertSame('pending_verification', $client->status);
        $this->assertNotNull($client->id_photo);
        $this->assertNotNull($client->password_set_at);
        $this->assertNull($client->magic_login_token);
        $this->assertTrue(Hash::check('MySecretPass123!', $clientUser->password));
        Storage::disk('public')->assertExists($client->id_photo);

        $this->assertDatabaseHas('admin_notifications', [
            'type' => AdminNotification::TYPE_CLIENT_ID_SUBMITTED,
        ]);

        // Client waits on dashboard; billing/tickets blocked while pending_verification
        $this->get(route('portal.dashboard'))->assertOk()->assertSee('Waiting for Admin Verification');
        $this->get(route('portal.billing'))->assertRedirect(route('portal.dashboard'));

        // Verify client can also log in via standard /login with the password they created
        auth()->logout();
        $loginRes = $this->post('/login', [
            'email'    => $client->email,
            'password' => 'MySecretPass123!',
        ]);
        $loginRes->assertRedirect(route('portal.dashboard'));

        // Admin sees client in pending verification queue & detail page with Valid ID
        $this->actingAs($admin)->get(route('clients.pending', ['stage' => 'pending_verification']))
            ->assertOk()
            ->assertSee($client->name);
        $this->actingAs($admin)->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Submitted Valid ID');
        $this->actingAs($admin)->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Verify ID');

        // 5. Admin verifies ID, approves Stage 2, and assigns technician
        $assignRes = $this->actingAs($admin)->post(route('clients.approveAndAssign', $client), [
            'technician_id'  => $technician->id,
            'scheduled_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'job_type'       => 'new_installation',
            'notes'          => 'Bring 100m fiber drop cable.',
        ]);
        $assignRes->assertRedirect(route('clients.index'));
        $assignRes->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('pending_installation', $client->status);
        $this->assertNotNull($client->id_verified_at);

        $job = InstallationJob::where('client_id', $client->id)->firstOrFail();
        $this->assertSame($technician->id, $job->technician_id);
        $this->assertSame('assigned', $job->status);

        // Client receives approval + technician Gmail, Technician receives job Gmail + in-app notification
        Mail::assertSent(ClientApprovedMail::class, function (ClientApprovedMail $mail) use ($client, $technician) {
            return $mail->hasTo($client->email)
                && $mail->technician?->id === $technician->id;
        });

        Mail::assertSent(TechnicianJobAssignedMail::class, function (TechnicianJobAssignedMail $mail) use ($technician, $job) {
            return $mail->hasTo($technician->email)
                && $mail->job->id === $job->id;
        });

        $techNotif = TechnicianNotification::where('technician_id', $technician->id)
            ->where('installation_job_id', $job->id)
            ->first();
        $this->assertNotNull($techNotif);
        $this->assertFalse($techNotif->is_read);

        // 6. Technician sees notification on dashboard & tasks and marks it read
        $this->actingAs($techUser)
            ->get(route('technician.dashboard'))
            ->assertOk()
            ->assertSee('New Job Assigned');
        $this->actingAs($techUser)
            ->get(route('technician.tasks'))
            ->assertOk()
            ->assertSee($client->name);

        $this->actingAs($techUser)
            ->post(route('technician.notifications.read', $techNotif))
            ->assertRedirect();

        $techNotif->refresh();
        $this->assertTrue($techNotif->is_read);
    }

    public function test_admin_created_client_starts_pending_approval_and_receives_plan_setup_email(): void
    {
        Mail::fake();

        $admin = User::create([
            'name'              => 'Test Admin 2',
            'email'             => 'admin-create-test@example.com',
            'password'          => Hash::make('password123'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);

        $res = $this->actingAs($admin)->post(route('clients.store'), [
            'name'             => 'Pedro Created',
            'email'            => 'pedro-create-test@example.com',
            'phone_number'     => '09175554444',
            'barangay'         => 'San Jose',
            'nap_box'          => 'NAP-12',
            'start_date'       => now()->toDateString(),
            'plan_description' => 'Basic - 25 Mbps',
            'due_date_time'    => now()->addMonth()->format('Y-m-d\TH:i'),
        ]);
        $res->assertRedirect(route('clients.index'));

        $client = Client::where('email', 'pedro-create-test@example.com')->firstOrFail();
        $this->assertSame('pending_approval', $client->status);

        $this->actingAs($admin)->post(route('clients.approve', $client))->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('pending_setup', $client->status);

        Mail::assertSent(ClientPlanApprovedMail::class, function (ClientPlanApprovedMail $mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }
}
