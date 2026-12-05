<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\SubscriptionRate;
use App\Models\Technician;
use App\Models\InstallationJob;
use App\Models\Billing;
use App\Models\AdminNotification;
use App\Mail\ClientApprovedMail;
use App\Mail\ClientPlanApprovedMail;
use App\Mail\ClientVerifyEmailMail;
use App\Mail\TechnicianJobAssignedMail;
use App\Models\TechnicianNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    /**
     * Resolve or create the client portal User record and set its new password cleanly.
     */
    private function setClientPortalPassword(Client $client, string $plainPassword): ?User
    {
        $user = $client->client_user_id ? User::find($client->client_user_id) : null;

        if (!$user && $client->email) {
            $existing = User::where('email', $client->email)->first();
            if ($existing) {
                if ($existing->role !== 'client') {
                    return null;
                }
                $user = $existing;
            }
        }

        if (!$user) {
            $user = User::create([
                'name'              => $client->name,
                'email'             => $client->email,
                'role'              => 'client',
                'password'          => \Illuminate\Support\Facades\Hash::make($plainPassword),
                'email_verified_at' => now(),
            ]);
        } else {
            $user->password = \Illuminate\Support\Facades\Hash::make($plainPassword);
            if (!$user->email_verified_at) {
                $user->email_verified_at = now();
            }
            $user->save();
        }

        $clientUpdates = [];
        if ($client->client_user_id !== $user->id) {
            $clientUpdates['client_user_id'] = $user->id;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'portal_temp_password')) {
            $clientUpdates['portal_temp_password'] = $plainPassword;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'password_set_at') && !$client->password_set_at) {
            $clientUpdates['password_set_at'] = now();
        }
        if (!empty($clientUpdates)) {
            $client->update($clientUpdates);
        }

        return $user;
    }

    /**
     * Admin: update client portal password.
     * - updates users.password (hashed)
     * - updates clients.portal_temp_password (plain for admin display only)
     */
    public function updatePortalPassword(Request $request, Client $client): RedirectResponse
    {
        $rules = [
            'portal_password' => ['required', 'string', 'min:8', 'max:255'],
        ];
        if ($request->has('portal_password_confirmation')) {
            $rules['portal_password'][] = 'confirmed';
        }
        $validated = $request->validate($rules);

        $user = $this->setClientPortalPassword($client, $validated['portal_password']);
        if (!$user) {
            return redirect()->back()->with('error', "Email {$client->email} belongs to a non-client account. Please use a separate client email.");
        }

        return redirect()->back()->with('success', "Portal password updated successfully for {$client->name}.");
    }

    /**
     * Admin: update client PPPoE password.
     */
    public function updatePppoePassword(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'pppoe_password' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        $client->update(['pppoe_password' => $validated['pppoe_password']]);

        return redirect()->back()->with('success', 'PPPoE password updated successfully.');
    }

    /**
     * Display a listing of the clients.
     */
    public function index(Request $request): View
    {
        $search = $request->get('search', '');
        $status = $request->get('status', '');

        $clients = Client::with(['subscriptionRate', 'user'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('pppoe_name', 'like', "%{$search}%")
                        ->orWhere('barangay', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10);

// Get available technicians for the approve & assign modal
        $technicians = Technician::whereIn('status', ['available', 'busy'])
            ->orderBy('name')
            ->get();

        $pendingActionCount = Client::whereIn('status', ['pending_approval', 'pending_verification'])->count();

        return view('clients.index', compact('clients', 'search', 'status', 'technicians', 'pendingActionCount'));
    }

    /**
     * Show the form for creating a new client.
     */
    public function create(): View
    {
        $subscriptionRates = SubscriptionRate::where('is_active', true)->orderBy('monthly_fee', 'asc')->get();
        $technicians = Technician::whereIn('status', ['available', 'busy'])->orderBy('name')->get();
        return view('clients.create', compact('subscriptionRates', 'technicians'));
    }

/**
     * Store a newly created client from public/guest registration.
     * Called from welcome page "Apply" button.
     * No authentication required - creates pending client for admin approval.
     * 
     * User only fills BASIC info - admin fills the rest when approving.
     */
    public function storeGuest(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:clients,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'barangay'     => ['required', 'string', 'max:255'],
            'plan_selected'=> ['required', 'string', 'max:255'],
            'notes'        => ['nullable', 'string'],
            'photo'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'latitude'     => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'    => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validated['pppoe_name']     = $this->generatePppoeUsername($validated['name']);
        // pppoe_password column may not exist yet in some environments.
        // Migration file exists defensively, but we guard the insert payload.
        if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'pppoe_password')) {
            $validated['pppoe_password']  = Str::random(10);
        }

        $validated['nap_box']         = 'TBD';
        $validated['start_date']      = now()->addDays(7);
        $validated['due_date_time']   = now()->addDays(7)->setTime(12, 0);
        $validated['plan_description']= $validated['plan_selected'];
        $validated['status']          = 'pending_approval';
        $validated['user_id']         = null;
        // Keep verification fields for record/history, but newly created clients
        // should be considered verified so approval is not blocked by email verification.
        $validated['email_verification_token'] = null;
        $validated['email_verified_at']        = now();

        $planBaseName = trim(explode(' - ', $validated['plan_selected'])[0] ?? '');
        if ($planBaseName !== '') {
            $matchedRate = SubscriptionRate::where('plan_name', $planBaseName)->first();
            if ($matchedRate) {
                $validated['subscription_rate_id'] = $matchedRate->id;
            }
        }




        // Prevent DB insert failures if the live schema does not allow NULLs
        // (or if columns are stricter than the migrations).
        if (!isset($validated['latitude']) || $validated['latitude'] === null || $validated['latitude'] === '') {
            unset($validated['latitude']);
        }
        if (!isset($validated['longitude']) || $validated['longitude'] === null || $validated['longitude'] === '') {
            unset($validated['longitude']);
        }

        unset($validated['plan_selected']);


        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('clients', 'public');
        }

        try {
            $client = Client::create($validated);
        } catch (\Throwable $e) {
            \Log::error('Guest client insert failed: ' . $e->getMessage(), [
                'exception' => $e,
                'payload'   => $validated,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Database insert failed: ' . $e->getMessage(),
            ], 422);
        }

        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_CLIENT_APPLIED,
            'New Client Application',
            "{$client->name} applied for {$client->plan_description}. Waiting for your plan approval.",
            ['client_id' => $client->id]
        );





        return response()->json([
            'success'   => true,
            'message'   => 'Application submitted successfully! Your application is pending admin approval. You will be notified once reviewed.',
            'client_id' => $client->id,
        ]);
    }

    /**
     * Store a newly created client in storage.
     * New clients are set to pending_approval by default.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:clients,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'barangay' => ['required', 'string', 'max:255'],
            'nap_box' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'plan_description' => ['required', 'string', 'max:255'],
            'due_date_time' => ['required', 'date'],
            'subscription_rate_id' => ['nullable', 'exists:subscription_rates,id'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
            'job_type' => ['nullable', 'in:new_installation,repair,reconnection,upgrade,transfer'],
            'scheduled_date' => ['nullable', 'date'],
            'job_notes' => ['nullable', 'string'],
        ]);

        $validated['user_id'] = auth()->id();
        $validated['status'] = 'pending_approval';
        $validated['pppoe_name'] = $this->generatePppoeUsername($validated['name']);

        // pppoe_password column may not exist yet in some environments.
        if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'pppoe_password')) {
            $validated['pppoe_password'] = Str::random(10);
        }


        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('clients', 'public');
        }

        $client = Client::create(array_diff_key($validated, array_flip(['technician_id', 'job_type', 'scheduled_date', 'job_notes'])));

        if ($request->filled('technician_id') && $request->filled('scheduled_date')) {
            $job = InstallationJob::create([
                'client_id' => $client->id,
                'technician_id' => $validated['technician_id'],
                'assigned_by' => auth()->id(),
                'job_type' => $validated['job_type'] ?? 'new_installation',
                'status' => 'assigned',
                'scheduled_date' => $validated['scheduled_date'],
                'notes' => $validated['job_notes'] ?? null,
            ]);

            if ($assignedTech = Technician::find($validated['technician_id'])) {
                TechnicianNotification::notifyJobAssigned($assignedTech, $job);
            }
        }

        return redirect()->route('clients.index')->with('success', 'Client registered successfully. Pending admin approval.');
    }

    public function mapData(): \Illuminate\Http\JsonResponse
    {
        $clients = Client::whereNotNull('latitude')->whereNotNull('longitude')
            ->get(['id', 'name', 'barangay', 'nap_box', 'phone_number', 'status', 'latitude', 'longitude', 'plan_description']);
        return response()->json($clients);
    }

    public function emailPreview(Client $client)
    {
        $mailable = new ClientApprovedMail($client);
        return response($mailable->render());
    }

    /**
     * Verify client email via token link.
     */
    public function verifyEmail(string $token)
    {
        $client = Client::where('email_verification_token', $token)->first();

        if (!$client) {
            return view('clients.verify-email-result', ['success' => false, 'message' => 'Invalid or expired verification link.']);
        }

        if ($client->email_verified_at) {
            return view('clients.verify-email-result', ['success' => true, 'message' => 'Your email is already verified. Please wait for admin approval.']);
        }

        $client->update([
            'email_verified_at'        => now(),
            'email_verification_token' => null,
        ]);

        return view('clients.verify-email-result', ['success' => true, 'message' => 'Your email has been verified! Your application is now pending admin review. We will notify you once approved.']);
    }

    /**
     * Stage 1: Approve a pending client's plan application.
     * Creates portal user if needed, generates setup link, and sends Gmail
     * so client can log in, upload Valid ID, and create their password.
     */
    public function approve(Client $client): RedirectResponse
    {
        if (!in_array($client->status, ['pending_approval', 'pending_setup'], true)) {
            return redirect()->back()->with('error', "Client '{$client->name}' is not pending initial plan approval.");
        }

        $this->ensurePortalUserForSetup($client);

        $token = Str::random(64);
        $client->update([
            'status'                 => 'pending_setup',
            'magic_login_token'      => $token,
            'magic_token_expires_at' => now()->addDays(7),
            'password_set_at'        => null,
            'id_verified_at'         => null,
        ]);

        $setupUrl = route('portal.magicLogin', $token);
        $loginUrl = route('portal.websiteLogin');

        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_CLIENT_PLAN_APPROVED,
            'Client Plan Approved',
            "Plan approved for '{$client->name}'. Setup email sent to {$client->email} for Valid ID upload and password setup.",
            ['client_id' => $client->id]
        );

        $recipient = trim((string) $client->email);

        try {
            $sent = Mail::to($recipient)->send(new ClientPlanApprovedMail($client, $setupUrl, $loginUrl));
            \Log::info('Plan approval & setup email sent to ' . $recipient, [
                'client_id'  => $client->id,
                'mailer'     => config('mail.default'),
                'message_id' => ($sent && method_exists($sent, 'getMessageId')) ? $sent->getMessageId() : null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Failed to send plan approval email to ' . $recipient . ': ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            return redirect()->back()->with('error', "Plan approved, but failed to send Gmail to {$recipient}: " . $e->getMessage());
        }

        return redirect()->back()->with('success', "Plan approved for '{$client->name}'! Setup email sent via Gmail to {$recipient} (check Inbox or Spam if testing with a localhost link).");
    }

    /**
     * Resend the Valid ID & password setup email to a client in pending_setup.
     */
    public function resendSetup(Request $request, Client $client): RedirectResponse
    {
        if ($client->status !== 'pending_setup') {
            return redirect()->back()->with('error', "Client '{$client->name}' is not awaiting ID & password setup.");
        }

        $validated = $request->validate([
            'override_email' => ['nullable', 'email'],
        ]);

        $this->ensurePortalUserForSetup($client);

        $token = Str::random(64);
        $client->update([
            'magic_login_token'      => $token,
            'magic_token_expires_at' => now()->addDays(7),
        ]);

        $setupUrl = route('portal.magicLogin', $token);
        $loginUrl = route('portal.websiteLogin');
        $recipient = trim((string) ($validated['override_email'] ?? $client->email));

        try {
            $sent = Mail::to($recipient)->send(new ClientPlanApprovedMail($client, $setupUrl, $loginUrl));
            \Log::info('Resent setup email to ' . $recipient, [
                'client_id'  => $client->id,
                'mailer'     => config('mail.default'),
                'message_id' => ($sent && method_exists($sent, 'getMessageId')) ? $sent->getMessageId() : null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Failed to resend setup email to ' . $recipient . ': ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            return redirect()->back()->with('error', "Failed to resend setup email to {$recipient}: " . $e->getMessage());
        }

        return redirect()->back()->with('success', "Setup email resent via Gmail to {$recipient} (check Inbox or Spam if testing with a localhost link).");
    }

    /**
     * Reject a pending client registration.
     */
    public function reject(Client $client): RedirectResponse
    {
        $client->reject();
        
        return redirect()->back()->with('success', "Client '{$client->name}' has been rejected.");
    }

    /**
     * Stage 2: Verify client's Valid ID, approve again, and assign technician.
     * Sends Gmail to client and notifies technician (email + in-app).
     */
    public function approveAndAssign(Request $request, Client $client): RedirectResponse
    {
        if ($client->status !== 'pending_verification' || !$client->id_photo) {
            return redirect()->back()->with('error', "Client '{$client->name}' must complete Valid ID upload and password setup before technician assignment.");
        }

        $validated = $request->validate([
            'technician_id'  => ['required', 'exists:technicians,id'],
            'scheduled_date' => ['required', 'date'],
            'job_type'       => ['required', 'in:new_installation,repair,reconnection,upgrade,transfer'],
            'notes'          => ['nullable', 'string'],
            'override_email' => ['nullable', 'email'],
            'custom_message' => ['nullable', 'string'],
        ]);

        $client->update([
            'status'         => 'pending_installation',
            'id_verified_at' => now(),
        ]);
        $this->ensurePortalUserForSetup($client);

        $job = InstallationJob::create([
            'client_id'      => $client->id,
            'technician_id'  => $validated['technician_id'],
            'assigned_by'    => auth()->id(),
            'job_type'       => $validated['job_type'],
            'status'         => 'assigned',
            'scheduled_date' => $validated['scheduled_date'],
            'notes'          => $validated['notes'] ?? null,
        ]);
        $job->load('client');

        $technician = Technician::findOrFail($validated['technician_id']);

        // Billing is NOT created here — it will be created when the technician completes the job

        // Notify admins
        AdminNotification::notifyAdmins(
            AdminNotification::TYPE_CLIENT_APPROVED,
            'Client Verified & Assigned',
            "Client '{$client->name}' Valid ID verified and assigned to {$technician->name}.",
            ['client_id' => $client->id, 'technician_id' => $technician->id, 'job_id' => $job->id]
        );

        $sendTo = trim((string) (!empty($validated['override_email']) ? $validated['override_email'] : $client->email));

        try {
            $sent = Mail::to($sendTo)->send(new ClientApprovedMail($client, $technician, $job, $validated['custom_message'] ?? null));
            \Log::info('Approval+assign email sent to ' . $sendTo . ' | Technician: ' . $technician->name, [
                'message_id' => ($sent && method_exists($sent, 'getMessageId')) ? $sent->getMessageId() : null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Failed to send approval+assign email to ' . $sendTo . ': ' . $e->getMessage());
        }

        // Notify technician in-app + via email
        TechnicianNotification::notifyJobAssigned($technician, $job);

        if ($technician->isEmailVerified()) {
            try {
                Mail::to(trim((string) $technician->email))->send(new TechnicianJobAssignedMail($technician, $job));
                \Log::info('Job assignment notification sent to technician: ' . $technician->email);
            } catch (\Throwable $e) {
                \Log::error('Failed to send job notification to technician: ' . $e->getMessage());
            }
        }

        return redirect()->route('clients.index')->with('success', "Client '{$client->name}' verified & approved, assigned to {$technician->name}. Client Gmail & technician notification sent!");
    }

    /**
     * Ensure a portal User account exists for the client during Stage 1 setup.
     * Does NOT send temp-password credentials email because the client creates their own password.
     */
    private function ensurePortalUserForSetup(Client $client): void
    {
        if ($client->client_user_id) {
            return;
        }

        $existingUser = User::where('email', $client->email)->first();

        if ($existingUser) {
            if ($existingUser->role === 'client') {
                $client->update(['client_user_id' => $existingUser->id]);
            }
            return;
        }

        $user = User::create([
            'name'              => $client->name,
            'email'             => $client->email,
            'password'          => \Illuminate\Support\Facades\Hash::make(Str::random(32)),
            'role'              => 'client',
            'email_verified_at' => now(),
        ]);

        $client->update(['client_user_id' => $user->id]);
    }

    /**
     * Create a portal User account for the client if one doesn't exist.
     */
    private function createClientPortalUser(Client $client): void
    {
        if ($client->client_user_id) return;

        // Check if a user with this email already exists
        $existingUser = User::where('email', $client->email)->first();

        if ($existingUser) {
            // Just link the existing user to this client
            $client->update(['client_user_id' => $existingUser->id]);
            return;
        }

        $tempPassword = Str::random(10);

        $user = User::create([
            'name'     => $client->name,
            'email'    => $client->email,
            'password' => bcrypt($tempPassword),
            'role'     => 'client',
        ]);

        $payload = [
            'client_user_id' => $user->id,
        ];

        // Some environments may not have this column yet.
        if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'portal_temp_password')) {
            $payload['portal_temp_password'] = $tempPassword;
        }

        $client->update($payload);


        try {
            \Mail::to($client->email)->send(new \App\Mail\ClientPortalCredentialsMail($client, $tempPassword));
        } catch (\Exception $e) {
            \Log::error('Failed to send portal credentials to ' . $client->email . ': ' . $e->getMessage());
        }
    }

    public function credentialsPreview(Client $client)
    {
        $password = $client->portal_temp_password ?? '••••••••••';
        $mailable = new \App\Mail\ClientPortalCredentialsMail($client, $password);
        return response($mailable->render());
    }

    /**
     * Auto-create initial billing when a client is approved.
     * Called publicly by technician controllers on job completion.
     */
    public function createBillingForClient(Client $client): void
    {
        $this->createInitialBilling($client);
    }

    /**
     * Auto-create initial billing when a client is approved.
     */
    private function createInitialBilling(Client $client): void
    {
        // Skip if billing already exists
        if ($client->billings()->exists()) {
            return;
        }

        $amount = 0;
        if ($client->subscriptionRate) {
            $amount = $client->subscriptionRate->monthly_fee;
        }

        $tax      = 0;
        $discount = 0;
        $total    = $amount;

        Billing::create([
            'client_id'           => $client->id,
            'subscription_rate_id'=> $client->subscription_rate_id,
            'invoice_number'      => Billing::generateInvoiceNumber(),
            'amount'              => $amount,
            'tax_amount'          => $tax,
            'discount_amount'     => $discount,
            'total_amount'        => $total,
            'billing_type'        => 'monthly',
            'status'              => 'pending',
            'billing_date'        => now()->toDateString(),
            'due_date'            => $client->due_date_time
                                        ? $client->due_date_time->toDateString()
                                        : now()->addMonth()->toDateString(),
            'notes'               => 'Initial billing — auto-generated on client approval.',
            'created_by'          => auth()->id(),
        ]);
    }

    /**
     * Generate a unique PPPoE username from the client's name.
     */
    private function generatePppoeUsername(string $name): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', str_replace(' ', '', $name)));
        $base = substr($base, 0, 12);
        do {
            $username = $base . rand(100, 999);
        } while (\App\Models\Client::where('pppoe_name', $username)->exists());
        return $username;
    }

    /**
     * Get list of available technicians (AJAX).
     */
    public function getTechnicians(): \Illuminate\Http\JsonResponse
    {
        $technicians = Technician::where('status', 'available')
            ->orWhere('status', 'busy')
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'specialization']);

        return response()->json($technicians);
    }

