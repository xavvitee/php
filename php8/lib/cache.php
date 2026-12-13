<?php
function cached(string $key, callable $load, int $ttl = 60): array
{
    $file = sys_get_temp_dir() . '/blog8_' . md5($key) . '.json';
    if (is_file($file) && time() - filemtime($file) < $ttl) {
        $data = json_decode((string) file_get_contents($file), true);
        if (is_array($data)) return $data;
    }
    $data = $load();
    file_put_contents($file, json_encode($data), LOCK_EX);
    return $data;
}
function clearCache(): void
{
    foreach (glob(sys_get_temp_dir() . '/blog8_*.json') ?: [] as $f) @unlink($f);
}
