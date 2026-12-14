<?php

namespace App\Services\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Creates records with a correlative "number" column, retrying if two users collide.
 */
trait CreatesWithNextNumber
{
    /**
     * @template TModel of Model
     *
     * @param  class-string<Model>  $model
     * @param  Closure(int): TModel  $create
     * @return TModel
     */
    private function createWithNextNumber(string $model, Closure $create): Model
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($model, $create) {
                    $last = $model::query()->lockForUpdate()->max('number');

                    return $create(((int) $last) + 1);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