/**
     * Display a listing of clients pending approval.
     */
    public function pending(Request $request): View
    {
        $search = $request->get('search', '');
        $stage = $request->get('stage', '');
        $pendingStatuses = ['pending_approval', 'pending_setup', 'pending_verification'];

        $pendingClients = Client::with(['subscriptionRate', 'user'])
            ->when($stage && in_array($stage, $pendingStatuses, true), function ($query) use ($stage) {
                $query->where('status', $stage);
            }, function ($query) use ($pendingStatuses) {
                $query->whereIn('status', $pendingStatuses);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        $counts = [
            'all'                  => Client::whereIn('status', $pendingStatuses)->count(),
            'pending_approval'     => Client::where('status', 'pending_approval')->count(),
            'pending_setup'        => Client::where('status', 'pending_setup')->count(),
            'pending_verification' => Client::where('status', 'pending_verification')->count(),
        ];
        $pendingCount = $counts['all'];
        
        // Get available technicians for the approve & assign modal
        $technicians = Technician::whereIn('status', ['available', 'busy'])
            ->orderBy('name')
            ->get();

        return view('clients.pending', compact('pendingClients', 'search', 'stage', 'pendingCount', 'counts', 'technicians'));
    }

    /**
     * Display the specified client.
     */
    public function show(Client $client): View
    {
        $client->load(['subscriptionRate', 'user']);
        return view('clients.show', compact('client'));
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit(Client $client): View
    {
        $subscriptionRates = SubscriptionRate::where('is_active', true)->orderBy('monthly_fee', 'asc')->get();
        return view('clients.edit', compact('client', 'subscriptionRates'));
    }

    /**
     * Update the specified client in storage.
     */
    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:clients,email,' . $client->id],
            'phone_number' => ['required', 'string', 'max:20'],
            'barangay' => ['required', 'string', 'max:255'],
            'nap_box' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'plan_description' => ['required', 'string', 'max:255'],
            'due_date_time' => ['required', 'date'],
            'subscription_rate_id' => ['nullable', 'exists:subscription_rates,id'],
            'status' => ['required', 'in:active,inactive,suspended,cancelled,pending_approval,pending_setup,pending_verification,pending_installation'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'portal_password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        if ($request->hasFile('photo')) {
            if ($client->photo) {
                Storage::disk('public')->delete($client->photo);
            }
            $validated['photo'] = $request->file('photo')->store('clients', 'public');
        } elseif ($request->input('remove_photo') == '1') {
            if ($client->photo) {
                Storage::disk('public')->delete($client->photo);
            }
            $validated['photo'] = null;
        } else {
            unset($validated['photo']);
        }

        $portalPassword = $validated['portal_password'] ?? null;
        unset($validated['portal_password']);

        $client->update($validated);

        if ($client->client_user_id) {
            $linkedUser = User::find($client->client_user_id);
            if ($linkedUser && $linkedUser->role === 'client') {
                $userUpdates = ['name' => $client->name];
                if ($linkedUser->email !== $client->email && !User::where('email', $client->email)->where('id', '!=', $linkedUser->id)->exists()) {
                    $userUpdates['email'] = $client->email;
                }
                $linkedUser->update($userUpdates);
            }
        }

        if (!empty($portalPassword)) {
            $this->setClientPortalPassword($client, $portalPassword);
        }

        return redirect()->route('clients.index')->with('success', 'Client updated successfully.');
    }

    /**
     * Remove the specified client from storage.
     */
    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();
        return redirect()->route('clients.index')->with('success', 'Client deleted successfully.');
    }
}

