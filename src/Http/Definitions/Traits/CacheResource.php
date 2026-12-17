<?php

namespace Vis\Builder\Definitions\Traits;

use Illuminate\Support\Facades\Cache;
use Vis\Builder\Services\OpcacheArray;

trait CacheResource
{
    public function getCacheKey()
    {
        return $this->cacheTag ?: $this->getNameDefinition();
    }

    public function clearCache()
    {
        Cache::tags($this->getCacheKey())->flush();

        // Файли в OPcache з тим самим префіксом, що й тег (settings_ua, ...), інакше правка в адмінці не буде видна
        if (is_string($this->getCacheKey())) {
            OpcacheArray::forgetPrefix($this->getCacheKey());
        }
    }

}
