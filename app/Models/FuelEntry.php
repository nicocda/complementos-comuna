<?php

namespace App\Models;

use App\Enums\FuelProduct;
use Database\Factories\FuelEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One product delivered to one unit (or concept) on one day.
 *
 * @property int $id
 * @property Carbon $occurred_on
 * @property int|null $unit_id
 * @property string|null $concept
 * @property FuelProduct $product
 * @property string $liters
 * @property int|null $source_unit_id
 * @property string|null $task
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['occurred_on', 'unit_id', 'concept', 'product', 'liters', 'source_unit_id', 'task'])]
class FuelEntry extends Model
{
    /** @use HasFactory<FuelEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'product' => FuelProduct::class,
            'liters' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function sourceUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'source_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<FuelEntry>  $query
     * @return Builder<FuelEntry>
     */
    public function scopeInMonth(Builder $query, Carbon $month): Builder
    {
        return $query->whereBetween('occurred_on', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
    }

    /**
     * Who received the product: the unit, or the free concept when there is no unit.
     */
    public function subjectLabel(): string
    {
        return $this->unit?->label() ?? $this->concept ?? '—';
    }
}
