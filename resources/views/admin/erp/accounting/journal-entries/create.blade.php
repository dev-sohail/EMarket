@extends('layouts.admin')

@section('title', 'Create Journal Entry')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-ink)]">Create Journal Entry</h1>
        <p class="text-[var(--color-steel)] mt-1">Record an accounting journal entry</p>
    </div>
    <a href="{{ route('admin.erp.accounting.journal-entries.index') }}"
       class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-4 py-2 rounded-lg font-medium transition-colors flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to List
    </a>
</div>

<form method="POST" action="{{ route('admin.erp.accounting.journal-entries.store') }}" class="space-y-6" x-data="journalLines()">
    @csrf

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <h2 class="text-lg font-semibold text-[var(--color-ink)] mb-4">Journal Entry Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Company <span class="text-[var(--color-red)]">*</span></label>
                <select name="company_id" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    @foreach($companies as $company)
                        <option value="{{ $company->_id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Reference Type <span class="text-[var(--color-red)]">*</span></label>
                <input type="text" name="ref_type" value="{{ old('ref_type') }}" required placeholder="e.g. manual, purchase, sales" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Reference ID</label>
                <input type="text" name="ref_id" value="{{ old('ref_id') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Date <span class="text-[var(--color-red)]">*</span></label>
                <input type="date" name="entry_date" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
            <div>
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Status</label>
                <select name="status" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
                    <option value="draft" selected>Draft</option>
                    <option value="posted">Posted</option>
                    <option value="reversed">Reversed</option>
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-sm font-medium text-[var(--color-steel)] mb-1">Memo</label>
                <input type="text" name="memo" value="{{ old('memo') }}" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-red)] focus:border-transparent">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[var(--color-line)] p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-[var(--color-ink)]">Journal Lines</h2>
            <button type="button" @click="addRow()" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">+ Add Line</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-[var(--color-steel)] border-b border-[var(--color-line)]">
                    <tr>
                        <th class="text-left py-2 pr-2">Account</th>
                        <th class="text-left py-2 pr-2">Debit</th>
                        <th class="text-left py-2 pr-2">Credit</th>
                        <th class="text-left py-2 pr-2">Description</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <tr class="border-b border-[var(--color-line)]">
                            <td class="py-2 pr-2">
                                <select :name="'lines[' + idx + '][account_id]'" required class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]">
                                    <option value="">Select Account</option>
                                    @foreach($accounts as $account)
                                        <option value="{{ $account->_id }}">{{ $account->code }} - {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][debit]'" step="0.01" min="0" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="number" :name="'lines[' + idx + '][credit]'" step="0.01" min="0" value="0" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 pr-2"><input type="text" :name="'lines[' + idx + '][description]'" class="w-full bg-white border border-[var(--color-line)] rounded-lg px-3 py-2 text-[var(--color-ink)]"></td>
                            <td class="py-2 text-right"><button type="button" @click="removeRow(idx)" :disabled="rows.length <= 2" class="text-[var(--color-red)] disabled:opacity-40 text-xs font-medium">Remove</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[var(--color-line)]">
        <a href="{{ route('admin.erp.accounting.journal-entries.index') }}" class="bg-[var(--color-paper-dim)] hover:bg-[var(--color-line)] text-[var(--color-ink)] px-6 py-2.5 rounded-lg font-medium transition-colors">Cancel</a>
        <button type="submit" class="bg-[var(--color-red)] hover:bg-[var(--color-red)]/90 text-white px-6 py-2.5 rounded-lg font-medium transition-colors flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Create Journal Entry
        </button>
    </div>
</form>

@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('alpine:init', function () {
    window.Alpine.data('journalLines', function (initial) {
        const rows = initial || [1, 2];
        const isObject = rows.length && typeof rows[0] === 'object' && rows[0] !== null;
        return {
            rows: rows,
            addRow: function () {
                if (isObject) this.rows.push({ account_id: '', debit: 0, credit: 0, description: '' });
                else this.rows.push(this.rows.length + 1);
            },
            removeRow: function (i) {
                if (this.rows.length > 2) this.rows.splice(i, 1);
            },
        };
    });
});
</script>
@endpush
