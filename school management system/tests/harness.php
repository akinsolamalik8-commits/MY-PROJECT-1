<?php
declare(strict_types=1);
/** Shared test helpers (HTTP client, check(), section(), summary). */
$BASE = $argv[1] ?? 'http://127.0.0.1:8099';
$pass = 0; $fail = 0; $failures = [];
$PW = $PW ?? '';

final class Client
{
    public string $csrf = '';
    private string $jar;
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'appjar'); $this->boot(); }
    public function __destruct() { @unlink($this->jar); }
    private function boot(): void { $r = $this->call('GET', '/auth/config'); $this->csrf = $r['json']['csrf'] ?? ''; }
    public function call(string $method, string $route, ?array $body = null, array $query = [], bool $csrf = true): array
    {
        $url = $this->base . '/api/index.php?r=' . $route . ($query ? '&' . http_build_query($query) : '');
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($body !== null) { $headers[] = 'Content-Type: application/json'; }
        if ($csrf && $this->csrf !== '') { $headers[] = 'X-CSRF-Token: ' . $this->csrf; }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $head = substr($raw, 0, $hs); $text = substr($raw, $hs);
        return ['status' => $status, 'json' => json_decode($text, true), 'text' => $text, 'headers' => $head];
    }
    public function login(string $u, string $p = ''): array
    {
        global $PW;
        $r = $this->call('POST', '/auth/login', ['username' => $u, 'password' => $p ?: $PW]);
        if ($r['status'] === 200) { $this->csrf = $r['json']['csrf']; }
        return $r;
    }
}

function check(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail, $failures;
    if ($cond) { $pass++; echo "  \033[32m✔\033[0m $name\n"; }
    else { $fail++; $failures[] = $name; echo "  \033[31m✘ $name\033[0m $detail\n"; }
}
function section(string $t): void { echo "\n\033[1m$t\033[0m\n"; }

function jpegDataUrl(int $w = 300, int $h = 380): string
{
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 200, 220, 235));
    imagefilledellipse($im, (int) ($w / 2), (int) ($h / 2.4), 120, 150, imagecolorallocate($im, 150, 100, 70));
    ob_start(); imagejpeg($im); $b = (string) ob_get_clean();
    return 'data:image/jpeg;base64,' . base64_encode($b);
}
function summary(): never
{
    global $pass, $fail, $failures;
    echo "\n\033[1m" . ($fail === 0 ? "\033[32mALL {$pass} CHECKS PASSED" : "\033[31m{$fail} FAILED, {$pass} passed") . "\033[0m\n";
    foreach ($failures as $f) { echo "   - $f\n"; }
    exit($fail === 0 ? 0 : 1);
}
