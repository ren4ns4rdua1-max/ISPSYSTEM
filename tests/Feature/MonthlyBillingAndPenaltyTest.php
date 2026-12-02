<?php

namespace Tests\Feature;

use App\Mail\PaymentApprovedMail;
use App\Models\AdminNotification;
use App\Models\Billing;
use App\Models\Client;
use App\Models\Payment;
use App\Models\SubscriptionRate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MonthlyBillingAndPenaltyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_yearly_monthly_bills_late_penalty_and_advance_payment_flow(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Penalty Admin',
            'email' => 'admin-monthly-' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $clientUser = User::create([
            'name' => 'Monthly Client',
            'email' => 'client-monthly-' . uniqid() . '@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Monthly 50',
            'speed' => '50 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1499,
            'late_penalty' => 100,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $startDate = now()->copy()->startOfMonth()->subMonths(2)->addDays(4);
        $client = Client::create([
            'name' => 'Carlos Monthly Subscriber',
            'email' => $clientUser->email,
            'phone_number' => '09175554433',
            'pppoe_name' => 'pppoe_monthly_' . uniqid(),
            'barangay' => 'Mabini',
            'nap_box' => 'NAP-04',
            'start_date' => $startDate->toDateString(),
            'plan_description' => $rate->plan_name,
            'due_date_time' => $startDate->copy()->addDays(15),
            'subscription_rate_id' => $rate->id,
            'client_user_id' => $clientUser->id,
            'status' => 'active',
        ]);

        // Delayed invoice from start month
        $delayedBilling = Billing::create([
            'client_id' => $client->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-DELAY-' . uniqid(),
            'amount' => 1499,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'penalty_amount' => 0,
            'total_amount' => 1499,
            'billing_type' => 'monthly',
            'status' => 'pending',
            'billing_date' => $startDate->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
        ]);

        // 1. Admin configures delayed extra penalty fee (₱150)
        $penaltyRes = $this->actingAs($admin)->post(route('billings.penaltySettings.update'), [
            'billing_late_fee_once_enabled' => '1',
            'billing_late_fee_amount' => 150,
        ]);
        $penaltyRes->assertSessionHas('success');

        // 2. Admin visits Sales Details -> auto-syncs missing active months AND applies delayed penalty
        $salesRes = $this->actingAs($admin)->get(route('sales.show', $client));
        $salesRes->assertOk();
        $salesRes->assertSee('Monthly Billing Schedule (Every Month Grouped by Year)');
        $salesRes->assertSee((string) now()->year);
        $salesRes->assertSee('150.00');

        $delayedBilling->refresh();
        $this->assertSame('overdue', $delayedBilling->status);
        $this->assertEquals(150.00, (float) $delayedBilling->penalty_amount);
        $this->assertEquals(1649.00, (float) $delayedBilling->total_amount);
        $this->assertNotNull($delayedBilling->penalty_applied_at);

        // Verify every elapsed active month (startMonth .. currentMonth = 3 months) now has a bill
        $this->assertGreaterThanOrEqual(3, $client->billings()->where('billing_type', 'monthly')->count());

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_PAYMENT_OVERDUE,
            'title' => 'Payment Overdue (Extra Penalty Added)',
        ]);

        // Re-running late penalty command must NOT double-charge penalty
        $this->artisan('billing:apply-late-fees-overdue')->assertExitCode(0);
        $delayedBilling->refresh();
        $this->assertEquals(150.00, (float) $delayedBilling->penalty_amount);
        $this->assertEquals(1649.00, (float) $delayedBilling->total_amount);

        // 3. Client Portal Billing shows monthly bills grouped by year + Advance Payment button + penalty badge
        $portalBillingRes = $this->actingAs($clientUser)->get(route('portal.billing'));
        $portalBillingRes->assertOk();
        $portalBillingRes->assertSee('Monthly Bills (Grouped by Year)');
        $portalBillingRes->assertSee('Advance Payment (Pay Early)');
        $portalBillingRes->assertSee('150.00 Delay Penalty');

        // 4. Client submits 2 months Advance Payment early with GCash proof
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $proofFile = UploadedFile::fake()->createWithContent('advance-gcash.png', $pngBytes);

        $beforeCount = $client->billings()->where('billing_type', 'monthly')->count();

        $advRes = $this->actingAs($clientUser)->post(route('portal.billing.advancePayment'), [
            'months_count' => 2,
            'method' => 'gcash',
            'reference' => 'GCASH-ADV-777',
            'proof' => $proofFile,
        ]);
        $advRes->assertRedirect(route('portal.billing'));
        $advRes->assertSessionHas('success');

        $this->assertSame($beforeCount + 2, $client->billings()->where('billing_type', 'monthly')->count());
        $this->assertSame(
            2,
            Payment::where('client_id', $client->id)->where('payment_reference', 'GCASH-ADV-777')->count()
        );
        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_PAYMENT_RECEIVED,
            'title' => 'Advance Payment Submitted',
        ]);

        // Advance months are now rendered on Client Portal Billing as Pending Approval & Advance
        $afterAdvRes = $this->actingAs($clientUser)->get(route('portal.billing'));
        $afterAdvRes->assertOk();
        $afterAdvRes->assertSee('Pending Approval');
        $afterAdvRes->assertSee('Advance');

        // 5. Optional PayMongo Advance GCash Checkout for 1 more month
        $this->actingAs($admin)->post(route('payments.gcashSettings.update'), [
            'gcash_enabled' => '1',
            'gcash_account_name' => 'ISP Admin',
            'gcash_account_number' => '09171234567',
            'paymongo_secret_key' => 'sk_test_advance_key',
        ])->assertSessionHas('success');

        Http::fake([
            'https://api.paymongo.com/v1/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_adv_555',
                    'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/cs_adv_555'],
                ],
            ], 200),
            'https://api.paymongo.com/v1/checkout_sessions/cs_adv_555' => Http::response([
                'data' => [
                    'id' => 'cs_adv_555',
                    'attributes' => [
                        'payment_intent' => ['attributes' => ['status' => 'succeeded']],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($clientUser)
            ->post(route('portal.billing.advanceCheckout'), ['months_count' => 1])
            ->assertRedirect('https://checkout.paymongo.com/cs_adv_555');

        $this->actingAs($clientUser)
            ->get(route('portal.billing.advanceSuccess'))
            ->assertRedirect(route('portal.billing'))
            ->assertSessionHas('success');

        $advPaid = Payment::where('client_id', $client->id)
            ->where('payment_reference', 'cs_adv_555')
            ->firstOrFail();
        $this->assertSame('approved', $advPaid->approval_status);
        $this->assertSame('paid', $advPaid->billing->status);
        Mail::assertSent(PaymentApprovedMail::class);
    }
}
