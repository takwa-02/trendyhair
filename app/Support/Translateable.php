<?php

namespace App\Support;

trait Translateable
{
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($model) {
            // Let's get our supported configurations from the config file we've created
            $languages = getLanguages();
            foreach ($languages as $language) {
                if (!$model->translationAllLang()->where('language', $language)->first()) // if translated dont make translate again
                {
                    $model->translationModel($language)->create(['language' => $language]);
                }
            }
        });
    }


    /**
     * Get the translation for the current model in the specified language.
     *
     * @param string|null $language
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function getTranslation($language = null)
    {
        $language = $language ?? app()->getLocale();
        return $this->translations()->where('language', $language)->first();
    }

    /**
     * Check if the current model has a translation in the specified language.
     *
     * @param string|null $language
     * @return bool
     */
    public function hasTranslation($language = null)
    {
        $language = $language ?? app()->getLocale();
        return $this->translations()->where('language', $language)->exists();
    }
}
