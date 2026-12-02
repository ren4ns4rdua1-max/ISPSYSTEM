<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Approvals — NetManager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        *, body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Syne', sans-serif; }
        body { overflow: hidden; height: 100vh; }
        #sidebar { transition: width 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1); background: linear-gradient(180deg, #0a0c18 0%, #0f111e 100%); position: fixed; top: 0; left: 0; bottom: 0; z-index: 50; }
        #main-content { transition: margin-left 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1); margin-left: 260px; width: calc(100% - 260px); height: 100vh; overflow: hidden; display: flex; flex-direction: column; }
        @media (max-width: 1023px) {
            #sidebar { transform: translateX(-100%); transition: transform 0.3s ease-in-out; }
            #sidebar.mobile-open { transform: translateX(0); }
            #main-content { margin-left: 0; width: 100%; }
        }
        .status-pending_approval { background: #f3e8ff; color: #7c3aed; border: 1px solid #e9d5ff; }
        .status-pending_setup { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .status-pending_verification { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .main-scroll { overflow-y: auto; scrollbar-width: thin; }
        .main-scroll::-webkit-scrollbar { width: 6px; }
        .main-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        .main-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-100">

@include('partials.sidebar')

<div id="main-content" class="flex flex-col">
    <header class="bg-white/90 backdrop-blur border-b border-gray-100 px-7 py-4 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="font-display font-bold text-gray-900 text-xl">Pending Client Approvals</h1>
            <p class="text-gray-500 text-sm">{{ $pendingCount }} client(s) in onboarding &amp; approval queue</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('clients.pending') }}" class="flex items-center gap-2">
                @if($stage)
                    <input type="hidden" name="stage" value="{{ $stage }}">
                @endif
                <input type="text" name="search" value="{{ $search }}" placeholder="Search pending..."
                       class="text-sm bg-gray-100 rounded-xl px-4 py-2 text-gray-700 placeholder-gray-400 border-0 focus:outline-none focus:ring-2 focus:ring-purple-300">
            </form>
            <a href="{{ route('clients.index') }}" class="text-red-600 hover:underline text-sm font-semibold">← All Clients</a>
        </div>
    </header>

    <main class="flex-1 main-scroll p-6 space-y-5">
        @if(session('success'))
        <div class="flex items-center gap-3 px-5 py-4 rounded-xl bg-green-50 border border-green-200">
            <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <p class="text-green-800 text-sm font-semibold">{{ session('success') }}</p>
        </div>
        @endif

        @if(session('error'))
        <div class="flex items-center gap-3 px-5 py-4 rounded-xl bg-red-50 border border-red-200">
            <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <p class="text-red-800 text-sm font-semibold">{{ session('error') }}</p>
        </div>
        @endif

        <!-- Stage Filter Tabs -->
        <div class="flex flex-wrap gap-2">
            @foreach([
                '' => ['All Pending', $counts['all'] ?? $pendingCount],
                'pending_approval' => ['1. Plan Approval', $counts['pending_approval'] ?? 0],
                'pending_setup' => ['2. Awaiting ID & Password', $counts['pending_setup'] ?? 0],
                'pending_verification' => ['3. ID Submitted (Ready to Assign)', $counts['pending_verification'] ?? 0],
            ] as $key => [$label, $cnt])
                <a href="{{ route('clients.pending', array_filter(['stage' => $key, 'search' => $search])) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $stage === $key ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
                    {{ $label }} <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $stage === $key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-700' }}">{{ $cnt }}</span>
                </a>
            @endforeach
        </div>

        @if($pendingClients->isEmpty())
        <div class="bg-white rounded-2xl border border-gray-100 text-center py-20">
            <div class="w-20 h-20 rounded-2xl bg-purple-50 flex items-center justify-center mx-auto mb-5">
                <svg class="w-10 h-10 text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="font-bold text-gray-800 text-lg">No Clients in This Queue</p>
            <p class="text-gray-400 text-sm">All matching client registrations have been processed.</p>
        </div>
        @else
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead style="background:linear-gradient(90deg,#fdf4ff,#faf5ff);">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-purple-600 uppercase">Client</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-purple-600 uppercase">Plan &amp; Contact</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-purple-600 uppercase">Location</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-purple-600 uppercase">Valid ID</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-purple-600 uppercase">Stage</th>
                            <th class="px-6 py-4 text-right text-xs font-bold text-purple-600 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($pendingClients as $client)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500 to-indigo-500 flex items-center justify-center text-white font-bold text-sm flex-shrink-0">{{ strtoupper(substr($client->name, 0, 1)) }}</div>
                                    <div>
                                        <p class="font-semibold text-gray-900">{{ $client->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $client->email }}</p>
                                        <p class="text-[11px] text-gray-400">Applied {{ $client->created_at->format('M d, Y') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <p class="font-semibold text-gray-800">{{ $client->plan_description }}</p>
                                <p class="text-xs text-gray-500">{{ $client->phone_number }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $client->barangay }}</td>
                            <td class="px-6 py-4">
                                @if($client->id_photo)
                                    <button type="button" onclick="openIdPreview('{{ asset('storage/' . $client->id_photo) }}', '{{ addslashes($client->name) }}')"
                                            class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-sky-700 text-xs font-semibold hover:bg-sky-100">
                                        <img src="{{ asset('storage/' . $client->id_photo) }}" alt="ID" class="w-6 h-4 object-cover rounded">
                                        View ID
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400">Not uploaded</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold status-{{ $client->status }}">{{ $client->status_label }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2 flex-wrap">
                                    @if($client->status === 'pending_approval')
                                        <form method="POST" action="{{ route('clients.approve', $client->id) }}">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-green-600 hover:bg-green-700 rounded-lg">
                                                Approve Plan
                                            </button>
                                        </form>
                                    @elseif($client->status === 'pending_setup')
                                        <form method="POST" action="{{ route('clients.resendSetup', $client->id) }}">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 hover:bg-amber-100 rounded-lg">
                                                Resend Setup Link
                                            </button>
                                        </form>
                                        @if($client->magic_login_token)
                                            <button type="button" onclick="copySetupLink('{{ route('portal.magicLogin', $client->magic_login_token) }}', this)"
                                                    class="px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 rounded-lg">
                                                Copy Setup Link
                                            </button>
                                        @endif
                                    @elseif($client->status === 'pending_verification')
                                        <button type="button"
                                                onclick="openAssignModal({{ $client->id }}, '{{ addslashes($client->name) }}', '{{ $client->id_photo ? asset('storage/' . $client->id_photo) : '' }}')"
                                                class="px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                                            Approve &amp; Assign Technician
                                        </button>
                                    @endif

                                    <a href="{{ route('clients.show', $client->id) }}" class="px-3 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg">Details</a>

                                    <form method="POST" action="{{ route('clients.reject', $client->id) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-red-500 hover:bg-red-600 rounded-lg">Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($pendingClients->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $pendingClients->links() }}</div>
            @endif
        </div>
        @endif
    </main>
</div>

<!-- ID Preview Modal -->
<div id="id-preview-modal" class="fixed inset-0 z-[60] items-center justify-center" style="background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);display:none;">
    <div class="bg-white rounded-2xl shadow-2xl p-5 mx-4 w-full max-w-lg">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-display font-bold text-gray-900 text-base">Valid ID — <span id="id-preview-name"></span></h3>
            <button type="button" onclick="closeIdPreview()" class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-600">✕</button>
        </div>
        <img id="id-preview-full" src="" alt="Valid ID" class="w-full max-h-[70vh] object-contain rounded-xl bg-slate-50 border border-gray-200">
    </div>
</div>

<!-- Assign Modal -->
<div id="assign-modal" class="fixed inset-0 z-50 items-center justify-center" style="background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);display:none;">
    <div class="modal-content bg-white rounded-2xl shadow-2xl p-6 mx-4 w-full max-w-md" style="max-height:90vh;overflow-y:auto;">
        <div class="flex items-start gap-4 mb-5">
            <div class="w-12 h-12 rounded-xl bg-indigo-100 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <div>
                <h3 class="font-display font-bold text-gray-900 text-lg">Verify ID &amp; Assign Technician</h3>
                <p class="text-gray-500 text-sm mt-1">Client: <span id="modal-client-name" class="font-semibold text-gray-800"></span></p>
            </div>
        </div>

        <form id="assign-form" method="POST">
            @csrf
            <div class="space-y-4">
                <div id="modal-id-photo-box" style="display:none;" class="p-3 rounded-xl border border-sky-200 bg-sky-50">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-sky-900 uppercase tracking-wider">Submitted Valid ID</span>
                        <a id="modal-id-photo-link" href="#" target="_blank" class="text-xs font-semibold text-sky-700 hover:underline">Open Full Size ↗</a>
                    </div>
                    <img id="modal-id-photo-img" src="" alt="Client Valid ID" class="w-full max-h-48 object-contain rounded-lg bg-white border border-sky-100">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Select Technician</label>
                    <select name="technician_id" id="technician-select" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" required>
                        <option value="">-- Select Technician --</option>
                        @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}">{{ $tech->name }} ({{ ucfirst($tech->status) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Job Type</label>
                    <select name="job_type" id="job-type" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" required>
                        <option value="new_installation">New Installation</option>
                        <option value="repair">Repair</option>
                        <option value="reconnection">Reconnection</option>
                        <option value="upgrade">Upgrade</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Scheduled Date</label>
                    <input type="datetime-local" name="scheduled_date" id="scheduled-date" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" required>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Notes (Optional)</label>
                    <textarea name="notes" id="notes" rows="2" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" placeholder="Additional instructions for technician..."></textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-6">
                <button type="button" onclick="closeAssignModal()" class="flex-1 px-4 py-2.5 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                    Cancel
                </button>
                <button type="submit" class="flex-1 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:shadow-md hover:-translate-y-0.5" style="background:linear-gradient(135deg,#4f46e5,#6366f1);">
                    Approve &amp; Assign
                </button>
            </div>
        </form>
    </div>
</div>

@include('partials.sidebar-js')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('scheduled-date').value = now.toISOString().slice(0, 16);
    });

    function openAssignModal(clientId, clientName, idPhotoUrl = '') {
        document.getElementById('modal-client-name').textContent = clientName;
        document.getElementById('assign-form').action = '/clients/' + clientId + '/approve-and-assign';
        const idBox = document.getElementById('modal-id-photo-box');
        if (idPhotoUrl) {
            document.getElementById('modal-id-photo-img').src = idPhotoUrl;
            document.getElementById('modal-id-photo-link').href = idPhotoUrl;
            idBox.style.display = 'block';
        } else {
            idBox.style.display = 'none';
        }
        document.getElementById('assign-modal').style.display = 'flex';
    }

    function closeAssignModal() {
        document.getElementById('assign-modal').style.display = 'none';
    }

    function openIdPreview(url, name) {
        document.getElementById('id-preview-name').textContent = name;
        document.getElementById('id-preview-full').src = url;
        document.getElementById('id-preview-modal').style.display = 'flex';
    }

    function closeIdPreview() {
        document.getElementById('id-preview-modal').style.display = 'none';
    }

    document.getElementById('assign-modal').addEventListener('click', function(e) {
        if (e.target === this) closeAssignModal();
    });

    document.getElementById('id-preview-modal').addEventListener('click', function(e) {
        if (e.target === this) closeIdPreview();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeAssignModal(); closeIdPreview(); }
    });

    function copySetupLink(url, btn) {
        navigator.clipboard?.writeText(url).then(() => {
            const orig = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = orig; }, 2000);
        }).catch(() => {
            prompt('Copy this setup link:', url);
        });
    }
</script>
</body>
</html>
