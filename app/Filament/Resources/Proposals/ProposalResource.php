<?php

namespace App\Filament\Resources\Proposals;

use App\Filament\Resources\Proposals\Pages\CreateProposal;
use App\Filament\Resources\Proposals\Pages\EditProposal;
use App\Filament\Resources\Proposals\Pages\ListProposals;
use App\Filament\Resources\Proposals\Pages\ProposalBoard;
use App\Filament\Resources\Proposals\Pages\ViewProposal;
use App\Filament\Resources\Proposals\RelationManagers\ActionsRelationManager;
use App\Filament\Resources\Proposals\RelationManagers\EntriesRelationManager;
use App\Filament\Resources\Proposals\Schemas\ProposalForm;
use App\Filament\Resources\Proposals\Schemas\ProposalInfolist;
use App\Filament\Resources\Proposals\Tables\ProposalsTable;
use App\Models\Proposal;
use App\Models\User;
use App\Support\Permissions;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProposalResource extends Resource
{
    protected static ?string $model = Proposal::class;

    protected static ?string $slug = 'propuestas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = 'Propuestas';

    protected static ?string $navigationLabel = 'Propuestas';

    protected static ?string $modelLabel = 'propuesta';

    protected static ?string $pluralModelLabel = 'propuestas';

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return ProposalForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProposalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProposalsTable::configure($table);
    }

    /**
     * @return Builder<Proposal>
     */
    public static function getEloquentQuery(): Builder
    {
        return Proposal::query()
            ->with('responsible')
            ->withProgress()
            ->withMax('entries', 'happened_on');
    }

    public static function getRelations(): array
    {
        return [
            EntriesRelationManager::class,
            ActionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProposals::route('/'),
            'create' => CreateProposal::route('/create'),
            'board' => ProposalBoard::route('/tablero'),
            'view' => ViewProposal::route('/{record}'),
            'edit' => EditProposal::route('/{record}/edit'),
        ];
    }

    /**
     * Active users who can see proposals, plus the current value so editing never drops it.
     *
     * @return array<int, string>
     */
    public static function responsibleOptions(?int $currentId = null): array
    {
        $options = User::permission(Permissions::PROPOSALS_VIEW)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        if ($currentId !== null && ! isset($options[$currentId])) {
            $current = User::query()->find($currentId);

            if ($current !== null) {
                $options[$currentId] = $current->name;
            }
        }

        return $options;
    }
}
