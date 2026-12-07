<?php
declare(strict_types=1);

/**
 * Cliente HTTP único do painel. Usa cURL quando existe e, se a extensão não
 * estiver carregada (comum em alguns XAMPP/Windows), usa streams do PHP
 * (precisa de allow_url_fopen=On e da extensão openssl).
 */
class Http
{
    /** Procura um bundle de certificados (CA) para validar HTTPS. */
    private static function caBundle(): ?string
    {
        $c = [cfg('ca_bundle'), ini_get('curl.cainfo'), ini_get('openssl.cafile'),
              'C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem',
              '/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem'];
        foreach ($c as $p) if ($p && is_file($p)) return $p;
        return null;
    }

    /** @return array{0:int,1:string} [status, corpo] */
    public static function request(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $ca = self::caBundle();

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
                  CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers];
            if ($body !== null) $o[CURLOPT_POSTFIELDS] = $body;
            if ($ca) $o[CURLOPT_CAINFO] = $ca;
            curl_setopt_array($ch, $o);
            $out = curl_exec($ch);
            if ($out === false) throw new RuntimeException('Falha de rede: ' . curl_error($ch));
            return [(int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string)$out];
        }

        if (!extension_loaded('openssl'))
            throw new RuntimeException('Ative a extensão curl ou openssl do PHP (php.ini).');
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        if ($ca) $ssl['cafile'] = $ca;
        $ctx = stream_context_create([
            'http' => ['method' => $method, 'header' => implode("\r\n", $headers),
                       'content' => $body ?? '', 'ignore_errors' => true, 'timeout' => 20],
            'ssl' => $ssl,
        ]);
        $out = @file_get_contents($url, false, $ctx);
        if ($out === false) {
            $e = error_get_last()['message'] ?? 'erro desconhecido';
            throw new RuntimeException('Falha de rede: ' . $e);
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $h)
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $status = (int)$m[1]; // último (após redirects)
        return [$status, $out];
    }
}
