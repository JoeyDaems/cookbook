<?php

namespace App\Actions\Recipes;

use App\Concerns\GuardsPublicUrls;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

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
        if (! $this->isPublicUrl($url)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; CookbookImporter/1.0)'])
                ->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $body = $response->body();

        if (! $response->successful() || $body === '' || strlen($body) > self::MAX_BYTES) {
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
