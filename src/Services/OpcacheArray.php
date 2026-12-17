<?php

namespace Vis\Builder\Services;

/**
 * Рідко змінювані масиви (налаштування, словник перекладів) у PHP-файлі: читає OPcache, без Redis і unserialize.
 */
class OpcacheArray
{
    /**
     * Значення, вже прочитані в поточному запиті. Контейнер скидає його між запитами й задачами черги (Octane, воркери).
     */
    private static function memo(): \ArrayObject
    {
        // Воркер, запущений до оновлення пакета, не має привʼязки: тоді працюємо без запамʼятовування в межах запиту
        return app()->bound('cms.opcache_array_memo') ? app('cms.opcache_array_memo') : new \ArrayObject();
    }

    public static function remember(string $name, \Closure $build, int $ttlInSeconds = 0): array
    {
        $memo = self::memo();

        if (isset($memo[$name])) {
            return $memo[$name];
        }

        $file = self::file($name);
        $data = is_file($file) ? include $file : null;

        // mtime файла совпадает с зашитым в него: ловит правки из CLI при opcache.validate_timestamps=0
        if (is_array($data) && $data['t'] !== (int) @filemtime($file)) {
            @opcache_invalidate($file, true);
            $data = include $file;
        }

        $isExpired = is_array($data) && $ttlInSeconds > 0 && time() - $data['t'] > $ttlInSeconds;

        if (! is_array($data) || $isExpired || $data['t'] !== (int) @filemtime($file)) {
            $data = self::write($file, $build());
        }

        return $memo[$name] = $data['d'];
    }

    public static function forget(string $name): void
    {
        $file = self::file($name);
        @unlink($file);
        @opcache_invalidate($file, true);
        self::memo()->offsetUnset($name);
    }

    public static function forgetAll(): void
    {
        self::forgetPrefix('');
    }

    public static function forgetPrefix(string $prefix): void
    {
        foreach (glob(self::file($prefix.'*')) ?: [] as $file) {
            @unlink($file);
            @opcache_invalidate($file, true);
        }

        self::memo()->exchangeArray([]);
    }

    private static function file(string $name): string
    {
        return storage_path('framework/cache/cms_'.$name.'.php');
    }

    private static function write(string $file, array $value): array
    {
        $t = max(time(), (int) @filemtime($file) + 1);
        $tmp = $file.'.'.getmypid().'.tmp';
        file_put_contents($tmp, '<?php return '.var_export(['t' => $t, 'd' => $value], true).';');
        touch($tmp, $t);
        rename($tmp, $file);
        @opcache_invalidate($file, true);

        return ['t' => $t, 'd' => $value];
    }
}
