@if(!empty($gcash['enabled']))
<div style="background:linear-gradient(135deg,#eff6ff,#f8fafc);border:1.5px solid #bfdbfe;border-radius:16px;padding:18px 20px;margin-bottom:18px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#007dfe,#0055cc);color:white;font-weight:800;font-size:15px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">G</div>
            <div>
                <h4 class="font-display" style="margin:0;font-size:14px;font-weight:800;color:#1e3a8a;">How to Pay via GCash</h4>
                <p style="margin:2px 0 0;font-size:11px;color:#3b82f6;font-weight:600;">Official Admin Receiving Account</p>
            </div>
        </div>
        @if(!empty($gcash['paymongo_configured']))
            <span style="font-size:10px;font-weight:700;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;">Online GCash Checkout Available</span>
        @endif
    </div>

    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;background:white;border:1px solid #dbeafe;border-radius:12px;padding:14px;margin-bottom:12px;">
        @if(!empty($gcash['qr_code_url']))
            <div style="text-align:center;flex-shrink:0;">
                <img src="{{ $gcash['qr_code_url'] }}" alt="Admin GCash QR Code" style="width:116px;height:116px;object-fit:contain;border-radius:10px;border:1px solid #e2e8f0;background:white;">
                <p style="font-size:10px;color:#64748b;margin:4px 0 0;font-weight:600;">Scan in GCash App</p>
            </div>
        @endif
        <div style="flex:1;min-width:190px;">
            <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin:0 0 2px;">GCash Account Name</p>
            <p style="font-size:14px;font-weight:800;color:#0f172a;margin:0 0 8px;">{{ $gcash['account_name'] }}</p>

            <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin:0 0 2px;">GCash Mobile Number</p>
            @if(!empty($gcash['account_number']))
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span id="admin-gcash-number-{{ $context ?? 'portal' }}" style="font-size:16px;font-weight:800;color:#0055cc;letter-spacing:.03em;">{{ $gcash['account_number'] }}</span>
                    <button type="button" onclick="copyGcashNumber('{{ addslashes($gcash['account_number']) }}', this)"
                            style="padding:4px 10px;border-radius:8px;border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700;cursor:pointer;">
                        Copy
                    </button>
                </div>
            @else
                <p style="font-size:12px;color:#b45309;font-weight:600;margin:0;">GCash number not set yet by Admin.</p>
            @endif
        </div>
    </div>

    <div style="font-size:12px;color:#334155;line-height:1.6;">
        @foreach(preg_split('/\r\n|\r|\n/', trim($gcash['instructions'] ?? '')) as $stepLine)
            @if(trim($stepLine) !== '')
                <p style="margin:0 0 4px;">{{ trim($stepLine) }}</p>
            @endif
        @endforeach
    </div>
</div>
@endif

@once
<script>
function copyGcashNumber(text, btn) {
    if (!text) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function() {
            const orig = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => btn.textContent = orig, 1600);
        });
    } else {
        const inp = document.createElement('input');
        inp.value = text;
        document.body.appendChild(inp);
        inp.select();
        document.execCommand('copy');
        document.body.removeChild(inp);
        const orig = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(() => btn.textContent = orig, 1600);
    }
}
</script>
@endonce
