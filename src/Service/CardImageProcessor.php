<?php

declare(strict_types=1);

namespace App\Service;

final class CardImageProcessor
{
    public const MAX_BYTES = 2097152;
    public const MAX_DIMENSION = 4000;
    private const TARGET_WIDTH = 600;
    private const TARGET_HEIGHT = 840;
    private const QUALITY = 85;
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function process(string $tmpPath, int $uploadError, int $size, string $originalName): string
    {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            throw new \DomainException('card_image_missing');
        }

        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new \DomainException('card_image_too_large');
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new \DomainException('card_image_upload_failed');
        }

        if ($size <= 0) {
            throw new \DomainException('card_image_missing');
        }

        if ($size > self::MAX_BYTES) {
            throw new \DomainException('card_image_too_large');
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \DomainException('card_image_invalid_type');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);

        if (!is_string($mime) || !in_array($mime, self::ALLOWED_MIME, true)) {
            throw new \DomainException('card_image_invalid_type');
        }

        $info = @getimagesize($tmpPath);

        if ($info === false) {
            throw new \DomainException('card_image_invalid_image');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if ($width <= 0 || $height <= 0) {
            throw new \DomainException('card_image_invalid_image');
        }

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new \DomainException('card_image_dimensions_too_large');
        }

        $bytes = file_get_contents($tmpPath);

        if ($bytes === false) {
            throw new \DomainException('card_image_invalid_image');
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new \DomainException('card_image_invalid_image');
        }

        $canvas = null;

        try {
            $targetRatio = self::TARGET_WIDTH / self::TARGET_HEIGHT;
            $sourceRatio = $width / $height;

            if ($sourceRatio > $targetRatio) {
                $sourceHeight = $height;
                $sourceWidth = (int) round($height * $targetRatio);
                $sourceX = intdiv($width - $sourceWidth, 2);
                $sourceY = 0;
            } else {
                $sourceWidth = $width;
                $sourceHeight = (int) round($width / $targetRatio);
                $sourceX = 0;
                $sourceY = intdiv($height - $sourceHeight, 2);
            }

            $canvas = imagecreatetruecolor(self::TARGET_WIDTH, self::TARGET_HEIGHT);

            if ($canvas === false) {
                throw new \DomainException('card_image_processing_failed');
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);

            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

            if ($transparent === false || !imagefill($canvas, 0, 0, $transparent)) {
                throw new \DomainException('card_image_processing_failed');
            }

            if (!imagecopyresampled($canvas, $image, 0, 0, $sourceX, $sourceY, self::TARGET_WIDTH, self::TARGET_HEIGHT, $sourceWidth, $sourceHeight)) {
                throw new \DomainException('card_image_processing_failed');
            }

            ob_start();
            $encoded = @imagewebp($canvas, null, self::QUALITY);
            $data = ob_get_clean();

            if (!$encoded || $data === false || $data === '') {
                throw new \DomainException('card_image_processing_failed');
            }

            return $data;
        } finally {
            imagedestroy($image);

            if ($canvas !== null && $canvas !== false) {
                imagedestroy($canvas);
            }
        }
    }

    public function store(int $cardId, string $contents): string
    {
        $directory = dirname(__DIR__, 2) . '/public/uploads/cards';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Card image directory could not be created.');
        }

        $target = $directory . '/' . $cardId . '.webp';
        $temporary = tempnam($directory, 'card-');

        if ($temporary === false) {
            throw new \RuntimeException('Card image file could not be created.');
        }

        try {
            $written = file_put_contents($temporary, $contents, LOCK_EX);

            if ($written !== strlen($contents)) {
                throw new \RuntimeException('Card image file could not be written.');
            }

            chmod($temporary, 0644);

            if (!rename($temporary, $target)) {
                throw new \RuntimeException('Card image file could not be stored.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }

        clearstatcache(true, $target);

        return 'uploads/cards/' . $cardId . '.webp';
    }

    public function delete(int $cardId): void
    {
        $target = dirname(__DIR__, 2) . '/public/uploads/cards/' . $cardId . '.webp';

        if (is_file($target)) {
            @unlink($target);
        }
    }
}
