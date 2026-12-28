@extends('layouts.admin')

@section('title', 'Print Trial Balance')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Print Trial Balance</h1>
        <p class="text-[var(--color-steel)] mt-1">Print-friendly format</p>
    </div>
    <a href="{{ route('admin.erp.accounting.trial-balance.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back
    </a>
</div>

<div class="bg-white text-black rounded-xl p-8 print:shadow-none">
    <div class="text-center mb-8 border-b-2 border-black pb-4">
        <h2 class="text-2xl font-bold">Trial Balance</h2>
        <p class="text-[var(--color-gray)]">As of {{ $asOfDate->format('d/m/Y') }}</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="border-b-2 border-black">
                    <th class="px-4 py-2 text-left">Account Code</th>
                    <th class="px-4 py-2 text-left">Account Name</th>
                    <th class="px-4 py-2 text-right">Debit</th>
                    <th class="px-4 py-2 text-right">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accounts as $account)
                    <tr class="border-b border-[var(--color-line)]">
                        <td class="px-4 py-2 font-mono">{{ $account->account_code }}</td>
                        <td class="px-4 py-2">{{ $account->account_name }}</td>
                        <td class="px-4 py-2 text-right font-mono">{{ number_format($account->total_debits ?? 0, 2) }}</td>
                        <td class="px-4 py-2 text-right font-mono">{{ number_format($account->total_credits ?? 0, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-black font-bold">
                    <td colspan="2" class="px-4 py-2 text-right">Total</td>
                    <td class="px-4 py-2 text-right font-mono">{{ number_format($totalDebits, 2) }}</td>
                    <td class="px-4 py-2 text-right font-mono">{{ number_format($totalCredits, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="mt-8 text-center text-sm text-[var(--color-gray)]">
        <p>Generated on {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</div>

@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
    window.addEventListener('DOMContentLoaded', () => {
        window.print();
    });
</script>
@endpush