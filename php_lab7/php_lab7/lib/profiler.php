<?php
declare(strict_types=1);

// Профілювання (кроки 1 і 3): час, пікова пам'ять, кількість SQL-запитів.
// Значення йдуть у заголовки відповіді та в error_log; тіло JSON не змінюється.

final class Profiler
{
    private static float $start = 0.0;

    public static function start(): void
    {
        self::$start = microtime(true);
    }

    public static function sendHeaders(): void
    {
        $elapsedMs = (microtime(true) - self::$start) * 1000;
        $peakMb = memory_get_peak_usage(true) / 1024 / 1024;
        $queries = class_exists('QueryCounter', false) ? QueryCounter::$count : 0;

        header(sprintf('X-Exec-Time-Ms: %.2f', $elapsedMs));
        header(sprintf('X-Peak-Memory-MB: %.2f', $peakMb));
        header('X-SQL-Queries: ' . $queries);
        error_log(sprintf('[api] Час: %.2f мс, пам\'ять: %.2f МБ, SQL-запитів: %d', $elapsedMs, $peakMb, $queries));
    }
}
