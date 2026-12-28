@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Payment Details</h1>
        <p class="text-[var(--color-steel)] mt-1">{{ $payment->amount }} - {{ $payment->payment_date?->format('d/m/Y') }}</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Payment Information</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Amount</dt>
            <dd class="font-mono text-[var(--color-ink)]">{{ number_format($payment->amount, 2) }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Bank Account</dt>
            <dd class="text-[var(--color-steel)]">{{ $payment->bankAccount->bank_name ?? 'N/A' }} ({{ $payment->bankAccount->account_number ?? 'N/A' }})</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Payment Method</dt>
            <dd class="text-[var(--color-steel)]">{{ $payment->payment_method ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Reference</dt>
            <dd class="text-[var(--color-steel)]">{{ $payment->reference ?? '-' }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Status</dt>
            <dd class="{{ $payment->status ?? 'completed' == 'completed' ? 'text-[var(--color-sale)]' : 'text-[var(--color-steel)]' }}">
                {{ ucfirst($payment->status ?? 'completed') }}
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Date</dt>
            <dd class="text-[var(--color-steel)]">{{ $payment->payment_date?->format('d/m/Y') }}</dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Notes</dt>
            <dd class="text-[var(--color-steel)]">{{ $payment->notes ?: '-' }}</dd>
        </dl>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4 mt-6">Related Records</h2>
        <dl class="space-y-2">
            <dt class="text-sm font-medium text-[var(--color-steel)]">Linked Invoice</dt>
            <dd class="text-[var(--color-steel)]">
                @if($payment->invoice_id)
                    <a href="{{ route('admin.erp.sales.invoices.show', $payment->invoice_id) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $payment->invoice->invoice_number ?? 'N/A' }}
                    </a>
                @else
                    N/A
                @endif
            </dd>

            <dt class="text-sm font-medium text-[var(--color-steel)]">Linked Bill</dt>
            <dd class="text-[var(--color-steel)]">
                @if($payment->bill_id)
                    <a href="{{ route('admin.erp.purchasing.bills.show', $payment->bill_id) }}"
                       class="hover:text-[var(--color-ink)]">
                        {{ $payment->bill->bill_number ?? 'N/A' }}
                    </a>
                @else
                    N/A
                @endif
            </dd>
        </dl>

        <dt class="text-sm font-medium text-[var(--color-steel)]">User</dt>
        <dd class="text-[var(--color-steel)]">{{ $payment->user->name ?? 'N/A' }}</dd>
    </div>
</div>

@endsection
