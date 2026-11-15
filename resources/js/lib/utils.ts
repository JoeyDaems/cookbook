import type { InertiaLinkProps } from '@inertiajs/vue3';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}

/**
 * Format a count with its noun, e.g. pluralize(1, 'step') → "1 step", pluralize(3, 'step') → "3 steps".
 */
export function pluralize(
    count: number,
    singular: string,
    plural = `${singular}s`,
): string {
    return `${count} ${count === 1 ? singular : plural}`;
}

/**
 * The site a link points to, without "www.", e.g. "example.com". Null for
 * anything that isn't a full URL.
 */
export function hostOf(url: string | null | undefined): string | null {
    try {
        return url ? new URL(url).hostname.replace(/^www\./, '') : null;
    } catch {
        return null;
    }
}
