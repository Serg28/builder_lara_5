<?php

namespace Vis\Builder\Services;

use Vis\Builder\Models\TranslationsPhrases;
use Illuminate\Support\Facades\Lang;

class Translate
{
    private $language;
    private $collectionTranslate;

    public function __construct()
    {
        $this->language = Lang::locale();
        $this->collectionTranslate = TranslationsPhrases::forLanguage($this->language);
    }

    /*
    public function returnPhrase(string $phrase, array $replacePhrase = []) : ?string
    {
        if (env('APP_ENV') == 'testing') {
            return $phrase;
        }

        $phrase = $this->checkExistsTranslate($phrase)
            ? $this->collectionTranslate[$phrase][$this->language]
            : TranslationsPhrases::generateTranslation($phrase, $this->language);

        return $this->replaceArrayPhrase($phrase, $replacePhrase);
    }*/
    public function returnPhrase(string $phrase, array $replacePhrase = []) : ?string
    {
        return once(function () use ($phrase, $replacePhrase) {
            if (env('APP_ENV') === 'testing') {
                return $phrase;
            }

            $translated = $this->checkExistsTranslate($phrase)
                ? $this->collectionTranslate[$phrase]
                : TranslationsPhrases::generateTranslation($phrase, $this->language);

            return $this->replaceArrayPhrase($translated, $replacePhrase);
        }, [$phrase, $replacePhrase]);
    }

    private function checkExistsTranslate(string $phrase) : bool
    {
        return isset($this->collectionTranslate[$phrase]);
    }

    private function replaceArrayPhrase($phrase, array $replacePhrase)
    {
        if (count($replacePhrase)) {
            $phrase = str_replace(array_keys($replacePhrase), array_values($replacePhrase), $phrase);
        }

        return $phrase;
    }
}
