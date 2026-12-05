<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Client;
use App\Models\Payment;
use App\Models\SubscriptionRate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrintableInvoiceAndReceiptTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_and_client_can_view_detailed_printable_invoice_and_receipt_with_month_statement(): void
    {
        $admin = User::create([
            'name' => 'Print Test Admin',
            'email' => 'admin-print-' . uniqid() . '@example.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $clientUser = User::create([
            'name' => 'Elena Subscriber',
            'email' => 'client-print-' . uniqid() . '@gmail.com',
            'password' => Hash::make('ClientPass123!'),
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $rate = SubscriptionRate::create([
            'plan_name' => 'Fiber Print 100',
            'speed' => '100 Mbps',
            'plan_type' => 'Residential',
            'monthly_fee' => 1599,
            'billing_cycle' => 'Monthly',
            'is_active' => true,
        ]);

        $client = Client::create([
            'name' => 'Elena Subscriber',
            'email' => $clientUser->email,
            'phone_number' => '09171239876',
            'address' => '123 Rizal St',
            'pppoe_name' => 'pppoe_elena_' . uniqid(),
            'barangay' => 'San Roque',
            'nap_box' => 'NAP-14',
            'start_date' => now()->subMonths(2)->toDateString(),
            'plan_description' => $rate->plan_name . ' - ' . $rate->speed,
            'due_date_time' => now()->addMonth(),
            'subscription_rate_id' => $rate->id,
            'status' => 'active',
            'client_user_id' => $clientUser->id,
        ]);

        $paidMonth = now()->subMonth();
        $paidMonthLabel = $paidMonth->format('F Y');
        $invoiceNo = 'INV-PRINT-' . strtoupper(uniqid());
        $receiptNo = 'OR-PRINT-' . strtoupper(uniqid());
        $refNo = 'GCASH-REF-889911';

        $paidBilling = Billing::create([
            'client_id' => $client->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => $invoiceNo,
            'amount' => 1599.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'penalty_amount' => 150.00,
            'total_amount' => 1749.00,
            'billing_type' => 'monthly',
            'status' => 'paid',
            'billing_date' => $paidMonth->copy()->startOfMonth()->toDateString(),
            'due_date' => $paidMonth->copy()->startOfMonth()->addDays(14)->toDateString(),
            'paid_date' => now()->toDateString(),
            'payment_method' => 'gcash',
            'payment_reference' => $refNo,
            'notes' => 'Settled with late penalty fee.',
            'created_by' => $admin->id,
        ]);

        $payment = Payment::create([
            'client_id' => $client->id,
            'billing_id' => $paidBilling->id,
            'user_id' => $admin->id,
            'receipt_number' => $receiptNo,
            'amount' => 1749.00,
            'total_paid' => 1800.00,
            'change_amount' => 51.00,
            'payment_method' => 'gcash',
            'payment_reference' => $refNo,
            'payment_date' => now()->toDateString(),
            'approval_status' => 'approved',
            'approved_at' => now(),
            'notes' => 'Verified via Admin Portal.',
        ]);

        $overdueMonth = now();
        $overdueMonthLabel = $overdueMonth->format('F Y');
        $overdueBilling = Billing::create([
            'client_id' => $client->id,
            'subscription_rate_id' => $rate->id,
            'invoice_number' => 'INV-OVER-' . strtoupper(uniqid()),
            'amount' => 1599.00,
            'tax_amount' => 0.00,
            'discount_amount' => 0.00,
            'penalty_amount' => 150.00,
            'total_amount' => 1749.00,
            'billing_type' => 'monthly',
            'status' => 'overdue',
            'billing_date' => $overdueMonth->copy()->startOfMonth()->toDateString(),
            'due_date' => $overdueMonth->copy()->subDays(5)->toDateString(),
            'created_by' => $admin->id,
        ]);

        $pendingPayment = Payment::create([
            'client_id' => $client->id,
            'billing_id' => $overdueBilling->id,
            'user_id' => $clientUser->id,
            'receipt_number' => 'OR-PEND-' . strtoupper(uniqid()),
            'amount' => 1749.00,
            'total_paid' => 1749.00,
            'change_amount' => 0.00,
            'payment_method' => 'gcash',
            'payment_reference' => 'GCASH-PEND-002',
            'payment_date' => now()->toDateString(),
            'approval_status' => 'pending',
            'notes' => 'Awaiting verification.',
        ]);

        // 1. Admin Billing Invoice Print View (Paid)
        $this->actingAs($admin)
            ->get(route('billings.show', $paidBilling))
            ->assertOk()
            ->assertSee('@page { margin: 8mm; }', false)
            ->assertSee('break-inside: avoid', false)
            ->assertSee('Print Invoice / Statement')
            ->assertSee('window.print()', false)
            ->assertSee('Billing Month Covered: ' . $paidMonthLabel)
            ->assertSee('Payment Confirmation Statement')
            ->assertSee('successfully paid')
            ->assertSee($paidMonthLabel)
            ->assertSee($invoiceNo)
            ->assertSee($receiptNo)
            ->assertSee($refNo)
            ->assertSee($client->pppoe_name)
            ->assertSee('San Roque')
            ->assertSee('Delayed Payment Extra Penalty')
            ->assertSee('1,749.00');

        // 2. Admin Billing Invoice Print View (Overdue)
        $this->actingAs($admin)
            ->get(route('billings.show', $overdueBilling))
            ->assertOk()
            ->assertSee('Billing Statement Notice')
            ->assertSee($overdueMonthLabel)
            ->assertSee('Delayed Payment Extra Penalty');

        // 3. Admin Official Receipt Print View (Approved)
        $this->actingAs($admin)
            ->get(route('payments.show', $payment))
            ->assertOk()
            ->assertSee('@page { margin: 8mm; }', false)
            ->assertSee('break-inside: avoid', false)
            ->assertSee('Print Official Receipt')
            ->assertSee('window.print()', false)
            ->assertSee('Billing Month Paid: ' . $paidMonthLabel)
            ->assertSee('Official Payment Statement')
            ->assertSee('successfully paid')
            ->assertSee($paidMonthLabel)
            ->assertSee($invoiceNo)
            ->assertSee($receiptNo)
            ->assertSee($refNo)
            ->assertSee('Delayed Payment Penalty')
            ->assertSee('Total Official Amount Settled')
            ->assertSee('1,749.00');

        // 4. Admin Official Receipt Print View (Pending)
        $this->actingAs($admin)
            ->get(route('payments.show', $pendingPayment))
            ->assertOk()
            ->assertSee('Pending Verification')
            ->assertSee('awaiting administrator verification')
            ->assertSee($overdueMonthLabel);

        // 5. Client Portal Billing Print Script & Outer Print Area
        $this->actingAs($clientUser)
            ->get(route('portal.billing'))
            ->assertOk()
            ->assertSee('@page { margin: 8mm; }', false)
            ->assertSee('break-inside:avoid', false)
            ->assertSee('id="invoice-print-area"', false)
            ->assertSee('body > *:not(#invoice-print-area)', false)
            ->assertSee('Payment Confirmation Statement', false)
            ->assertSee('successfully paid', false)
            ->assertSee('for the month of', false)
            ->assertSee($paidMonthLabel)
            ->assertSee($receiptNo)
            ->assertSee($refNo);

        // 6. Client Portal Payments Receipt Print Script & Outer Print Area
        $this->actingAs($clientUser)
            ->get(route('portal.payments'))
            ->assertOk()
            ->assertSee('@page { margin: 8mm; }', false)
            ->assertSee('break-inside:avoid', false)
            ->assertSee('id="receipt-print-area"', false)
            ->assertSee('body > *:not(#receipt-print-area)', false)
            ->assertSee('Official Payment Statement', false)
            ->assertSee('successfully paid', false)
            ->assertSee('for the month of', false)
            ->assertSee($paidMonthLabel)
            ->assertSee($receiptNo)
            ->assertSee($refNo);
    }
}
