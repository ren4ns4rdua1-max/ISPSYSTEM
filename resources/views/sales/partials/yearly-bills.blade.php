                <!-- Monthly Bills Grouped by Year -->
                <div class="detail-card bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between flex-wrap gap-3 bg-gradient-to-r from-gray-50 to-white">
                        <div>
                            <h3 class="font-display font-bold text-gray-800 text-base">Monthly Billing Schedule (Every Month Grouped by Year)</h3>
                            <p class="text-xs text-gray-500 mt-0.5">All 12 months per year, including advance early payments and delayed payment penalties.</p>
                        </div>
                        <a href="{{ route('billings.create', ['client_id' => $client->id]) }}"
                           class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-xl shadow-md hover:shadow-lg transition-all"
                           style="background:linear-gradient(135deg,#dc2626,#b91c1c);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            New Billing
                        </a>
                    </div>

                    <div class="p-5 space-y-6">
                        @foreach($yearlyBills as $yearGroup)
                        <div class="rounded-2xl border border-gray-200 overflow-hidden">
                            <div class="px-5 py-3.5 bg-slate-50 border-b border-gray-200 flex items-center justify-between flex-wrap gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="px-3 py-1 rounded-xl bg-gray-900 text-white font-display font-bold text-sm">{{ $yearGroup['year'] }}</span>
                                    <span class="text-xs font-semibold text-gray-600">{{ $yearGroup['paid_count'] }} / {{ $yearGroup['billed_count'] }} billed month(s) paid</span>
                                </div>
                                <div class="flex items-center gap-4 text-xs font-semibold flex-wrap">
                                    <span class="text-emerald-700">Paid: ₱{{ number_format($yearGroup['paid_total'], 2) }}</span>
                                    @if($yearGroup['penalty_total'] > 0)
                                        <span class="text-red-700 bg-red-50 border border-red-200 px-2.5 py-0.5 rounded-full">Delay Penalties: +₱{{ number_format($yearGroup['penalty_total'], 2) }}</span>
                                    @endif
                                    <span class="text-amber-700">Balance: ₱{{ number_format($yearGroup['unpaid_total'], 2) }}</span>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Month</th>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Invoice #</th>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Base / Penalty</th>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Due Date</th>
                                            <th class="text-left px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                                            <th class="text-right px-4 py-2.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($yearGroup['months'] as $slot)
                                            @if($slot['has_bill'])
                                                @foreach($slot['billings'] as $billing)
                                                @php $pen = (float) ($billing->penalty_amount ?? 0); @endphp
                                                <tr class="hover:bg-gray-50 transition-colors {{ $billing->status === 'overdue' ? 'bg-red-50/40' : '' }}">
                                                    <td class="px-4 py-3 text-sm font-bold text-gray-800">
                                                        {{ $slot['month_name'] }}
                                                        @if($slot['is_future'])
                                                            <span class="ml-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">Advance</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-xs font-semibold text-gray-700">{{ $billing->invoice_number }}</td>
                                                    <td class="px-4 py-3 text-xs text-gray-600">
                                                        <span>₱{{ number_format($billing->amount, 2) }}</span>
                                                        @if($pen > 0)
                                                            <span class="block text-[11px] font-bold text-red-600">+₱{{ number_format($pen, 2) }} Delay Penalty</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-sm font-bold text-gray-900">₱{{ number_format($billing->total_amount, 2) }}</td>
                                                    <td class="px-4 py-3 text-xs text-gray-500">{{ $billing->due_date->format('M d, Y') }}</td>
                                                    <td class="px-4 py-3">
                                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold billing-{{ $billing->status }}">
                                                            {{ ucfirst($billing->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-right">
                                                        <a href="{{ route('billings.show', $billing->id) }}"
                                                           class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all hover:shadow-sm"
                                                           style="color:#059669;background:#ecfdf5;border:1px solid #d1fae5;">
                                                            View
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            @else
                                                <tr class="bg-gray-50/40 text-gray-400">
                                                    <td class="px-4 py-2.5 text-xs font-semibold text-gray-500">{{ $slot['month_name'] }}</td>
                                                    <td class="px-4 py-2.5 text-xs" colspan="4">
                                                        @if($slot['is_before_start'])
                                                            Pre-subscription month
                                                        @elseif($slot['is_future'])
                                                            Upcoming month (eligible for client advance payment)
                                                        @else
                                                            No invoice generated
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-2.5">
                                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">
                                                            {{ $slot['is_before_start'] ? 'N/A' : 'Upcoming' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-2.5 text-right"></td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
