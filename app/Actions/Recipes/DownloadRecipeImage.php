<?php

namespace App\Actions\Recipes;

use App\Concerns\GuardsPublicUrls;
use Illuminate\Http\UploadedFile;

/**
 * Downloads a recipe photo from another site (the cover of an imported
 * recipe) into a temporary file, so it can be stored like an upload.
 */
class DownloadRecipeImage
{
    use GuardsPublicUrls;

    private const MAX_BYTES = 5 * 1024 * 1024;

    private const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Returns null when the photo can't be fetched or isn't a usable image;
     * the recipe is then simply saved without one.
     */
    public function download(string $url): ?UploadedFile
    {
        $response = $this->getPublicUrl($url);

        if ($response === null || ! $response->successful()) {
            return null;
        }

        $body = $response->body();

        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);

        if (! in_array($mimeType, self::ACCEPTED_TYPES, true)) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'recipe-image-');
        file_put_contents($path, $body);

        return new UploadedFile($path, 'cover', $mimeType, null, true);
    }
}
