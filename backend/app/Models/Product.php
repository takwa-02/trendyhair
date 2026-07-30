<?php

namespace App\Models;

use App\Support\Translateable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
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

    protected $appends = [
        'is_favorite',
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

    /**
     * Eager-load shape for API {@see \App\Http\Resources\ProductResource} (single query batch; local DB only).
     */
    public static function withForApiResource(): array
    {
        $locale = app()->getLocale();
        return [
            'translations' => function ($q) use ($locale) {
                $q->where('language', $locale);
            },
            'images',
            'brand' => function ($q) use ($locale) {
                $q->with(['translations' => function ($t) use ($locale) {
                    $t->where('language', $locale);
                }]);
            },
            'category' => function ($q) use ($locale) {
                $q->with(['translations' => function ($t) use ($locale) {
                    $t->where('language', $locale);
                }]);
            },
            'favorites' => function ($q) {
                if (auth()->guard('api')->check()) {
                    $q->where('user_id', auth()->guard('api')->id());
                } else {
                    $q->whereRaw('0 = 1');
                }
            },
        ];
    }

    /**
     * Eager-load for list APIs: same as {@see withForApiResource()} but without `images` (large payload).
     */
    public static function withForApiListResource(): array
    {
        $locale = app()->getLocale();
        return [
            'translations' => function ($q) use ($locale) {
                $q->where('language', $locale);
            },
            'brand' => function ($q) use ($locale) {
                $q->with(['translations' => function ($t) use ($locale) {
                    $t->where('language', $locale);
                }]);
            },
            'category' => function ($q) use ($locale) {
                $q->with(['translations' => function ($t) use ($locale) {
                    $t->where('language', $locale);
                }]);
            },
            'favorites' => function ($q) {
                if (auth()->guard('api')->check()) {
                    $q->where('user_id', auth()->guard('api')->id());
                } else {
                    $q->whereRaw('0 = 1');
                }
            },
        ];
    }

    /**
     * Get the translation for the specified language or the default locale.
     *
     * @param string|null $language
     * @return \App\Models\ProductTranslation|null
     */
    public function translation($language = null)
    {
        $language = $language ?? app()->getLocale();
        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('language', $language);
        }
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
        return $this->hasMany(ProductTranslation::class);
    }

    /**
     * Get all translations, regardless of the language.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function translationAllLang()
    {
        return $this->hasMany(ProductTranslation::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function getIsFavoriteAttribute()
    {
        if (!auth()->guard('api')->check()) {
            return false;
        }
        $userId = auth()->guard('api')->id();
        if ($this->relationLoaded('favorites')) {
            return $this->favorites->contains('user_id', $userId);
        }
        return $this->favorites()->where('user_id', $userId)->exists();
    }
}
