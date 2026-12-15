<?php

namespace App\Livewire;

use App\Filament\Resources\Members\Concerns\LoadsMemberFinancialRecords;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MemberFinancialRecordsModal extends Component
{
    use LoadsMemberFinancialRecords;

    #[Locked]
    public string $memberId;

    public Member $record;

    public bool $financialRecordsLoaded = false;
    public bool $showNewPayment = false;

    public $financialPayments = [];

    public $financialArchives = [];

    public $financialBalances = [];

    public $cmePayments = [];

    public $financialLedger = [];

    public $incompletePayments = [];

    public $advancePayments = [];

    public function mount(string $memberId): void
    {
        abort_unless(auth()->user()?->can('members_view'), 403);

        $this->memberId = $memberId;
        $this->record = Member::query()->findOrFail($memberId);
        $this->loadFinancialRecords();
    }
    public function openNewPayment(): void
    {
        abort_unless(auth()->user()?->can('payment_create'), 403);

        $this->showNewPayment = true;
    }

    public function returnToFinancialRecords(): void
    {
        $this->showNewPayment = false;
    }

    public function placeholder(): View
    {
        return view('filament.members.financial.modal-loading');
    }

    public function render(): View
    {
        return view('filament.members.financial.modal', [
            'record' => $this->record,
            'payments' => $this->financialPayments,
            'membershipPayments' => $this->financialPayments,
            'archives' => $this->financialArchives,
            'balances' => $this->financialBalances,
            'cmePayments' => $this->cmePayments,
            'incompletePayments' => $this->incompletePayments,
            'advancePayments' => $this->advancePayments,
            'showNewPayment' => $this->showNewPayment,
        ]);
    }
}
