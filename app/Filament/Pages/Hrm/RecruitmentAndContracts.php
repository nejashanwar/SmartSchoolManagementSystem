<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\ApplicationsTab;
use App\Livewire\Hrm\ContractRenewalsTab;
use App\Livewire\Hrm\ContractsTab;
use App\Livewire\Hrm\InterviewsTab;
use App\Livewire\Hrm\VacanciesTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class RecruitmentAndContracts extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/recruitment-contracts';

    protected static ?string $navigationLabel = 'Recruitment & Contracts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 3;

    protected static function pagePermission(): string
    {
        return 'ViewAny:RecruitmentAndContracts';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'vacancies' => static::tab('Vacancies', 'Open positions and recruitment approvals.'),
            'applications' => static::tab('Applications', 'Applicant records and recruitment status.'),
            'interviews' => static::tab('Interviews', 'Interview schedules, panels and evaluations.'),
            'employment-contracts' => static::tab('Employment Contracts', 'Employee contract terms and approvals.'),
            'contract-renewals' => static::tab('Contract Renewals', 'Renewal history and upcoming contract expiry.'),
        ];
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'vacancies' => VacanciesTab::class,
            'applications' => ApplicationsTab::class,
            'interviews' => InterviewsTab::class,
            'employment-contracts' => ContractsTab::class,
            'contract-renewals' => ContractRenewalsTab::class,
            default => null,
        };
    }
}
