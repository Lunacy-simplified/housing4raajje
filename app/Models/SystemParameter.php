<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;


#[Fillable([
    'key',
    'value',
    'description'
])]

class SystemParameter extends Model
{
    /** Plain names and units for the settings page; unknown keys fall back to the key in words. */
    const LABELS = [
        'management_fee_percent' => ['Management fee', '% of collected rent'],
        'renewal_reminder_days' => ['Renewal reminder', 'days before a lease ends'],
    ];

    public function label(): string
    {
        return self::LABELS[$this->key][0] ?? Str::headline($this->key);
    }

    public function unit(): ?string
    {
        return self::LABELS[$this->key][1] ?? null;
    }

    /** Read a setting, e.g. SystemParameter::setting('management_fee_percent', 10). */
    public static function setting(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
