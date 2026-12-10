<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores uploaded images on the public disk and produces web-friendly variants
 * (640px and 1280px wide) used in responsive srcset attributes.
 */
class MediaService
{
    public const MAX_WIDTH = 2000;

    public const VARIANTS = ['sm' => 640, 'md' => 1280];

    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function store(UploadedFile $file, ?string $alt = null, ?int $userId = null, ?string $credit = null): Media
    {
        $mime = $file->getMimeType();
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $dir = 'media/'.now()->format('Y/m');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'immagine';
        $name = Str::limit($base, 60, '').'-'.Str::lower(Str::random(6));
        $path = $dir.'/'.$name.'.'.$ext;

        Storage::disk('public')->putFileAs($dir, $file, $name.'.'.$ext);

        $media = Media::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $mime,
            'size' => $file->getSize(),
            'alt' => $alt,
            'credit' => $credit,
            'uploaded_by' => $userId,
        ]);

        $this->process($media);

        return $media;
    }

    /** Downscales very large originals, records dimensions and creates variants. Never fails the upload. */
    public function process(Media $media): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }

        try {
            $absolute = $media->absolutePath();
            [$width, $height] = getimagesize($absolute) ?: [null, null];
            if (! $width) {
                return;
            }

            $source = $this->load($absolute, $media->mime_type);
            if (! $source) {
                return;
            }

            if ($width > self::MAX_WIDTH) {
                $resized = $this->resize($source, $width, $height, self::MAX_WIDTH);
                $this->save($resized, $absolute, $media->mime_type);
                imagedestroy($resized);
                [$width, $height] = getimagesize($absolute);
                clearstatcache(true, $absolute);
            }

            foreach (self::VARIANTS as $suffix => $target) {
                if ($width > $target) {
                    $variant = $this->resize($source, imagesx($source), imagesy($source), $target);
                    $this->save($variant, $this->variantAbsolutePath($media, $suffix), $media->mime_type);
                    imagedestroy($variant);
                }
            }

            imagedestroy($source);

            $media->forceFill(['width' => $width, 'height' => $height, 'size' => filesize($absolute) ?: $media->size])->save();
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function delete(Media $media): void
    {
        $disk = Storage::disk($media->disk);
        $disk->delete($media->path);
        foreach (array_keys(self::VARIANTS) as $suffix) {
            $disk->delete(self::variantPath($media->path, $suffix));
        }
        $media->delete();
    }

    public static function variantPath(string $path, string $suffix): string
    {
        $info = pathinfo($path);

        return ($info['dirname'] !== '.' ? $info['dirname'].'/' : '').$info['filename'].'-'.$suffix.'.'.($info['extension'] ?? 'jpg');
    }

    protected function variantAbsolutePath(Media $media, string $suffix): string
    {
        return Storage::disk($media->disk)->path(self::variantPath($media->path, $suffix));
    }

    protected function load(string $path, ?string $mime)
    {
        return match ($mime) {
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default => @imagecreatefromjpeg($path),
        } ?: null;
    }

    protected function resize($source, int $width, int $height, int $targetWidth)
    {
        $targetHeight = (int) round($height * ($targetWidth / $width));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }

    protected function save($image, string $path, ?string $mime): void
    {
        match ($mime) {
            'image/png' => imagepng($image, $path, 7),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, $path, 80) : imagejpeg($image, $path, 82),
            default => imagejpeg($image, $path, 82),
        };
    }
}
