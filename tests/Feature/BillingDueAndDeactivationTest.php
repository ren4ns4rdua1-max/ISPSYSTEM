<?php

namespace Tests\Feature;

use App\Mail\BillingDueNoticeMail;
use App\Mail\ClientDeactivatedMail;
use App\Mail\ClientDisconnectedMail;
use App\Mail\ClientJobCompletedMail;
use App\Mail\TechnicianJobAssignedMail;
use App\Models\AdminNotification;
use App\Models\Billing;
use App\Models\Client;
use App\Models\InstallationJob;
use App\Models\SubscriptionRate;
use App\Models\Technician;
use App\Models\TechnicianNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BillingDueAndDeactivationTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestActors(): array
    {
        $admin = User::create([
            'name' => 'Billing Test Admin',
            'email' => 'admin-billing-test-' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $techEmail = 'tech-billing-test-' . uniqid() . '@gmail.com';
        $techUser = User::create([
            'name' => 'Billing Test Tech',
            'email' => $techEmail,
            'password' => Hash::make('password123'),
            'role' => 'technician',
            'email_verified_at' => now(),
        ]);

        $technician = Technician::create([
            'name' => 'Pedro Technician',
            'email' => $techEmail,
            'phone_number' => '09170001122',
            'specialization' => 'fiber_optic',
            'status' => 'available',
            'user_id' => $techUser->id,
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Billing Test 100',
            'speed' => '100 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1799,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        return [$admin, $techUser, $technician, $rate];
    }

    private function createClient(SubscriptionRate $rate, string $name, string $emailPrefix): Client
    {
        return Client::create([
            'name' => $name,
            'email' => $emailPrefix . '-' . uniqid() . '@gmail.com',
            'phone_number' => '09181112233',
            'pppoe_name' => 'pppoe_' . uniqid(),
            'barangay' => 'San Isidro',
            'nap_box' => 'NAP-01',
            'start_date' => now()->subMonth()->toDateString(),
            'plan_description' => $rate->plan_name,
            'due_date_time' => now()->addDays(3),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
        ]);
    }

    public function test_three_day_pre_due_reminder_and_seven_day_deactivation_workflow(): void
    {
        Mail::fake();

        [$admin, $techUser, $technician, $rate] = $this->createTestActors();

        // Client A: billing due in 3 days (eligible for 3-day Gmail reminder + admin notification)
        $dueSoonClient = $this->createClient($rate, 'Due Soon Client', 'duesoon');
        $dueSoonBilling = Billing::create([
            'client_id' => $dueSoonClient->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-TEST-DUE-' . uniqid(),
            'amount' => 1799,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 1799,
            'billing_type' => 'monthly',
            'status' => 'pending',
            'billing_date' => now()->subDays(27)->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        // Client B: billing 8 days past due (eligible for 7+ day overdue deactivation alert)
        $overdueClient = $this->createClient($rate, 'Overdue Seven Days Client', 'overdue7');
        $overdueBilling = Billing::create([
            'client_id' => $overdueClient->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-TEST-OVR-' . uniqid(),
            'amount' => 1799,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 1799,
            'billing_type' => 'monthly',
            'status' => 'pending',
            'billing_date' => now()->subDays(38)->toDateString(),
            'due_date' => now()->subDays(8)->toDateString(),
        ]);

        // Run automated command
        $this->artisan('billing:process-due-notifications')->assertExitCode(0);

        $dueSoonBilling->refresh();
        $overdueBilling->refresh();

        // 1. Assert 3-day pre-due reminder sent + admin notified + inbox-safe MIME structure
        $this->assertNotNull($dueSoonBilling->due_reminder_sent_at);

        Mail::assertSent(BillingDueNoticeMail::class, function (BillingDueNoticeMail $mail) use ($dueSoonClient) {
            if (!$mail->hasTo($dueSoonClient->email)) {
                return false;
            }

            $envelope = $mail->envelope();
            $content = $mail->content();
            $html = $mail->render();
            $text = view($content->text, $mail->buildViewData())->render();

            $this->assertNotEmpty($envelope->replyTo);
            $this->assertSame('emails.billing-due-notice-text', $content->text);
            $this->assertStringNotContainsString('<svg', strtolower($html));
            $this->assertStringNotContainsString('display: flex', strtolower($html));
            $this->assertStringContainsString($dueSoonClient->name, $text);

            return true;
        });

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_PAYMENT_DUE_SOON,
            'title' => 'Due Date Reminder Sent to Client',
        ]);

        // 2. Assert 7+ day overdue alert created & billing marked overdue
        $this->assertSame('overdue', $overdueBilling->status);
        $this->assertNotNull($overdueBilling->deactivation_notice_sent_at);

        $deactivationAlert = AdminNotification::where('user_id', $admin->id)
            ->where('type', AdminNotification::TYPE_CLIENT_DEACTIVATION_NEEDED)
            ->whereJsonContains('data->billing_id', $overdueBilling->id)
            ->first();
        $this->assertNotNull($deactivationAlert);
        $totalDeactivationAlertsBeforeRerun = AdminNotification::where('type', AdminNotification::TYPE_CLIENT_DEACTIVATION_NEEDED)
            ->whereJsonContains('data->billing_id', $overdueBilling->id)
            ->count();

        // Re-running the command must NOT send duplicate reminder or duplicate alert
        Mail::fake();
        $this->artisan('billing:process-due-notifications')->assertExitCode(0);
        Mail::assertNothingSent();
        $this->assertSame(
            $totalDeactivationAlertsBeforeRerun,
            AdminNotification::where('type', AdminNotification::TYPE_CLIENT_DEACTIVATION_NEEDED)
                ->whereJsonContains('data->billing_id', $overdueBilling->id)
                ->count()
        );

        // 3. Assert admin UI renders Deactivate & Assign buttons on notifications, billings index, and billing show
        $notifResponse = $this->actingAs($admin)->get(route('notifications.index'));
        $notifResponse->assertOk();
        $notifResponse->assertSee('Deactivate &amp; Assign Technician', false);
        $notifResponse->assertSee($overdueBilling->invoice_number);

        $billingsIndexResponse = $this->actingAs($admin)->get(route('billings.index'));
        $billingsIndexResponse->assertOk();
        $billingsIndexResponse->assertSee('Deactivate &amp; Assign', false);

        $billingShowResponse = $this->actingAs($admin)->get(route('billings.show', $overdueBilling));
        $billingShowResponse->assertOk();
        $billingShowResponse->assertSee('Deactivate &amp; Assign Technician', false);

        // 4. Admin clicks Deactivate & Assign Technician
        Mail::fake();
        $deactivateRes = $this->actingAs($admin)->post(route('billings.deactivateAndAssign', $overdueBilling), [
            'technician_id' => $technician->id,
            'scheduled_date' => now()->addHour()->format('Y-m-d\TH:i'),
            'notes' => 'Disconnect line due to 8-day overdue balance.',
        ]);
        $deactivateRes->assertSessionHas('success');

        $overdueClient->refresh();
        $overdueBilling->refresh();
        $deactivationAlert->refresh();

        $this->assertSame('inactive', $overdueClient->status);
        $this->assertSame('overdue', $overdueBilling->status);
        $this->assertTrue((bool) $deactivationAlert->is_read);

        $disconnectionJob = InstallationJob::where('client_id', $overdueClient->id)
            ->where('technician_id', $technician->id)
            ->where('job_type', 'disconnection')
            ->first();
        $this->assertNotNull($disconnectionJob);
        $this->assertSame('assigned', $disconnectionJob->status);

        // Verify technician in-app notification + Gmail (HTML + text) + client deactivation Gmail
        $this->assertDatabaseHas('technician_notifications', [
            'technician_id' => $technician->id,
            'installation_job_id' => $disconnectionJob->id,
        ]);

        Mail::assertSent(TechnicianJobAssignedMail::class, function (TechnicianJobAssignedMail $mail) use ($technician) {
            if (!$mail->hasTo($technician->email)) {
                return false;
            }
            $content = $mail->content();
            $html = $mail->render();
            $text = view($content->text, $mail->buildViewData())->render();

            $this->assertSame('emails.technician-job-assigned-text', $content->text);
            $this->assertNotEmpty($mail->envelope()->replyTo);
            $this->assertStringContainsString(route('technician.portalLogin'), $html);
            $this->assertStringContainsString(route('technician.portalLogin'), $text);

            return true;
        });

        Mail::assertSent(ClientDeactivatedMail::class, function (ClientDeactivatedMail $mail) use ($overdueClient) {
            if (!$mail->hasTo($overdueClient->email)) {
                return false;
            }
            $content = $mail->content();
            $this->assertSame('emails.client-deactivated-text', $content->text);
            $this->assertNotEmpty($mail->envelope()->replyTo);
            $html = $mail->render();
            $this->assertStringNotContainsString('<svg', strtolower($html));

            return true;
        });

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_CLIENT_DEACTIVATED,
            'title' => 'Client Deactivated & Technician Assigned',
        ]);

        // 4b. Clicking "Open My Tasks" link while logged in as admin forces logout -> redirects to welcome page login modal first
        $portalLoginRes = $this->actingAs($admin)->get(route('technician.portalLogin'));
        $portalLoginRes->assertRedirect('/?login=1');
        $this->assertGuest();

        $welcomeLoginRes = $this->get('/?login=1');
        $welcomeLoginRes->assertOk();
        $welcomeLoginRes->assertSee('Please sign in with your technician account to open your tasks.');

        // Technician logs in via welcome page form (POST /login) and is redirected to technician.tasks
        $techLoginRes = $this->post(route('login'), [
            'email' => $techUser->email,
            'password' => 'password123',
        ]);
        $techLoginRes->assertRedirect(route('technician.tasks', absolute: false));

        // Disconnection task shows clearly on Technician Tasks page
        $tasksRes = $this->actingAs($techUser)->get(route('technician.tasks'));
        $tasksRes->assertOk();
        $tasksRes->assertSee($overdueClient->name);
        $tasksRes->assertSee('Disconnection');
        $tasksRes->assertSee('Disconnect line due to 8-day overdue balance.');

        // 5. Technician starts and completes the disconnection job -> client stays inactive, admin notified & client receives disconnection email
        $this->actingAs($techUser)
            ->postJson(route('technician.jobs.start', $disconnectionJob))
            ->assertOk()
            ->assertJson(['success' => true]);

        Mail::fake();
        $completeRes = $this->actingAs($techUser)->post(route('technician.jobs.complete', $disconnectionJob), [
            'completion_notes' => 'Fiber drop cable disconnected cleanly.',
        ]);
        $completeRes->assertSessionHas('success');

        $disconnectionJob->refresh();
        $overdueClient->refresh();

        $this->assertSame('completed', $disconnectionJob->status);
        $this->assertSame('inactive', $overdueClient->status);
        Mail::assertNotSent(ClientJobCompletedMail::class);

        Mail::assertSent(ClientDisconnectedMail::class, function (ClientDisconnectedMail $mail) use ($overdueClient) {
            if (!$mail->hasTo($overdueClient->email)) {
                return false;
            }
            $content = $mail->content();
            $html = $mail->render();
            $text = view($content->text, $mail->buildViewData())->render();

            $this->assertSame('emails.client-disconnected-text', $content->text);
            $this->assertNotEmpty($mail->envelope()->replyTo);
            $this->assertStringNotContainsString('<svg', strtolower($html));
            $this->assertStringNotContainsString('display: flex', strtolower($html));
            $this->assertStringContainsString($overdueClient->name, $text);

            return true;
        });

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_JOB_COMPLETED,
            'title' => 'Disconnection Completed',
        ]);
    }
}
