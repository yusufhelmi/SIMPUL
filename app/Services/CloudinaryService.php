<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CloudinaryService
{
    /**
     * Cek apakah seluruh kredensial Cloudinary sudah dikonfigurasi.
     */
    public function isConfigured(): bool
    {
        return trim((string) config('services.cloudinary.cloud_name')) !== ''
            && trim((string) config('services.cloudinary.api_key')) !== ''
            && trim((string) config('services.cloudinary.api_secret')) !== '';
    }

    /**
     * Unggah gambar ke Cloudinary via REST API v1_1 dengan signed upload (SHA-1).
     *
     * @return array{url: string, public_id: string}
     */
    public function uploadImage(UploadedFile $file, ?string $folder = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Cloudinary belum diatur di environment server.');
        }

        $cloudName = trim((string) config('services.cloudinary.cloud_name'));
        $apiKey = trim((string) config('services.cloudinary.api_key'));
        $apiSecret = trim((string) config('services.cloudinary.api_secret'));
        $targetFolder = trim((string) ($folder ?? config('services.cloudinary.folder', 'simpul/katalog')));
        $timestamp = time();

        $paramsToSign = ['timestamp' => $timestamp];
        if ($targetFolder !== '') {
            $paramsToSign['folder'] = $targetFolder;
        }
        $signature = $this->generateSignature($paramsToSign, $apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloudName}/image/upload";
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('File gambar tidak dapat dibaca untuk diunggah.');
        }

        try {
            $payload = [
                'api_key' => $apiKey,
                'timestamp' => (string) $timestamp,
                'signature' => $signature,
            ];
            if ($targetFolder !== '') {
                $payload['folder'] = $targetFolder;
            }

            $response = Http::timeout(25)
                ->attach('file', $contents, $file->getClientOriginalName() ?: 'image.jpg')
                ->post($endpoint, $payload);
        } catch (Throwable $e) {
            Log::error('Koneksi ke Cloudinary gagal saat upload gambar', [
                'cloud_name' => $cloudName,
                'message' => $e->getMessage(),
            ]);

            throw new RuntimeException('Gagal terhubung ke server gambar Cloudinary. Silakan coba lagi beberapa saat.');
        }

        if (! $response->successful()) {
            $remoteMessage = (string) ($response->json('error.message') ?? 'HTTP '.$response->status());
            Log::error('Upload gambar ke Cloudinary ditolak', [
                'cloud_name' => $cloudName,
                'status' => $response->status(),
                'error' => $remoteMessage,
            ]);

            throw new RuntimeException('Gagal mengunggah gambar ke Cloudinary: '.$remoteMessage);
        }

        $secureUrl = (string) $response->json('secure_url');
        $publicId = (string) $response->json('public_id');

        if ($secureUrl === '' || $publicId === '') {
            Log::error('Respons upload Cloudinary tidak lengkap', [
                'cloud_name' => $cloudName,
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Respons dari Cloudinary tidak valid. Silakan coba unggah ulang.');
        }

        return [
            'url' => $secureUrl,
            'public_id' => $publicId,
        ];
    }

    /**
     * Hapus gambar dari Cloudinary berdasarkan public_id.
     * Kegagalan dicatat ke log warning tanpa menghentikan proses utama.
     */
    public function deleteImage(string $publicId): bool
    {
        $publicId = trim($publicId);
        if ($publicId === '' || ! $this->isConfigured()) {
            return false;
        }

        $cloudName = trim((string) config('services.cloudinary.cloud_name'));
        $apiKey = trim((string) config('services.cloudinary.api_key'));
        $apiSecret = trim((string) config('services.cloudinary.api_secret'));
        $timestamp = time();

        $signature = $this->generateSignature([
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ], $apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy";

        try {
            $response = Http::timeout(20)
                ->asForm()
                ->post($endpoint, [
                    'public_id' => $publicId,
                    'api_key' => $apiKey,
                    'timestamp' => (string) $timestamp,
                    'signature' => $signature,
                ]);

            if (! $response->successful()) {
                Log::warning('Gagal menghapus gambar lama di Cloudinary', [
                    'public_id' => $publicId,
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Exception saat menghapus gambar lama di Cloudinary', [
                'public_id' => $publicId,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Sisipkan transformasi auto-optimasi (f_auto, q_auto, w_{width}, c_limit) pada URL Cloudinary.
     */
    public static function optimizedUrl(?string $url, int $width = 800): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);
        $needle = '/image/upload/';

        if (! str_contains($url, 'res.cloudinary.com') || ! str_contains($url, $needle)) {
            return $url;
        }

        if (str_contains($url, '/image/upload/f_auto,q_auto')) {
            return $url;
        }

        $safeWidth = max(100, min(2000, $width));
        $transform = "f_auto,q_auto,w_{$safeWidth},c_limit/";

        return preg_replace(
            '#/image/upload/#',
            '/image/upload/'.$transform,
            $url,
            1
        ) ?: $url;
    }

    /**
     * Hitung signature SHA-1 Cloudinary (parameter diurutkan alfabetis + api_secret).
     *
     * @param  array<string, scalar>  $params
     */
    private function generateSignature(array $params, string $apiSecret): string
    {
        ksort($params);

        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = "{$key}={$value}";
        }

        return sha1(implode('&', $parts).$apiSecret);
    }
}
