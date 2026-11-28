<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class UniverseEntry extends Model
{
    protected $fillable = [
        'category',
        'name',
        'slug',
        'description',
        'image',
        'sort_order',
        'published',
    ];

    protected $casts = [
        'published' => 'boolean',
    ];

    /**
     * Published entries in the order the /universe page shows them: by
     * category (factions, locations, technology), then by sort order.
     *
     * @param  Builder<UniverseEntry>  $query
     * @return Builder<UniverseEntry>
     */
    public function scopeInGalleryOrder(Builder $query): Builder
    {
        return $query->where('published', true)
            ->orderBy('category')
            ->orderBy('sort_order');
    }

    /**
     * Append the picture's modified time (?v=) so Cloudflare's week-long cache
     * lets go when a painting is replaced. A picture whose file is missing is
     * dropped, so the pages show their empty frame instead of a broken image.
     * For display only; never saved.
     */
    public function withImageVersion(): static
    {
        if ($this->image) {
            $disk = Storage::disk('public');

            $this->image = $disk->exists($this->image)
                ? $this->image.'?v='.$disk->lastModified($this->image)
                : null;
        }

        return $this;
    }
}
