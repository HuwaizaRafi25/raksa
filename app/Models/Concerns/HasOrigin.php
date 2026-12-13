<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\Upstream\DataOrigin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasOrigin
{
    protected static function bootHasOrigin(): void
    {
        static::addGlobalScope('origin', static function (Builder $query): void {
            $query->whereIn($query->qualifyColumn('origin'), DataOrigin::visible());
        });

        static::creating(static function (Model $model): void {
            $model->origin ??= DataOrigin::visible()[0];
        });
    }

    /** Dipakai sinkronisasi agar baris dari asal lain ditimpa, bukan bentrok kunci unik. */
    public static function anyOrigin(): Builder
    {
        return static::withoutGlobalScope('origin');
    }
}
