<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Account Setup — {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Syne', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4">
<div class="max-w-2xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-md" style="background:linear-gradient(135deg,#dc2626,#b91c1c);">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/></svg>
            </div>
            <div>
                <p class="font-display font-bold text-gray-900 text-base leading-tight">{{ config('app.name') }}</p>
                <p class="text-xs text-gray-400">Client Account Verification &amp; Setup</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-red-600 px-3 py-1.5 rounded-lg bg-white border border-gray-200">
                Sign Out
            </button>
        </form>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-8 py-6 text-white" style="background:linear-gradient(135deg,#dc2626,#991b1b);">
            <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-white/15 mb-3">Step 2 of 3 — Identity &amp; Security</span>
            <h1 class="font-display font-bold text-2xl">Complete Your Account Setup</h1>
            <p class="text-red-100 text-sm mt-1">Your plan <strong>{{ $client->plan_description }}</strong> has been approved! Upload your Valid ID and create your password so our admin can verify your account and assign a technician.</p>
        </div>

        <div class="p-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Applicant</p>
                    <p class="text-sm font-bold text-gray-900">{{ $client->name }}</p>
                    <p class="text-xs text-gray-500">{{ $client->email }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Approved Plan</p>
                    <p class="text-sm font-bold text-emerald-700">{{ $client->plan_description }}</p>
                    @if($client->subscriptionRate)
                        <p class="text-xs text-gray-500">{{ $client->subscriptionRate->speed }} · ₱{{ number_format($client->subscriptionRate->monthly_fee, 2) }}/mo</p>
                    @endif
                </div>
            </div>

            @if($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <p class="font-bold mb-1">Please fix the following:</p>
                    <ul class="list-disc list-inside text-xs space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('portal.setup.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Step 1: Valid ID -->
                <div class="p-5 rounded-2xl border border-gray-200 bg-gray-50/50">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-full bg-red-600 text-white text-xs font-bold flex items-center justify-center">1</span>
                        <label for="id_photo" class="font-display font-bold text-gray-900 text-sm">Upload Valid Government ID</label>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">Accepted IDs: National ID, Driver's License, Passport, UMID, PhilHealth, Voter's ID, or PRC ID (JPG/PNG/WEBP, max 5MB).</p>

                    <input type="file" name="id_photo" id="id_photo" accept="image/*" {{ $client->id_photo ? '' : 'required' }}
                           onchange="previewValidId(this)"
                           class="w-full text-sm text-gray-700 bg-white border border-dashed border-gray-300 rounded-xl p-3 cursor-pointer">

                    <div id="id-preview-wrap" class="mt-3 {{ $client->id_photo ? '' : 'hidden' }}">
                        <p class="text-xs font-semibold text-gray-500 mb-1.5">ID Preview:</p>
                        <img id="id-preview-img" src="{{ $client->id_photo ? asset('storage/' . $client->id_photo) : '' }}"
                             alt="Valid ID Preview" class="max-h-56 rounded-xl border border-gray-200 object-contain bg-white p-1">
                    </div>
                </div>

                <!-- Step 2: Create Password -->
                <div class="p-5 rounded-2xl border border-gray-200 bg-gray-50/50 space-y-4">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-red-600 text-white text-xs font-bold flex items-center justify-center">2</span>
                        <h2 class="font-display font-bold text-gray-900 text-sm">Create Your Portal Password</h2>
                    </div>
                    <p class="text-xs text-gray-500">You will use your email (<strong>{{ $client->email }}</strong>) and this password whenever you log in to the website.</p>

                    <div>
                        <label for="password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">New Password</label>
                        <input type="password" name="password" id="password" required minlength="8"
                               placeholder="Minimum 8 characters"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-red-300">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                               placeholder="Re-enter your password"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-red-300">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3.5 rounded-2xl text-white font-bold text-sm shadow-lg hover:shadow-xl transition-all"
                        style="background:linear-gradient(135deg,#dc2626,#b91c1c);">
                    Submit Valid ID &amp; Save Password →
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function previewValidId(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('id-preview-img').src = e.target.result;
            document.getElementById('id-preview-wrap').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
