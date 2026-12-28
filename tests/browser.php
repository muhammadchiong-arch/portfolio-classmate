<?php
declare(strict_types=1);

/** Tools shared by the tests: a pass/fail counter and a small browser. */

$passed = $failed = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  pass  ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "  ($detail)") . "\n";
}

/** A small browser: keeps cookies, does not follow redirects. */
final class Visitor
{
    public array $cookies = [];
    public int $status = 0;
    public string $body = '';
    public string $headers = '';
    public string $location = '';

    public function get(string $url): self
    {
        return $this->send('GET', $url);
    }

    /** Sends a form. It takes the security token from the page unless told not to. */
    public function post(string $url, array $fields, ?string $page = null): self
    {
        if (!array_key_exists('_csrf', $fields)) {
            $this->get($page ?? $url);
            $fields['_csrf'] = $this->token();
        }
        return $this->send('POST', $url, array_filter($fields, static fn ($value) => $value !== null));
    }

    public function token(): string
    {
        return preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->body, $match) ? $match[1] : '';
    }

    public function has(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES | ENT_HTML5), $text);
    }

    public function loggedIn(): bool
    {
        return $this->get(dashboard_url())->status === 200;
    }

    /** Sends a form with files: [field, file name, content]. The browser's claimed type is always wrong on purpose. */
    public function upload(string $url, array $fields, array $files, ?string $page = null): self
    {
        if (!array_key_exists('_csrf', $fields)) {
            $this->get($page ?? $url);
            $fields['_csrf'] = $this->token();
        }
        $line = 'line' . bin2hex(random_bytes(8));
        $body = '';
        foreach ($fields as $name => $value) {
            $body .= "--$line\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
        }
        foreach ($files as [$field, $name, $content]) {
            $body .= "--$line\r\nContent-Disposition: form-data; name=\"$field\"; filename=\"$name\"\r\nContent-Type: image/jpeg\r\n\r\n$content\r\n";
        }
        return $this->send('POST', $url, [], "$body--$line--\r\n", "multipart/form-data; boundary=$line");
    }

    public array $extra = [];

    private function send(string $method, string $url, array $fields = [], ?string $body = null, string $type = 'application/x-www-form-urlencoded'): self
    {
        $url = strtok($url, '#');
        $cookies = implode('; ', array_map(static fn ($name, $value) => "$name=$value", array_keys($this->cookies), $this->cookies));
        $context = stream_context_create(['http' => [
            'method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20,
            'header' => implode('', array_map(static fn ($line) => "$line\r\n", $this->extra)) . "Cookie: $cookies\r\nConnection: close\r\n" . ($method === 'POST' ? "Content-Type: $type\r\n" : ''),
            'content' => $body ?? http_build_query($fields),
        ]]);
        $this->body = (string) @file_get_contents($url, false, $context);
        $lines = $http_response_header ?? [];
        if (!$lines) {
            exit("Could not open $url. Check that Apache is on and that BASE_URL is right.\n");
        }
        $this->status = (int) explode(' ', $lines[0])[1];
        $this->headers = implode("\n", $lines);
        $this->location = preg_match('/^Location: (.+)$/mi', $this->headers, $match) ? trim($match[1]) : '';
        foreach ($lines as $line) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)(.*)$/i', $line, $match)) {
                $gone = $match[2] === 'deleted' || $match[2] === '' || preg_match('/Max-Age=0/i', $match[3]);
                if ($gone) {
                    unset($this->cookies[$match[1]]);
                } else {
                    $this->cookies[$match[1]] = urldecode($match[2]);
                }
            }
        }
        return $this;
    }
}

function clear_my_limits(): void
{
    foreach (['127.0.0.1', '0000000000000000'] as $ip) {
        foreach (array_keys(RATE_LIMITS) as $action) {
            rate_limit_clear($action, $ip);
        }
    }
}

function count_rows(string $table, int $userId): int
{
    return (int) run_query("SELECT COUNT(*) FROM $table WHERE user_id = ?", [$userId])->fetchColumn();
}
