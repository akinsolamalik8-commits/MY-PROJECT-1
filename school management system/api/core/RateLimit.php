<?php
declare(strict_types=1);

/** Simple fixed-window rate limiter backed by the rate_limits table. */
final class RateLimit
{
    /** Returns true while the caller is still within the allowed number of hits. */
    public static function hit(string $bucket, int $max, int $windowSeconds): bool
    {
        $bucket = substr($bucket, 0, 120);
        $now    = time();
        $row    = Db::one('SELECT hits, window_start FROM rate_limits WHERE bucket = ?', [$bucket]);

        if (!$row || strtotime((string) $row['window_start']) + $windowSeconds <= $now) {
            if ($row) {
                Db::run('UPDATE rate_limits SET hits = 1, window_start = ? WHERE bucket = ?', [date('Y-m-d H:i:s', $now), $bucket]);
            } else {
                try {
                    Db::insert('rate_limits', ['bucket' => $bucket, 'hits' => 1, 'window_start' => date('Y-m-d H:i:s', $now)]);
                } catch (Throwable $e) {
                    // another request created it at the same moment - fine
                }
            }
            return true;
        }
        Db::run('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?', [$bucket]);
        return ((int) $row['hits'] + 1) <= $max;
    }

    public static function clear(string $bucket): void
    {
        Db::run('DELETE FROM rate_limits WHERE bucket = ?', [substr($bucket, 0, 120)]);
    }
}
