<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Gives a model a public, time-ordered UUID (v7) that is used everywhere a
 * record is identified outside the server: panel URLs, API URLs, JSON output.
 * The numeric primary key stays internal for joins and foreign keys.
 *
 * The table needs: $table->uuid('uuid')->unique();
 *
 * @mixin Model
 */
trait HasPublicUuid
{
    public static function bootHasPublicUuid(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('uuid'))) {
                $model->setAttribute('uuid', (string) Str::uuid7());
            }
        });
    }

    public function initializeHasPublicUuid(): void
    {
        $this->makeHidden($this->getKeyName());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWhereUuid(Builder $query, string $uuid): void
    {
        $query->where($this->qualifyColumn('uuid'), $uuid);
    }

    public static function findByUuid(string $uuid): ?static
    {
        return Str::isUuid($uuid) ? static::query()->where('uuid', $uuid)->first() : null;
    }
}
