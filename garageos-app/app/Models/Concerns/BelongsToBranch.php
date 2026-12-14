<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::creating(function ($model): void {
            if ($model->branch_id || ! $model->organization_id) {
                return;
            }

            $model->branch_id = Branch::query()
                ->where('organization_id', $model->organization_id)
                ->where('is_default', true)
                ->value('id');
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
