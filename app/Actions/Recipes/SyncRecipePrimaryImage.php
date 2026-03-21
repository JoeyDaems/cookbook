<?php

namespace App\Actions\Recipes;

use App\Models\Recipe;
use App\Models\RecipeImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SyncRecipePrimaryImage
{
    private const DISPLAY_MAX_WIDTH = 1600;

    private const DISPLAY_MAX_HEIGHT = 1600;

    private const THUMB_MAX_WIDTH = 720;

    private const THUMB_MAX_HEIGHT = 720;

    /**
     * @return array{stored: list<array{disk: string, path: string}>, deleted: list<array{disk: string, path: string}>}
     */
    public function sync(
        Recipe $recipe,
        ?UploadedFile $uploadedImage,
        ?string $alt,
        bool $removeImage = false,
    ): array {
        $primaryImage = $recipe->primaryImage()->first();

        if ($uploadedImage === null) {
            if ($removeImage && $primaryImage instanceof RecipeImage) {
                $deletedFiles = $this->filesForImage($primaryImage);

                $primaryImage->delete();

                return [
                    'stored' => [],
                    'deleted' => $deletedFiles,
                ];
            }

            if ($primaryImage instanceof RecipeImage) {
                $primaryImage->update([
                    'alt' => $this->normalizeAlt($alt),
                ]);
            }

            return [
                'stored' => [],
                'deleted' => [],
            ];
        }

        $storedImage = $this->storeImage($recipe, $uploadedImage);
        $deletedFiles = $primaryImage instanceof RecipeImage
            ? $this->filesForImage($primaryImage)
            : [];

        if ($primaryImage instanceof RecipeImage) {
            $recipe->images()
                ->where('id', '!=', $primaryImage->id)
                ->update(['is_primary' => false]);

            $recipe->images()->whereKey($primaryImage->id)->update([
                ...$storedImage,
                'alt' => $this->normalizeAlt($alt),
                'position' => 1,
                'is_primary' => true,
            ]);
        } else {
            $recipe->images()->update(['is_primary' => false]);

            $recipe->images()->create([
                ...$storedImage,
                'alt' => $this->normalizeAlt($alt),
                'position' => 1,
                'is_primary' => true,
            ]);
        }

        return [
            'stored' => [
                [
                    'disk' => $storedImage['disk'],
                    'path' => $storedImage['path'],
                ],
                [
                    'disk' => $storedImage['disk'],
                    'path' => $storedImage['thumb_path'],
                ],
            ],
            'deleted' => $deletedFiles,
        ];
    }

    /**
     * @return list<array{disk: string, path: string}>
     */
    public function filesForRecipe(Recipe $recipe): array
    {
        return $recipe->images
            ->flatMap(fn (RecipeImage $image): array => $this->filesForImage($image))
            ->values()
            ->all();
    }

    /**
     * @param  list<array{disk: string, path: string}>  $files
     */
    public function cleanup(array $files): void
    {
        foreach ($files as $file) {
            Storage::disk($file['disk'])->delete($file['path']);
        }
    }

    /**
     * @return list<array{disk: string, path: string}>
     */
    private function filesForImage(RecipeImage $image): array
    {
        return [
            [
                'disk' => $image->disk,
                'path' => $image->path,
            ],
            [
                'disk' => $image->disk,
                'path' => $image->thumb_path,
            ],
        ];
    }

    /**
     * @return array{disk: string, path: string, thumb_path: string, mime_type: string, size: int, width: int, height: int}
     */
    private function storeImage(Recipe $recipe, UploadedFile $uploadedImage): array
    {
        $sourcePath = $uploadedImage->getRealPath();

        if ($sourcePath === false) {
            throw new RuntimeException('Unable to read the uploaded image.');
        }

        $imageInfo = getimagesize($sourcePath);

        if ($imageInfo === false) {
            throw new RuntimeException('Unable to determine image dimensions.');
        }

        $sourceImage = $this->createSourceImage($sourcePath, $uploadedImage->getMimeType() ?? $imageInfo['mime']);
        $sourceImage = $this->applyOrientation($sourceImage, $sourcePath, $uploadedImage->getMimeType() ?? $imageInfo['mime']);

        $width = imagesx($sourceImage);
        $height = imagesy($sourceImage);

        $displayImage = $this->resize($sourceImage, $width, $height, self::DISPLAY_MAX_WIDTH, self::DISPLAY_MAX_HEIGHT);
        $thumbImage = $this->resize($sourceImage, $width, $height, self::THUMB_MAX_WIDTH, self::THUMB_MAX_HEIGHT);

        $disk = (string) config('filesystems.recipe_images_disk', 'public');
        $directory = sprintf('recipes/%d/%d', $recipe->user_id, $recipe->id);
        $basename = (string) Str::uuid();
        $path = $directory.'/'.$basename.'.webp';
        $thumbPath = $directory.'/'.$basename.'-thumb.webp';

        Storage::disk($disk)->put($path, $this->encodeWebp($displayImage['image']));
        Storage::disk($disk)->put($thumbPath, $this->encodeWebp($thumbImage['image']));

        imagedestroy($sourceImage);
        imagedestroy($displayImage['image']);
        imagedestroy($thumbImage['image']);

        return [
            'disk' => $disk,
            'path' => $path,
            'thumb_path' => $thumbPath,
            'mime_type' => 'image/webp',
            'size' => $uploadedImage->getSize() ?? 0,
            'width' => $displayImage['width'],
            'height' => $displayImage['height'],
        ];
    }

    private function normalizeAlt(?string $alt): ?string
    {
        $trimmedAlt = trim((string) $alt);

        return $trimmedAlt !== '' ? $trimmedAlt : null;
    }

    private function createSourceImage(string $path, string $mimeType): GdImage
    {
        return match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default => throw new RuntimeException('Unsupported image format.'),
        };
    }

    private function applyOrientation(GdImage $image, string $path, string $mimeType): GdImage
    {
        if ($mimeType !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exifData = @exif_read_data($path);
        $orientation = $exifData['Orientation'] ?? null;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }

    /**
     * @return array{image: GdImage, width: int, height: int}
     */
    private function resize(
        GdImage $image,
        int $width,
        int $height,
        int $maxWidth,
        int $maxHeight,
    ): array {
        $ratio = min($maxWidth / $width, $maxHeight / $height, 1);
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        imagecopyresampled(
            $canvas,
            $image,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height,
        );

        return [
            'image' => $canvas,
            'width' => $targetWidth,
            'height' => $targetHeight,
        ];
    }

    private function encodeWebp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 85);

        return (string) ob_get_clean();
    }
}
