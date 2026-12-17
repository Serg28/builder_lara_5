<?php

namespace Vis\Builder;

use Illuminate\Database\Eloquent\Model;
use Vis\Builder\Helpers\Traits\TranslateTrait;

class Setting extends Model
{
    use TranslateTrait;

    protected $table = 'settings';
    protected $fillable = [];
    public $timestamps = false;

    public function getValue(string $slug)
    {
        $setting = $this->whereSlug($slug)->first();

        if ($setting) {
            return $this->getResultType($setting)[$setting->type] ?? '';
        }
    }

    public function getAllValues(): array
    {
        // slug може повторюватись у таблиці: getValue() бере першу, тож і тут перша
        return $this->get()
            ->unique('slug')
            ->mapWithKeys(fn ($setting) => [$setting->slug => $this->getResultType($setting)[$setting->type] ?? ''])
            ->all();
    }

    protected function getResultType($setting)
    {
        return [
            'text' => $setting->value,
            'text_with_languages' => $setting->t('value_languages'),
            'textarea_with_languages' => $setting->t('textarea_with_languages'),
            'textarea' => $setting->textarea,
            'froala_with_languages' => $setting->t('froala_with_languages'),
            'file' => $setting->file,
            'checkbox' => $setting->check
        ];
    }
}
