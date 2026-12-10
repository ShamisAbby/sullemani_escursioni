<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PageView extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Statistics older than this are deleted automatically (php artisan model:prune). */
    public const RETENTION_MONTHS = 25;

    protected $fillable = ['viewed_on', 'hour', 'visitor_hash', 'path', 'tour_id', 'source', 'device', 'lang', 'country', 'city', 'latitude', 'longitude'];

    // "viewed_on" is kept as a plain Y-m-d string so it compares correctly on every database driver.

    private static ?bool $hasLocation = null;

    /** Whether the location columns exist (false until "php artisan migrate" has been run). */
    public static function hasLocationColumns(): bool
    {
        if (static::$hasLocation === null) {
            try {
                static::$hasLocation = Schema::hasColumn((new static)->getTable(), 'country');
            } catch (Throwable) {
                return false;
            }
        }

        return static::$hasLocation;
    }

    public static function forgetSchemaCache(): void
    {
        static::$hasLocation = null;
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class)->withTrashed();
    }

    public function prunable(): Builder
    {
        return static::where('viewed_on', '<', now()->subMonths(self::RETENTION_MONTHS)->toDateString());
    }
}
