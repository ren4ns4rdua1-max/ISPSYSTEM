<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Ticket #{{ $ticket->id }} — ISP Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.sidebar-styles')

    <style>
        .section-card {
            background: white;
            border-radius: 18px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .badge-open { background: #fef3c7; color: #92400e; }
        .badge-in_progress { background: #eff6ff; color: #1e3a8a; }
        .badge-resolved { background: #ecfdf7; color: #065f46; }
        .badge-closed { background: #f3f4f6; color: #4b5563; }

        .priority-low { background: #d1fae5; color: #065f46; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-high { background: #fee2e2; color: #991b1b; }

        .form-section {
            background: white;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            padding: 24px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="bg-slate-100">

<!-- Mobile Menu Button -->
<div class="mobile-menu-btn">
    <button onclick="toggleMobileSidebar()"
            class="p-2.5 rounded-xl bg-white shadow-lg text-gray-600 hover:bg-gray-50 transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>
</div>

<!-- Mobile Overlay -->
<div id="mobile-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden" onclick="closeMobileSidebar()"></div>

@include('partials.sidebar')

<div id="main-content" class="flex flex-col flex-1 min-h-screen">

    <!-- TOP BAR -->
    <header class="topbar sticky top-0 z-40 flex items-center justify-between px-7 py-3.5 flex-wrap gap-3">
        <div>
            <h1 class="font-display font-bold text-gray-900 text-[20px] leading-tight">Support Ticket #{{ $ticket->id }} Details</h1>
            <p class="text-gray-400 text-[12px] flex items-center gap-1.5 mt-0.5">
                <svg class="w-3.5 h-3.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Review ticket info, client details, assign a technician, and view completion proof
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.support-tickets.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Tickets
            </a>
            <a href="{{ route('profile.edit') }}" class="w-9 h-9 rounded-xl avatar-grad flex items-center justify-center text-white font-bold text-sm shadow-md transition-all hover:scale-105">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </a>
        </div>
    </header>

    <!-- SCROLLABLE BODY -->
    <main class="flex-1 main-scroll p-6">
        <div class="max-w-6xl mx-auto space-y-6">

            @if(session('success'))
                <div class="px-5 py-4 rounded-xl border bg-emerald-50 border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="px-5 py-4 rounded-xl border bg-red-50 border-red-200 text-red-800 text-sm font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Ticket Header Card -->
            <div class="section-card p-6">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Ticket #{{ $ticket->id }}</p>
                        <h2 class="font-display font-black text-2xl sm:text-3xl text-gray-900 mb-2">{{ $ticket->subject }}</h2>
                        <p class="text-gray-600 text-sm">
                            <span class="font-bold text-gray-800">Client:</span> {{ $ticket->client?->name ?? 'Deleted Client' }}
                            &middot; <span class="text-gray-500">Created {{ $ticket->created_at->format('M d, Y h:i A') }}</span>
                        </p>
                    </div>
                    <div class="flex gap-2.5 flex-wrap items-center">
                        <span class="px-4 py-1.5 rounded-full text-xs font-bold priority-{{ $ticket->priority }}">
                            {{ ucfirst($ticket->priority) }} Priority
                        </span>
                        <span class="px-4 py-1.5 rounded-full text-xs font-bold badge-{{ $ticket->status }}">
                            {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column (2 cols) -->
                <div class="lg:col-span-2">
                    <!-- Client Message -->
                    <div class="form-section">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">📝 Client Concern / Message</p>
                        <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl">
                            <p class="text-gray-900 whitespace-pre-wrap leading-relaxed text-sm">{{ $ticket->message }}</p>
                        </div>
                    </div>

                    @if($ticket->troubleshooting_notes)
                        <div class="form-section">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">🔧 Troubleshooting Notes</p>
                            <div class="p-4 bg-blue-50 border-l-4 border-blue-500 rounded-xl">
                                <p class="text-blue-900 whitespace-pre-wrap leading-relaxed text-sm">{{ $ticket->troubleshooting_notes }}</p>
                            </div>
                        </div>
                    @endif

                    @if($ticket->solution)
                        <div class="form-section">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">✅ Solution / Resolution</p>
                            <div class="p-4 bg-green-50 border-l-4 border-green-500 rounded-xl">
                                <p class="text-green-900 whitespace-pre-wrap leading-relaxed text-sm">{{ $ticket->solution }}</p>
                            </div>
                        </div>
                    @endif

                    @if($ticket->proof_photo)
                        <div class="form-section">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">📷 Proof of Completion Photo</p>
                            <a href="{{ asset('storage/' . $ticket->proof_photo) }}" target="_blank" class="inline-block">
                                <img src="{{ asset('storage/' . $ticket->proof_photo) }}" alt="Ticket completion proof photo" class="max-h-96 rounded-xl border border-gray-200 shadow-sm hover:opacity-95 transition">
                            </a>
                            <p class="text-xs text-gray-500 mt-2">Click the image to open full resolution.</p>
                        </div>
                    @endif

                    @if($ticket->admin_reply)
                        <div class="form-section">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">💬 Technician Reply to Client</p>
                            <div class="p-4 bg-green-50 border-l-4 border-green-500 rounded-xl">
                                <p class="text-xs font-bold text-green-600 mb-2">Sent: {{ $ticket->replied_at?->format('M d, Y h:i A') ?? '-' }}</p>
                                <p class="text-green-900 whitespace-pre-wrap leading-relaxed text-sm">{{ $ticket->admin_reply }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- Update Status Form -->
                    <div class="form-section">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-4">📊 Update Ticket Status</p>
                        <form method="POST" action="{{ route('admin.support-tickets.updateStatus', $ticket) }}">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Status</label>
                                <select name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition text-sm">
                                    <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Open</option>
                                    <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                    <option value="resolved" {{ $ticket->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                    <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full px-4 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-bold rounded-xl hover:shadow-lg transition-all text-sm">
                                💾 Save Status
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Column (1 col) -->
                <div class="lg:col-span-1">
                    <!-- Assign Technician Card -->
                    <div class="form-section bg-orange-50 border-orange-200">
                        <p class="text-xs font-bold text-gray-700 uppercase tracking-wide mb-2">👤 Assign Technician to Check / Work</p>
                        <p class="text-xs text-gray-600 mb-4">Assigning a technician sends them a Gmail notification and adds this ticket to their work queue.</p>
                        <form method="POST" action="{{ route('admin.support-tickets.assignTechnician', $ticket) }}">
                            @csrf
                            <select name="technician_id" class="w-full px-4 py-2.5 bg-white border border-orange-200 rounded-xl text-sm focus:ring-2 focus:ring-orange-500 focus:border-transparent outline-none transition mb-3" required>
                                <option value="">-- Select Technician --</option>
                                @foreach($technicians as $tech)
                                    <option value="{{ $tech->id }}" {{ $ticket->technician_id === $tech->id ? 'selected' : '' }}>
                                        {{ $tech->name }} ({{ ucfirst($tech->status) }}) — {{ $tech->email }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="w-full px-4 py-3 bg-gradient-to-r from-orange-600 to-red-600 text-white font-bold rounded-xl hover:shadow-lg transition-all text-sm">
                                Assign &amp; Notify Technician Gmail
                            </button>
                        </form>

                        @if($ticket->technician)
                            <div class="mt-4 pt-4 border-t border-orange-200">
                                <p class="text-xs text-orange-700 font-bold mb-1">Currently Assigned Technician</p>
                                <p class="text-sm font-bold text-gray-900">{{ $ticket->technician->name }}</p>
                                @if($ticket->technician->email)
                                    <p class="text-xs text-gray-600">{{ $ticket->technician->email }}</p>
                                @endif
                                @if($ticket->technician->phone_number)
                                    <p class="text-xs text-gray-600">{{ $ticket->technician->phone_number }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Ticket & Client Info Card -->
                    <div class="form-section">
                        <div class="flex items-center justify-between mb-4">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">📋 Ticket &amp; Client Info</p>
                            @if($ticket->client)
                                <a href="{{ route('clients.show', $ticket->client->id) }}" class="text-xs font-bold text-blue-600 hover:underline">
                                    View Client →
                                </a>
                            @endif
                        </div>
                        <div class="space-y-3 text-sm">
                            <div class="pb-2 border-b border-gray-100">
                                <p class="text-xs text-gray-500 font-semibold">Ticket ID</p>
                                <p class="font-bold text-gray-900">#{{ $ticket->id }}</p>
                            </div>
                            <div class="pb-2 border-b border-gray-100">
                                <p class="text-xs text-gray-500 font-semibold">Client Name</p>
                                <p class="font-bold text-gray-900">{{ $ticket->client?->name ?? 'Deleted Client' }}</p>
                                @if($ticket->client)
                                    <p class="text-xs text-gray-500">Account #{{ str_pad($ticket->client->id, 6, '0', STR_PAD_LEFT) }}</p>
                                @endif
                            </div>
                            @if($ticket->client?->email)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Email</p>
                                    <p class="text-gray-900 break-all">{{ $ticket->client->email }}</p>
                                </div>
                            @endif
                            @if($ticket->client?->phone_number)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Phone</p>
                                    <p class="text-gray-900">{{ $ticket->client->phone_number }}</p>
                                </div>
                            @endif
                            @if($ticket->client?->barangay || $ticket->client?->address || $ticket->client?->nap_box)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Service Location</p>
                                    <p class="text-gray-900">{{ collect([$ticket->client?->barangay, $ticket->client?->address])->filter()->implode(' — ') }}</p>
                                    @if($ticket->client?->nap_box)
                                        <p class="text-xs text-gray-500 mt-0.5">NAP Box: {{ $ticket->client->nap_box }}</p>
                                    @endif
                                </div>
                            @endif
                            @if($ticket->client?->pppoe_name)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">PPPoE Username</p>
                                    <p class="font-mono text-gray-900 text-xs">{{ $ticket->client->pppoe_name }}</p>
                                </div>
                            @endif
                            @if($ticket->client?->subscriptionRate || $ticket->client?->plan_description)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Subscription Plan</p>
                                    <p class="text-gray-900 font-semibold">{{ $ticket->client?->subscriptionRate?->plan_name ?? $ticket->client?->plan_description }}</p>
                                    @if($ticket->client?->subscriptionRate?->speed)
                                        <p class="text-xs text-gray-500">{{ $ticket->client->subscriptionRate->speed }}</p>
                                    @endif
                                </div>
                            @endif
                            <div class="pb-2 border-b border-gray-100">
                                <p class="text-xs text-gray-500 font-semibold">Created</p>
                                <p class="text-gray-900">{{ $ticket->created_at->format('M d, Y h:i A') }}</p>
                            </div>
                            @if($ticket->assigned_at)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Assigned At</p>
                                    <p class="text-gray-900">{{ $ticket->assigned_at->format('M d, Y h:i A') }}</p>
                                </div>
                            @endif
                            @if($ticket->resolved_at)
                                <div class="pb-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-500 font-semibold">Resolved At</p>
                                    <p class="text-emerald-700 font-semibold">{{ $ticket->resolved_at->format('M d, Y h:i A') }}</p>
                                </div>
                            @endif
                            @if($ticket->client_confirmed_at)
                                <div>
                                    <p class="text-xs text-gray-500 font-semibold">Client Confirmed At</p>
                                    <p class="text-emerald-700 font-semibold">{{ $ticket->client_confirmed_at->format('M d, Y h:i A') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

@include('partials.sidebar-js')
</body>
</html>
