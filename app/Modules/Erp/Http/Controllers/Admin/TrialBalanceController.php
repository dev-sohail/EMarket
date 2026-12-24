<?php

namespace App\Modules\Erp\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\Account;
use App\Models\Company;
use App\Models\JournalLine;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TrialBalanceController extends BaseController
{
    public function index(Request $request)
    {
        $companyId = $request->get('company_id') ?? auth()->user()->company_id ?? (Company::first()?->_id);
        $asOfDate = $request->get('as_of_date') ?? now()->toDateString();
        $includeZeroBalances = $request->boolean('include_zero_balances', false);

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_control', false)
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type', 'opening_balance']);

        $trialBalance = [];
        $totalDebits = 0;
        $totalCredits = 0;

        foreach ($accounts as $account) {
            $debits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('debit');

            $credits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('credit');

            $openingBalance = $account->opening_balance ?? 0;
            $balance = $openingBalance + $debits - $credits;

            if (! $includeZeroBalances && abs($balance) < 0.01) {
                continue;
            }

            $debitBalance = max(0, $balance);
            $creditBalance = max(0, -$balance);

            $totalDebits += $debitBalance;
            $totalCredits += $creditBalance;

            $trialBalance[] = [
                'account' => $account,
                'opening_balance' => $openingBalance,
                'debits' => $debits,
                'credits' => $credits,
                'balance' => $balance,
                'debit_balance' => $debitBalance,
                'credit_balance' => $creditBalance,
            ];
        }

        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_control', false)
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type', 'opening_balance']);

        $accounts = $accounts->map(function ($account) use ($asOfDate) {
            $debits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('debit');

            $credits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('credit');

            return (object) [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'account_type' => $account->type ?? 'general',
                'total_debits' => $debits ?? 0,
                'total_credits' => $credits ?? 0,
            ];
        });

        return view('admin.erp.accounting.trial-balance.index', compact(
            'trialBalance',
            'totalDebits',
            'totalCredits',
            'companyId',
            'asOfDate',
            'includeZeroBalances',
            'companies',
            'accounts'
        ));
    }

    public function print(Request $request)
    {
        $companyId = $request->get('company_id') ?? auth()->user()->company_id ?? (Company::first()?->_id);
        $asOfDate = Carbon::parse($request->get('as_of_date') ?? now()->toDateString());
        $includeZeroBalances = $request->boolean('include_zero_balances', false);

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_control', false)
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type', 'opening_balance']);

        $trialBalance = [];
        $totalDebits = 0;
        $totalCredits = 0;

        foreach ($accounts as $account) {
            $debits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('debit');

            $credits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('credit');

            $openingBalance = $account->opening_balance ?? 0;
            $balance = $openingBalance + $debits - $credits;

            if (! $includeZeroBalances && abs($balance) < 0.01) {
                continue;
            }

            $debitBalance = max(0, $balance);
            $creditBalance = max(0, -$balance);

            $totalDebits += $debitBalance;
            $totalCredits += $creditBalance;

            $trialBalance[] = [
                'account' => $account,
                'opening_balance' => $openingBalance,
                'debits' => $debits,
                'credits' => $credits,
                'balance' => $balance,
                'debit_balance' => $debitBalance,
                'credit_balance' => $creditBalance,
            ];
        }

        $company = Company::find($companyId);

        $accounts = $accounts->map(function ($account) use ($asOfDate) {
            $debits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('debit');

            $credits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('credit');

            return (object) [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'account_type' => $account->type ?? 'general',
                'total_debits' => $debits ?? 0,
                'total_credits' => $credits ?? 0,
            ];
        });

        return view('admin.erp.accounting.trial-balance.print', compact(
            'trialBalance',
            'accounts',
            'totalDebits',
            'totalCredits',
            'company',
            'asOfDate',
            'includeZeroBalances'
        ));
    }

    public function byType(Request $request)
    {
        $companyId = $request->get('company_id') ?? auth()->user()->company_id ?? (Company::first()?->_id);
        $asOfDate = $request->get('as_of_date') ?? now()->toDateString();

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_control', false)
            ->orderBy('code')
            ->get(['_id', 'code', 'name', 'type', 'opening_balance']);

        $accounts = $accounts->map(function ($account) use ($asOfDate) {
            $debits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('debit');

            $credits = JournalLine::where('account_id', $account->_id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('status', 'posted')
                        ->whereDate('entry_date', '<=', $asOfDate);
                })
                ->sum('credit');

            return (object) [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'account_type' => $account->type ?? 'general',
                'total_debits' => $debits ?? 0,
                'total_credits' => $credits ?? 0,
            ];
        });

        $companies = Company::where('is_active', true)->get(['_id', 'name']);

        return view('admin.erp.accounting.trial-balance.by-type', compact('accounts', 'companyId', 'asOfDate', 'companies'));
    }
}
