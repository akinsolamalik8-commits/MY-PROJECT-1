<?php
declare(strict_types=1);

/** Request / response helpers. Every response is JSON except photos and CSV downloads. */
final class Http
{
    private static ?array $body = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** The client IP. Forwarded headers are NOT trusted because they can be forged. */
    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function body(): array
    {
        if (self::$body !== null) {
            return self::$body;
        }
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return self::$body = [];
        }
        if (strlen($raw) > 4 * 1024 * 1024) {
            self::error('The request is too large.', 413);
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            self::error('The request body is not valid JSON.', 400);
        }
        return self::$body = $data;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function queryString(string $key, string $default = ''): string
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    public static function queryInt(string $key, int $default, int $min = 1, int $max = PHP_INT_MAX): int
    {
        $v = $_GET[$key] ?? null;
        if (!is_string($v) || !ctype_digit($v)) {
            return $default;
        }
        return max($min, min($max, (int) $v));
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['ok' => $status < 400] + $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

    public static function ok(array $payload = [], int $status = 200): never
    {
        self::json($payload, $status);
    }

    public static function error(string $message, int $status = 400, array $extra = []): never
    {
        self::json(['error' => $message] + $extra, $status);
    }

    public static function validation(array $errors): never
    {
        self::error('Please correct the highlighted fields.', 422, ['errors' => $errors]);
    }

    public static function notFound(string $what = 'Record'): never
    {
        self::error($what . ' was not found.', 404);
    }

    public static function image(string $mime, string $bytes): never
    {
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }

    /** Streams a CSV download. Cells starting with = + - @ are neutralised (CSV-injection protection). */
    public static function csv(string $filename, array $header, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens accents correctly
        $clean = static function ($v): string {
            $s = (string) ($v ?? '');
            return ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) ? "'" . $s : $s;
        };
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map($clean, array_values($row)));
        }
        fclose($out);
        exit;
    }
}
