<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Profile photos: centre-cropped to a 320×320 WebP (EXIF orientation applied, metadata removed).
 * Kept apart from the media library so personal photos never show up in the website's image picker.
 */
class AvatarService
{
    public const SIZE = 320;

    public function store(User $user, UploadedFile $file): void
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw new RuntimeException('Unreadable image.');
        }
        $source = $this->orient($source, $file);

        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        $avatar = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagecopyresampled($avatar, $source, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagewebp($avatar, null, 82);
        $data = ob_get_clean();
        imagedestroy($source);
        imagedestroy($avatar);

        $path = 'avatars/'.$user->id.'-'.Str::random(10).'.webp';
        Storage::disk('public')->put($path, $data);

        $this->delete($user);
        $user->forceFill(['avatar_path' => $path])->save();
    }

    public function delete(User $user): void
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }
    }

    protected function orient(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg'], true)) {
            return $image;
        }
        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        return match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}
