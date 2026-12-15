<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\Concerns\LoadsMemberFinancialRecords;
use App\Models\MemberLedgerBalance;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload as FormFileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ViewMember extends ViewRecord
{
    use LoadsMemberFinancialRecords;
    protected static string $resource = MemberResource::class;

    protected string $view = 'filament.members.view-member';

    public bool $financialRecordsLoaded = false;

    public $financialPayments = [];

    public $financialArchives = [];

    public $financialBalances = [];

    public $cmePayments = [];

    public $financialLedger = [];

    public $incompletePayments = [];


    protected function getHeaderActions(): array
    {
        return [

            Action::make('certificateOfGoodStanding')
                ->label('Certificate of Good Standing')
                ->icon('heroicon-o-document-text')
                ->color('warning')
                ->url(fn () =>
                    \App\Filament\Pages\CertificateOfGoodStanding::getUrl([
                        'member' => $this->record->member_id_no,
                    ])
                ),

            ActionGroup::make([

                EditAction::make()
                    ->color('gray')
                    ->visible(
                        fn () => auth()->user()?->can('members_edit')
                    ),

                Action::make('updatePhoto')
                    ->label('Update Photo')
                    ->icon('heroicon-o-camera')
                    ->color('gray')
                    ->visible(
                        fn () => auth()->user()?->can('members_edit')
                    )
                    ->form([

                        FormFileUpload::make('photo')
                            ->image()
                            ->required()
                            ->disk('local')
                            ->directory('temp/member-photos'),

                    ])
                    ->action(function (array $data): void {

                        $path = storage_path(
                            'app/private/' . $data['photo']
                        );

                        $binary = file_get_contents($path);

                        $hex = bin2hex($binary);

                        DB::statement(
                            "
                            UPDATE member
                            SET mem_pic = CONVERT(varbinary(max), ?, 2)
                            WHERE member_id_no = ?
                            ",
                            [
                                $hex,
                                $this->record->member_id_no,
                            ]
                        );

                        Storage::disk('local')->delete(
                            $data['photo']
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->title('Photo updated successfully')
                            ->success()
                            ->send();
                    }),

                Action::make('payDues')
                    ->label('New Payment')
                    ->icon('heroicon-o-banknotes')
                    ->color('gray')
                    ->visible(fn () => auth()->user()?->can('payment_create'))
                    ->modalHeading(fn () => 'New Payment: ' . $this->record->mem_last_name . ', ' . $this->record->mem_first_name)
                    ->modalWidth('6xl')
                    ->modalContent(fn () => view('filament.payments.new-payment-modal', [
                        'memberId' => $this->record->member_id_no,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->closeModalByClickingAway(false),

                Action::make('soa')
                    ->label('Statement of Account')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->visible(
                        fn () => auth()->user()?->can('members_edit')
                    )
                    ->url(
                        fn () => route('members.statement-of-account', [
                            'member' => $this->record->member_id_no,
                        ])
                    )
                    ->openUrlInNewTab(),

            ])
                ->label('Actions')
                ->color('gray')
                ->icon('heroicon-o-ellipsis-vertical')
                ->button(),
        ];
    }

    public function getTitle(): string
    {
        return $this->record->member_id_no
            . ' - '
            . $this->record->mem_last_name
            . ', '
            . $this->record->mem_first_name
            . ' '
            . $this->record->mem_middle_name;
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin/member-search') => 'PSA Member',

            '#' => sprintf(
                '%s - %s',
                $this->record->member_id_no,
                strtoupper(
                    trim(
                        $this->record->mem_first_name . ' ' .
                        $this->record->mem_middle_name . ' ' .
                        $this->record->mem_last_name
                    )
                )
            ),
        ];
    }

    public static function getNavigationItem(): ?string
    {
        return \App\Filament\Pages\MemberSearch::class;
    }
}
