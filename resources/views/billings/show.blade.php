<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Details — NetManager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        *, body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Syne', sans-serif; }

        /* Fix for body scrolling */
        body {
            overflow: hidden;
            height: 100vh;
        }

        /* Enhanced Sidebar Styling */
        #sidebar { 
            transition: width 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1); 
            background: linear-gradient(180deg, #0a0c18 0%, #0f111e 100%);
            backdrop-filter: blur(2px);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 50;
        }
        #main-content { 
            transition: margin-left 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            margin-left: 260px;
            width: calc(100% - 260px);
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* Mobile sidebar */
        @media (max-width: 1023px) {
            #sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            #sidebar.mobile-open {
                transform: translateX(0);
            }
            #main-content {
                margin-left: 0;
                width: 100%;
            }
            .mobile-menu-btn {
                display: block !important;
            }
        }

        .collapsible { 
            transition: opacity 0.25s ease, max-width 0.3s ease; 
            overflow: hidden; 
            white-space: nowrap; 
        }
        .sidebar-collapsed .collapsible { opacity: 0; max-width: 0 !important; pointer-events: none; }
        .sidebar-collapsed .nav-item-inner { justify-content: center; padding-left: 0.75rem; padding-right: 0.75rem; }
        .sidebar-collapsed .sec-lbl { opacity: 0; height: 0; margin: 0; padding: 0; overflow: hidden; }

        /* Active Navigation Bar */
        .nav-active-bar {
            position: absolute; left: 0; top: 50%; transform: translateY(-50%);
            width: 3px; height: 60%; border-radius: 0 6px 6px 0;
            background: linear-gradient(180deg, #ef4444, #f97316);
            box-shadow: 0 0 6px rgba(239,68,68,0.6);
        }

        /* Navigation item hover effect */
        .nav-item-inner {
            transition: all 0.2s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            position: relative;
        }
        .nav-item-inner:hover {
            background: rgba(255,255,255,0.08);
            transform: translateX(4px);
        }

        /* Section labels */
        .sec-lbl {
            font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .13em;
            color: rgba(255,255,255,.22);
            font-family: 'Syne', sans-serif;
            padding: 6px 10px 4px;
            margin-top: 8px;
            transition: all 0.2s;
        }

        /* Tooltip for collapsed sidebar */
        .nav-tooltip {
            position: absolute; left: calc(100% + 12px); top: 50%; transform: translateY(-50%);
            background: #1e293b; color: #f1f5f9; font-size: 12px; font-weight: 600;
            padding: 5px 12px; border-radius: 10px; white-space: nowrap; pointer-events: none;
            opacity: 0; transition: opacity 0.2s ease; z-index: 999;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            letter-spacing: 0.3px;
        }
        .sidebar-collapsed .nav-wrapper:hover .nav-tooltip { opacity: 1; }
        .nav-tooltip::before {
            content: ''; position: absolute; right: 100%; top: 50%; transform: translateY(-50%);
            border: 6px solid transparent; border-right-color: #1e293b;
        }

        /* Submenu styles */
        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-left: 2rem;
        }
        .submenu.open {
            max-height: 300px;
        }
        .submenu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 500;
            color: #9ca3af;
            text-decoration: none;
            transition: all 0.2s;
        }
        .submenu-item:hover {
            color: #fca5a5;
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(3px);
        }
        .chevron-icon {
            transition: transform 0.3s ease;
        }
        .chevron-icon.rotated {
            transform: rotate(90deg);
        }

        /* Topbar glass effect */
        .topbar {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 2px 12px rgba(0,0,0,0.02);
            flex-shrink: 0;
        }

        /* Avatar gradient with animation */
        .avatar-grad { 
            background: linear-gradient(125deg, #dc2626, #f97316, #ec4899);
            background-size: 200% 200%;
            animation: shimmerAvatar 4s ease infinite;
        }
        @keyframes shimmerAvatar {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Main content scrollbar */
        .main-scroll {
            overflow-y: auto;
            scrollbar-width: thin;
        }
        .main-scroll::-webkit-scrollbar { width: 6px; }
        .main-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        .main-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .main-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Status badges */
        .status-paid { background: #ecfdf5; color: #059669; border: 1px solid #d1fae5; }
        .status-pending { background: #fef3c7; color: #d97706; border: 1px solid #fde68a; }
        .status-overdue { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .status-partial { background: #dbeafe; color: #2563eb; border: 1px solid #bfdbfe; }
        .status-cancelled { background: #f3f4f6; color: #6b7280; border: 1px solid #e5e7eb; }
        
        /* Mobile menu button */
        .mobile-menu-btn {
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 60;
            display: none;
        }
        @media (max-width: 1023px) {
            .mobile-menu-btn {
                display: block;
            }
        }
        
        /* Detail cards */
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
        .detail-card { animation: fadeUp 0.4s ease both; }
        
        /* Action buttons */
        .action-btn {
            transition: all 0.2s ease;
        }
        .action-btn:hover {
            transform: translateY(-2px);
        }

        #invoice-print-area { display: none; }
        @media print {
            @page { margin: 8mm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            html, body {
                overflow: visible !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            body > *:not(#invoice-print-area) {
                display: none !important;
            }
            #invoice-print-area {
                display: block !important;
                position: static !important;
                width: 100% !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }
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

<!-- ═══════════════════ SIDEBAR ═══════════════════ -->

@include('partials.sidebar')


<!-- ===================== MAIN CONTENT ===================== -->
<div id="main-content" class="flex flex-col flex-1 min-h-screen">

    <!-- TOP BAR -->
    <header class="topbar sticky top-0 z-40 flex items-center justify-between px-7 py-3.5">
        <div>
            <h1 class="font-display font-bold text-gray-900 text-[20px] leading-tight">Invoice Details</h1>
            <p class="text-gray-400 text-[12px] flex items-center gap-1.5 mt-0.5">
                <svg class="w-3.5 h-3.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                View and manage billing information
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('billings.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white rounded-xl shadow-md hover:shadow-lg transition-all" style="background:linear-gradient(135deg,#0f172a,#1e293b);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print Invoice / Statement
            </button>
            <a href="{{ route('billings.edit', $billing->id) }}" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white rounded-xl shadow-md hover:shadow-lg transition-all" style="background:linear-gradient(135deg,#dc2626,#b91c1c);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit
            </a>
            <a href="{{ route('profile.edit') }}" class="w-9 h-9 rounded-xl avatar-grad flex items-center justify-center text-white font-bold text-sm shadow-md transition-all hover:scale-105">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </a>
        </div>
    </header>

    <!-- PAGE BODY - Scrollable -->
    <main class="flex-1 main-scroll p-6">

        <!-- Success Alert -->
        @if (session('success'))
            <div class="flex items-center gap-3 px-5 py-4 rounded-xl border animate-fadeIn mb-6" style="background:#f0fdf4;border-color:#bbf7d0;">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="text-emerald-800 text-sm font-semibold">{{ session('success') }}</p>
                <button onclick="this.parentElement.remove()" class="ml-auto text-emerald-400 hover:text-emerald-600 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column (2/3) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Invoice Info Card -->
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-start justify-between mb-6">
                        <div>
                            <h2 class="font-display font-bold text-gray-900 text-2xl">{{ $billing->invoice_number }}</h2>
                            <p class="text-gray-400 text-sm mt-1">Created {{ $billing->created_at->format('M d, Y') }}</p>
                        </div>
                        @switch($billing->status)
                            @case('paid')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold status-paid">Paid</span>
                                @break
                            @case('pending')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold status-pending">Pending</span>
                                @break
                            @case('overdue')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold status-overdue">Overdue</span>
                                @break
                            @case('partial')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold status-partial">Partial</span>
                                @break
                            @case('cancelled')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold status-cancelled">Cancelled</span>
                                @break
                        @endswitch
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Client</p>
                            <p class="font-semibold text-gray-900">{{ $billing->client->name }}</p>
                            <p class="text-gray-500 text-sm">{{ $billing->client->email }}</p>
                            <p class="text-gray-500 text-sm">{{ $billing->client->phone_number }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Plan</p>
                            @if($billing->subscriptionRate)
                                <p class="font-semibold text-gray-900">{{ $billing->subscriptionRate->plan_name }}</p>
                                <p class="text-gray-500 text-sm">{{ $billing->subscriptionRate->speed }}</p>
                            @else
                                <p class="text-gray-500 text-sm">No plan selected</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-6 mt-6 pt-6 border-t border-gray-100">
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Billing Date</p>
                            <p class="font-semibold text-gray-900">{{ $billing->billing_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Due Date</p>
                            <p class="font-semibold {{ $billing->isOverdue() ? 'text-red-600' : 'text-gray-900' }}">{{ $billing->due_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Billing Type</p>
                            <p class="font-semibold text-gray-900">{{ ucfirst($billing->billing_type) }}</p>
                        </div>
                    </div>

                    @if($billing->notes)
                        <div class="mt-6 pt-6 border-t border-gray-100">
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-2">Notes</p>
                            <p class="text-gray-600 text-sm">{{ $billing->notes }}</p>
                        </div>
                    @endif
                </div>

                <!-- Payment Details (if paid) -->
                @if($billing->status === 'paid' || $billing->paid_date)
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6" style="animation-delay: 0.1s;">
                    <h3 class="font-display font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Payment Details
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Paid Date</p>
                            <p class="font-semibold text-gray-900">{{ $billing->paid_date?->format('M d, Y') ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Payment Method</p>
                            <p class="font-semibold text-gray-900">{{ $billing->payment_method ? ucwords(str_replace('_', ' ', $billing->payment_method)) : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-1">Reference #</p>
                            <p class="font-semibold text-gray-900">{{ $billing->payment_reference ?? '-' }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Payments for this Invoice -->
                @if($billing->payments->count() > 0)
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden" style="animation-delay: 0.2s;">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
                        <h3 class="font-display font-bold text-gray-800 text-base flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            Payment Records
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Receipt #</th>
                                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Method</th>
                                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($billing->payments as $payment)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-sm font-semibold text-gray-800">{{ $payment->receipt_number }}</td>
                                    <td class="px-6 py-4 text-sm font-bold text-green-600">₱{{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ ucfirst($payment->payment_method) }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $payment->payment_date->format('M d, Y') }}</td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('payments.show', $payment->id) }}" 
                                           class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all hover:shadow-sm"
                                           style="color:#059669;background:#ecfdf5;border:1px solid #d1fae5;">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            View
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column (1/3) -->
            <div class="space-y-6">
                
                <!-- Amount Summary -->
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-display font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Amount Summary
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-gray-500 text-sm">Subtotal</span>
                            <span class="font-semibold text-gray-800">₱{{ number_format($billing->amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-gray-500 text-sm">Tax</span>
                            <span class="font-semibold text-gray-800">₱{{ number_format($billing->tax_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-gray-500 text-sm">Discount</span>
                            <span class="font-semibold text-green-600">-₱{{ number_format($billing->discount_amount, 2) }}</span>
                        </div>
                        @if((float) ($billing->penalty_amount ?? 0) > 0)
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-red-600 text-sm font-semibold">Late Delay Penalty</span>
                            <span class="font-bold text-red-600">+₱{{ number_format($billing->penalty_amount, 2) }}</span>
                        </div>
                        @endif
                        <div class="pt-3 border-t border-gray-100 flex justify-between items-center">
                            <span class="font-bold text-gray-800">Total</span>
                            <span class="font-bold text-2xl text-red-600">₱{{ number_format($billing->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                @if($billing->status !== 'paid' && $billing->status !== 'cancelled')
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6" style="animation-delay: 0.1s;">
                    <h3 class="font-display font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        Quick Actions
                    </h3>

                    {{-- Pay Now button: goes straight to payment create pre-filled --}}
                    <a href="{{ route('payments.create', ['client_id' => $billing->client_id, 'billing_id' => $billing->id]) }}"
                       class="w-full mb-3 inline-flex items-center justify-center gap-2 px-4 py-3 text-sm font-bold text-white rounded-xl shadow-md hover:shadow-lg transition-all"
                       style="background:linear-gradient(135deg,#2563eb,#1d4ed8);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        💳 Record Payment for This Invoice
                    </a>

                    <form method="POST" action="{{ route('billings.sendDueNotice', $billing->id) }}" class="mb-4">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 hover:bg-amber-100 rounded-xl">
                            Send Due Reminder via Gmail
                        </button>
                    </form>

                    @if($billing->client && $billing->client->status === 'active' && $billing->due_date->lte(now()->subDays(7)->startOfDay()))
                    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200">
                        <p class="text-xs font-bold text-red-800 mb-2">7+ Days Overdue — Deactivate &amp; Disconnect</p>
                        <form method="POST" action="{{ route('billings.deactivateAndAssign', $billing->id) }}" class="space-y-2.5">
                            @csrf
                            <select name="technician_id" required class="w-full text-xs bg-white rounded-lg px-3 py-2 border border-red-200">
                                <option value="">-- Select Technician --</option>
                                @foreach($technicians ?? [] as $tech)
                                    <option value="{{ $tech->id }}">{{ $tech->name }} ({{ ucfirst($tech->status) }})</option>
                                @endforeach
                            </select>
                            <input type="text" name="notes" placeholder="Disconnection notes (optional)" class="w-full text-xs bg-white rounded-lg px-3 py-2 border border-red-200">
                            <button type="submit" class="w-full px-4 py-2 text-xs font-bold text-white rounded-xl" style="background:linear-gradient(135deg,#dc2626,#991b1b);">
                                Deactivate &amp; Assign Technician
                            </button>
                        </form>
                    </div>
                    @endif

                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Or Mark as Paid Manually</p>
                    <form method="POST" action="{{ route('billings.markAsPaid', $billing->id) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Paid Date</label>
                            <input type="date" name="paid_date" value="{{ date('Y-m-d') }}" class="w-full text-sm bg-gray-50 rounded-xl px-3 py-2.5 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-red-300">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Payment Method</label>
                            <select name="payment_method" class="w-full text-sm bg-gray-50 rounded-xl px-3 py-2.5 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-red-300">
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="gcash">GCash</option>
                                <option value="paymaya">PayMaya</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Reference Number (Optional)</label>
                            <input type="text" name="payment_reference" placeholder="e.g. Transaction ID" class="w-full text-sm bg-gray-50 rounded-xl px-3 py-2.5 border border-gray-200 focus:outline-none focus:ring-2 focus:ring-red-300">
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 text-sm font-semibold text-white rounded-xl shadow-md hover:shadow-lg transition-all" style="background:linear-gradient(135deg,#059669,#10b981);">
                            Mark as Paid
                        </button>
                    </form>
                    </div>
                </div>
                @endif

                <!-- Meta Information -->
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6" style="animation-delay: 0.2s;">
                    <h3 class="font-display font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Information
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-gray-500 text-sm">Created By</span>
                            <span class="font-semibold text-gray-800">{{ $billing->creator->name ?? 'System' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-50">
                            <span class="text-gray-500 text-sm">Created At</span>
                            <span class="font-semibold text-gray-800">{{ $billing->created_at->format('M d, Y g:i A') }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-500 text-sm">Last Updated</span>
                            <span class="font-semibold text-gray-800">{{ $billing->updated_at->format('M d, Y g:i A') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Delete Action -->
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 p-6" style="animation-delay: 0.3s;">
                    <button onclick="confirmDelete()" class="w-full px-4 py-2.5 text-sm font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-xl transition-all">
                        Delete Invoice
                    </button>
                </div>

            </div>
        </div>
    </main>
</div>

<!-- Delete Modal -->
<div id="delete-modal" class="fixed inset-0 z-50 items-center justify-center" style="background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);display:none;">
    <div class="modal-content bg-white rounded-2xl shadow-2xl p-6 mx-4 w-full max-w-sm">
        <div class="flex items-start gap-4 mb-5">
            <div class="w-12 h-12 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h3 class="font-display font-bold text-gray-900 text-lg">Delete Invoice</h3>
                <p class="text-gray-500 text-sm mt-1">Are you sure you want to delete this invoice? This action cannot be undone.</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="closeModal()"
                    class="flex-1 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                Cancel
            </button>
            <form method="POST" action="{{ route('billings.destroy', $billing->id) }}" class="flex-1">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:shadow-md hover:-translate-y-0.5"
                        style="background:linear-gradient(135deg,#dc2626,#b91c1c);">
                    Yes, Delete
                </button>
            </form>
        </div>
    </div>
</div>


@php
    $printClient = $billing->client;
    $printAccountNo = $printClient ? str_pad($printClient->id, 6, '0', STR_PAD_LEFT) : 'N/A';
    $printMonth = $billing->billing_date ? $billing->billing_date->format('F Y') : 'N/A';
    $printPlan = $billing->subscriptionRate?->plan_name ?? ($printClient?->subscriptionRate?->plan_name ?? 'N/A');
    $printSpeed = $billing->subscriptionRate?->speed ?? ($printClient?->subscriptionRate?->speed ?? '');
    $printLatestPay = $billing->payments->where('approval_status', 'approved')->sortByDesc('payment_date')->first()
        ?? $billing->payments->sortByDesc('id')->first();
    $printMethod = $printLatestPay?->payment_method_label
        ?? ($billing->payment_method ? ucwords(str_replace('_', ' ', $billing->payment_method)) : '');
    $printReference = $printLatestPay?->payment_reference ?: ($billing->payment_reference ?? '');
    $printReceiptNo = $printLatestPay?->receipt_number ?? '';
    $printPaidDate = $billing->paid_date ? $billing->paid_date->format('F d, Y') : ($printLatestPay?->payment_date?->format('F d, Y') ?? '');
    $isPrintPaid = $billing->status === 'paid';
    $printStatusBg = $isPrintPaid ? '#dcfce7' : ($billing->status === 'overdue' ? '#fee2e2' : '#fef3c7');
    $printStatusColor = $isPrintPaid ? '#059669' : ($billing->status === 'overdue' ? '#dc2626' : '#d97706');
@endphp

<!-- Printable Detailed Billing Invoice & Statement -->
<div id="invoice-print-area">
    <div style="font-family:'Segoe UI',Arial,sans-serif;max-width:740px;margin:0 auto;padding:12px 18px;color:#1e293b;break-inside:avoid;page-break-inside:avoid;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
            <div>
                <h1 style="font-size:20px;font-weight:800;color:#0f172a;margin:0 0 2px;">{{ config('app.name') }}</h1>
                <p style="font-size:11px;color:#64748b;margin:0;">Internet Service Provider — Detailed Billing Invoice & Statement</p>
                <p style="font-size:11px;color:#0f172a;font-weight:700;margin:3px 0 0;">Billing Month Covered: {{ $printMonth }}</p>
            </div>
            <div style="text-align:right;">
                <div style="font-size:16px;font-weight:800;color:#dc2626;margin-bottom:2px;">BILLING INVOICE</div>
                <div style="font-size:13px;font-weight:700;color:#0f172a;">{{ $billing->invoice_number }}</div>
                <div style="display:inline-block;margin-top:4px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;background:{{ $printStatusBg }};color:{{ $printStatusColor }};">{{ $billing->status_color['label'] }}</div>
            </div>
        </div>

        <div style="height:2px;background:linear-gradient(90deg,#dc2626,#f87171,transparent);margin-bottom:10px;border-radius:2px;"></div>

        @if($isPrintPaid)
            <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:10px;padding:10px 14px;margin-bottom:10px;">
                <p style="font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:#047857;margin:0 0 3px;">Payment Confirmation Statement</p>
                <p style="font-size:11.5px;line-height:1.45;color:#064e3b;margin:0;">
                    This statement confirms that <strong>{{ $printClient->name ?? 'Client' }}</strong> (Account #{{ $printAccountNo }}) has <strong>successfully paid</strong> the internet subscription bill for the month of <strong>{{ $printMonth }}</strong> ({{ $printPlan }}{{ $printSpeed ? ' — ' . $printSpeed : '' }}, Invoice #{{ $billing->invoice_number }}) in the amount of <strong>₱{{ number_format($billing->total_amount, 2) }}</strong>@if($printMethod) via <strong>{{ $printMethod }}</strong>@endif @if($printPaidDate) on <strong>{{ $printPaidDate }}</strong>@endif.
                </p>
                @if($printReceiptNo || $printReference)
                    <p style="font-size:10px;color:#047857;font-weight:700;margin:4px 0 0;">
                        @if($printReceiptNo)Official Receipt #: {{ $printReceiptNo }}@endif
                        @if($printReceiptNo && $printReference) | @endif
                        @if($printReference)Reference #: {{ $printReference }}@endif
                    </p>
                @endif
            </div>
        @else
            <div style="background:{{ $billing->status === 'overdue' ? '#fef2f2' : '#fffbeb' }};border:1px solid {{ $billing->status === 'overdue' ? '#fca5a5' : '#fde68a' }};border-radius:10px;padding:10px 14px;margin-bottom:10px;">
                <p style="font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:{{ $billing->status === 'overdue' ? '#b91c1c' : '#b45309' }};margin:0 0 3px;">Billing Statement Notice — {{ $billing->status_color['label'] }}</p>
                <p style="font-size:11.5px;line-height:1.45;color:#1e293b;margin:0;">
                    This billing statement is issued to <strong>{{ $printClient->name ?? 'Client' }}</strong> (Account #{{ $printAccountNo }}) for the billing month of <strong>{{ $printMonth }}</strong> ({{ $printPlan }}, Invoice #{{ $billing->invoice_number }}), with a total amount due of <strong>₱{{ number_format($billing->total_amount, 2) }}</strong> on or before <strong>{{ $billing->due_date->format('F d, Y') }}</strong>.
                </p>
            </div>
        @endif

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;">
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Subscriber Information</p>
                <p style="font-size:12.5px;font-weight:700;color:#0f172a;margin:0 0 2px;">{{ $printClient->name ?? 'N/A' }}</p>
                <p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Account #:</strong> {{ $printAccountNo }}</p>
                @if($printClient?->pppoe_name)<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>PPPoE Username:</strong> {{ $printClient->pppoe_name }}</p>@endif
                @if($printClient?->barangay)<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Barangay:</strong> {{ $printClient->barangay }}@if($printClient->nap_box) (NAP: {{ $printClient->nap_box }})@endif</p>@endif
                @if($printClient?->address)<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Address:</strong> {{ $printClient->address }}</p>@endif
                @if($printClient?->phone_number)<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Phone:</strong> {{ $printClient->phone_number }}</p>@endif
                @if($printClient?->email)<p style="font-size:11px;color:#475569;margin:0;"><strong>Email:</strong> {{ $printClient->email }}</p>@endif
            </div>
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Statement Details</p>
                <table style="font-size:11px;width:100%;border-collapse:collapse;">
                    <tr><td style="padding:1.5px 0;color:#64748b;width:110px;">Billing Month</td><td style="font-weight:700;color:#0f172a;">{{ $printMonth }}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Billing Date</td><td style="font-weight:600;color:#0f172a;">{{ $billing->billing_date->format('F d, Y') }}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Due Date</td><td style="font-weight:600;color:#0f172a;">{{ $billing->due_date->format('F d, Y') }}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Billing Type</td><td style="font-weight:600;color:#0f172a;">{{ ucfirst($billing->billing_type) }}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Service Plan</td><td style="font-weight:600;color:#0f172a;">{{ $printPlan }}{{ $printSpeed ? ' (' . $printSpeed . ')' : '' }}</td></tr>
                    @if($printPaidDate)<tr><td style="padding:1.5px 0;color:#64748b;">Paid Date</td><td style="font-weight:700;color:#059669;">{{ $printPaidDate }}</td></tr>@endif
                    @if($printMethod)<tr><td style="padding:1.5px 0;color:#64748b;">Method</td><td style="font-weight:600;color:#0f172a;">{{ $printMethod }}</td></tr>@endif
                    @if($printReceiptNo)<tr><td style="padding:1.5px 0;color:#64748b;">Receipt #</td><td style="font-weight:600;color:#0f172a;">{{ $printReceiptNo }}</td></tr>@endif
                    @if($printReference)<tr><td style="padding:1.5px 0;color:#64748b;">Reference #</td><td style="font-weight:600;color:#0f172a;">{{ $printReference }}</td></tr>@endif
                    <tr><td style="padding:1.5px 0;color:#64748b;">Prepared By</td><td style="font-weight:600;color:#0f172a;">{{ $billing->creator->name ?? 'System' }}</td></tr>
                </table>
            </div>
        </div>

        <table style="width:100%;border-collapse:collapse;margin-bottom:10px;border:1px solid #e2e8f0;font-size:11.5px;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th style="padding:6px 10px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;">Description</th>
                    <th style="padding:6px 10px;text-align:right;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-top:1px solid #e2e8f0;">
                    <td style="padding:6px 10px;color:#0f172a;">
                        <strong>Monthly Internet Service — {{ $printPlan }}</strong>
                        <span style="font-size:10.5px;color:#64748b;margin-left:6px;">({{ $printMonth }}{{ $printSpeed ? ' · ' . $printSpeed : '' }})</span>
                    </td>
                    <td style="padding:6px 10px;text-align:right;font-weight:600;color:#0f172a;">₱{{ number_format($billing->amount, 2) }}</td>
                </tr>
                @if((float) $billing->tax_amount > 0)
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#64748b;">Applicable Tax / VAT</td>
                    <td style="padding:5px 10px;text-align:right;color:#64748b;">₱{{ number_format($billing->tax_amount, 2) }}</td>
                </tr>
                @endif
                @if((float) $billing->discount_amount > 0)
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#059669;">Promotional / Billing Discount</td>
                    <td style="padding:5px 10px;text-align:right;color:#059669;font-weight:600;">−₱{{ number_format($billing->discount_amount, 2) }}</td>
                </tr>
                @endif
                @if((float) ($billing->penalty_amount ?? 0) > 0)
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#dc2626;font-weight:700;">Delayed Payment Extra Penalty</td>
                    <td style="padding:5px 10px;text-align:right;color:#dc2626;font-weight:700;">+₱{{ number_format($billing->penalty_amount, 2) }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        @if($billing->payments->isNotEmpty())
        <div style="margin-bottom:10px;">
            <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Payment Transaction Record</p>
            <table style="width:100%;border-collapse:collapse;font-size:10.5px;border:1px solid #e2e8f0;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th style="padding:5px 8px;text-align:left;color:#475569;">Receipt #</th>
                        <th style="padding:5px 8px;text-align:left;color:#475569;">Date</th>
                        <th style="padding:5px 8px;text-align:left;color:#475569;">Method / Ref</th>
                        <th style="padding:5px 8px;text-align:left;color:#475569;">Status</th>
                        <th style="padding:5px 8px;text-align:right;color:#475569;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($billing->payments->sortByDesc('id') as $p)
                    <tr style="border-top:1px solid #e2e8f0;">
                        <td style="padding:4px 8px;font-weight:700;color:#0f172a;">{{ $p->receipt_number }}</td>
                        <td style="padding:4px 8px;color:#475569;">{{ $p->payment_date->format('F d, Y') }}</td>
                        <td style="padding:4px 8px;color:#475569;">{{ $p->payment_method_label }}{{ $p->payment_reference ? ' (' . $p->payment_reference . ')' : '' }}</td>
                        <td style="padding:4px 8px;color:#059669;font-weight:700;">{{ ucfirst($p->approval_status ?? 'approved') }}</td>
                        <td style="padding:4px 8px;text-align:right;font-weight:700;color:#0f172a;">₱{{ number_format($p->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <div style="background:linear-gradient(135deg,#0f172a,#1e293b);border-radius:10px;padding:10px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <span style="color:rgba(255,255,255,.85);font-size:12px;font-weight:600;">{{ $isPrintPaid ? 'Total Amount Paid' : 'Total Amount Due' }}</span>
            <span style="color:white;font-size:20px;font-weight:800;">₱{{ number_format($billing->total_amount, 2) }}</span>
        </div>

        @if($billing->notes)
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 12px;margin-bottom:10px;">
            <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin:0 0 2px;">Statement Notes</p>
            <p style="font-size:11px;color:#475569;margin:0;">{{ $billing->notes }}</p>
        </div>
        @endif

        <div style="border-top:1px solid #e2e8f0;padding-top:8px;text-align:center;">
            <p style="font-size:10px;color:#64748b;margin:0 0 2px;">Thank you for choosing {{ config('app.name') }}! Printed by {{ Auth::user()->name }} on {{ now()->format('F d, Y h:i A') }}.</p>
            <p style="font-size:9.5px;color:#94a3b8;margin:0;">Official Administrator Billing Invoice &amp; Payment Statement.</p>
        </div>
    </div>
</div>

@include('partials.sidebar-js')

</body>
</html>