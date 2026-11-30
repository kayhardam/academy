<?php

namespace App\Models;

use App\Casts\Jsonb;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A series from content/series/<lang>/<slug>.md, written by library:import.
 * Its table is series: the plural of series is series.
 *
 * @property int $id
 * @property string $lang
 * @property string $slug
 * @property string $title
 * @property string $summary
 * @property list<string> $ages
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['lang', 'slug', 'title', 'summary', 'ages', 'position'])]
class Series extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ages' => Jsonb::class,
        ];
    }

    /**
     * The exercises of the series in their order, archived ones left out.
     *
     * @return BelongsToMany<Exercise, $this>
     */
    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }
}
