<?php

namespace App\Filament\Widgets;

use App\Enums\ActionStatus;
use App\Enums\ProposalStatus;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use App\Models\ProposalAction;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class ProposalOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $heading = 'Propuestas';

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Proposal::class) ?? false;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $listUrl = ProposalResource::getUrl('index');

        $myPendingActions = ProposalAction::query()
            ->where('responsible_id', $user->id)
            ->where('status', '!=', ActionStatus::Done)
            ->whereHas('proposal', fn (Builder $proposal) => $proposal->whereIn('status', ProposalStatus::openCases()))
            ->count();

        return [
            Stat::make('Por decidir', Proposal::query()->whereIn('status', [ProposalStatus::Submitted, ProposalStatus::UnderReview])->count())
                ->description('Presentadas o en evaluación')
                ->color('warning')
                ->url($listUrl),
            Stat::make('En marcha', Proposal::query()->whereIn('status', [ProposalStatus::Approved, ProposalStatus::InProgress])->count())
                ->description('Aprobadas o en ejecución')
                ->color('primary')
                ->url($listUrl),
            Stat::make('Atrasadas', Proposal::query()->overdue()->count())
                ->description('Con fechas vencidas')
                ->color('danger')
                ->url($listUrl),
            Stat::make('Mis acciones pendientes', $myPendingActions)
                ->url($listUrl),
        ];
    }
}
