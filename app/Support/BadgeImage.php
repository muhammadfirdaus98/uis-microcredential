<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The badge designs are about 5000 pixels wide, far too heavy for a page. This
 * makes them smaller. It looks at the picture itself, not at the file name,
 * because some designs are a JPG with a .png name.
 */
class BadgeImage
{
    private const int MAX_UPLOAD_SIDE = 6000;

    private const int MAX_SIDE = 800;

    /**
     * What is wrong with an uploaded picture, or null when it is fine.
     */
    public static function problemWith(string $content): ?string
    {
        $size = @getimagesizefromstring($content);

        return match (true) {
            $size === false || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) => 'This is not a PNG or JPG picture.',
            max($size[0], $size[1]) > self::MAX_UPLOAD_SIDE => 'The picture is too large. Use at most '.self::MAX_UPLOAD_SIDE.' pixels.',
            default => null,
        };
    }

    /**
     * Returns the path of the smaller picture. Keeps the original when it is
     * small enough, or when the server has no image support (the GD extension).
     */
    public static function shrink(string $path): string
    {
        $disk = Storage::disk('public');
        $content = (string) $disk->get($path);
        $size = @getimagesizefromstring($content);

        if ($size === false || max($size[0], $size[1]) <= self::MAX_SIDE || ! extension_loaded('gd')) {
            return $path;
        }

        // A large picture needs about 150 MB while it is open.
        ini_set('memory_limit', '512M');

        $source = @imagecreatefromstring($content);

        if ($source === false) {
            return $path;
        }

        $isPng = $size[2] === IMAGETYPE_PNG;
        $newPath = 'badges/'.Str::random(40).($isPng ? '.png' : '.jpg');

        $disk->put($newPath, self::encode(self::resize($source), $isPng));
        $disk->delete($path);

        return $newPath;
    }

    private static function resize(GdImage $source): GdImage
    {
        $scale = self::MAX_SIDE / max(imagesx($source), imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $small = imagecreatetruecolor($width, $height);

        // Keep a transparent background transparent.
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $small;
    }

    private static function encode(GdImage $image, bool $isPng): string
    {
        ob_start();
        $isPng ? imagepng($image) : imagejpeg($image, null, 88);

        return (string) ob_get_clean();
    }
}
