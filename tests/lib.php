<?php
// Minimal integration test toolkit: HTTP client with cookie jar + CSRF handling, and assertions.
define('ITOMS_ROOT', dirname(__DIR__)); require_once ITOMS_ROOT . '/app/bootstrap.php';
use ITOMS\Database as DB;
$GLOBALS['T'] = ['pass' => 0, 'fail' => 0, 'skip' => 0, 'log' => [], 'group' => ''];
function group(string $g): void { $GLOBALS['T']['group'] = $g; echo "\n== $g\n"; }
function check(string $name, bool $ok, string $detail = ''): void {
    $T = &$GLOBALS['T']; $ok ? $T['pass']++ : $T['fail']++; $T['log'][] = [$T['group'], $name, $ok ? 'PASS' : 'FAIL', $detail];
    echo ($ok ? '  PASS ' : '  FAIL ') . $name . ($ok || !$detail ? '' : "  -- $detail") . "\n";
}
function skip(string $name, string $why): void { $T = &$GLOBALS['T']; $T['skip']++; $T['log'][] = [$T['group'], $name, 'SKIP', $why]; echo "  SKIP $name ($why)\n"; }
class Client {
    public string $jar; public ?string $csrf = null; public int $code = 0; public string $body = ''; public ?string $location = null; public array $headers = [];
    public function __construct(public string $base = 'http://127.0.0.1:8099') { $this->jar = tempnam(sys_get_temp_dir(), 'itj'); }
    private function req(string $method, string $path, ?array $data = null, array $hdr = [], ?string $raw = null, array $files = []): self {
        $ch = curl_init(preg_match('#^https?://#', $path) ? $path : $this->base . $path);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $hdr]);
        if ($method === 'POST') { $post = $raw ?? ($files ? $data + $files : http_build_query($data ?? [])); curl_setopt($ch, CURLOPT_POSTFIELDS, $post); }
        $r = curl_exec($ch); $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $this->code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $h = substr((string)$r, 0, $hs); $this->body = substr((string)$r, $hs); curl_close($ch);
        $this->location = preg_match('/^Location:\s*(\S+)/mi', $h, $m) ? $m[1] : null; $this->headers = [];
        foreach (explode("\r\n", $h) as $l) { if (str_contains($l, ':')) { [$k, $v] = explode(':', $l, 2); $this->headers[strtolower(trim($k))] = trim($v); } }
        if (preg_match('/name="_csrf" value="([0-9a-f]{64})"/', $this->body, $m) || preg_match('/name="csrf" content="([0-9a-f]{64})"/', $this->body, $m)) { $this->csrf = $m[1]; }
        return $this;
    }
    public function get(string $p): self { return $this->req('GET', $p); }
    public function post(string $p, array $d = [], bool $csrf = true): self { if ($csrf) { $d['_csrf'] = $this->csrf; } return $this->req('POST', $p, $d); }
    public function postFile(string $p, array $d, string $field, string $path, string $name, string $mime): self { $d['_csrf'] = $this->csrf; return $this->req('POST', $p, $d, [], null, [$field => new CURLFile($path, $mime, $name)]); }
    public function json(string $p, array $payload, bool $csrf = true, array $extra = []): self { $h = array_merge(['Content-Type: application/json', 'Accept: application/json'], $extra); if ($csrf) { $h[] = 'X-CSRF-Token: ' . $this->csrf; } return $this->req('POST', $p, null, $h, json_encode($payload)); }
    public function login(string $email, string $pw = 'Demo-Password-2026'): self { $this->get('/login'); $this->post('/login', ['email' => $email, 'password' => $pw]); $this->get('/'); return $this; }
    public function has(string $needle): bool { return str_contains($this->body, $needle); }
}
function as_user(string $u): Client { return (new Client())->login("$u@itoms.local"); }
function finish(): int {
    $T = $GLOBALS['T']; echo "\n" . str_repeat('=', 50) . "\nPassed: {$T['pass']}  Failed: {$T['fail']}  Skipped: {$T['skip']}\n"; return $T['fail'] ? 1 : 0;
}
