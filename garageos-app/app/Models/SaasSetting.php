<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasSetting extends Model
{
    public const CONTACT_KEYS = ['support_email', 'support_phone', 'support_whatsapp', 'support_url'];

    protected $fillable = ['key', 'value', 'updated_by'];

    /** @return array<string, string|null> */
    public static function contacts(): array
    {
        $stored = static::query()->whereIn('key', self::CONTACT_KEYS)->pluck('value', 'key');

        return collect(self::CONTACT_KEYS)->mapWithKeys(fn (string $key): array => [$key => $stored->get($key)])->all();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}