<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\FuelSummary;
use App\Support\Permissions;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use UnitEnum;

class FuelSummaryPage extends Page
{
    protected static ?string $slug = 'combustibles-resumen';

    protected static ?string $title = 'Resumen mensual de combustibles';

    protected static ?string $navigationLabel = 'Resumen mensual';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Combustibles';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.fuel-summary';

    /** Month shown, as "YYYY-MM". */
    #[Url(as: 'mes')]
    public string $month = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(Permissions::FUEL_VIEW);
    }

    public function mount(): void
    {
        $this->month = $this->selectedMonth()->format('Y-m');
    }

    public function selectedMonth(): Carbon
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1
            ? Carbon::createFromFormat('Y-m-d', $this->month.'-01')
            : null;

        return ($month ?? now())->startOfMonth();
    }

    /**
     * @return list<Carbon>
     */
    public function getMonths(): array
    {
        return app(FuelSummary::class)->months();
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        return app(FuelSummary::class)->forMonth($this->selectedMonth());
    }
}
