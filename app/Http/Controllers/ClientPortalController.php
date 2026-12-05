<?php

namespace App\Http\Controllers;

use App\Mail\PaymentApprovedMail;
use App\Models\AdminNotification;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Services\GcashSettingsService;
use App\Services\MonthlyBillingScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ClientPortalController extends Controller
{
    public function websiteLogin(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'client' && $user->clientProfile) {
                return $user->clientProfile->status === 'pending_setup'
                    ? redirect()->route('portal.setup')
                    : redirect()->route('portal.dashboard');
            }

            // Clear any active admin/technician session so the client link never enters the admin side
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect('/?login=1');
    }

    public function magicLogin(Request $request, string $token)
    {
        $client = \App\Models\Client::where('magic_login_token', $token)
            ->where('magic_token_expires_at', '>', now())
            ->first();

        $clientUser = ($client && $client->client_user_id)
            ? \App\Models\User::where('id', $client->client_user_id)->where('role', 'client')->first()
            : null;

        if (!$client || !$clientUser) {
            if (Auth::check() && Auth::user()->role !== 'client') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect('/?login=1')->with('error', 'This login link has expired or is invalid. Please sign in on the website.');
        }

        // Replace any non-client (e.g. admin) or different user session cleanly
        if (Auth::check() && Auth::id() !== $clientUser->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Log the client user in
        Auth::loginUsingId($clientUser->id);
        $request->session()->regenerate();

        // If client still needs to upload Valid ID & create password, keep token until setup is submitted
        if ($client->status === 'pending_setup') {
            return redirect()->route('portal.setup');
        }

        // Invalidate the token after use for completed accounts
        $client->update(['magic_login_token' => null, 'magic_token_expires_at' => null]);

        return redirect()->route('portal.dashboard')->with('success', 'Welcome! You have been logged in successfully.');
    }

    public function showSetup()
    {
        $client = $this->client();

        if ($client->status !== 'pending_setup' && $client->id_photo && $client->password_set_at) {
            return redirect()->route('portal.dashboard');
        }

        return view('client.setup', compact('client'));
    }

    public function submitSetup(Request $request)
    {
        $client = $this->client();

        $request->validate([
            'id_photo' => [$client->id_photo ? 'nullable' : 'required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $idPhotoPath = $client->id_photo;
        if ($request->hasFile('id_photo')) {
            if ($client->id_photo) {
                Storage::disk('public')->delete($client->id_photo);
            }
            $idPhotoPath = $request->file('id_photo')->store('client-ids', 'public');
        }

        Auth::user()->update([
            'password' => Hash::make($request->password),
        ]);

        $client->update([
            'id_photo' => $idPhotoPath,
            'portal_temp_password' => null,
            'password_set_at' => now(),
            'magic_login_token' => null,
            'magic_token_expires_at' => null,
            'status' => 'pending_verification',
        ]);

        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_CLIENT_ID_SUBMITTED,
            'Valid ID & Password Submitted',
            "{$client->name} uploaded a Valid ID and created their password. Ready for your verification and technician assignment.",
            ['client_id' => $client->id]
        );

        return redirect()->route('portal.dashboard')
            ->with('success', 'Your Valid ID and account password have been saved! Please wait for admin verification and technician assignment.');
    }

    private function client()
    {
        return Auth::user()->clientProfile->load(['subscriptionRate', 'billings.payments', 'billings.subscriptionRate', 'payments', 'tickets', 'installationJobs.technician']);
    }

    public function dashboard(MonthlyBillingScheduleService $scheduleService)
    {
        $client = $this->client();
        $scheduleService->applyLatePenalties($client);
        $client->load(['subscriptionRate', 'billings', 'payments', 'tickets', 'installationJobs.technician']);
        $lastPay  = $client->payments->first();
        $balance  = $client->billings->whereIn('status', ['pending', 'overdue', 'partial'])->sum('total_amount');
        $overdue  = $client->billings->where('status', 'overdue')->count();
        $gcash    = app(GcashSettingsService::class)->getPublicSettings();
        return view('client.dashboard', compact('client', 'lastPay', 'balance', 'overdue', 'gcash'));
    }

    public function billing(MonthlyBillingScheduleService $scheduleService)
    {
        $client = $this->client();
        $scheduleService->syncMonthlyBillsAndPenalties($client);
        $client->load(['subscriptionRate', 'billings.payments', 'billings.subscriptionRate']);
        $billings      = $client->billings()->with('subscriptionRate')->orderByDesc('billing_date')->paginate(12);
        $yearlyBills   = $scheduleService->buildYearlySchedule($client);
        $advanceMonths = $scheduleService->getNextAdvanceMonths($client, 12);
        $monthlyFee    = (float) ($client->subscriptionRate?->monthly_fee ?? 0);
        $gcash         = app(GcashSettingsService::class)->getPublicSettings();
        return view('client.billing', compact('client', 'billings', 'yearlyBills', 'advanceMonths', 'monthlyFee', 'gcash'));
    }

    /**
     * Submit an advance (early) payment for upcoming unbilled months via payment proof upload.
     */
    public function submitAdvancePayment(Request $request, MonthlyBillingScheduleService $scheduleService)
    {
        $validated = $request->validate([
            'months_count' => ['required', 'integer', 'min:1', 'max:12'],
            'method' => ['required', 'in:gcash,bank_transfer,cash,paymaya,other'],
            'reference' => ['nullable', 'string', 'max:255'],
            'proof' => ['required', 'image', 'max:5120'],
        ]);

        $client = Auth::user()->clientProfile->load('subscriptionRate');
        $months = $scheduleService->getNextAdvanceMonths($client, (int) $validated['months_count']);

        if ($months->isEmpty()) {
            return back()->with('error', 'Unable to calculate upcoming billing months. Please make sure your subscription plan is active.');
        }

        $path = $request->file('proof')->store('payment-proofs', 'public');
        $totalAmount = (float) $months->sum('amount');
        $firstLabel = $months->first()['label'];
        $lastLabel = $months->last()['label'];
        $count = $months->count();
        $firstPaymentId = null;
        $firstBillingId = null;

        DB::transaction(function () use ($client, $months, $validated, $path, $count, &$firstPaymentId, &$firstBillingId) {
            foreach ($months as $index => $m) {
                $billing = Billing::create([
                    'client_id' => $client->id,
                    'subscription_rate_id' => $client->subscription_rate_id,
                    'invoice_number' => Billing::generateInvoiceNumber(),
                    'amount' => $m['amount'],
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'penalty_amount' => 0,
                    'total_amount' => $m['amount'],
                    'billing_type' => 'monthly',
                    'status' => 'pending',
                    'billing_date' => $m['billing_date']->toDateString(),
                    'due_date' => $m['due_date']->toDateString(),
                    'notes' => "Advance early payment for {$m['label']} (" . ($index + 1) . " of {$count})",
                    'created_by' => Auth::id(),
                ]);

                $payment = Payment::create([
                    'client_id' => $client->id,
                    'billing_id' => $billing->id,
                    'user_id' => Auth::id(),
                    'receipt_number' => Payment::generateReceiptNumber(),
                    'amount' => $m['amount'],
                    'total_paid' => $m['amount'],
                    'change_amount' => 0,
                    'payment_method' => $validated['method'],
                    'payment_reference' => $validated['reference'] ?? null,
                    'payment_date' => now()->toDateString(),
                    'attachment_path' => $path,
                    'approval_status' => 'pending',
                    'notes' => "Advance early payment for {$m['label']} — pending admin verification.",
                ]);

                $firstPaymentId ??= $payment->id;
                $firstBillingId ??= $billing->id;
            }
        });

        $rangeText = $count === 1 ? $firstLabel : "{$firstLabel} to {$lastLabel}";
        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_PAYMENT_RECEIVED,
            'Advance Payment Submitted',
            "{$client->name} submitted an Advance Payment for {$count} month(s) ({$rangeText}, total ₱" . number_format($totalAmount, 2) . '). Awaiting your approval.',
            [
                'payment_id' => $firstPaymentId,
                'billing_id' => $firstBillingId,
                'client_id' => $client->id,
                'amount' => $totalAmount,
            ]
        );

        return redirect()->route('portal.billing')
            ->with('success', "Advance payment proof submitted for {$count} month(s) ({$rangeText}). Admin will verify and mark those months Paid.");
    }

    /**
     * Start an online PayMongo GCash Checkout for Advance Payment (1..12 upcoming months).
     */
    public function advanceCheckout(Request $request, GcashSettingsService $gcashService, MonthlyBillingScheduleService $scheduleService)
    {
        $validated = $request->validate([
            'months_count' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $client = Auth::user()->clientProfile->load('subscriptionRate');
        $settings = $gcashService->getSettings();

        if (!$settings['enabled'] || !$settings['paymongo_configured']) {
            return redirect()->route('portal.billing')->with('error', 'Online GCash Checkout is not configured. Please submit your advance payment via Admin GCash and upload your receipt proof.');
        }

        $months = $scheduleService->getNextAdvanceMonths($client, (int) $validated['months_count']);
        if ($months->isEmpty()) {
            return back()->with('error', 'Unable to calculate upcoming billing months.');
        }

        $totalAmount = (float) $months->sum('amount');
        $amountCentavos = max(10000, (int) round($totalAmount * 100));
        $rangeText = $months->count() === 1
            ? $months->first()['label']
            : $months->first()['label'] . ' - ' . $months->last()['label'];

        try {
            $response = Http::withBasicAuth($settings['paymongo_secret_key'], '')
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.paymongo.com/v1/checkout_sessions', [
                    'data' => [
                        'attributes' => [
                            'billing' => [
                                'name' => $client->name,
                                'email' => $client->email,
                                'phone' => $client->phone_number,
                            ],
                            'send_email_receipt' => true,
                            'show_description' => true,
                            'show_line_items' => true,
                            'description' => "Advance Payment ({$months->count()} months: {$rangeText})",
                            'line_items' => [[
                                'currency' => 'PHP',
                                'amount' => $amountCentavos,
                                'name' => ($client->plan_description ?: 'Monthly Plan') . " — {$months->count()} Month(s) Advance",
                                'quantity' => 1,
                            ]],
                            'payment_method_types' => ['gcash'],
                            'success_url' => route('portal.billing.advanceSuccess'),
                            'cancel_url' => route('portal.billing'),
                        ],
                    ],
                ]);

            $checkoutId = $response->json('data.id');
            $checkoutUrl = $response->json('data.attributes.checkout_url');

            if (!$response->successful() || !$checkoutId || !$checkoutUrl) {
                return back()->with('error', 'Could not start online GCash checkout for advance payment. Please upload your GCash receipt proof instead.');
            }

            session([
                'paymongo_advance_checkout' => [
                    'checkout_id' => $checkoutId,
                    'months_count' => $months->count(),
                ],
            ]);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $e) {
            \Log::error('PayMongo advance GCash checkout error: ' . $e->getMessage());

            return back()->with('error', 'Unable to connect to online GCash checkout right now.');
        }
    }

    /**
     * Handle successful PayMongo GCash Checkout return for Advance Payment.
     */
    public function advanceSuccess(Request $request, GcashSettingsService $gcashService, MonthlyBillingScheduleService $scheduleService)
    {
        $client = Auth::user()->clientProfile->load('subscriptionRate');
        $payload = session('paymongo_advance_checkout');
        $settings = $gcashService->getSettings();

        if (!$payload || empty($payload['checkout_id']) || !$settings['paymongo_configured']) {
            return redirect()->route('portal.billing')->with('error', 'No active advance GCash checkout session found.');
        }

        $checkoutId = $payload['checkout_id'];
        $monthsCount = (int) ($payload['months_count'] ?? 1);

        try {
            $response = Http::withBasicAuth($settings['paymongo_secret_key'], '')
                ->acceptJson()
                ->timeout(15)
                ->get("https://api.paymongo.com/v1/checkout_sessions/{$checkoutId}");

            $paymentIntentStatus = $response->json('data.attributes.payment_intent.attributes.status');
            $paymentsList = $response->json('data.attributes.payments') ?? [];
            $isPaid = $response->successful() && (
                $paymentIntentStatus === 'succeeded'
                || collect($paymentsList)->contains(fn($p) => ($p['attributes']['status'] ?? null) === 'paid')
            );

            if (!$isPaid) {
                return redirect()->route('portal.billing')->with('error', 'Advance GCash payment was not completed yet.');
            }

            $existing = Payment::where('client_id', $client->id)->where('payment_reference', $checkoutId)->exists();
            if (!$existing) {
                $months = $scheduleService->getNextAdvanceMonths($client, $monthsCount);
                $lastPayment = null;

                DB::transaction(function () use ($client, $months, $checkoutId, &$lastPayment) {
                    foreach ($months as $m) {
                        $billing = Billing::create([
                            'client_id' => $client->id,
                            'subscription_rate_id' => $client->subscription_rate_id,
                            'invoice_number' => Billing::generateInvoiceNumber(),
                            'amount' => $m['amount'],
                            'tax_amount' => 0,
                            'discount_amount' => 0,
                            'penalty_amount' => 0,
                            'total_amount' => $m['amount'],
                            'billing_type' => 'monthly',
                            'status' => 'paid',
                            'billing_date' => $m['billing_date']->toDateString(),
                            'due_date' => $m['due_date']->toDateString(),
                            'paid_date' => now()->toDateString(),
                            'payment_method' => 'gcash',
                            'payment_reference' => $checkoutId,
                            'notes' => "Advance early payment paid online via GCash for {$m['label']}",
                            'created_by' => Auth::id(),
                        ]);

                        $lastPayment = Payment::create([
                            'client_id' => $client->id,
                            'billing_id' => $billing->id,
                            'user_id' => Auth::id(),
                            'receipt_number' => Payment::generateReceiptNumber(),
                            'amount' => $m['amount'],
                            'total_paid' => $m['amount'],
                            'change_amount' => 0,
                            'payment_method' => 'gcash',
                            'payment_reference' => $checkoutId,
                            'payment_date' => now()->toDateString(),
                            'approval_status' => 'approved',
                            'approved_at' => now(),
                            'notes' => "Advance early payment for {$m['label']} via GCash Checkout.",
                        ]);
                    }
                });

                if ($lastPayment && $client->email) {
                    try {
                        Mail::to(trim((string) $client->email))->send(new PaymentApprovedMail($lastPayment));
                    } catch (\Throwable $e) {
                        \Log::error('Failed to send advance GCash confirmation email: ' . $e->getMessage());
                    }
                }
            }

            session()->forget('paymongo_advance_checkout');

            return redirect()->route('portal.billing')->with('success', "Advance GCash payment for {$monthsCount} month(s) confirmed and marked Paid!");
        } catch (\Throwable $e) {
            \Log::error('PayMongo advance verification error: ' . $e->getMessage());

            return redirect()->route('portal.billing')->with('error', 'Error verifying advance GCash payment.');
        }
    }

    public function payments()
    {
        $client   = $this->client();
        $payments = $client->payments()->with(['billing.subscriptionRate', 'user'])->paginate(10);
        $unpaid   = $client->billings->whereIn('status', ['pending', 'overdue', 'partial']);
        $gcash    = app(GcashSettingsService::class)->getPublicSettings();
        return view('client.payments', compact('client', 'payments', 'unpaid', 'gcash'));
    }

    public function submitPaymentProof(Request $request)
    {
        $request->validate([
            'billing_id' => ['required', 'exists:billings,id'],
            'proof'      => ['required', 'image', 'max:5120'],
            'method'     => ['required', 'in:gcash,bank_transfer,cash,paymaya,other'],
            'reference'  => ['nullable', 'string', 'max:255'],
        ]);

        $client = Auth::user()->clientProfile;
        $billing = $client->billings()->whereIn('status', ['pending', 'overdue', 'partial'])->findOrFail($request->billing_id);

        $path = $request->file('proof')->store('payment-proofs', 'public');

        $payment = Payment::create([
            'client_id'         => $client->id,
            'billing_id'        => $billing->id,
            'user_id'           => Auth::id(),
            'receipt_number'    => Payment::generateReceiptNumber(),
            'amount'            => $billing->total_amount,
            'total_paid'        => $billing->total_amount,
            'change_amount'     => 0,
            'payment_method'    => $request->method,
            'payment_reference' => $request->reference,
            'payment_date'      => now()->toDateString(),
            'attachment_path'   => $path,
            'approval_status'   => 'pending',
            'notes'             => 'Payment proof submitted by client — pending admin verification.',
        ]);

        // Notify all admins
        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_PAYMENT_RECEIVED,
            'Payment Proof Submitted',
            "{$client->name} submitted payment proof for invoice {$billing->invoice_number} (₱" . number_format($billing->total_amount, 2) . "). Awaiting your approval.",
            [
                'payment_id' => $payment->id,
                'billing_id' => $billing->id,
                'client_id'  => $client->id,
                'amount'     => $billing->total_amount,
            ]
        );

        return back()->with('success', 'Payment proof submitted! Admin will verify and update your billing status.');
    }

    /**
     * Start an online GCash Checkout session via PayMongo when Admin configured a PayMongo secret key.
     */
    public function gcashCheckout(Request $request, GcashSettingsService $gcashService)
    {
        $request->validate([
            'billing_id' => ['required', 'exists:billings,id'],
        ]);

        $client = Auth::user()->clientProfile;
        $billing = $client->billings()->whereIn('status', ['pending', 'overdue', 'partial'])->findOrFail($request->billing_id);
        $settings = $gcashService->getSettings();

        if (!$settings['enabled'] || !$settings['paymongo_configured']) {
            return redirect()->route('portal.payments')->with('error', 'Online GCash Checkout is not configured. Please send your GCash payment to the Admin GCash account shown and upload your receipt proof.');
        }

        $amountCentavos = max(10000, (int) round(((float) $billing->total_amount) * 100));

        try {
            $response = Http::withBasicAuth($settings['paymongo_secret_key'], '')
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.paymongo.com/v1/checkout_sessions', [
                    'data' => [
                        'attributes' => [
                            'billing' => [
                                'name' => $client->name,
                                'email' => $client->email,
                                'phone' => $client->phone_number,
                            ],
                            'send_email_receipt' => true,
                            'show_description' => true,
                            'show_line_items' => true,
                            'description' => "ISP Billing Payment — Invoice {$billing->invoice_number}",
                            'line_items' => [[
                                'currency' => 'PHP',
                                'amount' => $amountCentavos,
                                'name' => $client->plan_description ?: "Invoice {$billing->invoice_number}",
                                'quantity' => 1,
                            ]],
                            'payment_method_types' => ['gcash'],
                            'success_url' => route('portal.payments.gcashSuccess', $billing),
                            'cancel_url' => route('portal.billing'),
                            'metadata' => [
                                'client_id' => (string) $client->id,
                                'billing_id' => (string) $billing->id,
                                'invoice_number' => $billing->invoice_number,
                            ],
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                return back()->with('error', 'Could not start online GCash checkout. Please pay using the Admin GCash account details and upload your receipt.');
            }

            $checkoutId = $response->json('data.id');
            $checkoutUrl = $response->json('data.attributes.checkout_url');

            if (!$checkoutId || !$checkoutUrl) {
                return back()->with('error', 'Invalid GCash checkout response. Please use Admin GCash manual payment.');
            }

            session(['paymongo_checkout_' . $billing->id => $checkoutId]);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $e) {
            \Log::error('PayMongo GCash checkout error: ' . $e->getMessage());

            return back()->with('error', 'Unable to connect to online GCash checkout right now. You can pay via the Admin GCash number/QR and upload your receipt instead.');
        }
    }

    /**
     * Handle successful return from PayMongo GCash Checkout and mark the invoice paid.
     */
    public function gcashSuccess(Request $request, Billing $billing, GcashSettingsService $gcashService)
    {
        $client = Auth::user()->clientProfile;
        if ($billing->client_id !== $client->id) {
            return redirect()->route('portal.billing')->with('error', 'Unauthorized billing access.');
        }

        $checkoutId = session('paymongo_checkout_' . $billing->id);
        $settings = $gcashService->getSettings();

        if (!$checkoutId || !$settings['paymongo_configured']) {
            return redirect()->route('portal.billing')->with('error', 'No active GCash checkout session found for this invoice.');
        }

        try {
            $response = Http::withBasicAuth($settings['paymongo_secret_key'], '')
                ->acceptJson()
                ->timeout(15)
                ->get("https://api.paymongo.com/v1/checkout_sessions/{$checkoutId}");

            if (!$response->successful()) {
                return redirect()->route('portal.billing')->with('error', 'Unable to verify GCash payment status.');
            }

            $paymentIntentStatus = $response->json('data.attributes.payment_intent.attributes.status');
            $paymentsList = $response->json('data.attributes.payments') ?? [];
            $isPaid = $paymentIntentStatus === 'succeeded'
                || collect($paymentsList)->contains(fn($p) => ($p['attributes']['status'] ?? null) === 'paid');

            if (!$isPaid) {
                return redirect()->route('portal.billing')->with('error', 'GCash payment was not completed yet.');
            }

            $existing = Payment::where('billing_id', $billing->id)
                ->where('payment_reference', $checkoutId)
                ->first();

            if (!$existing) {
                $payment = Payment::create([
                    'client_id' => $client->id,
                    'billing_id' => $billing->id,
                    'user_id' => Auth::id(),
                    'receipt_number' => Payment::generateReceiptNumber(),
                    'amount' => $billing->total_amount,
                    'total_paid' => $billing->total_amount,
                    'change_amount' => 0,
                    'payment_method' => 'gcash',
                    'payment_reference' => $checkoutId,
                    'payment_date' => now()->toDateString(),
                    'approval_status' => 'approved',
                    'approved_at' => now(),
                    'notes' => 'Paid online via GCash Checkout.',
                ]);

                $billing->update([
                    'status' => 'paid',
                    'paid_date' => now()->toDateString(),
                ]);

                AdminNotification::notifyAdmins(
                    AdminNotification::TYPE_PAYMENT_RECEIVED,
                    'Online GCash Payment Received',
                    "{$client->name} paid invoice {$billing->invoice_number} (₱" . number_format($billing->total_amount, 2) . ") online via GCash.",
                    [
                        'payment_id' => $payment->id,
                        'billing_id' => $billing->id,
                        'client_id' => $client->id,
                        'amount' => $billing->total_amount,
                    ]
                );

                if ($client->email) {
                    try {
                        Mail::to(trim((string) $client->email))->send(new PaymentApprovedMail($payment));
                    } catch (\Throwable $e) {
                        \Log::error('Failed to send online GCash confirmation email: ' . $e->getMessage());
                    }
                }
            }

            session()->forget('paymongo_checkout_' . $billing->id);

            return redirect()->route('portal.payments')->with('success', "GCash payment for invoice {$billing->invoice_number} confirmed! Official receipt issued.");
        } catch (\Throwable $e) {
            \Log::error('PayMongo GCash verification error: ' . $e->getMessage());

            return redirect()->route('portal.billing')->with('error', 'Error verifying GCash payment. Please contact Admin.');
        }
    }

    public function tickets()
    {
        $client  = $this->client();
        $tickets = $client->tickets()->latest()->paginate(10);
        return view('client.tickets', compact('client', 'tickets'));
    }

    public function ticketEmailLogin(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        if ($user && $user->role === 'client' && $user->clientProfile?->id === $ticket->client_id) {
            return redirect()->route('portal.tickets.show', $ticket);
        }

        if ($user) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        redirect()->setIntendedUrl(route('portal.tickets.show', $ticket));

        return redirect('/?login=1')->with('status', "Please sign in with your client account to view Ticket #{$ticket->id} and confirm resolution.");
    }

    public function ticketShow(SupportTicket $ticket)
    {
        $client = $this->client();

        if ($ticket->client_id !== $client->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $ticket->load('technician');

        return view('client.tickets.show', compact('ticket', 'client'));
    }

    public function confirmResolution(SupportTicket $ticket)
    {
        $client = $this->client();

        if ($ticket->client_id !== $client->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        if ($ticket->status !== 'resolved') {
            return redirect()->back()->with('error', 'Resolution cannot be confirmed for this ticket status.');
        }

        if (!$ticket->client_confirmed_at) {
            $ticket->update([
                'client_confirmed_at' => now(),
                'status' => 'closed',
                'closed_at' => now(),
            ]);
        }

        return redirect()->route('portal.tickets.show', $ticket)->with('success', 'Resolution confirmed. Ticket closed.');
    }

    public function storeTicket(Request $request)
    {
        $request->validate([
            'subject'  => ['required', 'string', 'max:255'],
            'message'  => ['required', 'string'],
            'priority' => ['required', 'in:low,medium,high'],
        ]);

        $client = Auth::user()->clientProfile;
        SupportTicket::create([
            'client_id' => $client->id,
            'subject'   => $request->subject,
            'message'   => $request->message,
            'priority'  => $request->priority,
        ]);

        return back()->with('success', 'Support ticket submitted successfully!');
    }

    public function profile()
    {
        $client = $this->client();
        return view('client.profile', compact('client'));
    }

    public function updateProfile(Request $request)
    {
        $user   = Auth::user();
        $client = $user->clientProfile;

        $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'phone'  => ['nullable', 'string', 'max:20'],
            'photo'  => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            if ($user->photo) Storage::disk('public')->delete($user->photo);
            $user->photo = $request->file('photo')->store('avatars', 'public');
        }
        $user->name = $request->name;
        $user->save();

        if ($request->filled('phone')) {
            $client->update(['phone_number' => $request->phone]);
        }

        return back()->with('success', 'Profile updated successfully.');
    }

    public function saveLocation(Request $request)
    {
        $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $client = Auth::user()->clientProfile;
        $client->update([
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return response()->json(['success' => true, 'message' => 'Location pinned successfully!']);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'min:8', 'confirmed'],
        ]);

        Auth::user()->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password changed successfully.');
    }
}
