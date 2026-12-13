<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Measures a post's featured image and creates resized WebP variants for srcset. */
class PostImage
{
    /** Variant widths; an image narrower than a width gets one variant at its own size. */
    public const WIDTHS = [800, 1600];

    private const WEBP_QUALITY = 82;

    /**
     * @return array{width?: int, height?: int, variants?: array<int, string>}
     */
    public static function process(string $path, string $disk = 'public'): array
    {
        $storage = Storage::disk($disk);

        try {
            $binary = $storage->get($path);
            $info = $binary !== null ? @getimagesizefromstring($binary) : false;

            if (! $info) {
                return [];
            }

            [$width, $height] = $info;
            $meta = ['width' => $width, 'height' => $height, 'variants' => []];

            if (! function_exists('imagewebp') || ! ($source = @imagecreatefromstring($binary))) {
                return $meta;
            }

            $base = preg_replace('/\.[^.\/]+$/', '', $path);

            foreach (self::WIDTHS as $target) {
                $targetWidth = min($target, $width);

                if (isset($meta['variants'][$targetWidth])) {
                    continue;
                }

                $targetHeight = max(1, (int) round($height * $targetWidth / $width));
                $resized = imagecreatetruecolor($targetWidth, $targetHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

                ob_start();
                imagewebp($resized, null, self::WEBP_QUALITY);
                $webp = ob_get_clean();

                $variantPath = "{$base}-{$targetWidth}.webp";
                $storage->put($variantPath, $webp);
                $meta['variants'][$targetWidth] = $variantPath;
            }

            return $meta;
        } catch (Throwable $e) {
            Log::warning('Could not process post image', ['path' => $path, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /** Deletes the image and all of its variants. */
    public static function delete(?string $path, ?array $meta, string $disk = 'public'): void
    {
        $paths = array_values(array_filter([$path, ...array_values($meta['variants'] ?? [])]));

        if ($paths !== []) {
            Storage::disk($disk)->delete($paths);
        }
    }
}
