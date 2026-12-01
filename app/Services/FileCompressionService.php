<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class FileCompressionService
{
    /**
     * Simpan file unggahan siswa dengan kompresi otomatis:
     * - Gambar (JPG/PNG/WEBP): resize maks 1600px + kompresi WebP/JPEG.
     * - Dokumen (PDF/DOC/DOCX/PPT/XLS/dll): dikompres ke arsip ZIP jika menghasilkan ukuran lebih kecil.
     *
     * @return array{path: string, compressed: bool, original_size: int, final_size: int}
     */
    public function storeCompressed(UploadedFile $file, string $folder, string $disk = 'public'): array
    {
        $originalSize = (int) ($file->getSize() ?: 0);
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) $file->getClientOriginalExtension());

        // 1. Kompresi Gambar via GD
        if (str_starts_with($mime, 'image/') && function_exists('imagecreatefromstring')) {
            $imageResult = $this->compressImage($file, $folder, $disk);
            if ($imageResult !== null) {
                return [
                    'path'          => $imageResult['path'],
                    'compressed'    => true,
                    'original_size' => $originalSize,
                    'final_size'    => $imageResult['size'],
                ];
            }
        }

        // 2. Kompresi Dokumen via ZipArchive (kecuali sudah .zip atau video .mp4)
        if (!in_array($ext, ['zip', 'rar', '7z', 'mp4', 'webm'], true) && class_exists(ZipArchive::class)) {
            $zipResult = $this->compressToZip($file, $folder, $disk, $originalSize);
            if ($zipResult !== null) {
                return [
                    'path'          => $zipResult['path'],
                    'compressed'    => true,
                    'original_size' => $originalSize,
                    'final_size'    => $zipResult['size'],
                ];
            }
        }

        // 3. Fallback: simpan normal jika tidak bisa dikompres lebih kecil
        $path = $file->store($folder, $disk);
        $finalSize = Storage::disk($disk)->exists($path)
            ? (int) Storage::disk($disk)->size($path)
            : $originalSize;

        return [
            'path'          => $path,
            'compressed'    => false,
            'original_size' => $originalSize,
            'final_size'    => $finalSize,
        ];
    }

    private function compressImage(UploadedFile $file, string $folder, string $disk): ?array
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $maxWidth = 1600;
        $target = $src;

        if ($width > $maxWidth && $height > 0) {
            $newHeight = (int) round(($maxWidth / $width) * $height);
            $resized = imagecreatetruecolor($maxWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
            imagedestroy($src);
            $target = $resized;
        }

        $baseName = Str::uuid()->toString();
        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($target, null, 78);
            $ext = 'webp';
        } else {
            imagejpeg($target, null, 78);
            $ext = 'jpg';
        }
        $bytes = ob_get_clean();
        imagedestroy($target);

        if ($bytes === false || $bytes === '') {
            return null;
        }

        $relativePath = trim($folder, '/') . '/' . $baseName . '.' . $ext;
        Storage::disk($disk)->put($relativePath, $bytes);

        return [
            'path' => $relativePath,
            'size' => strlen($bytes),
        ];
    }

    private function compressToZip(UploadedFile $file, string $folder, string $disk, int $originalSize): ?array
    {
        $tmpZip = tempnam(sys_get_temp_dir(), 'lms_zip_');
        if ($tmpZip === false) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpZip);
            return null;
        }

        $safeOriginalName = preg_replace('/[^A-Za-z0-9_\.\-]/', '_', $file->getClientOriginalName()) ?: ('tugas_' . time());
        $zip->addFile($file->getRealPath(), $safeOriginalName);
        $zip->setCompressionIndex(0, ZipArchive::CM_DEFLATE, 9);
        $zip->close();

        $zipSize = @filesize($tmpZip);
        if ($zipSize === false || ($originalSize > 0 && $zipSize >= $originalSize)) {
            @unlink($tmpZip);
            return null;
        }

        $relativePath = trim($folder, '/') . '/' . Str::uuid()->toString() . '.zip';
        $stream = fopen($tmpZip, 'rb');
        Storage::disk($disk)->put($relativePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($tmpZip);

        return [
            'path' => $relativePath,
            'size' => (int) $zipSize,
        ];
    }
}
