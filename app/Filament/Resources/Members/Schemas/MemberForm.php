<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Models\Chapter;
use App\Models\MembershipType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('MemberTabs')
                    ->tabs([
                        Tabs\Tab::make('Personal')
                            ->schema([
                                TextInput::make('member_id_no')
                                    ->label('Member ID')
                                    ->required()
                                    ->maxLength(4)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('mem_last_name')->maxLength(50),
                                TextInput::make('mem_first_name')->maxLength(50),
                                TextInput::make('mem_middle_name')->maxLength(50),
                                DatePicker::make('mem_birth_date'),
                                TextInput::make('mem_birth_place')->maxLength(50),
                                TextInput::make('mem_gender')->maxLength(50),
                                TextInput::make('mem_civil_status')->maxLength(50),
                                TextInput::make('mem_citizenship')->maxLength(50),
                                TextInput::make('mem_religion')->maxLength(50),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Membership')
                            ->schema([
                                Select::make('psa_chapter_code')
                                    ->label('Chapter')
                                    ->options(fn () => Chapter::query()
                                        ->orderBy('psa_chapter_desc')
                                        ->pluck('psa_chapter_desc', 'psa_chapter_code')
                                        ->all())
                                    ->searchable()
                                    ->preload(),
                                Select::make('psa_mem_type')
                                    ->label('Membership Type')
                                    ->options(fn () => MembershipType::query()
                                        ->orderBy('Memtype')
                                        ->pluck('Memtype', 'Memtypecode')
                                        ->all())
                                    ->searchable()
                                    ->preload(),
                                TextInput::make('mem_stat')
                                    ->label('Member Status')
                                    ->maxLength(15),
                                DatePicker::make('datejoin')
                                    ->label('Date Joined'),
                                TextInput::make('mem_practice_pref')
                                    ->label('Practice Preference')
                                    ->maxLength(1),
                                TextInput::make('cme_points')
                                    ->numeric()
                                    ->integer(),
                                Toggle::make('mem_dbfstat')
                                    ->label('DBF Status'),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Contact')
                            ->schema([
                                Textarea::make('mem_home_address')
                                    ->label('Home Address')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('mem_province')->maxLength(50),
                                TextInput::make('mem_landline_no1')->label('Landline 1')->maxLength(50),
                                TextInput::make('mem_landline_no2')->label('Landline 2')->maxLength(50),
                                TextInput::make('mem_mobile_no1')->label('Mobile 1')->maxLength(50),
                                TextInput::make('mem_mobile_no2')->label('Mobile 2')->maxLength(50),
                                TextInput::make('mem_fax_no')->label('Fax')->maxLength(50),
                                TextInput::make('mem_email_address')
                                    ->label('Email')
                                    ->email()
                                    ->maxLength(70),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Professional')
                            ->schema([
                                TextInput::make('mem_prc_no')->label('PRC Number')->maxLength(50),
                                DatePicker::make('mem_prc_exp_date')->label('PRC Expiration'),
                                TextInput::make('mem_pma_id_no')->label('PMA ID Number')->maxLength(50),
                                DatePicker::make('mem_pma_exp_yr')->label('PMA Expiration'),
                                TextInput::make('mem_fellow_no')->label('Fellow Number')->maxLength(50),
                                TextInput::make('mem_fellow_yr')->label('Fellow Year')->maxLength(50),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Spouse')
                            ->schema([
                                TextInput::make('spouse_name')->maxLength(50),
                                TextInput::make('spouse_occupation')->maxLength(50),
                                TextInput::make('spouse_address')->maxLength(50),
                                TextInput::make('spouse_phone_no')->maxLength(50),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Government IDs')
                            ->schema([
                                TextInput::make('mem_tin_no')->label('TIN')->maxLength(50),
                                TextInput::make('mem_sss_no')->label('SSS')->maxLength(50),
                                TextInput::make('mem_gsis_no')->label('GSIS')->maxLength(50),
                                TextInput::make('mem_phic_no')->label('PhilHealth')->maxLength(50),
                                DatePicker::make('mem_phic_exp_yr')->label('PhilHealth Expiration'),
                                TextInput::make('mem_sr_no')->label('Senior Citizen Number')->maxLength(50),
                            ])
                            ->columns(2),

                        Tabs\Tab::make('Other')
                            ->schema([
                                TextInput::make('mem_blood_type')->maxLength(3),
                                Textarea::make('remarks')->maxLength(1000)->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
