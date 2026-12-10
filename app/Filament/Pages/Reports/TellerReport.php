<?php

namespace App\Filament\Pages\Reports;

use App\Models\Payment;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class TellerReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected string $view = 'filament.pages.reports.teller-report';

    protected static ?string $title = 'Teller’s Report';

    protected static ?string $navigationLabel = 'Teller’s Report';

    protected static ?string $slug = 'teller-report';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 4;

    public string $username = '';

    public bool $allUsers = false;

    public string $transactionDate = '';

    public array $successfulSummary = [
        'transaction_count' => 0,
        'total_amount' => 0.0,
    ];

    public array $overrideSummary = [
        'transaction_count' => 0,
        'total_amount' => 0.0,
    ];

    public string $detailType = '';

    public array $details = [];

    public function mount(): void
    {
        $this->username = (string) (auth()->user()?->username ?? '');
        $this->transactionDate = now()->toDateString();
        $this->generateReport();
    }

    public function generateReport(): void
    {
        $this->validate([
            'username' => ['nullable', 'string', 'max:20'],
            'allUsers' => ['boolean'],
            'transactionDate' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $this->username = trim($this->username);

        if (! $this->allUsers && $this->username === '') {
            $this->addError('username', 'Enter a username or select All.');

            return;
        }

        $this->resetErrorBag('username');
        $this->detailType = '';
        $this->details = [];

        $this->successfulSummary = $this->summarize($this->successfulTransactionsQuery());
        $this->overrideSummary = $this->summarize($this->overrideTransactionsQuery());
    }

    public function viewSuccessfulReport(): void
    {
        $this->detailType = 'successful';
        $this->details = $this->transactionDetails($this->successfulTransactionsQuery());
    }

    public function viewOverrideReport(): void
    {
        $this->detailType = 'override';
        $this->details = $this->transactionDetails($this->overrideTransactionsQuery());
    }

    public function closeDetails(): void
    {
        $this->detailType = '';
        $this->details = [];
    }

    protected function successfulTransactionsQuery(): Builder
    {
        return $this->baseTransactionsQuery()->where('stat', 1);
    }

    protected function overrideTransactionsQuery(): Builder
    {
        return $this->baseTransactionsQuery()
            ->where('stat', 0)
            ->whereNotNull('overideby')
            ->where('overideby', '<>', '');
    }

    protected function baseTransactionsQuery(): Builder
    {
        $from = Carbon::parse($this->transactionDate)->startOfDay();
        $to = $from->copy()->addDay();

        $query = Payment::query()
            ->where('payment_date', '>=', $from)
            ->where('payment_date', '<', $to);

        if (! $this->allUsers) {
            $query->where('userid', $this->username);
        }

        return $query;
    }

    protected function summarize(Builder $query): array
    {
        $result = (clone $query)
            ->selectRaw('COUNT(*) AS transaction_count, COALESCE(SUM(payment_total_amt), 0) AS total_amount')
            ->toBase()
            ->first();

        return [
            'transaction_count' => (int) $result->transaction_count,
            'total_amount' => (float) $result->total_amount,
        ];
    }

    protected function transactionDetails(Builder $query): array
    {
        return $query
            ->select([
                'payment_ref_no',
                'or_no',
                'payment_name',
                'payment_type',
                'payment_total_amt',
                'userid',
                'overideby',
            ])
            ->orderBy('payment_ref_no')
            ->get()
            ->map(fn (Payment $payment) => [
                'payment_ref_no' => (string) $payment->payment_ref_no,
                'or_no' => (string) ($payment->or_no ?? ''),
                'payment_name' => (string) ($payment->payment_name ?? ''),
                'payment_type' => (string) ($payment->payment_type ?? ''),
                'payment_total_amt' => (float) $payment->payment_total_amt,
                'userid' => (string) ($payment->userid ?? ''),
                'overideby' => (string) ($payment->overideby ?? ''),
            ])
            ->all();
    }
}
