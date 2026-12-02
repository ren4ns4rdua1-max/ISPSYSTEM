<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InstallationJob;
use App\Models\SubscriptionRate;
use App\Models\SupportTicket;
use App\Models\Technician;
use App\Models\TechnicianNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TechnicianDashboardNotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_technician_dashboard_displays_polls_and_marks_notifications_read(): void
    {
        $admin = User::create([
            'name' => 'Notif Test Admin',
            'email' => 'admin-technotif-' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $techEmail = 'tech-notif-' . uniqid() . '@gmail.com';
        $techUser = User::create([
            'name' => 'Marco Technician',
            'email' => $techEmail,
            'password' => Hash::make('password123'),
            'role' => 'technician',
            'email_verified_at' => now(),
        ]);

        // Intentionally leave user_id null to test email fallback + backfill
        $technician = Technician::create([
            'name' => 'Marco Technician',
            'email' => $techEmail,
            'phone_number' => '09172223344',
            'specialization' => 'both',
            'status' => 'available',
            'user_id' => null,
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Notif Plan',
            'speed' => '50 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1299,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $client = Client::create([
            'name' => 'Liza Client',
            'email' => 'liza-notif-' . uniqid() . '@gmail.com',
            'phone_number' => '09184445566',
            'pppoe_name' => 'pppoe_notif_' . uniqid(),
            'barangay' => 'San Jose',
            'nap_box' => 'NAP-12',
            'start_date' => now()->toDateString(),
            'plan_description' => $rate->plan_name,
            'due_date_time' => now()->addMonth(),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
        ]);

        $job = InstallationJob::create([
            'client_id' => $client->id,
            'technician_id' => $technician->id,
            'assigned_by' => $admin->id,
            'job_type' => 'new_installation',
            'status' => 'assigned',
            'scheduled_date' => now()->addDay(),
        ]);
        $jobNotif = TechnicianNotification::notifyJobAssigned($technician, $job);

        $ticket = SupportTicket::create([
            'client_id' => $client->id,
            'subject' => 'Red LOS Blinking',
            'message' => 'Router shows red LOS light since morning.',
            'priority' => 'high',
            'status' => 'open',
        ]);

        // Assigning ticket from Admin notifies technician in-app too
        $this->actingAs($admin)
            ->post(route('admin.support-tickets.assignTechnician', $ticket), [
                'technician_id' => $technician->id,
            ])
            ->assertRedirect(route('admin.support-tickets.show', $ticket));

        $ticketNotif = TechnicianNotification::where('technician_id', $technician->id)
            ->where('type', TechnicianNotification::TYPE_TICKET_ASSIGNED)
            ->firstOrFail();

        // Visiting technician dashboard resolves technician via email fallback, backfills user_id, and shows unread notifications
        $dashRes = $this->actingAs($techUser)->get(route('technician.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('z-index: 40;', false);
        $dashRes->assertSee('Unread Notifications (2)');
        $dashRes->assertSee('New Job Assigned');
        $dashRes->assertSee('Support Ticket Assigned');
        $dashRes->assertSee('Red LOS Blinking');

        $technician->refresh();
        $this->assertSame($techUser->id, $technician->user_id);

        // Live polling JSON endpoint returns unread count & URLs
        $recentRes = $this->actingAs($techUser)->getJson(route('technician.notifications.recent'));
        $recentRes->assertOk()->assertJsonPath('unread_count', 2);

        // Mark single notification read
        $this->actingAs($techUser)
            ->post(route('technician.notifications.read', $jobNotif))
            ->assertRedirect();
        $jobNotif->refresh();
        $this->assertTrue($jobNotif->is_read);

        $this->actingAs($techUser)
            ->getJson(route('technician.notifications.recent'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Mark all read
        $this->actingAs($techUser)
            ->postJson(route('technician.notifications.readAll'))
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 0]);

        $ticketNotif->refresh();
        $this->assertTrue($ticketNotif->is_read);
    }
}
