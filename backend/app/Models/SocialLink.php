<?php

namespace App\Models;

use App\Support\Translateable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialLink extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Translateable;

    protected $guarded = [];

    // Automatically casts 'created_at' and 'updated_at' to Carbon instances
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];


    // In your model
    public function getCreatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function getUpdatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    function getIconAttribute($value)
    {
        if (isset($value)) {
            return storageUrl($value);
        }

        return url('assets/media/placeholder.png');
    }


    /**
     * Get the translation for the specified language or the default locale.
     *
     * @param string|null $language
     * @return \App\Models\SocialLinkTranslation|null
     */
    public function translation($language = null)
    {
        $language = $language ?? app()->getLocale();
        return $this->translations()->where('language', '=', $language)->first();
    }

    /**
     * Query for translations of the specified language.
     *
     * @param string|null $language
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translationModel($language = null)
    {
        $language = $language ?? app()->getLocale();
        return $this->translations()->where('language', '=', $language);
    }

    /**
     * Get all translations for this model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translations()
    {
        return $this->hasMany(SocialLinkTranslation::class);
    }

    /**
     * Get all translations, regardless of the language.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translationAllLang()
    {
        return $this->hasMany(SocialLinkTranslation::class);
    }
}
