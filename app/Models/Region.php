<?php

namespace App\Models;

use App\Models\Concerns\HasLocaleFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory, HasLocaleFields;

    protected $fillable = [
        'slug', 'name_en', 'name_uz', 'name_ja',
        'short_name_en', 'short_name_uz', 'short_name_ja',
        'status_en', 'status_uz', 'status_ja',
        'members_count_en', 'members_count_uz', 'members_count_ja',
        'summary_en', 'summary_uz', 'summary_ja',
        'excerpt_en', 'excerpt_uz', 'excerpt_ja',
        'about_en', 'about_uz', 'about_ja',
        'image', 'hero_image',
        'email', 'phone',
        'city_en', 'city_uz', 'city_ja',
        'locations_en', 'locations_uz', 'locations_ja',
        'universities', 'activities', 'gallery', 'plans',
        'sort_order',
    ];

    protected $casts = [
        'universities' => 'array',
        'activities' => 'array',
        'gallery' => 'array',
        'plans' => 'array',
    ];

    /** Articles about what happened in this chapter, newest first. */
    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'news_region')->orderByDesc('date');
    }

    public function secretaries(): HasMany
    {
        return $this->hasMany(RegionSecretary::class);
    }

    public function toFrontendArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->localeField('name'),
            'short_name' => $this->localeField('short_name'),
            'status' => $this->localeField('status'),
            'members_count' => $this->localeField('members_count'),
            'locations' => $this->localeField('locations'),
            'summary' => $this->localeField('summary'),
            'excerpt' => $this->localeField('excerpt'),
            'about' => $this->localeField('about'),
            'image' => $this->image,
            'hero_image' => $this->hero_image,
            'universities' => $this->universities ?? [],
            'activities' => $this->activities ?? [],
            'secretaries' => $this->secretaries
                ->map(fn (RegionSecretary $secretary) => $secretary->toFrontendArray())
                ->all(),
            'contact' => [
                'email' => $this->email,
                'phone' => $this->phone,
                'city' => $this->localeField('city'),
            ],
            // Set by Content::regions()'s withCount; the config fallback has none.
            'news_count' => (int) ($this->news_count ?? 0),
            'gallery' => $this->gallery ?? [],
            'plans' => $this->plans ?? [],
        ];
    }
}
