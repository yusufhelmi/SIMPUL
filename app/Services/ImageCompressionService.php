<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageCompressionService
{
    /**
     * Kompres gambar JPG/PNG untuk disimpan ke MySQL (base64).
     * File PDF selalu dilewati dan disimpan apa adanya.
     * Jika ekstensi GD tidak tersedia atau kompresi gagal, fallback aman ke file asli.
     *
     * @return array{data: string, mime: string, size: int, name: string}
     */
    public function compressForDatabase(UploadedFile $file, int $maxSide = 1400, int $jpegQuality = 78): array
    {
        $realPath = $file->getRealPath();
        $originalBinary = $realPath !== false ? (string) file_get_contents($realPath) : '';
        $originalMime = $file->getMimeType() ?: 'application/octet-stream';
        $originalSize = strlen($originalBinary);

        $rawName = basename((string) $file->getClientOriginalName());
        $cleanName = preg_replace('/[^A-Za-z0-9._-]/', '_', $rawName) ?: ('kwitansi_'.now()->format('YmdHis'));
        $cleanName = substr($cleanName, 0, 255);

        // File PDF atau non-JPEG/PNG wajib dilewati tanpa diubah
        if (! in_array($originalMime, ['image/jpeg', 'image/png'], true)) {
            return [
                'data' => base64_encode($originalBinary),
                'mime' => $originalMime,
                'size' => $originalSize,
                'name' => $cleanName,
            ];
        }

        // Cek ketersediaan ekstensi GD
        if (
            ! extension_loaded('gd')
            || ! function_exists('imagecreatefromstring')
            || ! function_exists('imagecreatetruecolor')
            || ! function_exists('imagecopyresampled')
            || ! function_exists('imagejpeg')
        ) {
            return [
                'data' => base64_encode($originalBinary),
                'mime' => $originalMime,
                'size' => $originalSize,
                'name' => $cleanName,
            ];
        }

        try {
            $source = @imagecreatefromstring($originalBinary);
            if ($source === false) {
                return [
                    'data' => base64_encode($originalBinary),
                    'mime' => $originalMime,
                    'size' => $originalSize,
                    'name' => $cleanName,
                ];
            }

            // Perbaiki rotasi otomatis foto HP (khusus JPEG dengan EXIF)
            if ($originalMime === 'image/jpeg' && function_exists('exif_read_data') && $realPath !== false) {
                $source = $this->fixJpegOrientation($source, $realPath);
            }

            $srcW = imagesx($source);
            $srcH = imagesy($source);

            if ($srcW <= 0 || $srcH <= 0) {
                imagedestroy($source);

                return [
                    'data' => base64_encode($originalBinary),
                    'mime' => $originalMime,
                    'size' => $originalSize,
                    'name' => $cleanName,
                ];
            }

            $longest = max($srcW, $srcH);
            if ($longest > $maxSide) {
                $ratio = $maxSide / $longest;
                $dstW = max(1, (int) round($srcW * $ratio));
                $dstH = max(1, (int) round($srcH * $ratio));
            } else {
                $dstW = $srcW;
                $dstH = $srcH;
            }

            $canvas = imagecreatetruecolor($dstW, $dstH);
            if ($canvas === false) {
                imagedestroy($source);

                return [
                    'data' => base64_encode($originalBinary),
                    'mime' => $originalMime,
                    'size' => $originalSize,
                    'name' => $cleanName,
                ];
            }

            // Isi latar putih agar PNG transparan tidak berubah menjadi latar hitam
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);

            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
            imagedestroy($source);

            ob_start();
            $encoded = imagejpeg($canvas, null, max(50, min(92, $jpegQuality)));
            $compressedBinary = $encoded ? (string) ob_get_clean() : '';
            if (! $encoded) {
                @ob_end_clean();
            }
            imagedestroy($canvas);

            $compressedSize = strlen($compressedBinary);

            // Pakai hasil kompres hanya jika benar-benar lebih kecil dari file asli
            if ($compressedSize > 0 && $compressedSize < $originalSize) {
                $jpgName = preg_replace('/\.png$/i', '.jpg', $cleanName) ?: $cleanName;

                return [
                    'data' => base64_encode($compressedBinary),
                    'mime' => 'image/jpeg',
                    'size' => $compressedSize,
                    'name' => substr($jpgName, 0, 255),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('Kompresi gambar kwitansi gagal, fallback ke file asli', [
                'mime' => $originalMime,
                'message' => $e->getMessage(),
            ]);
        }

        return [
            'data' => base64_encode($originalBinary),
            'mime' => $originalMime,
            'size' => $originalSize,
            'name' => $cleanName,
        ];
    }

    /**
     * Putar gambar JPEG sesuai tag EXIF Orientation dari kamera HP.
     */
    private function fixJpegOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('imagerotate')) {
            return $image;
        }

        try {
            $exif = @exif_read_data($path);
            if (! is_array($exif) || empty($exif['Orientation'])) {
                return $image;
            }

            $angle = match ((int) $exif['Orientation']) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = @imagerotate($image, $angle, 0);
                if ($rotated instanceof \GdImage) {
                    imagedestroy($image);

                    return $rotated;
                }
            }
        } catch (Throwable) {
            // Abaikan error EXIF agar proses upload tidak terganggu
        }

        return $image;
    }
}
