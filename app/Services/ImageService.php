<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Secure image handling: every upload is decoded with GD and re-encoded,
 * which strips metadata / embedded payloads, then resized and stored as WebP.
 */
class ImageService
{
    public function __construct(protected string $disk = 'public') {}

    /** @return array{image: string, thumbnail: string} */
    public function storeProductImage(UploadedFile $file): array
    {
        $source = $this->load($file);
        $base = 'products/'.now()->format('Y/m').'/'.Str::uuid();

        $image = $this->save($source, $base.'.webp', (int) config('huaiwen.image_max_width', 1600));
        $thumb = $this->save($source, $base.'-thumb.webp', (int) config('huaiwen.thumbnail_width', 640));
        imagedestroy($source);

        return ['image' => $image, 'thumbnail' => $thumb];
    }

    /** Logo / OG image: re-encoded WebP (keeps transparency). */
    public function storeBrandImage(UploadedFile $file, string $name, int $maxWidth = 1200): string
    {
        $source = $this->load($file);
        $path = $this->save($source, 'branding/'.$name.'-'.Str::random(8).'.webp', $maxWidth);
        imagedestroy($source);

        return $path;
    }

    /** Favicon: square PNG (broad browser support). */
    public function storeFavicon(UploadedFile $file): string
    {
        $source = $this->load($file);
        $size = 192;
        $canvas = $this->canvas($size, $size);
        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        imagecopyresampled($canvas, $source, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);

        ob_start();
        imagepng($canvas, null, 9);
        $binary = ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        $path = 'branding/favicon-'.Str::random(8).'.png';
        Storage::disk($this->disk)->put($path, $binary, 'public');

        return $path;
    }

    public function delete(?string ...$paths): void
    {
        $paths = array_filter($paths);
        if ($paths) {
            Storage::disk($this->disk)->delete($paths);
        }
    }

    protected function load(UploadedFile $file): \GdImage
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image file.');
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            throw new RuntimeException('The image could not be processed.');
        }

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $image = $this->applyExifOrientation($image, $file->getRealPath());
        }

        return $image;
    }

    protected function save(\GdImage $source, string $path, int $maxWidth): string
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $ratio = $w > $maxWidth ? $maxWidth / $w : 1;
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);

        $canvas = $this->canvas($nw, $nh);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagewebp($canvas, null, (int) config('huaiwen.image_quality', 82));
        $binary = ob_get_clean();
        imagedestroy($canvas);

        Storage::disk($this->disk)->put($path, $binary, 'public');

        return $path;
    }

    protected function canvas(int $w, int $h): \GdImage
    {
        $canvas = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        return $canvas;
    }

    protected function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated ?: $image;
    }
}
