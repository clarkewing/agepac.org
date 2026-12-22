<?php

namespace App\Models\Concerns;

use App\Models\Mandate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasMandates
{
    /**
     * Mandates are deleted one by one so that each takes its photo with it;
     * the foreign key cascade alone would leave those behind.
     */
    public static function bootHasMandates(): void
    {
        static::deleting(function (Model $model): void {
            $model->mandates()->get()->each->delete();
        });
    }

    public function mandates(): HasMany
    {
        return $this->hasMany(Mandate::class);
    }
}
