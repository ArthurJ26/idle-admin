<?php
declare(strict_types=1);

/**
 * Cliente mínimo do Firestore/RTDB via REST com conta de serviço.
 * Sem Composer nem extensões além de curl + openssl.
 */
class Firebase
{
    private string $base;

    public function __construct(private string $projectId, private string $saPath, private ?string $rtdbUrl = null)
    {
        $this->base = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents";
    }

    // ───────── token OAuth2 (JWT assinado com a chave da conta de serviço) ─────────
    private function token(): string
    {
        $cache = sys_get_temp_dir() . '/idle_admin_token_' . md5($this->saPath);
        if (is_file($cache)) {
            $c = json_decode((string)file_get_contents($cache), true);
            if ($c && $c['exp'] > time() + 60) return $c['token'];
        }
        if (!is_file($this->saPath)) throw new RuntimeException('Arquivo da conta de serviço não encontrado: ' . $this->saPath);
        $sa = json_decode((string)file_get_contents($this->saPath), true);
        $now = time();
        $b64 = fn($d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $b64(json_encode([
            'iss' => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/datastore https://www.googleapis.com/auth/firebase.database https://www.googleapis.com/auth/userinfo.email',
            'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
        ]));
        openssl_sign("$head.$claim", $sig, $sa['private_key'], OPENSSL_ALGO_SHA256);
        $res = $this->http('POST', 'https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => "$head.$claim." . $b64($sig),
        ], false, true);
        file_put_contents($cache, json_encode(['token' => $res['access_token'], 'exp' => $now + (int)$res['expires_in']]));
        @chmod($cache, 0600);
        return $res['access_token'];
    }

    private function http(string $method, string $url, ?array $body = null, bool $auth = true, bool $form = false): array
    {
        $headers = [];
        if ($auth) $headers[] = 'Authorization: Bearer ' . $this->token();
        $payload = null;
        if ($body !== null) {
            if ($form) { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; $payload = http_build_query($body); }
            else { $headers[] = 'Content-Type: application/json'; $payload = json_encode($body, JSON_UNESCAPED_UNICODE); }
        }
        [$code, $out] = Http::request($method, $url, $headers, $payload);
        $data = json_decode($out, true) ?? [];
        if ($code === 404) return ['__notfound' => true];
        if ($code >= 400) throw new RuntimeException('Firebase HTTP ' . $code . ': ' . ($data['error']['message'] ?? $out));
        return $data;
    }

    // ───────── conversão de valores Firestore ─────────
    public static function enc($v): array
    {
        return match (true) {
            $v === null => ['nullValue' => null],
            is_bool($v) => ['booleanValue' => $v],
            is_int($v) => ['integerValue' => (string)$v],
            is_float($v) => ['doubleValue' => $v],
            is_array($v) && array_is_list($v) => ['arrayValue' => ['values' => array_map([self::class, 'enc'], $v)]],
            is_array($v) => ['mapValue' => ['fields' => self::fields($v)]],
            default => ['stringValue' => (string)$v],
        };
    }
    public static function fields(array $a): array { $o = []; foreach ($a as $k => $v) $o[$k] = self::enc($v); return $o ?: new stdClass; }

    public static function dec(array $v)
    {
        foreach ($v as $t => $x) {
            switch ($t) {
                case 'stringValue': case 'timestampValue': case 'referenceValue': return $x;
                case 'integerValue': return (int)$x;
                case 'doubleValue': return (float)$x;
                case 'booleanValue': return (bool)$x;
                case 'nullValue': return null;
                case 'arrayValue': return array_map([self::class, 'dec'], $x['values'] ?? []);
                case 'mapValue': return self::docFields($x['fields'] ?? []);
            }
        }
        return null;
    }
    public static function docFields(array $f): array { $o = []; foreach ($f as $k => $v) $o[$k] = self::dec($v); return $o; }
    private static function doc(array $d): array
    {
        $id = basename($d['name']);
        return ['id' => $id] + self::docFields($d['fields'] ?? []);
    }

    // ───────── Firestore ─────────
    public function get(string $path): ?array
    {
        $r = $this->http('GET', "{$this->base}/$path");
        return isset($r['__notfound']) ? null : self::doc($r);
    }

    /** @param array<int,array{0:string,1:string,2:mixed}> $filters  [campo, EQUAL|..., valor] */
    public function query(string $collection, array $filters = [], ?string $orderBy = null, bool $desc = true, int $limit = 500): array
    {
        $q = ['from' => [['collectionId' => $collection]], 'limit' => $limit];
        if ($filters) {
            $fs = array_map(fn($f) => ['fieldFilter' => ['field' => ['fieldPath' => $f[0]], 'op' => $f[1], 'value' => self::enc($f[2])]], $filters);
            $q['where'] = count($fs) === 1 ? $fs[0] : ['compositeFilter' => ['op' => 'AND', 'filters' => $fs]];
        }
        if ($orderBy) $q['orderBy'] = [['field' => ['fieldPath' => $orderBy], 'direction' => $desc ? 'DESCENDING' : 'ASCENDING']];
        $rows = $this->http('POST', "{$this->base}:runQuery", ['structuredQuery' => $q]);
        $out = [];
        foreach ($rows as $r) if (isset($r['document'])) $out[] = self::doc($r['document']);
        return $out;
    }

    public function count(string $collection, array $filters = []): int
    {
        $q = ['from' => [['collectionId' => $collection]]];
        if ($filters) {
            $fs = array_map(fn($f) => ['fieldFilter' => ['field' => ['fieldPath' => $f[0]], 'op' => $f[1], 'value' => self::enc($f[2])]], $filters);
            $q['where'] = count($fs) === 1 ? $fs[0] : ['compositeFilter' => ['op' => 'AND', 'filters' => $fs]];
        }
        $r = $this->http('POST', "{$this->base}:runAggregationQuery", [
            'structuredAggregationQuery' => ['structuredQuery' => $q, 'aggregations' => [['alias' => 'n', 'count' => new stdClass]]]]);
        return (int)($r[0]['result']['aggregateFields']['n']['integerValue'] ?? 0);
    }

    /** Atualiza só os campos informados (cria o documento se não existir). */
    public function update(string $path, array $data): void
    {
        $mask = implode('&', array_map(fn($k) => 'updateMask.fieldPaths=' . rawurlencode($k), array_keys($data)));
        $this->http('PATCH', "{$this->base}/$path?$mask", ['fields' => self::fields($data)]);
    }

    public function add(string $collection, array $data): string
    {
        $r = $this->http('POST', "{$this->base}/$collection", ['fields' => self::fields($data)]);
        return basename($r['name']);
    }

    public function delete(string $path): void { $this->http('DELETE', "{$this->base}/$path"); }

    // ───────── Realtime Database (presença) ─────────
    public function presenca(): array
    {
        if (!$this->rtdbUrl) return [];
        try {
            $r = $this->http('GET', rtrim($this->rtdbUrl, '/') . '/status.json');
            return isset($r['__notfound']) ? [] : $r;
        } catch (Throwable) { return []; }
    }
}
