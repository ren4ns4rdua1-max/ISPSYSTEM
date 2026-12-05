<?php

namespace Tests\Feature;

use App\Mail\ClientTicketResolvedMail;
use App\Mail\TechnicianTicketAssignedMail;
use App\Models\AdminNotification;
use App\Models\Client;
use App\Models\SubscriptionRate;
use App\Models\SupportTicket;
use App\Models\Technician;
use App\Models\TechnicianNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportTicketAssignmentAndCompletionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_assigns_technician_notifies_gmail_and_completion_photo_notifies_admin_and_client(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Ticket Test Admin',
            'email' => 'admin-ticket-' . uniqid() . '@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $techUser = User::create([
            'name' => 'Ramon Field Tech',
            'email' => 'ramon-tech-' . uniqid() . '@gmail.com',
            'password' => Hash::make('TechPass123!'),
            'role' => 'technician',
            'email_verified_at' => now(),
        ]);

        $technician = Technician::create([
            'user_id' => $techUser->id,
            'name' => 'Ramon Field Tech',
            'email' => $techUser->email,
            'phone_number' => '09175551122',
            'specialization' => 'Fiber Repair',
            'status' => 'available',
            'email_verified_at' => now(),
        ]);

        $otherTechUser = User::create([
            'name' => 'Other Tech',
            'email' => 'other-tech-' . uniqid() . '@gmail.com',
            'password' => Hash::make('TechPass123!'),
            'role' => 'technician',
            'email_verified_at' => now(),
        ]);

        Technician::create([
            'user_id' => $otherTechUser->id,
            'name' => 'Other Tech',
            'email' => $otherTechUser->email,
            'phone_number' => '09175559900',
            'specialization' => 'Line Check',
            'status' => 'available',
            'email_verified_at' => now(),
        ]);

        $clientUser = User::create([
            'name' => 'Liza Subscriber',
            'email' => 'liza-client-' . uniqid() . '@gmail.com',
            'password' => Hash::make('ClientPass123!'),
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Support 50',
            'speed' => '50 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1299,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $client = Client::create([
            'name' => 'Liza Subscriber',
            'email' => $clientUser->email,
            'phone_number' => '09182223344',
            'address' => '45 Mabini St',
            'pppoe_name' => 'pppoe_liza_' . uniqid(),
            'barangay' => 'Mabuhay',
            'nap_box' => 'NAP-22',
            'start_date' => now()->subMonth()->toDateString(),
            'plan_description' => $rate->plan_name . ' - ' . $rate->speed,
            'due_date_time' => now()->addMonth(),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
            'client_user_id' => $clientUser->id,
        ]);

        $ticket = SupportTicket::create([
            'client_id' => $client->id,
            'subject' => 'Red LOS Blinking on Router',
            'message' => 'Our fiber modem shows red LOS since this morning.',
            'priority' => 'high',
            'status' => 'open',
        ]);

        // 1. Admin views tickets list & show page with Assign controls
        $this->actingAs($admin)
            ->get(route('admin.support-tickets.index'))
            ->assertOk()
            ->assertSee('Assign Tech')
            ->assertSee($ticket->subject);

        $this->actingAs($admin)
            ->get(route('admin.support-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Ticket &amp; Client Info', false)
            ->assertSee('class="flex-1 main-scroll p-6"', false)
            ->assertSee('.badge-in_progress', false)
            ->assertSee($client->email)
            ->assertSee($client->pppoe_name)
            ->assertSee('NAP-22')
            ->assertSee('Fiber Support 50')
            ->assertSee('View Client')
            ->assertSee('Assign Technician to Check / Work');

        // 2. Admin assigns technician -> notifies technician dashboard + sends Gmail email with login-first link
        $this->actingAs($admin)
            ->post(route('admin.support-tickets.assignTechnician', $ticket), [
                'technician_id' => $technician->id,
            ])
            ->assertRedirect(route('admin.support-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame($technician->id, $ticket->technician_id);
        $this->assertNotNull($ticket->assigned_at);

        $this->assertDatabaseHas('technician_notifications', [
            'technician_id' => $technician->id,
            'type' => TechnicianNotification::TYPE_TICKET_ASSIGNED,
        ]);

        Mail::assertSent(TechnicianTicketAssignedMail::class, function (TechnicianTicketAssignedMail $mail) use ($technician, $ticket) {
            return $mail->hasTo($technician->email)
                && $mail->ticket->id === $ticket->id
                && str_contains($mail->render(), route('technician.portalLogin'));
        });

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // 3. Unassigned technician cannot view or complete the ticket
        $this->actingAs($otherTechUser)
            ->post(route('technician.tickets.complete', $ticket), [
                'solution' => 'Fake fix',
                'proof_photo' => UploadedFile::fake()->createWithContent('fake.png', $pngBytes),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Assigned technician starts work, then completes with proof photo
        $this->actingAs($techUser)
            ->post(route('technician.tickets.updateStatus', $ticket), [
                'status' => 'in_progress',
                'troubleshooting_notes' => 'Checked optical signal power at NAP-22.',
            ])
            ->assertRedirect(route('technician.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);

        $proofFile = UploadedFile::fake()->createWithContent('proof-of-repair.png', $pngBytes);

        $this->actingAs($techUser)
            ->post(route('technician.tickets.complete', $ticket), [
                'troubleshooting_notes' => 'Checked NAP-22 port 4 and re-spliced drop cable.',
                'solution' => 'Replaced damaged fiber patch cord and verified -18 dBm signal.',
                'proof_photo' => $proofFile,
            ])
            ->assertRedirect(route('technician.tickets.show', $ticket))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->proof_photo);
        Storage::disk('public')->assertExists($ticket->proof_photo);

        // 5. Admin receives notification WITH photo + ticket link
        $adminNotif = AdminNotification::where('user_id', $admin->id)
            ->where('type', AdminNotification::TYPE_TICKET_RESOLVED)
            ->latest('id')
            ->first();

        $this->assertNotNull($adminNotif);
        $this->assertSame($ticket->id, $adminNotif->data['ticket_id'] ?? null);
        $this->assertSame($ticket->proof_photo, $adminNotif->data['photo'] ?? null);

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Support Ticket #' . $ticket->id . ' Completed')
            ->assertSee('View Ticket #' . $ticket->id)
            ->assertSee('storage/' . $ticket->proof_photo);

        $this->actingAs($admin)
            ->get(route('admin.support-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Proof of Completion Photo')
            ->assertSee('storage/' . $ticket->proof_photo);

        // 6. Client receives Gmail WITH attached completion proof photo & sees it in Client Portal
        Mail::assertSent(ClientTicketResolvedMail::class, function (ClientTicketResolvedMail $mail) use ($client, $ticket) {
            return $mail->hasTo($client->email)
                && $mail->ticket->id === $ticket->id
                && count($mail->attachments()) === 1
                && str_contains($mail->render(), $ticket->solution);
        });

        $this->actingAs($clientUser)
            ->get(route('portal.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Proof of Completion Photo')
            ->assertSee('storage/' . $ticket->proof_photo);
    }

    public function test_technician_can_work_and_complete_ticket_in_one_unified_save_work_submission(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Unified Work Admin',
            'email' => 'admin-uni-' . uniqid() . '@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $techUser = User::create([
            'name' => 'Unified Tech',
            'email' => 'tech-uni-' . uniqid() . '@gmail.com',
            'password' => Hash::make('TechPass123!'),
            'role' => 'technician',
            'email_verified_at' => now(),
        ]);

        $technician = Technician::create([
            'user_id' => $techUser->id,
            'name' => 'Unified Tech',
            'email' => $techUser->email,
            'phone_number' => '09178887766',
            'specialization' => 'Fiber Drop',
            'status' => 'available',
            'email_verified_at' => now(),
        ]);

        $clientUser = User::create([
            'name' => 'Marco Client',
            'email' => 'marco-uni-' . uniqid() . '@gmail.com',
            'password' => Hash::make('ClientPass123!'),
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber 100 Uni',
            'speed' => '100 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1599,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $client = Client::create([
            'name' => 'Marco Client',
            'email' => $clientUser->email,
            'phone_number' => '09181112233',
            'address' => '12 Bonifacio St',
            'pppoe_name' => 'pppoe_marco_' . uniqid(),
            'barangay' => 'Maligaya',
            'nap_box' => 'NAP-30',
            'start_date' => now()->subMonth()->toDateString(),
            'plan_description' => $rate->plan_name . ' - ' . $rate->speed,
            'due_date_time' => now()->addMonth(),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
            'client_user_id' => $clientUser->id,
        ]);

        $ticket = SupportTicket::create([
            'client_id' => $client->id,
            'technician_id' => $technician->id,
            'assigned_at' => now(),
            'subject' => 'Slow Download Speed',
            'message' => 'Speed dropped to 5 Mbps.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        // Technician list & show render unified 1-button workflow cleanly
        $this->actingAs($techUser)
            ->get(route('technician.tickets.index'))
            ->assertOk()
            ->assertSee('Work / Update')
            ->assertSee('quick-work-modal', false);

        $this->actingAs($techUser)
            ->get(route('technician.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Update &amp; Complete Ticket Work', false)
            ->assertSee(route('technician.tickets.saveWork', $ticket), false)
            ->assertDontSee('Start Checking Ticket');

        // Completing via saveWork requires solution + proof photo when resolving for first time
        $this->actingAs($techUser)
            ->post(route('technician.tickets.saveWork', $ticket), [
                'status' => 'resolved',
            ])
            ->assertSessionHasErrors(['solution', 'proof_photo']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // One unified submission saves status, notes, solution, proof photo, and client reply
        $this->actingAs($techUser)
            ->post(route('technician.tickets.saveWork', $ticket), [
                'status' => 'resolved',
                'troubleshooting_notes' => 'Cleaned SC/APC connector and tested speed.',
                'solution' => 'Replaced attenuated connector; speed restored to 100 Mbps.',
                'admin_reply' => 'Hi Marco, your line is fixed and verified.',
                'proof_photo' => UploadedFile::fake()->createWithContent('unified-proof.png', $pngBytes),
                'redirect_to' => 'index',
            ])
            ->assertRedirect(route('technician.tickets.index'))
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->replied_at);
        $this->assertSame('Hi Marco, your line is fixed and verified.', $ticket->admin_reply);
        $this->assertNotNull($ticket->proof_photo);
        Storage::disk('public')->assertExists($ticket->proof_photo);

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_TICKET_RESOLVED,
        ]);

        Mail::assertSent(ClientTicketResolvedMail::class, fn($m) =>
            $m->hasTo($client->email)
            && count($m->attachments()) === 1
            && str_contains($m->render(), route('portal.ticketEmailEntry', $ticket))
        );

        // Clicking Gmail ticket link while logged in as Admin (wrong role) prompts client login instead of 403
        $this->actingAs($admin)
            ->get(route('portal.ticketEmailEntry', $ticket))
            ->assertRedirect('/?login=1');
        $this->assertGuest();

        // Even older Gmail links pointing directly to portal.tickets.show redirect cleanly when logged in as Technician
        $this->actingAs($techUser)
            ->get(route('portal.tickets.show', $ticket))
            ->assertRedirect('/?login=1');
        $this->assertGuest();

        // Signing in as the client after clicking the Gmail link goes straight to the ticket to confirm resolution
        $this->post('/login', [
            'email' => $clientUser->email,
            'password' => 'ClientPass123!',
        ])->assertRedirect(route('portal.tickets.show', $ticket));

        $this->actingAs($clientUser)
            ->get(route('portal.ticketEmailEntry', $ticket))
            ->assertRedirect(route('portal.tickets.show', $ticket));
    }
}
