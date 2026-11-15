import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';

/**
 * Keeps the screen on while the calling component is mounted (cook mode).
 * Browsers drop the lock when the tab is hidden, so it is re-requested when
 * the page becomes visible again. `isAwake` is false where unsupported.
 */
export function useWakeLock(): { isAwake: Ref<boolean> } {
    const isAwake = ref(false);
    let sentinel: WakeLockSentinel | null = null;

    async function request(): Promise<void> {
        if (
            !('wakeLock' in navigator) ||
            document.visibilityState !== 'visible'
        ) {
            return;
        }

        try {
            sentinel = await navigator.wakeLock.request('screen');
            isAwake.value = true;
            sentinel.addEventListener('release', () => {
                isAwake.value = false;
            });
        } catch {
            isAwake.value = false;
        }
    }

    function handleVisibilityChange(): void {
        if (
            document.visibilityState === 'visible' &&
            sentinel?.released !== false
        ) {
            void request();
        }
    }

    onMounted(() => {
        void request();
        document.addEventListener('visibilitychange', handleVisibilityChange);
    });

    onBeforeUnmount(() => {
        document.removeEventListener(
            'visibilitychange',
            handleVisibilityChange,
        );
        void sentinel?.release();
        sentinel = null;
    });

    return { isAwake };
}
