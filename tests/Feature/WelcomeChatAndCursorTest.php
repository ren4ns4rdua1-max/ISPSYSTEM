<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\SubscriptionRate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WelcomeChatAndCursorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_welcome_page_has_clean_cursor_and_helpful_support_chat_with_live_plans_and_escalation(): void
    {
        $admin = User::create([
            'name' => 'Chat Admin',
            'email' => 'admin-chat-' . uniqid() . '@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Welcome 150',
            'speed' => '150 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1799,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $response = $this->get('/')
            ->assertOk()
            ->assertDontSee('cursor: none', false)
            ->assertSee('cursorGlow', false)
            ->assertSee('Support &amp; Help', false)
            ->assertSee('GCash &amp; Billing', false)
            ->assertSee('Fix Connection', false)
            ->assertSee('Message Admin', false)
            ->assertSee($rate->plan_name)
            ->assertSee($rate->speed)
            ->assertSee(route('contact.store'), false);

        // Ensure direct chat message escalation endpoint creates Admin notification
        $senderEmail = 'visitor-chat-' . uniqid() . '@gmail.com';
        $this->postJson(route('contact.store'), [
            'name' => 'Ana Visitor',
            'email' => $senderEmail,
            'message' => 'Is Barangay Maligaya covered for Fiber Welcome 150?',
        ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => 'contact_message',
        ]);
    }
}
