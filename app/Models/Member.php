<?php

namespace App\Models;

use App\Models\Concerns\HasLocaleFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory, HasLocaleFields;

    protected $fillable = [
        'name',
        'photo',
        'role_en', 'role_uz', 'role_ja',
        'affiliation_en', 'affiliation_uz', 'affiliation_ja',
        'bio_en', 'bio_uz', 'bio_ja',
        'facebook_url', 'instagram_url', 'telegram_url',
        'field_en', 'field_uz', 'field_ja', 'field_slug',
        'region_en', 'region_uz', 'region_ja', 'region_slug',
        'type', 'sort_order',
    ];

    public function toFrontendArray(): array
    {
        return [
            'name' => $this->name,
            'photo' => $this->photo,
            'role' => $this->localeField('role'),
            'affiliation' => $this->localeField('affiliation'),
            'bio' => $this->localeField('bio'),
            'field' => $this->localeField('field'),
            'field_slug' => $this->field_slug,
            'region' => $this->localeField('region'),
            'region_slug' => $this->region_slug,
            'type' => $this->type,
            'links' => $this->socialLinks(),
        ];
    }

    /**
     * Only the networks the member has actually been given a link for, in the
     * order the Members page shows them.
     */
    public function socialLinks(): array
    {
        return array_filter([
            'facebook' => $this->facebook_url,
            'instagram' => $this->instagram_url,
            'telegram' => $this->telegram_url,
        ]);
    }
}
