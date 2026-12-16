<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImageUploadService
{
    private const int MAX_WIDTH = 800;
    private const int MAX_BYTES = 150 * 1024;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/plats')]
        private readonly string $uploadDir,
    ) {
    }

    /**
     * Converts an uploaded dish photo to WebP (max 800px wide, under 150 KB).
     */
    public function upload(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new \RuntimeException('Le fichier envoyé est invalide.');
        }

        $contents = file_get_contents($file->getPathname());
        if ($contents === false) {
            throw new \RuntimeException('Impossible de lire l\'image envoyée.');
        }

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw new \InvalidArgumentException('Format d\'image non pris en charge (utilisez JPEG, PNG ou WebP).');
        }

        $source = $this->applyExifOrientation($source, $file->getPathname());
        $resized = $this->resizeIfNeeded($source);

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }

        $filename = bin2hex(random_bytes(8)).'.webp';
        $targetPath = $this->uploadDir.'/'.$filename;

        $this->saveWebpUnderLimit($resized, $targetPath);

        return $filename;
    }

    public function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safeName = basename($filename);
        $path = $this->uploadDir.'/'.$safeName;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? null;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function resizeIfNeeded(\GdImage $source): \GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= self::MAX_WIDTH && $height <= self::MAX_WIDTH) {
            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);

            return $source;
        }

        if ($width >= $height) {
            $newWidth = self::MAX_WIDTH;
            $newHeight = max(1, (int) round($height * (self::MAX_WIDTH / $width)));
        } else {
            $newHeight = self::MAX_WIDTH;
            $newWidth = max(1, (int) round($width * (self::MAX_WIDTH / $height)));
        }

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private function saveWebpUnderLimit(\GdImage $image, string $targetPath): void
    {
        foreach ([82, 72, 60, 50, 40] as $quality) {
            imagewebp($image, $targetPath, $quality);
            clearstatcache(true, $targetPath);
            if (is_file($targetPath) && filesize($targetPath) <= self::MAX_BYTES) {
                return;
            }
        }
    }
}
