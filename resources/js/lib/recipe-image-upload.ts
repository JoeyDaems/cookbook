const CLIENT_IMAGE_MAX_BYTES = 1_500_000;
const CLIENT_IMAGE_MAX_WIDTH = 2000;
const CLIENT_IMAGE_MAX_HEIGHT = 2000;
const WEBP_QUALITIES = [0.86, 0.78, 0.7, 0.62, 0.54];

export function calculateImageDimensions(
    width: number,
    height: number,
    maxWidth = CLIENT_IMAGE_MAX_WIDTH,
    maxHeight = CLIENT_IMAGE_MAX_HEIGHT,
): { width: number; height: number } {
    const ratio = Math.min(maxWidth / width, maxHeight / height, 1);

    return {
        width: Math.max(1, Math.round(width * ratio)),
        height: Math.max(1, Math.round(height * ratio)),
    };
}

export function shouldOptimizeImage(
    fileSize: number,
    width: number,
    height: number,
    maxBytes = CLIENT_IMAGE_MAX_BYTES,
    maxWidth = CLIENT_IMAGE_MAX_WIDTH,
    maxHeight = CLIENT_IMAGE_MAX_HEIGHT,
): boolean {
    return fileSize > maxBytes || width > maxWidth || height > maxHeight;
}

export async function optimizeRecipeImageForUpload(file: File): Promise<File> {
    const image = await loadImage(file);

    try {
        if (
            !shouldOptimizeImage(
                file.size,
                image.naturalWidth,
                image.naturalHeight,
            )
        ) {
            return file;
        }

        const dimensions = calculateImageDimensions(
            image.naturalWidth,
            image.naturalHeight,
        );
        const canvas = document.createElement('canvas');

        canvas.width = dimensions.width;
        canvas.height = dimensions.height;

        const context = canvas.getContext('2d');

        if (context === null) {
            throw new Error('Unable to prepare the image canvas.');
        }

        context.drawImage(image, 0, 0, dimensions.width, dimensions.height);

        let optimizedBlob: Blob | null = null;

        for (const quality of WEBP_QUALITIES) {
            optimizedBlob = await canvasToBlob(canvas, 'image/webp', quality);

            if (optimizedBlob.size <= CLIENT_IMAGE_MAX_BYTES) {
                break;
            }
        }

        if (optimizedBlob === null) {
            throw new Error('Unable to encode the optimized image.');
        }

        return new File(
            [optimizedBlob],
            replaceFileExtension(file.name, 'webp'),
            {
                type: 'image/webp',
                lastModified: Date.now(),
            },
        );
    } finally {
        URL.revokeObjectURL(image.src);
    }
}

export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function loadImage(file: File): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Unable to load the selected image.'));
        };
        image.src = objectUrl;
    });
}

function canvasToBlob(
    canvas: HTMLCanvasElement,
    type: string,
    quality: number,
): Promise<Blob> {
    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => {
                if (blob === null) {
                    reject(new Error('Unable to encode the image.'));

                    return;
                }

                resolve(blob);
            },
            type,
            quality,
        );
    });
}

function replaceFileExtension(name: string, extension: string): string {
    return name.replace(/\.[^/.]+$/, '') + `.${extension}`;
}
