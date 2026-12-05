<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\SubscriptionRate;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_change_client_and_technician_account_passwords(): void
    {
        $admin = User::create([
            'name' => 'Password Test Admin',
            'email' => 'admin-pwtest-' . uniqid() . '@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber PW Test 50',
            'speed' => '50 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1399,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        // 1. Client initially has no linked client_user_id -> Admin sets portal password on Client Details
        $clientEmail = 'client-pw-' . uniqid() . '@gmail.com';
        $client = Client::create([
            'name' => 'Rosa Client',
            'email' => $clientEmail,
            'phone_number' => '09170002211',
            'pppoe_name' => 'pppoe_pw_' . uniqid(),
            'barangay' => 'Sta Cruz',
            'nap_box' => 'NAP-08',
            'start_date' => now()->toDateString(),
            'plan_description' => $rate->plan_name . ' - ' . $rate->speed,
            'due_date_time' => now()->addMonth(),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
            'client_user_id' => null,
        ]);

        $this->actingAs($admin)->get(route('clients.show', $client))->assertOk()->assertSee('Change Portal Password');

        $this->actingAs($admin)
            ->post(route('clients.updatePortalPassword', $client), [
                'portal_password' => 'ClientNewPass123!',
            ])
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertNotNull($client->client_user_id);
        $this->assertSame('ClientNewPass123!', $client->portal_temp_password);

        $clientUser = User::findOrFail($client->client_user_id);
        $this->assertSame('client', $clientUser->role);
        $this->assertTrue(Hash::check('ClientNewPass123!', $clientUser->password));

        // 2. Admin changes client password via Edit Client page
        $this->actingAs($admin)->get(route('clients.edit', $client))->assertOk()->assertSee('Change Client Portal Password');

        $this->actingAs($admin)
            ->put(route('clients.update', $client), [
                'name' => 'Rosa Client Updated',
                'email' => $clientEmail,
                'phone_number' => '09170002211',
                'barangay' => 'Sta Cruz',
                'nap_box' => 'NAP-08',
                'start_date' => now()->toDateString(),
                'plan_description' => $rate->plan_name . ' - ' . $rate->speed,
                'due_date_time' => now()->addMonth()->format('Y-m-d\TH:i'),
                'subscription_rate_id' => $rate->id,
                'status' => 'active',
                'portal_password' => 'ClientEditedPass456!',
                'portal_password_confirmation' => 'ClientEditedPass456!',
            ])
            ->assertRedirect(route('clients.index'));

        $clientUser->refresh();
        $this->assertTrue(Hash::check('ClientEditedPass456!', $clientUser->password));

        // 3. Technician initially has no linked user_id -> Admin sets password on Technician Details
        $techEmail = 'tech-pw-' . uniqid() . '@gmail.com';
        $technician = Technician::create([
            'name' => 'Noel Technician',
            'email' => $techEmail,
            'phone_number' => '09182223344',
            'specialization' => 'both',
            'status' => 'available',
            'user_id' => null,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('technicians.show', $technician))->assertOk()->assertSee('Change Technician Password');

        $this->actingAs($admin)
            ->post(route('technicians.updatePassword', $technician), [
                'password' => 'TechNewPass123!',
                'password_confirmation' => 'TechNewPass123!',
            ])
            ->assertSessionHas('success');

        $technician->refresh();
        $this->assertNotNull($technician->user_id);
        $techUser = User::findOrFail($technician->user_id);
        $this->assertSame('technician', $techUser->role);
        $this->assertTrue(Hash::check('TechNewPass123!', $techUser->password));

        // 4. Admin updates technician password via Edit Technician page
        $this->actingAs($admin)->get(route('technicians.edit', $technician))->assertOk()->assertSee('Change Account Password');

        $this->actingAs($admin)
            ->put(route('technicians.update', $technician), [
                'name' => 'Noel Technician Updated',
                'email' => $techEmail,
                'phone_number' => '09182223344',
                'specialization' => 'both',
                'status' => 'available',
                'password' => 'TechEditedPass789!',
                'password_confirmation' => 'TechEditedPass789!',
            ])
            ->assertRedirect(route('technicians.show', $technician->id));

        $techUser->refresh();
        $this->assertTrue(Hash::check('TechEditedPass789!', $techUser->password));

        // 5. Admin changes both Client & Technician passwords from User Management quick modal endpoint
        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('openUserPasswordModal');

        $this->actingAs($admin)
            ->post(route('users.updatePassword', $clientUser), [
                'password' => 'UsersMgmtClient999!',
                'password_confirmation' => 'UsersMgmtClient999!',
            ])
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('users.updatePassword', $techUser), [
                'password' => 'UsersMgmtTech999!',
                'password_confirmation' => 'UsersMgmtTech999!',
            ])
            ->assertSessionHas('success');

        $clientUser->refresh();
        $techUser->refresh();
        $client->refresh();
        $this->assertTrue(Hash::check('UsersMgmtClient999!', $clientUser->password));
        $this->assertSame('UsersMgmtClient999!', $client->portal_temp_password);
        $this->assertTrue(Hash::check('UsersMgmtTech999!', $techUser->password));
    }
}
