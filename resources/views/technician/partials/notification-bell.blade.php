<div class="relative" id="tech-notif-wrapper">
    <button type="button"
            id="tech-notif-toggle-btn"
            onclick="toggleTechNotifications(event)"
            aria-label="Toggle Notifications"
            class="w-10 h-10 rounded-2xl bg-white border border-red-200 flex items-center justify-center relative hover:bg-red-50 transition cursor-pointer">
        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span id="tech-notif-badge"
              class="{{ ($unreadNotificationsCount ?? 0) > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-red-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
            {{ $unreadNotificationsCount ?? 0 }}
        </span>
    </button>

    <div id="tech-notif-dropdown"
         style="z-index: 60;"
         class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-red-100 overflow-hidden">
        <div class="px-4 py-3 border-b border-red-50 flex items-center justify-between bg-red-50/50">
            <span class="font-display font-bold text-sm text-gray-900">Notifications</span>
            <form method="POST" action="{{ route('technician.notifications.readAll') }}" id="tech-read-all-form" class="{{ ($unreadNotificationsCount ?? 0) > 0 ? '' : 'hidden' }}">
                @csrf
                <button type="submit" class="text-[11px] font-semibold text-red-600 hover:underline">Mark all read</button>
            </form>
        </div>

        <div id="tech-notif-list" class="max-h-72 overflow-y-auto divide-y divide-gray-100">
            @forelse($notifications ?? [] as $notif)
                @php
                    $ticketId = $notif->data['ticket_id'] ?? null;
                    $targetUrl = ($notif->type === \App\Models\TechnicianNotification::TYPE_TICKET_ASSIGNED && $ticketId)
                        ? route('technician.tickets.show', $ticketId)
                        : route('technician.tasks');
                @endphp
                <div class="p-3.5 {{ $notif->is_read ? 'bg-white' : 'bg-red-50/40' }}" data-tech-notif-id="{{ $notif->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-bold text-gray-900">{{ $notif->title }}</p>
                        @if(!$notif->is_read)
                            <form method="POST" action="{{ route('technician.notifications.read', $notif->id) }}">
                                @csrf
                                <button type="submit" class="text-[10px] font-semibold text-red-600 hover:underline whitespace-nowrap">Mark read</button>
                            </form>
                        @endif
                    </div>
                    <p class="text-xs text-gray-600 mt-1">{{ $notif->message }}</p>
                    <div class="flex items-center justify-between mt-2">
                        <span class="text-[10px] text-gray-400">{{ $notif->created_at->diffForHumans() }}</span>
                        <a href="{{ $targetUrl }}" class="text-[11px] font-semibold text-red-600 hover:underline">
                            {{ $notif->type === \App\Models\TechnicianNotification::TYPE_TICKET_ASSIGNED ? 'Open Ticket →' : 'View Tasks →' }}
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-gray-400">No notifications yet.</div>
            @endforelse
        </div>
    </div>
</div>

@once
<script>
    function toggleTechNotifications(e) {
        if (e) e.stopPropagation();
        var dropdown = document.getElementById('tech-notif-dropdown');
        if (!dropdown) return;
        dropdown.classList.toggle('hidden');
        if (!dropdown.classList.contains('hidden')) {
            refreshTechNotifications();
        }
    }

    document.addEventListener('click', function (e) {
        var wrapper = document.getElementById('tech-notif-wrapper');
        var dropdown = document.getElementById('tech-notif-dropdown');
        if (wrapper && dropdown && !wrapper.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });

    function escNotifHtml(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function refreshTechNotifications() {
        var badge = document.getElementById('tech-notif-badge');
        var list = document.getElementById('tech-notif-list');
        var readAllForm = document.getElementById('tech-read-all-form');
        var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        if (!badge || !list) return;

        fetch("{{ route('technician.notifications.recent') }}", {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (!data) return;
            var count = Number(data.unread_count || 0);
            badge.textContent = count;
            badge.classList.toggle('hidden', count <= 0);
            if (readAllForm) readAllForm.classList.toggle('hidden', count <= 0);

            if (!data.notifications || data.notifications.length === 0) {
                list.innerHTML = '<div class="p-6 text-center text-xs text-gray-400">No notifications yet.</div>';
                return;
            }

            list.innerHTML = data.notifications.map(function (n) {
                var rowBg = n.is_read ? 'bg-white' : 'bg-red-50/40';
                var readBtn = n.is_read ? '' :
                    '<form method="POST" action="' + escNotifHtml(n.read_url) + '">' +
                        '<input type="hidden" name="_token" value="' + escNotifHtml(csrf) + '">' +
                        '<button type="submit" class="text-[10px] font-semibold text-red-600 hover:underline whitespace-nowrap">Mark read</button>' +
                    '</form>';
                var linkLabel = n.type === 'ticket_assigned' ? 'Open Ticket →' : 'View Tasks →';
                return '<div class="p-3.5 ' + rowBg + '">' +
                    '<div class="flex items-start justify-between gap-2">' +
                        '<p class="text-xs font-bold text-gray-900">' + escNotifHtml(n.title) + '</p>' +
                        readBtn +
                    '</div>' +
                    '<p class="text-xs text-gray-600 mt-1">' + escNotifHtml(n.message) + '</p>' +
                    '<div class="flex items-center justify-between mt-2">' +
                        '<span class="text-[10px] text-gray-400">' + escNotifHtml(n.created_human) + '</span>' +
                        '<a href="' + escNotifHtml(n.url) + '" class="text-[11px] font-semibold text-red-600 hover:underline">' + linkLabel + '</a>' +
                    '</div>' +
                '</div>';
            }).join('');
        })
        .catch(function () {});
    }

    setInterval(refreshTechNotifications, 15000);
</script>
@endonce
