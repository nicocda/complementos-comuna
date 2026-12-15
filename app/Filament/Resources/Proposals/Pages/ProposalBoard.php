<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Enums\ProposalStatus;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Models\Proposal;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-only kanban: one column per status. Status changes happen on the proposal page,
 * where permissions and the required comments are enforced.
 */
class ProposalBoard extends Page
{
    /** Closed columns only grow, so they show the latest ones. */
    public const CLOSED_LIMIT = 20;

    protected static string $resource = ProposalResource::class;

    protected static ?string $title = 'Tablero de propuestas';

    protected string $view = 'filament.proposals.board';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function canAccess(array $parameters = []): bool
    {
        return auth()->user()?->can('viewAny', Proposal::class) ?? false;
    }

    /**
     * @return list<array{status: ProposalStatus, total: int, proposals: Collection<int, Proposal>}>
     */
    public function getColumns(): array
    {
        return array_map(function (ProposalStatus $status) {
            $query = ProposalResource::getEloquentQuery()->where('status', $status);
            $total = (clone $query)->count();

            $proposals = $status->isFinal()
                ? $query->latest('updated_at')->limit(self::CLOSED_LIMIT)->get()
                // High priority first, then the nearest target date.
                : $query->orderByRaw("case priority when 'alta' then 0 when 'media' then 1 else 2 end")
                    ->orderByRaw('target_date is null')
                    ->orderBy('target_date')
                    ->orderBy('number')
                    ->get();

            return ['status' => $status, 'total' => $total, 'proposals' => $proposals];
        }, ProposalStatus::cases());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label('Ver lista')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(ProposalResource::getUrl('index')),
        ];
    }
}
