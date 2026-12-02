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

class ClientGcashPaymentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_customizes_gcash_account_and_client_pays_via_manual_and_gateway_gcash(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::create([
            'name' => 'GCash Admin',
            'email' => 'admin-gcash-' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $clientUser = User::create([
            'name' => 'GCash Client User',
            'email' => 'client-gcash-' . uniqid() . '@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber GCash Test 75',
            'speed' => '75 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1599,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $client = Client::create([
            'name' => 'Ana Subscriber',
            'email' => $clientUser->email,
            'phone_number' => '09171119988',
            'pppoe_name' => 'pppoe_gcash_' . uniqid(),
            'barangay' => 'Bagong Silang',
            'nap_box' => 'NAP-09',
            'start_date' => now()->subMonth()->toDateString(),
            'plan_description' => $rate->plan_name,
            'due_date_time' => now()->addDays(2),
            'subscription_rate_id' => $rate->id,
            'client_user_id' => $clientUser->id,
            'status' => 'active',
        ]);

        $billing1 = Billing::create([
            'client_id' => $client->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-GCASH-1-' . uniqid(),
            'amount' => 1599,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 1599,
            'billing_type' => 'monthly',
            'status' => 'pending',
            'billing_date' => now()->subDays(28)->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $billing2 = Billing::create([
            'client_id' => $client->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-GCASH-2-' . uniqid(),
            'amount' => 1599,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 1599,
            'billing_type' => 'monthly',
            'status' => 'overdue',
            'billing_date' => now()->subDays(60)->toDateString(),
            'due_date' => now()->subDays(10)->toDateString(),
        ]);

        // 1. Admin customizes GCash receiving account + QR + instructions
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $qrFile = UploadedFile::fake()->createWithContent('admin-gcash-qr.png', $pngBytes);
        $saveRes = $this->actingAs($admin)->post(route('payments.gcashSettings.update'), [
            'gcash_enabled' => '1',
            'gcash_account_name' => 'Pedro Admin ISP',
            'gcash_account_number' => '09178889900',
            'gcash_instructions' => "1. Open GCash app.\n2. Send exact amount to 09178889900.\n3. Upload screenshot.",
            'gcash_qr_code' => $qrFile,
            'paymongo_secret_key' => 'sk_test_fake_secret_123',
        ]);
        $saveRes->assertSessionHas('success');

        $paymentsAdminRes = $this->actingAs($admin)->get(route('payments.index'));
        $paymentsAdminRes->assertOk();
        $paymentsAdminRes->assertSee('Pedro Admin ISP');
        $paymentsAdminRes->assertSee('09178889900');

        // 2. Client views dashboard, billing, and payments -> sees customized Admin GCash details & instructions, never secret key
        foreach (['portal.dashboard', 'portal.billing', 'portal.payments'] as $portalRoute) {
            $pageRes = $this->actingAs($clientUser)->get(route($portalRoute));
            $pageRes->assertOk();
            $pageRes->assertSee('How to Pay via GCash');
            $pageRes->assertSee('Pedro Admin ISP');
            $pageRes->assertSee('09178889900');
            $pageRes->assertSee('Open GCash app.');
            $pageRes->assertDontSee('sk_test_fake_secret_123');
        }

        // 3. Client submits manual GCash proof + ref # for Invoice 1, then Admin approves it
        $proofFile = UploadedFile::fake()->createWithContent('gcash-receipt.png', $pngBytes);
        $proofRes = $this->actingAs($clientUser)->post(route('portal.payments.proof'), [
            'billing_id' => $billing1->id,
            'method' => 'gcash',
            'reference' => '0098765432101',
            'proof' => $proofFile,
        ]);
        $proofRes->assertSessionHas('success');

        $payment1 = Payment::where('billing_id', $billing1->id)->firstOrFail();
        $this->assertSame('gcash', $payment1->payment_method);
        $this->assertSame('0098765432101', $payment1->payment_reference);
        $this->assertSame('pending', $payment1->approval_status);
        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => AdminNotification::TYPE_PAYMENT_RECEIVED,
            'title' => 'Payment Proof Submitted',
        ]);

        $approveRes = $this->actingAs($admin)->post(route('payments.approve', $payment1));
        $approveRes->assertSessionHas('success');

        $payment1->refresh();
        $billing1->refresh();
        $this->assertSame('approved', $payment1->approval_status);
        $this->assertSame('paid', $billing1->status);

        Mail::assertSent(PaymentApprovedMail::class, function (PaymentApprovedMail $mail) use ($clientUser) {
            return $mail->hasTo($clientUser->email);
        });

        // 4. Optional PayMongo GCash Checkout flow for Invoice 2
        Mail::fake();
        Http::fake([
            'https://api.paymongo.com/v1/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_test_gcash_999',
                    'attributes' => [
                        'checkout_url' => 'https://checkout.paymongo.com/cs_test_gcash_999',
                    ],
                ],
            ], 200),
            'https://api.paymongo.com/v1/checkout_sessions/cs_test_gcash_999' => Http::response([
                'data' => [
                    'id' => 'cs_test_gcash_999',
                    'attributes' => [
                        'payment_intent' => [
                            'attributes' => ['status' => 'succeeded'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $checkoutRes = $this->actingAs($clientUser)->post(route('portal.payments.gcashCheckout'), [
            'billing_id' => $billing2->id,
        ]);
        $checkoutRes->assertRedirect('https://checkout.paymongo.com/cs_test_gcash_999');

        $successRes = $this->actingAs($clientUser)->get(route('portal.payments.gcashSuccess', $billing2));
        $successRes->assertRedirect(route('portal.payments'));
        $successRes->assertSessionHas('success');

        $billing2->refresh();
        $this->assertSame('paid', $billing2->status);

        $payment2 = Payment::where('billing_id', $billing2->id)->firstOrFail();
        $this->assertSame('gcash', $payment2->payment_method);
        $this->assertSame('cs_test_gcash_999', $payment2->payment_reference);
        $this->assertSame('approved', $payment2->approval_status);

        Mail::assertSent(PaymentApprovedMail::class, function (PaymentApprovedMail $mail) use ($clientUser) {
            return $mail->hasTo($clientUser->email);
        });
    }
}
