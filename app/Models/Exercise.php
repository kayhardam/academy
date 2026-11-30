<?php

namespace App\Models;

use App\Casts\Jsonb;
use App\Models\Scopes\NotArchivedScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A drill or tactic from the coachboard submodule, written by library:import.
 * One that is gone from library.json is archived, never deleted, and every
 * query leaves it out (NotArchivedScope).
 *
 * @property int $id
 * @property string $lang
 * @property string $slug
 * @property string $type
 * @property string $title
 * @property string $category
 * @property list<string> $ages
 * @property string $level
 * @property string $summary
 * @property array<string, mixed> $details
 * @property array<string, mixed> $board
 * @property string $link
 * @property string $canonical_path
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['lang', 'slug', 'type', 'title', 'category', 'ages', 'level', 'summary', 'details', 'board', 'link', 'canonical_path'])]
#[ScopedBy([NotArchivedScope::class])]
class Exercise extends Model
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
            'details' => Jsonb::class,
            'board' => Jsonb::class,
            'archived_at' => 'datetime',
        ];
    }

    /**
     * The series this exercise is in, in their order on the site.
     *
     * @return BelongsToMany<Series, $this>
     */
    public function series(): BelongsToMany
    {
        return $this->belongsToMany(Series::class)
            ->withPivot('position')
            ->orderBy('series.position');
    }
}
