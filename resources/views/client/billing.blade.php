@extends('client.layout')
@section('title', 'Billing & Invoices')
@section('page-title', 'Billing & Invoices')
@section('page-subtitle', 'View all your invoices and payment status')

@section('styles')
@media print {
    @page { margin: 8mm; }
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    html, body { margin: 0 !important; padding: 0 !important; background: #ffffff !important; }
    body > *:not(#invoice-print-area) { display: none !important; }
    #invoice-print-area { display: block !important; position: static !important; width: 100% !important; break-inside: avoid; page-break-inside: avoid; }
}
#invoice-print-area { display: none; }
@endsection

@section('print-area')
<div id="invoice-print-area"></div>
@endsection

@section('content')

{{-- Top Summary + Advance Payment Bar --}}
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;background:white;border-radius:18px;padding:18px 24px;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,.03);margin-bottom:20px;">
    <div>
        <h3 class="font-display" style="font-size:16px;font-weight:800;color:#0f172a;margin:0;">Monthly Bills (Grouped by Year)</h3>
        <p style="font-size:12px;color:#64748b;margin:4px 0 0;">
            View every month per year, check any delay penalty fees, or pay upcoming months early.
        </p>
    </div>
    @if(!empty($advanceMonths) && $advanceMonths->isNotEmpty() && $client->status === 'active')
    <button type="button" onclick="openAdvancePayModal(1)"
        style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:12px;border:none;background:linear-gradient(135deg,#007dfe,#0055cc);color:white;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 4px 12px rgba(0,125,254,.25);">
        &#9889; Advance Payment (Pay Early)
    </button>
    @endif
</div>

{{-- Yearly Grouped Monthly Bills --}}
<div style="display:flex;flex-direction:column;gap:20px;">
@foreach($yearlyBills as $yearGroup)
<div style="background:white;border-radius:18px;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,.03);overflow:hidden;">
    <div style="padding:16px 24px;border-bottom:1px solid #f1f5f9;background:#f8fafc;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span class="font-display" style="font-size:15px;font-weight:800;padding:4px 14px;border-radius:10px;background:#0f172a;color:white;">{{ $yearGroup['year'] }}</span>
            <span style="font-size:12px;color:#64748b;font-weight:600;">{{ $yearGroup['paid_count'] }} / {{ $yearGroup['billed_count'] }} billed month(s) paid</span>
        </div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:12px;font-weight:700;">
            <span style="color:#059669;">Paid: ₱{{ number_format($yearGroup['paid_total'], 2) }}</span>
            @if($yearGroup['penalty_total'] > 0)
                <span style="color:#dc2626;background:#fef2f2;border:1px solid #fecaca;padding:2px 10px;border-radius:20px;">Delay Penalties: +₱{{ number_format($yearGroup['penalty_total'], 2) }}</span>
            @endif
            <span style="color:#b45309;">Balance: ₱{{ number_format($yearGroup['unpaid_total'], 2) }}</span>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#fafafa;">
                    <th style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Month</th>
                    <th style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Invoice #</th>
                    <th style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Due Date</th>
                    <th style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Amount &amp; Penalty</th>
                    <th style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Status</th>
                    <th style="padding:11px 20px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;">Action</th>
                </tr>
            </thead>
            <tbody>
                @php $advIndex = 0; @endphp
                @foreach($yearGroup['months'] as $slot)
                    @if($slot['has_bill'])
                        @foreach($slot['billings'] as $bill)
                        @php
                            $c = $bill->status_color;
                            $pen = (float) ($bill->penalty_amount ?? 0);
                            $hasPendingPayment = $bill->payments->where('approval_status', 'pending')->isNotEmpty();
                        @endphp
                        <tr style="border-top:1px solid #f1f5f9;{{ $bill->status === 'overdue' ? 'background:#fff5f5;' : '' }}">
                            <td style="padding:13px 20px;font-size:13px;font-weight:700;color:#0f172a;">
                                {{ $slot['month_name'] }}
                                @if($slot['is_future'])
                                    <span style="margin-left:6px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">Advance</span>
                                @elseif($slot['is_current_month'])
                                    <span style="margin-left:6px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:#fef3c7;color:#b45309;">Current</span>
                                @endif
                            </td>
                            <td style="padding:13px 20px;">
                                <span style="font-size:13px;font-weight:700;color:#0f172a;">{{ $bill->invoice_number }}</span>
                                <span style="display:block;font-size:11px;color:#64748b;">{{ ucfirst($bill->billing_type) }}</span>
                            </td>
                            <td style="padding:13px 20px;font-size:13px;color:{{ $bill->due_date->isPast() && $bill->status !== 'paid' ? '#dc2626' : '#475569' }};font-weight:{{ $bill->due_date->isPast() && $bill->status !== 'paid' ? '700' : '400' }};">
                                {{ $bill->due_date->format('M d, Y') }}
                            </td>
                            <td style="padding:13px 20px;">
                                <span style="font-size:14px;font-weight:800;color:#0f172a;">₱{{ number_format($bill->total_amount, 2) }}</span>
                                @if($pen > 0)
                                    <span style="display:block;font-size:11px;font-weight:700;color:#dc2626;">Base ₱{{ number_format($bill->amount, 2) }} + ₱{{ number_format($pen, 2) }} Delay Penalty</span>
                                @endif
                            </td>
                            <td style="padding:13px 20px;">
                                @if($hasPendingPayment)
                                    <span style="font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;display:inline-block;background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;">⏳ Pending Approval</span>
                                @else
                                    <span class="{{ $c['bg'] }} {{ $c['text'] }}" style="font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;display:inline-block;">{{ $c['label'] }}</span>
                                @endif
                            </td>
                            <td style="padding:13px 20px;text-align:center;">
                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                    <button onclick="printInvoice({{ $bill->id }})"
                                        style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:10px;border:1.5px solid #e0e7ff;background:#eef2ff;color:#4338ca;font-size:11px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                        Print
                                    </button>
                                    @if(!in_array($bill->status, ['paid', 'cancelled']) && !$hasPendingPayment)
                                    <button onclick="openPayModal({{ $bill->id }}, '{{ $bill->invoice_number }}', '{{ number_format($bill->total_amount,2) }}')"
                                        style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:10px;border:1.5px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                        Pay via GCash
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    @else
                        @php
                            $slotPos = $slot['can_advance_pay'] ? $advanceMonths->search(fn($m) => $m['key'] === $slot['key']) : false;
                            $monthsNeeded = $slotPos !== false ? ($slotPos + 1) : null;
                        @endphp
                        <tr style="border-top:1px solid #f8fafc;background:#fafafa;color:#94a3b8;">
                            <td style="padding:10px 20px;font-size:12px;font-weight:600;color:#64748b;">{{ $slot['month_name'] }}</td>
                            <td style="padding:10px 20px;font-size:12px;" colspan="3">
                                @if($slot['is_before_start'])
                                    Pre-subscription month
                                @elseif($slot['is_future'])
                                    Upcoming month — ₱{{ number_format($monthlyFee, 2) }}/mo
                                @else
                                    No invoice generated
                                @endif
                            </td>
                            <td style="padding:10px 20px;">
                                <span style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;background:#f1f5f9;color:#64748b;">
                                    {{ $slot['is_before_start'] ? 'N/A' : 'Upcoming' }}
                                </span>
                            </td>
                            <td style="padding:10px 20px;text-align:center;">
                                @if($monthsNeeded && $monthsNeeded <= 12)
                                    <button type="button" onclick="openAdvancePayModal({{ $monthsNeeded }})"
                                        style="padding:5px 12px;border-radius:10px;border:1px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700;cursor:pointer;">
                                        Advance Pay
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endforeach
</div>

{{-- Invoice data embedded as JSON for JS --}}
<script>
const INVOICES = {
    @foreach($client->billings as $bill)
    @php
        $latestPay = $bill->payments->where('approval_status', 'approved')->sortByDesc('payment_date')->first()
            ?? $bill->payments->sortByDesc('id')->first();
        $billMonthLabel = $bill->billing_date ? $bill->billing_date->format('F Y') : 'N/A';
        $methodLabel = $latestPay?->payment_method_label
            ?? ($bill->payment_method ? ucwords(str_replace('_', ' ', $bill->payment_method)) : '');
        $refLabel = $latestPay?->payment_reference ?: ($bill->payment_reference ?? '');
        $payList = $bill->payments->sortByDesc('id')->values()->map(fn($p) => [
            'receipt_number'  => $p->receipt_number,
            'payment_date'    => $p->payment_date ? $p->payment_date->format('F d, Y') : 'N/A',
            'method'          => $p->payment_method_label,
            'reference'       => $p->payment_reference ?? '',
            'amount'          => number_format($p->amount, 2),
            'approval_status' => ucfirst($p->approval_status ?? 'approved'),
        ])->all();
    @endphp
    {{ $bill->id }}: {
        invoice_number:    @json($bill->invoice_number),
        billing_month:     @json($billMonthLabel),
        billing_date:      @json($bill->billing_date ? $bill->billing_date->format('F d, Y') : 'N/A'),
        due_date:          @json($bill->due_date ? $bill->due_date->format('F d, Y') : 'N/A'),
        billing_type:      @json(ucfirst($bill->billing_type)),
        status:            @json($bill->status_color['label']),
        status_raw:        @json($bill->status),
        status_color:      @json($bill->status === 'paid' ? '#059669' : ($bill->status === 'overdue' ? '#dc2626' : '#d97706')),
        amount:            "{{ number_format($bill->amount, 2) }}",
        tax_amount:        "{{ number_format($bill->tax_amount, 2) }}",
        discount:          "{{ number_format($bill->discount_amount, 2) }}",
        penalty:           "{{ number_format((float) ($bill->penalty_amount ?? 0), 2) }}",
        total:             "{{ number_format($bill->total_amount, 2) }}",
        plan:              @json($bill->subscriptionRate->plan_name ?? ($client->subscriptionRate->plan_name ?? 'N/A')),
        speed:             @json($bill->subscriptionRate->speed ?? ($client->subscriptionRate->speed ?? '')),
        notes:             @json($bill->notes ?? ''),
        paid_date:         @json($bill->paid_date ? $bill->paid_date->format('F d, Y') : ''),
        payment_method:    @json($methodLabel),
        payment_reference: @json($refLabel),
        receipt_number:    @json($latestPay?->receipt_number ?? ''),
        payments:          @json($payList),
        client_name:       @json($client->name),
        pppoe_name:        @json($client->pppoe_name ?? ''),
        client_address:    @json($client->address ?? ''),
        barangay:          @json($client->barangay ?? ''),
        nap_box:           @json($client->nap_box ?? ''),
        client_phone:      @json($client->phone_number ?? ''),
        client_email:      @json($client->email ?? ''),
        account_no:        "{{ str_pad($client->id, 6, '0', STR_PAD_LEFT) }}",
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

function printInvoice(id) {
    const inv = INVOICES[id];
    if (!inv) return;

    const isPaid = inv.status_raw === 'paid';
    const statusBg = isPaid ? '#dcfce7' : (inv.status_raw === 'overdue' ? '#fee2e2' : '#fef3c7');
    const paidDetailParts = [];
    if (inv.payment_method) paidDetailParts.push(`via ${escHtml(inv.payment_method)}`);
    if (inv.paid_date) paidDetailParts.push(`on ${escHtml(inv.paid_date)}`);
    const paidDetailSuffix = paidDetailParts.length ? ` ${paidDetailParts.join(' ')}` : '';
    const refSentence = [
        inv.receipt_number ? `Official Receipt #: ${escHtml(inv.receipt_number)}` : '',
        inv.payment_reference ? `Reference #: ${escHtml(inv.payment_reference)}` : '',
    ].filter(Boolean).join(' | ');

        const statementBox = isPaid
            ? `<div style="background:#f0fdf4;border:1px solid #86efac;border-radius:10px;padding:10px 14px;margin-bottom:10px;">
                <p style="font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:#047857;margin:0 0 3px;">Payment Confirmation Statement</p>
                <p style="font-size:11.5px;line-height:1.45;color:#064e3b;margin:0;">
                    This statement confirms that <strong>${escHtml(inv.client_name)}</strong> (Account #${escHtml(inv.account_no)}) has <strong>successfully paid</strong> the internet subscription bill for the month of <strong>${escHtml(inv.billing_month)}</strong> (${escHtml(inv.plan)}${inv.speed ? ' — ' + escHtml(inv.speed) : ''}, Invoice #${escHtml(inv.invoice_number)}) in the amount of <strong>₱${escHtml(inv.total)}</strong>${paidDetailSuffix}.
                </p>
                ${refSentence ? `<p style="font-size:10px;color:#047857;font-weight:700;margin:4px 0 0;">${refSentence}</p>` : ''}
           </div>`
            : `<div style="background:${inv.status_raw === 'overdue' ? '#fef2f2' : '#fffbeb'};border:1px solid ${inv.status_raw === 'overdue' ? '#fca5a5' : '#fde68a'};border-radius:10px;padding:10px 14px;margin-bottom:10px;">
                <p style="font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:${inv.status_raw === 'overdue' ? '#b91c1c' : '#b45309'};margin:0 0 3px;">Billing Statement Notice — ${escHtml(inv.status)}</p>
                <p style="font-size:11.5px;line-height:1.45;color:#1e293b;margin:0;">
                    This billing statement is issued to <strong>${escHtml(inv.client_name)}</strong> (Account #${escHtml(inv.account_no)}) for the billing month of <strong>${escHtml(inv.billing_month)}</strong> (${escHtml(inv.plan)}, Invoice #${escHtml(inv.invoice_number)}), with a total balance of <strong>₱${escHtml(inv.total)}</strong> due on <strong>${escHtml(inv.due_date)}</strong>.
                </p>
           </div>`;

    const paymentsHtml = (inv.payments && inv.payments.length > 0)
        ? `<div style="margin-bottom:10px;">
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Payment Transaction Record</p>
                <table style="width:100%;border-collapse:collapse;font-size:10.5px;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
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
                        ${inv.payments.map(p => `
                        <tr style="border-top:1px solid #e2e8f0;">
                            <td style="padding:4px 8px;font-weight:700;color:#0f172a;">${escHtml(p.receipt_number)}</td>
                            <td style="padding:4px 8px;color:#475569;">${escHtml(p.payment_date)}</td>
                            <td style="padding:4px 8px;color:#475569;">${escHtml(p.method)}${p.reference ? ` (${escHtml(p.reference)})` : ''}</td>
                            <td style="padding:4px 8px;color:#059669;font-weight:700;">${escHtml(p.approval_status)}</td>
                            <td style="padding:4px 8px;text-align:right;font-weight:700;color:#0f172a;">₱${escHtml(p.amount)}</td>
                        </tr>`).join('')}
                    </tbody>
                </table>
           </div>`
        : '';

    document.getElementById('invoice-print-area').innerHTML = `
    <div style="font-family:'Segoe UI',Arial,sans-serif;max-width:740px;margin:0 auto;padding:12px 18px;color:#1e293b;break-inside:avoid;page-break-inside:avoid;">

        <!-- Header -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
            <div>
                <h1 style="font-size:20px;font-weight:800;color:#0f172a;margin:0 0 2px;">${escHtml(APP_NAME)}</h1>
                <p style="font-size:11px;color:#64748b;margin:0;">Internet Service Provider — Detailed Billing Invoice & Statement</p>
                <p style="font-size:11px;color:#0f172a;font-weight:700;margin:3px 0 0;">Billing Month Covered: ${escHtml(inv.billing_month)}</p>
            </div>
            <div style="text-align:right;">
                <div style="font-size:16px;font-weight:800;color:#dc2626;margin-bottom:2px;">BILLING INVOICE</div>
                <div style="font-size:13px;font-weight:700;color:#0f172a;">${escHtml(inv.invoice_number)}</div>
                <div style="display:inline-block;margin-top:4px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;background:${statusBg};color:${inv.status_color};">${escHtml(inv.status)}</div>
            </div>
        </div>

        <!-- Divider -->
        <div style="height:2px;background:linear-gradient(90deg,#dc2626,#f87171,transparent);margin-bottom:10px;border-radius:2px;"></div>

        ${statementBox}

        <!-- Bill To + Details -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;">
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Subscriber Information</p>
                <p style="font-size:12.5px;font-weight:700;color:#0f172a;margin:0 0 2px;">${escHtml(inv.client_name)}</p>
                <p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Account #:</strong> ${escHtml(inv.account_no)}</p>
                ${inv.pppoe_name     ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>PPPoE Username:</strong> ${escHtml(inv.pppoe_name)}</p>` : ''}
                ${inv.barangay       ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Barangay:</strong> ${escHtml(inv.barangay)}${inv.nap_box ? ` (NAP: ${escHtml(inv.nap_box)})` : ''}</p>` : ''}
                ${inv.client_address ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Address:</strong> ${escHtml(inv.client_address)}</p>` : ''}
                ${inv.client_phone   ? `<p style="font-size:11px;color:#475569;margin:0 0 1px;"><strong>Contact:</strong> ${escHtml(inv.client_phone)}</p>` : ''}
                ${inv.client_email   ? `<p style="font-size:11px;color:#475569;margin:0;"><strong>Email:</strong> ${escHtml(inv.client_email)}</p>` : ''}
            </div>
            <div>
                <p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#64748b;margin:0 0 4px;">Statement Details</p>
                <table style="font-size:11px;width:100%;border-collapse:collapse;">
                    <tr><td style="padding:1.5px 0;color:#64748b;width:110px;">Billing Month</td><td style="font-weight:700;color:#0f172a;">${escHtml(inv.billing_month)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Billing Date</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.billing_date)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Due Date</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.due_date)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Billing Type</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.billing_type)}</td></tr>
                    <tr><td style="padding:1.5px 0;color:#64748b;">Service Plan</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.plan)}${inv.speed ? ` (${escHtml(inv.speed)})` : ''}</td></tr>
                    ${inv.paid_date ? `<tr><td style="padding:1.5px 0;color:#64748b;">Paid Date</td><td style="font-weight:700;color:#059669;">${escHtml(inv.paid_date)}</td></tr>` : ''}
                    ${inv.payment_method ? `<tr><td style="padding:1.5px 0;color:#64748b;">Method</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.payment_method)}</td></tr>` : ''}
                    ${inv.receipt_number ? `<tr><td style="padding:1.5px 0;color:#64748b;">Receipt #</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.receipt_number)}</td></tr>` : ''}
                    ${inv.payment_reference ? `<tr><td style="padding:1.5px 0;color:#64748b;">Reference #</td><td style="font-weight:600;color:#0f172a;">${escHtml(inv.payment_reference)}</td></tr>` : ''}
                </table>
            </div>
        </div>

        <!-- Line Items -->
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
                        <strong>Monthly Internet Service — ${escHtml(inv.plan)}</strong>
                        <span style="font-size:10.5px;color:#64748b;margin-left:6px;">(${escHtml(inv.billing_month)}${inv.speed ? ` · ${escHtml(inv.speed)}` : ''})</span>
                    </td>
                    <td style="padding:6px 10px;text-align:right;font-weight:600;color:#0f172a;">₱${escHtml(inv.amount)}</td>
                </tr>
                ${parseFloat(inv.tax_amount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#64748b;">Applicable Tax / VAT</td>
                    <td style="padding:5px 10px;text-align:right;color:#64748b;">₱${escHtml(inv.tax_amount)}</td>
                </tr>` : ''}
                ${parseFloat(inv.discount.replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#059669;">Promotional / Billing Discount</td>
                    <td style="padding:5px 10px;text-align:right;color:#059669;font-weight:600;">−₱${escHtml(inv.discount)}</td>
                </tr>` : ''}
                ${parseFloat((inv.penalty || '0').replace(/,/g,'')) > 0 ? `
                <tr style="border-top:1px solid #f1f5f9;">
                    <td style="padding:5px 10px;color:#dc2626;font-weight:700;">Delayed Payment Extra Penalty</td>
                    <td style="padding:5px 10px;text-align:right;color:#dc2626;font-weight:700;">+₱${escHtml(inv.penalty)}</td>
                </tr>` : ''}
            </tbody>
        </table>

        ${paymentsHtml}

        <!-- Total -->
        <div style="background:linear-gradient(135deg,#0f172a,#1e293b);border-radius:10px;padding:10px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <span style="color:rgba(255,255,255,.85);font-size:12px;font-weight:600;">${isPaid ? 'Total Amount Paid' : 'Total Amount Due'}</span>
            <span style="color:white;font-size:20px;font-weight:800;">₱${escHtml(inv.total)}</span>
        </div>

        ${inv.notes ? `<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 12px;margin-bottom:10px;"><p style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin:0 0 2px;">Statement Notes</p><p style="font-size:11px;color:#475569;margin:0;">${escHtml(inv.notes)}</p></div>` : ''}

        <!-- Footer -->
        <div style="border-top:1px solid #e2e8f0;padding-top:8px;text-align:center;">
            <p style="font-size:10px;color:#64748b;margin:0 0 2px;">Thank you for choosing ${escHtml(APP_NAME)}! Printed on ${PRINTED_AT}.</p>
            <p style="font-size:9.5px;color:#94a3b8;margin:0;">This is an official computer-generated billing invoice and payment statement. For inquiries, contact our support team.</p>
        </div>
    </div>`;

    window.print();
}
</script>

{{-- Pay Now Modal --}}
<div id="pay-modal" style="display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.55);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:16px;overflow-y:auto;" onclick="if(event.target===this)closePayModal()">
    <div style="background:white;border-radius:20px;box-shadow:0 24px 80px rgba(0,0,0,.18);width:100%;max-width:500px;margin:auto;max-height:92vh;overflow-y:auto;animation:payModalPop .25s cubic-bezier(0.2,0.9,0.4,1.1) both;">
        <div style="background:linear-gradient(135deg,#007dfe,#0055cc);border-radius:20px 20px 0 0;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <p style="color:white;font-weight:800;font-size:16px;font-family:'Syne',sans-serif;margin:0;">&#128179; Pay Invoice via GCash</p>
                <p id="pay-modal-invoice" style="color:rgba(255,255,255,.85);font-size:12px;margin:3px 0 0;"></p>
            </div>
            <button type="button" onclick="closePayModal()" style="background:rgba(255,255,255,.2);border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;color:white;font-size:18px;display:flex;align-items:center;justify-content:center;">&times;</button>
        </div>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;margin:18px 24px 0;border-radius:12px;padding:12px 18px;display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:12px;font-weight:600;color:#15803d;">Exact Amount to Pay</span>
            <span id="pay-modal-amount" style="font-size:22px;font-weight:800;color:#15803d;"></span>
        </div>

        @if(!empty($gcash['enabled']) && !empty($gcash['paymongo_configured']))
        <form method="POST" action="{{ route('portal.payments.gcashCheckout') }}" style="padding:14px 24px 0;">
            @csrf
            <input type="hidden" name="billing_id" id="gcash-checkout-billing-id">
            <button type="submit" style="width:100%;padding:12px;border-radius:12px;border:none;background:linear-gradient(135deg,#007dfe,#0055cc);color:white;font-size:13px;font-weight:800;cursor:pointer;font-family:'DM Sans',sans-serif;box-shadow:0 4px 14px rgba(0,125,254,.3);">
                Pay Online Instantly with GCash Checkout &rarr;
            </button>
        </form>
        @endif

        <form id="pay-now-form" method="POST" action="{{ route('portal.payments.proof') }}" enctype="multipart/form-data" style="padding:18px 24px 22px;">
            @csrf
            <input type="hidden" name="billing_id" id="pay-billing-id">
            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">Payment Method</label>
                <select name="method" id="pay-method-select" onchange="toggleGcashPayBox()" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;font-family:'DM Sans',sans-serif;background:#f8fafc;outline:none;">
                    <option value="gcash" selected>GCash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="paymaya">PayMaya</option>
                    <option value="cash">Cash</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div id="pay-gcash-box">
                @include('client.partials.gcash-guide', ['gcash' => $gcash, 'context' => 'modal'])
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">GCash / Transaction Reference No.</label>
                <input type="text" name="reference" placeholder="e.g. 0012345678901 (13-digit GCash ref #)" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;font-family:'DM Sans',sans-serif;background:#f8fafc;outline:none;box-sizing:border-box;">
            </div>
            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">GCash Receipt / Payment Screenshot <span style="color:#dc2626;">*</span></label>
                <input type="file" name="proof" accept="image/*" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px dashed #bfdbfe;font-size:13px;font-family:'DM Sans',sans-serif;background:#eff6ff;outline:none;box-sizing:border-box;cursor:pointer;">
                <p style="font-size:11px;color:#94a3b8;margin:5px 0 0;">Upload screenshot of your completed GCash transfer (max 5MB)</p>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="button" onclick="closePayModal()" style="flex:1;padding:11px;border-radius:10px;border:1.5px solid #e2e8f0;background:white;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;font-family:'DM Sans',sans-serif;">Cancel</button>
                <button type="submit" style="flex:2;padding:11px;border-radius:10px;border:none;background:linear-gradient(135deg,#15803d,#16a34a);font-size:13px;font-weight:700;color:white;cursor:pointer;font-family:'DM Sans',sans-serif;box-shadow:0 4px 14px rgba(21,128,61,.3);">
                    Submit GCash / Payment Proof
                </button>
            </div>
        </form>
    </div>
</div>
<style>@keyframes payModalPop{from{opacity:0;transform:scale(.95) translateY(-12px)}to{opacity:1;transform:scale(1) translateY(0)}}</style>
<script>
function toggleGcashPayBox() {
    var sel = document.getElementById('pay-method-select');
    var box = document.getElementById('pay-gcash-box');
    if (sel && box) {
        box.style.display = sel.value === 'gcash' ? 'block' : 'none';
    }
}
function openPayModal(billingId, invoiceNo, amount) {
    document.getElementById('pay-billing-id').value = billingId;
    var chk = document.getElementById('gcash-checkout-billing-id');
    if (chk) chk.value = billingId;
    document.getElementById('pay-modal-invoice').textContent = 'Invoice: ' + invoiceNo;
    document.getElementById('pay-modal-amount').textContent = '\u20b1' + amount;
    toggleGcashPayBox();
    document.getElementById('pay-modal').style.display = 'flex';
}
function closePayModal() {
    document.getElementById('pay-modal').style.display = 'none';
}

const ADVANCE_MONTHS = @json(($advanceMonths ?? collect())->map(fn($m) => ['key' => $m['key'], 'label' => $m['label'], 'amount' => (float) $m['amount']])->values());

function updateAdvanceSummary() {
    var sel = document.getElementById('advance-months-select');
    if (!sel) return;
    var count = parseInt(sel.value || '1', 10);
    var slice = ADVANCE_MONTHS.slice(0, count);
    var total = slice.reduce(function(acc, item) { return acc + Number(item.amount || 0); }, 0);
    var labels = slice.map(function(item) { return item.label; });
    document.getElementById('advance-total-display').textContent = '\u20b1' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('advance-months-list').textContent = labels.join(', ');
    var chk = document.getElementById('advance-checkout-months');
    if (chk) chk.value = count;
}

function toggleAdvanceGcashBox() {
    var sel = document.getElementById('advance-method-select');
    var box = document.getElementById('advance-gcash-box');
    if (sel && box) box.style.display = sel.value === 'gcash' ? 'block' : 'none';
}

function openAdvancePayModal(defaultMonths) {
    var sel = document.getElementById('advance-months-select');
    if (sel && defaultMonths) {
        sel.value = String(Math.min(Math.max(1, Number(defaultMonths)), Math.max(1, ADVANCE_MONTHS.length)));
    }
    updateAdvanceSummary();
    toggleAdvanceGcashBox();
    document.getElementById('advance-pay-modal').style.display = 'flex';
}

function closeAdvancePayModal() {
    document.getElementById('advance-pay-modal').style.display = 'none';
}
</script>

{{-- Advance Payment (Pay Early) Modal --}}
<div id="advance-pay-modal" style="display:none;position:fixed;inset:0;z-index:9010;background:rgba(0,0,0,.55);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:16px;overflow-y:auto;" onclick="if(event.target===this)closeAdvancePayModal()">
    <div style="background:white;border-radius:20px;box-shadow:0 24px 80px rgba(0,0,0,.18);width:100%;max-width:520px;margin:auto;max-height:92vh;overflow-y:auto;animation:payModalPop .25s cubic-bezier(0.2,0.9,0.4,1.1) both;">
        <div style="background:linear-gradient(135deg,#007dfe,#0055cc);border-radius:20px 20px 0 0;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <p style="color:white;font-weight:800;font-size:16px;font-family:'Syne',sans-serif;margin:0;">&#9889; Advance Payment (Pay Early)</p>
                <p style="color:rgba(255,255,255,.85);font-size:12px;margin:3px 0 0;">Pay upcoming monthly bills ahead of schedule</p>
            </div>
            <button type="button" onclick="closeAdvancePayModal()" style="background:rgba(255,255,255,.2);border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;color:white;font-size:18px;display:flex;align-items:center;justify-content:center;">&times;</button>
        </div>

        <div style="background:#eff6ff;border:1px solid #bfdbfe;margin:18px 24px 0;border-radius:12px;padding:14px 18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:12px;font-weight:600;color:#1e40af;">Total Advance Amount</span>
                <span id="advance-total-display" style="font-size:22px;font-weight:800;color:#0055cc;">₱0.00</span>
            </div>
            <p id="advance-months-list" style="font-size:11px;color:#3b82f6;font-weight:600;margin:6px 0 0;"></p>
        </div>

        @if(!empty($gcash['enabled']) && !empty($gcash['paymongo_configured']))
        <form method="POST" action="{{ route('portal.billing.advanceCheckout') }}" style="padding:14px 24px 0;">
            @csrf
            <input type="hidden" name="months_count" id="advance-checkout-months" value="1">
            <button type="submit" style="width:100%;padding:12px;border-radius:12px;border:none;background:linear-gradient(135deg,#007dfe,#0055cc);color:white;font-size:13px;font-weight:800;cursor:pointer;font-family:'DM Sans',sans-serif;">
                Pay Advance Instantly Online via GCash &rarr;
            </button>
        </form>
        @endif

        <form method="POST" action="{{ route('portal.billing.advancePayment') }}" enctype="multipart/form-data" style="padding:18px 24px 22px;">
            @csrf
            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">How Many Months to Pay Early?</label>
                <select name="months_count" id="advance-months-select" onchange="updateAdvanceSummary()" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;font-family:'DM Sans',sans-serif;background:#f8fafc;outline:none;">
                    @foreach([1, 2, 3, 6, 12] as $opt)
                        @if(($advanceMonths ?? collect())->count() >= $opt)
                            <option value="{{ $opt }}">{{ $opt }} {{ \Illuminate\Support\Str::plural('Month', $opt) }} (₱{{ number_format(($advanceMonths ?? collect())->take($opt)->sum('amount'), 2) }})</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">Payment Method</label>
                <select name="method" id="advance-method-select" onchange="toggleAdvanceGcashBox()" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;font-family:'DM Sans',sans-serif;background:#f8fafc;outline:none;">
                    <option value="gcash" selected>GCash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="paymaya">PayMaya</option>
                    <option value="cash">Cash</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div id="advance-gcash-box">
                @include('client.partials.gcash-guide', ['gcash' => $gcash, 'context' => 'advance'])
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">GCash / Transaction Reference No.</label>
                <input type="text" name="reference" placeholder="e.g. 0012345678901" style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px solid #e2e8f0;font-size:13px;font-family:'DM Sans',sans-serif;background:#f8fafc;outline:none;box-sizing:border-box;">
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin-bottom:6px;">Payment Proof / Screenshot <span style="color:#dc2626;">*</span></label>
                <input type="file" name="proof" accept="image/*" required style="width:100%;padding:10px 14px;border-radius:10px;border:1.5px dashed #bfdbfe;font-size:13px;font-family:'DM Sans',sans-serif;background:#eff6ff;outline:none;box-sizing:border-box;cursor:pointer;">
            </div>

            <div style="display:flex;gap:10px;">
                <button type="button" onclick="closeAdvancePayModal()" style="flex:1;padding:11px;border-radius:10px;border:1.5px solid #e2e8f0;background:white;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;">Cancel</button>
                <button type="submit" style="flex:2;padding:11px;border-radius:10px;border:none;background:linear-gradient(135deg,#059669,#047857);font-size:13px;font-weight:700;color:white;cursor:pointer;">
                    Submit Advance Payment
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
