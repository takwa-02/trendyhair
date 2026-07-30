<?php

namespace App\Models;

use App\Support\Translateable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Setting extends Model
{
    use HasFactory;
    use SoftDeletes, Translateable;

    protected $guarded = [];

    // Automatically casts 'created_at' and 'updated_at' to Carbon instances
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getCreatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function getUpdatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    /**
     * Get the translation for the specified language or the default locale.
     *
     * @param string|null $language
     * @return \App\Models\SettingTranslation|null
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
        return $this->hasMany(SettingTranslation::class);
    }

    /**
     * Get all translations, regardless of the language.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translationAllLang()
    {
        return $this->hasMany(SettingTranslation::class);
    }

    /**
     * Get the value of the setting as an array if it is an array type.
     */
    public function getValueAttribute($value)
    {
        if ($this->is_array) {
            return json_decode($value, true); // Decode JSON string to array
        }
        return $value; // Return as is
    }


    public function scopeActive()
    {
        return $this->where('is_active', 1);
    }

    public function key($type)
    {
        return $this->where('key', $type)->first();
    }

    public static function valueOf($value)
    {
        return self::where('key', $value)->first()?->value;
    }

    public function scopeByKey(Builder $q, $key)
    {
        return $this->where('key', $key);
    }


}
