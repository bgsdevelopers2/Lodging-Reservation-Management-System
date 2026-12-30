<?php
require_once __DIR__ . '/env.php';

/**
 * Cloudflare D1 REST API (/query) client for SQLite queries.
 * Supports parameterized `?` bindings, atomic batch() execution,
 * cURL with TLS file_get_contents stream fallback, and ping().
 */
class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int $timeout;

    public function __construct(?string $accountId = null, ?string $apiToken = null, ?string $databaseId = null, int $timeout = 20)
    {
        $this->accountId = $accountId ?? (string) env_cf('ACCOUNT_ID', '');
        $this->apiToken = $apiToken ?? (string) env_cf('API_TOKEN', '');
        $this->databaseId = $databaseId ?? (string) env_cf('D1_DATABASE_ID', '');
        $this->timeout = $timeout;

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException('Cloudflare D1 configuration is incomplete. Set CF_ACCOUNT_ID/CLOUDFLARE_ACCOUNT_ID, CF_API_TOKEN/CLOUDFLARE_API_TOKEN, and CF_D1_DATABASE_ID/CLOUDFLARE_D1_DATABASE_ID.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single SQLite statement with positional `?` bindings.
     *
     * @return array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, changes: int, last_insert_id: int}
     */
    public function query(string $sql, array $params = []): array
    {
        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $decoded = $this->request($payload);
        $first = $decoded['result'][0] ?? [];
        $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];

        return [
            'rows' => is_array($first['results'] ?? null) ? $first['results'] : [],
            'meta' => $meta,
            'changes' => (int) ($meta['changes'] ?? 0),
            'last_insert_id' => (int) ($meta['last_row_id'] ?? 0),
        ];
    }

    /**
     * Execute multiple parameterized statements atomically via D1 /query batch payload.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     * @return array<int, array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, changes: int, last_insert_id: int}>
     */
    public function batch(array $statements): array
    {
        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            $item = ['sql' => (string) ($stmt['sql'] ?? '')];
            if (!empty($stmt['params']) && is_array($stmt['params'])) {
                $item['params'] = array_values($stmt['params']);
            }
            $batchPayload[] = $item;
        }

        $decoded = $this->request(['batch' => $batchPayload]);
        $results = [];
        foreach (($decoded['result'] ?? []) as $entry) {
            $meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
            $results[] = [
                'rows' => is_array($entry['results'] ?? null) ? $entry['results'] : [],
                'meta' => $meta,
                'changes' => (int) ($meta['changes'] ?? 0),
                'last_insert_id' => (int) ($meta['last_row_id'] ?? 0),
            ];
        }

        return $results;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)['rows'];
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    public function execute(string $sql, array $params = []): array
    {
        $res = $this->query($sql, $params);
        return [
            'changes' => $res['changes'],
            'last_insert_id' => $res['last_insert_id'],
            'meta' => $res['meta'],
        ];
    }

    public function ping(): bool
    {
        $row = $this->fetchOne('SELECT 1 AS ok');
        return isset($row['ok']) && (int) $row['ok'] === 1;
    }

    /**
     * Send JSON payload to Cloudflare D1 REST API using cURL or TLS stream fallback.
     */
    private function request(array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new RuntimeException('Failed to encode D1 request payload: ' . json_last_error_msg());
        }

        if (extension_loaded('curl') && function_exists('curl_init')) {
            [$statusCode, $rawResponse] = $this->sendWithCurl($body);
        } else {
            [$statusCode, $rawResponse] = $this->sendWithStream($body);
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON response from D1 API (HTTP {$statusCode}).");
        }

        if ($statusCode >= 400 || empty($decoded['success'])) {
            $errors = $decoded['errors'] ?? [];
            $messages = [];
            if (is_array($errors)) {
                foreach ($errors as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $messages[] = (string) $err['message'];
                    }
                }
            }
            $detail = !empty($messages) ? implode('; ', $messages) : "HTTP {$statusCode}";
            throw new RuntimeException('D1 query failed: ' . $detail);
        }

        return $decoded;
    }

    private function sendWithCurl(string $body): array
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL for D1 API.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $rawResponse = curl_exec($ch);
        $curlErr = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            throw new RuntimeException('D1 cURL transport error: ' . $curlErr);
        }

        return [$statusCode, (string) $rawResponse];
    }

    private function sendWithStream(string $body): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'Content-Length: ' . strlen($body),
                ]),
                'content' => $body,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $rawResponse = @file_get_contents($this->endpoint, false, $context);
        if ($rawResponse === false) {
            $lastErr = error_get_last();
            throw new RuntimeException('D1 stream transport error: ' . ($lastErr['message'] ?? 'unknown error'));
        }

        $statusCode = 200;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $hdr, $m)) {
                    $statusCode = (int) $m[1];
                }
            }
        }

        return [$statusCode, (string) $rawResponse];
    }
}
