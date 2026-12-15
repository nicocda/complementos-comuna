<?php

namespace App\Filament\Resources\Proposals\Pages;

use App\Enums\ProposalStatus;
use App\Filament\Resources\Proposals\ProposalResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListProposals extends ListRecords
{
    protected static string $resource = ProposalResource::class;

    public function getTabs(): array
    {
        return [
            'open' => Tab::make('Abiertas')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ProposalStatus::openCases())),
            'closed' => Tab::make('Cerradas')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ProposalStatus::finalCases())),
            'all' => Tab::make('Todas'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')
                ->label('Ver tablero')
                ->icon(Heroicon::OutlinedViewColumns)
                ->color('gray')
                ->url(ProposalResource::getUrl('board')),
            CreateAction::make()->label('Nueva propuesta'),
        ];
    }
}
