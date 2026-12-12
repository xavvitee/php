<?php
declare(strict_types=1);

// Файловий кеш з TTL (крок 6)

const CACHE_TTL = 60; // секунд

function cacheFile(string $key): string
{
    return sys_get_temp_dir() . '/blogcache_' . md5($key) . '.json';
}

function cacheGet(string $key, int $ttl = CACHE_TTL): ?array
{
    $file = cacheFile($key);
    if (is_file($file) && (time() - filemtime($file)) < $ttl) {
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
    return null;
}

function cacheSet(string $key, array $data): void
{
    $file = cacheFile($key);
    $tmp = $file . '.' . getmypid() . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE));
    rename($tmp, $file); // атомарно: паралельні запити не побачать недописаний файл
}

// Явна інвалідація після зміни даних (створення, publish)
function clearArticlesCache(): void
{
    foreach (glob(sys_get_temp_dir() . '/blogcache_*.json') ?: [] as $f) {
        @unlink($f);
    }
}
