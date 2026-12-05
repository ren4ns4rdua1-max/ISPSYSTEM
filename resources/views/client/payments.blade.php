@extends('client.layout')
@section('title', 'Payments')
@section('page-title', 'Payments')
@section('page-subtitle', 'Payment history and submit proof of payment')

@section('styles')
@media print {
    @page { margin: 8mm; }
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    html, body { margin: 0 !important; padding: 0 !important; background: #ffffff !important; }
    body > *:not(#receipt-print-area) { display: none !important; }
    #receipt-print-area { display: block !important; position: static !important; width: 100% !important; break-inside: avoid; page-break-inside: avoid; }
}
#receipt-print-area { display: none; }
@endsection

@section('print-area')
<div id="receipt-print-area"></div>
@endsection

@section('content')
<div style="display:grid;grid-template-columns:1fr 380px;gap:20px;align-items:start;">

    {{-- Payment History --}}
    <div style="background:white;border-radius:18px;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,.03);overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid #f8fafc;">
            <h3 class="font-display" style="font-size:15px;font-weight:700;color:#0f172a;">💳 Payment History</h3>
        </div>
        @if($payments->isEmpty())
            <div style="padding:48px;text-align:center;"><p style="font-size:14px;color:#94a3b8;">No payments recorded yet.</p></div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#fafafa;">
                            <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Receipt #</th>
                            <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Date</th>
                            <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Amount</th>
                            <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Method</th>
                            <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Status</th>
                            <th style="padding:12px 20px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pay)
                        <tr style="border-top:1px solid #f8fafc;">
                            <td style="padding:13px 20px;font-size:13px;font-weight:700;color:#0f172a;">{{ $pay->receipt_number }}</td>
                            <td style="padding:13px 20px;font-size:13px;color:#475569;">{{ $pay->payment_date->format('M d, Y') }}</td>
                            <td style="padding:13px 20px;font-size:14px;font-weight:700;color:#059669;">₱{{ number_format($pay->amount,2) }}</td>
                            <td style="padding:13px 20px;">
                                <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;background:#f1f5f9;color:#475569;">{{ $pay->payment_method_label }}</span>
                            </td>
                            <td style="padding:13px 20px;">
                                @if($pay->approval_status === 'approved')
                                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;background:#ecfdf5;color:#059669;">Approved</span>
                                @elseif($pay->approval_status === 'rejected')
                                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;background:#fef2f2;color:#dc2626;">Rejected</span>
                                @else
                                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;background:#fff7ed;color:#c2410c;">Pending Review</span>
                                @endif
                            </td>
                            <td style="padding:13px 20px;text-align:center;">
                                <button onclick="printReceipt({{ $pay->id }})"
                                    style="display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:10px;border:1.5px solid #d1fae5;background:#ecfdf5;color:#059669;font-size:11px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all .2s;"
                                    onmouseover="this.style.background='#d1fae5'" onmouseout="this.style.background='#ecfdf5'">
                                    <svg style="width:12px;height:12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    Receipt
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($payments->hasPages())
            <div style="padding:14px 20px;border-top:1px solid #f8fafc;">{{ $payments->links() }}</div>
            @endif
        @endif
    </div>

    {{-- How to Pay via GCash & Submit Payment Proof --}}
    <div>
        @include('client.partials.gcash-guide', ['gcash' => $gcash, 'context' => 'payments'])

        <div style="background:white;border-radius:18px;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,.03);padding:22px;">
            <h3 class="font-display" style="font-size:15px;font-weight:700;color:#0f172a;margin-bottom:16px;">📤 Pay Invoice / Submit Proof</h3>

            @if($unpaid->isEmpty())
                <div style="padding:20px;background:#f0fdf4;border-radius:12px;text-align:center;">
                    <p style="font-size:13px;color:#059669;font-weight:600;">✅ No outstanding invoices!</p>
                </div>
            @else
                @if(!empty($gcash['enabled']) && !empty($gcash['paymongo_configured']))
                <form method="POST" action="{{ route('portal.payments.gcashCheckout') }}" style="margin-bottom:18px;padding:14px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;">
                    @csrf
                    <p style="font-size:12px;font-weight:700;color:#1e3a8a;margin:0 0 8px;">Instant Online GCash Checkout</p>
                    <div style="margin-bottom:10px;">
                        <select name="billing_id" required style="width:100%;padding:9px 12px;border:1.5px solid #bfdbfe;border-radius:10px;font-size:12px;background:white;">
                            @foreach($unpaid as $bill)
                                <option value="{{ $bill->id }}">{{ $bill->invoice_number }} — ₱{{ number_format($bill->total_amount,2) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" style="width:100%;padding:11px;background:linear-gradient(135deg,#007dfe,#0055cc);color:white;border:none;border-radius:12px;font-size:13px;font-weight:700;cursor:pointer;">
                        Pay Online with GCash &rarr;
                    </button>
                </form>
                @endif

                <form method="POST" action="{{ route('portal.payments.proof') }}" enctype="multipart/form-data">
                    @csrf
                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Select Invoice</label>
                        <select name="billing_id" required style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:13px;font-family:'DM Sans',sans-serif;outline:none;">
                            <option value="">-- Select Invoice --</option>
                            @foreach($unpaid as $bill)
                                <option value="{{ $bill->id }}">{{ $bill->invoice_number }} — ₱{{ number_format($bill->total_amount,2) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">Payment Method</label>
                        <select name="method" required style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:13px;font-family:'DM Sans',sans-serif;outline:none;">
                            <option value="gcash">GCash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                            <option value="paymaya">PayMaya</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">GCash Reference / Transaction #</label>
                        <input type="text" name="reference" placeholder="e.g. 0012345678901" style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:13px;font-family:'DM Sans',sans-serif;outline:none;box-sizing:border-box;">
                    </div>
                    <div style="margin-bottom:18px;">
                        <label style="display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px;">GCash Proof / Receipt Screenshot</label>
                        <input type="file" name="proof" accept="image/*" required style="width:100%;padding:10px 12px;border:1.5px dashed #bfdbfe;border-radius:12px;font-size:13px;font-family:'DM Sans',sans-serif;background:#eff6ff;box-sizing:border-box;">
                    </div>
                    <button type="submit" style="width:100%;padding:12px;background:linear-gradient(135deg,#059669,#047857);color:white;border:none;border-radius:14px;font-size:13px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;">
                        Submit Payment Proof
                    </button>
                    @error('proof')<p style="color:#dc2626;font-size:12px;margin-top:6px;">{{ $message }}</p>@enderror
                </form>
            @endif
        </div>
    </div>
</div>

{{-- Receipt data as JSON --}}
<script>
const RECEIPTS = {
    @foreach($payments as $pay)
    @php
        $b = $pay->billing;
        $planName = $b?->subscriptionRate?->plan_name ?? ($client->subscriptionRate?->plan_name ?? 'N/A');
        $planSpeed = $b?->subscriptionRate?->speed ?? ($client->subscriptionRate?->speed ?? '');
        $billingMonth = $b?->billing_date ? $b->billing_date->format('F Y') : ($pay->payment_date ? $pay->payment_date->format('F Y') : 'N/A');
    @endphp
    {{ $pay->id }}: {
        receipt_number:  @json($pay->receipt_number),
        payment_date:    @json($pay->payment_date->format('F d, Y')),
        amount:          "{{ number_format($pay->amount, 2) }}",
        total_paid:      "{{ number_format((float) ($pay->total_paid ?? $pay->amount), 2) }}",
        change_amount:   "{{ number_format((float) ($pay->change_amount ?? 0), 2) }}",
        method:          @json($pay->payment_method_label),
        reference:       @json($pay->payment_reference ?? ''),
        approval_status: @json($pay->approval_status ?? 'approved'),
        recorded_by:     @json($pay->user?->name ?? 'System'),
        invoice_no:      @json($b?->invoice_number ?? 'N/A'),
        billing_month:   @json($billingMonth),
        billing_date:    @json($b?->billing_date ? $b->billing_date->format('F d, Y') : 'N/A'),
        due_date:        @json($b?->due_date ? $b->due_date->format('F d, Y') : 'N/A'),
        plan:            @json($planName),
        speed:           @json($planSpeed),
        base_amount:     "{{ number_format((float) ($b?->amount ?? $pay->amount), 2) }}",
        tax_amount:      "{{ number_format((float) ($b?->tax_amount ?? 0), 2) }}",
        discount_amount: "{{ number_format((float) ($b?->discount_amount ?? 0), 2) }}",
        penalty_amount:  "{{ number_format((float) ($b?->penalty_amount ?? 0), 2) }}",
        invoice_total:   "{{ number_format((float) ($b?->total_amount ?? $pay->amount), 2) }}",
        notes:           @json($pay->notes ?? ''),
        client_name:     @json($client->name),
        pppoe_name:      @json($client->pppoe_name ?? ''),
        client_address:  @json($client->address ?? ''),
        barangay:        @json($client->barangay ?? ''),
        nap_box:         @json($client->nap_box ?? ''),
        client_phone:    @json($client->phone_number ?? ''),
        client_email:    @json($client->email ?? ''),
        account_no:      "{{ str_pad($client->id, 6, '0', STR_PAD_LEFT) }}",
    },
    @endforeach
};

const APP_NAME = @json(config('app.name'));
const PRINTED_AT = "{{ now()->format('F d, Y h:i A') }}";

function escHtml(v) {
    return String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function printReceipt(id) {
    const r = RECEIPTS[id];
    if (!r) return;

    const isPending = r.approval_status === 'pending';
    const isRejected = r.approval_status === 'rejected';
    const badgeBg = isRejected ? '#fef2f2' : (isPending ? '#fffbeb' : '#f0fdf4');
    const badgeColor = isRejected ? '#dc2626' : (isPending ? '#d97706' : '#059669');
    const badgeText = isRejected ? 'Payment Rejected' : (isPending ? 'Pending Verification' : 'Payment Confirmed');

    const statementText = isPending
        ? `This acknowledges that <strong>${escHtml(r.client_name)}</strong> (Account #${escHtml(r.account_no)}) submitted payment proof of <strong>₱${escHtml(r.amount)}</strong> for the billing month of <strong>${escHtml(r.billing_month)}</strong> (${escHtml(r.plan)}, Invoice #${escHtml(r.invoice_no)}) via <strong>${escHtml(r.method)}</strong> on <strong>${escHtml(r.payment_date)}</strong>, currently awaiting administrator verification.`
        : (isRejected
            ? `This record notes that the submitted payment of <strong>₱${escHtml(r.amount)}</strong> for the month of <strong>${escHtml(r.billing_month)}</strong> (Invoice #${escHtml(r.invoice_no)}) was rejected.`
            : `This is to certify that <strong>${escHtml(r.client_name)}</strong> (Account #${escHtml(r.account_no)}) has <strong>successfully paid</strong> the internet subscription bill for the month of <strong>${escHtml(r.billing_month)}</strong> (${escHtml(r.plan)}${r.speed ? ' — ' + escHtml(r.speed) : ''}, Invoice #${escHtml(r.invoice_no)}) in the amount of <strong>₱${escHtml(r.amount)}</strong> via <strong>${escHtml(r.method)}</strong> on <strong>${escHtml(r.payment_date)}</strong>.`);

    document.getElementById('receipt-print-area').innerHTML = `
    <div style="font-family:'Segoe UI',Arial,sans-serif;max-width:720px;margin:0 auto;padding:12px 18px;color:#1e293b;break-inside:avoid;page-break-inside:avoid;">

        <!-- Header -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
            <div>
                <h1 style="font-size:20px;font-weight:800;color:#0f172a;margin:0 0 2px;">${escHtml(APP_NAME)}</h1>
                <p style="font-size:11px;color:#64748b;margin:0;">Internet Service Provider — Official Payment Receipt</p>
                <p style="font-size:11px;color:#059669;font-weight:700;margin:3px 0 0;">Billing Month Paid: ${escHtml(r.billing_month)}</p>
            </div>
            <div style="text-align:right;">
                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;">Official Receipt #</div>
                <div style="font-size:15px;font-weight:800;color:#064e3b;margin:1px 0 4px;">${escHtml(r.receipt_number)}</div>
                <div style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;background:${badgeBg};color:${badgeColor};">${badgeText}</div>
            </div>
        </div>

        <!-- Divider -->
        <div style="height:2px;background:linear-gradient(90deg,#059669,#34d399,transparent);margin-bottom:10px;border-radius:2px;"></div>

        <!-- Payment Statement -->
        <div style="background:${badgeBg};border:1px solid ${isPending ? '#fde68a' : (isRejected ? '#fecaca' : '#86efac')};border-radius:10px;padding:10px 14px;margin-bottom:10px;">
            <p style="font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:${badgeColor};margin:0 0 3px;">Official Payment Statement</p>
            <p style="font-size:11.5px;line-height:1.45;color:#0f172a;margin:0;">${statementText}</p>
        </div>

        <!-- Client Info + Receipt Metadata -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;margin-bottom:10px;">
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Received From</p>
                <p style="font-size:12.5px;font-weight:700;color:#0f172a;margin:0 0 2px;">${escHtml(r.client_name)}</p>
                <p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Account #:</strong> ${escHtml(r.account_no)}</p>
                ${r.pppoe_name     ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>PPPoE:</strong> ${escHtml(r.pppoe_name)}</p>` : ''}
                ${r.barangay       ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Barangay:</strong> ${escHtml(r.barangay)}</p>` : ''}
                ${r.client_address ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Address:</strong> ${escHtml(r.client_address)}</p>` : ''}
                ${r.client_phone   ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Phone:</strong> ${escHtml(r.client_phone)}</p>` : ''}
                ${r.client_email   ? `<p style="font-size:11px;color:#475569;margin:0;"><strong>Email:</strong> ${escHtml(r.client_email)}</p>` : ''}
            </div>
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Transaction Details</p>
                <table style="width:100%;border-collapse:collapse;font-size:11px;">
                    <tr><td style="padding:1.5px 0;color:#64748b;">Payment Date</td><td style="text-align:right;font-weight:700;color:#0f172a;">${escHtml(r.payment_date)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Billing Month</td><td style="text-align:right;font-weight:700;color:#0f172a;">${escHtml(r.billing_month)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Invoice #</td><td style="text-align:right;font-weight:600;color:#0f172a;">${escHtml(r.invoice_no)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Plan</td><td style="text-align:right;font-weight:600;color:#0f172a;">${escHtml(r.plan)}${r.speed ? ` (${escHtml(r.speed)})` : ''}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Method</td><td style="text-align:right;font-weight:600;color:#0f172a;">${escHtml(r.method)}</td></tr>
                    ${r.reference ? `<tr><td style="padding:1.5px 0;color:#64748b;">Reference #</td><td style="text-align:right;font-weight:600;color:#0f172a;">${escHtml(r.reference)}</td></tr>` : ''}
                    <tr><td style="padding:1.5px 0;color:#64748b;">Processed By</td><td style="text-align:right;font-weight:600;color:#0f172a;">${escHtml(r.recorded_by)}</td></tr>
                </table>
            </div>
        </div>

        <!-- Detailed Breakdown -->
        <table style="width:100%;border-collapse:collapse;margin-bottom:10px;font-size:11.5px;border:1px solid #e2e8f0;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th style="padding:6px 10px;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#64748b;">Breakdown Item</th>
                    <th style="padding:6px 10px;text-align:right;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#64748b;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-top:1px solid #e2e8f0;">
                    <td style="padding:5px 10px;color:#0f172a;">Base Plan Fee — ${escHtml(r.plan)} (${escHtml(r.billing_month)})</td>
                    <td style="padding:5px 10px;text-align:right;font-weight:600;color:#0f172a;">₱${escHtml(r.base_amount)}</td>
                </tr>
                ${parseFloat(r.tax_amount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#64748b;">Tax</td>
                    <td style="padding:5px 10px;text-align:right;color:#64748b;">₱${escHtml(r.tax_amount)}</td>
                </tr>` : ''}
                ${parseFloat(r.discount_amount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#059669;">Discount</td>
                    <td style="padding:5px 10px;text-align:right;color:#059669;">−₱${escHtml(r.discount_amount)}</td>
                </tr>` : ''}
                ${parseFloat(r.penalty_amount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#dc2626;font-weight:600;">Delayed Payment Penalty</td>
                    <td style="padding:5px 10px;text-align:right;color:#dc2626;font-weight:600;">+₱${escHtml(r.penalty_amount)}</td>
                </tr>` : ''}
                <tr style="border-top:1px solid #e2e8f0;background:#f8fafc;">
                    <td style="padding:5px 10px;font-weight:700;color:#0f172a;">Invoice Total (Due Date: ${escHtml(r.due_date)})</td>
                    <td style="padding:5px 10px;text-align:right;font-weight:700;color:#0f172a;">₱${escHtml(r.invoice_total)}</td>
                </tr>
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#475569;">Tendered / Total Paid</td>
                    <td style="padding:5px 10px;text-align:right;font-weight:600;color:#0f172a;">₱${escHtml(r.total_paid)}</td>
                </tr>
                ${parseFloat(r.change_amount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#475569;">Change</td>
                    <td style="padding:5px 10px;text-align:right;color:#475569;">₱${escHtml(r.change_amount)}</td>
                </tr>` : ''}
            </tbody>
        </table>

        <!-- Amount Paid -->
        <div style="background:linear-gradient(135deg,#059669,#047857);border-radius:10px;padding:10px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <span style="color:rgba(255,255,255,.85);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;">Total Official Amount Settled</span>
            <span style="color:white;font-size:20px;font-weight:800;">₱${escHtml(r.amount)}</span>
        </div>

        ${r.notes ? `<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 12px;margin-bottom:10px;"><p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin:0 0 2px;">Receipt Notes</p><p style="font-size:11px;color:#475569;margin:0;">${escHtml(r.notes)}</p></div>` : ''}

        <!-- Footer -->
        <div style="border-top:1px solid #e2e8f0;padding-top:8px;text-align:center;">
            <p style="font-size:10px;color:#64748b;margin:0 0 2px;">Thank you for your payment, ${escHtml(r.client_name)}! Printed on ${PRINTED_AT}.</p>
            <p style="font-size:9.5px;color:#94a3b8;margin:0;">This is an official computer-generated payment receipt from ${escHtml(APP_NAME)}.</p>
        </div>
    </div>`;

    window.print();
}
</script>
@endsection
