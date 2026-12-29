<?php

namespace App\Services\Renewal;

/**
 * Membaca tanggal kedaluwarsa sertifikat SSL sebuah domain (REN-07).
 * Sertifikat tidak diverifikasi di sini; yang dibaca hanya tanggal dan penerbitnya.
 */
class SslInspector
{
    /** @return array{expires_at:\DateTimeImmutable, issuer:string}|array{error:string} */
    public function inspect(string $host, int $port = 443, int $timeout = 10): array
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'SNI_enabled' => true,
            'peer_name' => $host,
        ]]);

        $errno = 0;
        $errstr = '';
        $client = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$client) {
            return ['error' => 'Tidak bisa membuka koneksi HTTPS' . ($errstr ? ": {$errstr}" : '.')];
        }

        $params = stream_context_get_params($client);
        fclose($client);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        $info = $cert ? openssl_x509_parse($cert) : false;
        if (!$info || empty($info['validTo_time_t'])) {
            return ['error' => 'Sertifikat SSL tidak terbaca.'];
        }

        return [
            'expires_at' => (new \DateTimeImmutable())->setTimestamp((int) $info['validTo_time_t']),
            'issuer' => (string) ($info['issuer']['O'] ?? $info['issuer']['CN'] ?? ''),
        ];
    }
}
