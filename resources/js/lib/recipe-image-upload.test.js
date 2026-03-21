import assert from 'node:assert/strict';
import test from 'node:test';

import {
    calculateImageDimensions,
    formatFileSize,
    shouldOptimizeImage,
} from './recipe-image-upload.ts';

test('calculateImageDimensions keeps images within the browser-side limits', () => {
    assert.deepEqual(calculateImageDimensions(4000, 3000), {
        width: 2000,
        height: 1500,
    });
    assert.deepEqual(calculateImageDimensions(1200, 800), {
        width: 1200,
        height: 800,
    });
    assert.deepEqual(calculateImageDimensions(1600, 3200), {
        width: 1000,
        height: 2000,
    });
});

test('shouldOptimizeImage flags oversized files or dimensions', () => {
    assert.equal(shouldOptimizeImage(1_800_000, 1200, 800), true);
    assert.equal(shouldOptimizeImage(600_000, 2600, 1600), true);
    assert.equal(shouldOptimizeImage(600_000, 1200, 800), false);
});

test('formatFileSize renders readable sizes', () => {
    assert.equal(formatFileSize(800), '800 B');
    assert.equal(formatFileSize(2_048), '2.0 KB');
    assert.equal(formatFileSize(1_500_000), '1.4 MB');
});
