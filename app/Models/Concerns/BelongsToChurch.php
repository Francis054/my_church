<?php

namespace App\Models\Concerns;

use App\Models\Church;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Limits every query to the signed-in person's church.
 *
 * With nobody signed in the query matches nothing, so forgetting a login check
 * on a route shows an empty list instead of another church's records.
 */
trait BelongsToChurch
{
    protected static function bootBelongsToChurch(): void
    {
        static::addGlobalScope('church', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('church_id'), Auth::user()?->church_id ?? 0);
        });

        static::creating(function ($model) {
            $model->church_id ??= Auth::user()?->church_id;
        });
    }

    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class);
    }
}
