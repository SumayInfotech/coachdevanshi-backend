{{-- Client page "Payments" tab: per-plan totals and the manually recorded payments. --}}
@php
    $paymentStatusBadge = fn ($status) => match ($status) {
        'Paid', 'paid' => 'bg-success',
        'Pending', 'partial' => 'bg-warning',
        'Failed', 'unpaid' => 'bg-danger',
        default => 'bg-secondary',
    };
    $defaultPlan = $plans->firstWhere('status', 'Active') ?? $plans->first();
    $methods = config('payments.methods');
    $statuses = config('payments.statuses');
@endphp

<div class="tab-pane fade" id="tab-payments" role="tabpanel">

    <h5 class="mb-3">{{ __('payments.plan_summary') }}</h5>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="bg-light">
                <tr>
                    <th>{{ __('payments.plan') }}</th>
                    <th>{{ __('payments.total_amount') }}</th>
                    <th>{{ __('payments.paid') }}</th>
                    <th>{{ __('payments.balance') }}</th>
                    <th>{{ __('payments.status') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($plans as $plan)
                <tr>
                    <td>
                        {{ $plan->title }}
                        <div class="small text-muted">{{ $plan->start_date->format('d M Y') }} &ndash; {{ $plan->end_date->format('d M Y') }} &middot; {{ $plan->status }}</div>
                    </td>
                    <td>{{ is_null($plan->total_amount) ? __('payments.not_set') : $plan->formatMoney($plan->total_amount) }}</td>
                    <td>{{ $plan->formatMoney($plan->amount_paid) }}</td>
                    <td>
                        @if(is_null($plan->balance_due))
                            -
                        @elseif($plan->balance_due < 0)
                            <span class="text-warning">{{ __('payments.overpaid') }} {{ $plan->formatMoney(abs($plan->balance_due)) }}</span>
                        @else
                            <span class="{{ $plan->balance_due > 0 ? 'text-danger fw-semibold' : 'text-success' }}">{{ $plan->formatMoney($plan->balance_due) }}</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $paymentStatusBadge($plan->payment_status) }}">{{ __('payments.payment_status_' . $plan->payment_status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">{{ __('payments.no_plans') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="small text-muted">{{ __('payments.only_paid_counts') }}</p>

    @if($addPaymentPermission && $plans->isNotEmpty())
        <div class="card border mt-3">
            <div class="card-header bg-light"><h6 class="mb-0">{{ __('payments.add_payment') }}</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route($routePrefix . '.payments.store', $client->uuid) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.plan') }} <span class="text-danger">*</span></label>
                        <select name="user_plan_uuid" class="form-control" required>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->uuid }}" {{ old('user_plan_uuid', $defaultPlan?->uuid) === $plan->uuid ? 'selected' : '' }}>
                                    {{ $plan->title }} ({{ $plan->start_date->format('M Y') }}){{ is_null($plan->balance_due) ? '' : ' · ' . __('payments.balance') . ' ' . $plan->formatMoney(max(0, $plan->balance_due)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.amount') }} <span class="text-danger">*</span></label>
                        <input type="number" name="amount" step="0.01" min="0.01" class="form-control"
                               value="{{ old('amount', $defaultPlan && $defaultPlan->balance_due > 0 ? $defaultPlan->balance_due : '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.payment_date') }} <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.payment_method') }} <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-control" required>
                            @foreach($methods as $key => $label)
                                <option value="{{ $key }}" {{ old('payment_method', 'upi') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.transaction_id') }}</label>
                        <input type="text" name="transaction_id" maxlength="100" class="form-control" value="{{ old('transaction_id') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('payments.status') }} <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" {{ old('status', 'Paid') === $status ? 'selected' : '' }}>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('payments.notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-success"><i class="fa fa-check me-1"></i> {{ __('payments.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <h5 class="mb-3 mt-4">{{ __('payments.payment_history') }}</h5>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="bg-light">
                <tr>
                    <th>{{ __('payments.payment_date') }}</th>
                    <th>{{ __('payments.plan') }}</th>
                    <th>{{ __('payments.amount') }}</th>
                    <th>{{ __('payments.payment_method') }}</th>
                    <th>{{ __('payments.transaction_id') }}</th>
                    <th>{{ __('payments.status') }}</th>
                    <th>{{ __('payments.notes') }}</th>
                    @if($editPaymentPermission || $deletePaymentPermission)<th></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td class="text-nowrap">{{ $payment->payment_date->format('d M Y') }}</td>
                    <td>{{ $payment->plan->title ?? '-' }}</td>
                    <td class="text-nowrap">{{ formatMoney($payment->amount, $payment->plan?->currency) }}</td>
                    <td>{{ $payment->payment_method_label }}</td>
                    <td>{{ $payment->transaction_id ?: '-' }}</td>
                    <td><span class="badge {{ $paymentStatusBadge($payment->status) }}">{{ $payment->status }}</span></td>
                    <td>
                        {!! $payment->notes ? nl2br(e($payment->notes)) : '-' !!}
                        @if($payment->createdBy)
                            <div class="small text-muted">{{ __('payments.recorded_by') }}: {{ $payment->createdBy->name }}</div>
                        @endif
                    </td>
                    @if($editPaymentPermission || $deletePaymentPermission)
                        <td class="text-nowrap">
                            <div class="d-flex align-items-center gap-2">
                                @if($editPaymentPermission)
                                    <button type="button" class="btn btn-sm btn-primary status-text px-3" data-bs-toggle="modal" data-bs-target="#editPayment{{ $payment->id }}">{{ __('payments.edit') }}</button>
                                @endif
                                @if($deletePaymentPermission)
                                    <button type="button" class="btn btn-sm btn-outline-danger status-text px-3 payment-delete-btn" data-uuid="{{ $payment->uuid }}">{{ __('payments.delete') }}</button>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ ($editPaymentPermission || $deletePaymentPermission) ? 8 : 7 }}" class="text-center text-muted">{{ __('payments.no_payments') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($editPaymentPermission)
        @foreach($payments as $payment)
            <div class="modal fade" id="editPayment{{ $payment->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form method="POST" action="{{ route($routePrefix . '.payments.update', $payment->uuid) }}" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('payments.edit_payment') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('payments.cancel') }}"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.plan') }} <span class="text-danger">*</span></label>
                                <select name="user_plan_uuid" class="form-control" required>
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->uuid }}" {{ $payment->user_plan_uuid === $plan->uuid ? 'selected' : '' }}>{{ $plan->title }} ({{ $plan->start_date->format('M Y') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.amount') }} <span class="text-danger">*</span></label>
                                <input type="number" name="amount" step="0.01" min="0.01" class="form-control" value="{{ $payment->amount }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.payment_date') }} <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control" value="{{ $payment->payment_date->toDateString() }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.payment_method') }} <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-control" required>
                                    @foreach($methods as $key => $label)
                                        <option value="{{ $key }}" {{ $payment->payment_method === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.transaction_id') }}</label>
                                <input type="text" name="transaction_id" maxlength="100" class="form-control" value="{{ $payment->transaction_id }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('payments.status') }} <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    @foreach($statuses as $status)
                                        <option value="{{ $status }}" {{ $payment->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('payments.notes') }}</label>
                                <textarea name="notes" rows="2" class="form-control">{{ $payment->notes }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('payments.cancel') }}</button>
                            <button type="submit" class="btn btn-success">{{ __('payments.save_changes') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
</div>
