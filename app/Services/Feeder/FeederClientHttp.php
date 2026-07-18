<?php

namespace App\Services\Feeder;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Klien web service Neo Feeder (JSON, act-based).
 * Endpoint umumnya http://<host>:3003/ws/live2.php
 *
 * Nama act & struktur payload mengikuti dokumentasi WS Neo Feeder;
 * bila versi Feeder terpasang berbeda, sesuaikan di FeederSyncService
 * (klien ini sengaja bodoh — hanya meneruskan act + data).
 */
class FeederClientHttp implements FeederClientInterface
{
    public function __construct(
        private string $url,
        private string $username,
        private string $password,
    ) {}

    public function tesKoneksi(): string
    {
        $this->tokenSegar();

        return 'Terhubung ke '.$this->url;
    }

    public function act(string $aksi, array $data = []): array
    {
        $respons = $this->kirim($aksi, $data + ['token' => $this->token()]);

        // Token kedaluwarsa → ambil ulang sekali
        if (($respons['error_code'] ?? 0) == 100) {
            $respons = $this->kirim($aksi, $data + ['token' => $this->tokenSegar()]);
        }

        if (($respons['error_code'] ?? 1) != 0) {
            throw new FeederException($respons['error_desc'] ?? 'Feeder mengembalikan error tanpa keterangan.');
        }

        return $respons['data'] ?? [];
    }

    private function kirim(string $aksi, array $payload): array
    {
        $respons = Http::timeout(60)
            ->asJson()
            ->post($this->url, ['act' => $aksi] + $payload);

        if ($respons->failed()) {
            throw new FeederException("Koneksi ke Feeder gagal (HTTP {$respons->status()}).");
        }

        return $respons->json() ?? [];
    }

    private function token(): string
    {
        return Cache::remember('feeder-token', now()->addMinutes(30), fn () => $this->mintaToken());
    }

    private function tokenSegar(): string
    {
        Cache::forget('feeder-token');

        return $this->token();
    }

    private function mintaToken(): string
    {
        $respons = $this->kirim('GetToken', [
            'username' => $this->username,
            'password' => $this->password,
        ]);

        $token = $respons['data']['token'] ?? null;
        if (! $token) {
            throw new FeederException('GetToken gagal: '.($respons['error_desc'] ?? 'periksa kredensial Feeder.'));
        }

        return $token;
    }
}
