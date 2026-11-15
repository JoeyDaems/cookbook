import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';

type SpeechRecognitionResultLike = { 0: { transcript: string } };

type SpeechRecognitionLike = {
    continuous: boolean;
    interimResults: boolean;
    lang: string;
    onresult:
        | ((event: {
              resultIndex: number;
              results: ArrayLike<SpeechRecognitionResultLike>;
          }) => void)
        | null;
    onend: (() => void) | null;
    onerror: ((event: { error: string }) => void) | null;
    start: () => void;
    stop: () => void;
};

type SpeechRecognitionConstructor = new () => SpeechRecognitionLike;

/**
 * Hands-free control via the browser's speech recognition (Chrome, Edge,
 * Safari). `commands` maps a spoken word to an action; the first word found
 * in a phrase wins, so "okay next please" triggers "next". Opt-in: nothing
 * listens until `start()` is called from a tap.
 */
export function useVoiceCommands(commands: Record<string, () => void>): {
    isSupported: Ref<boolean>;
    isListening: Ref<boolean>;
    toggle: () => void;
} {
    // Resolved after mount so server rendering and hydration agree.
    let RecognitionConstructor: SpeechRecognitionConstructor | undefined;
    const isSupported = ref(false);
    const isListening = ref(false);
    let recognition: SpeechRecognitionLike | null = null;

    function handlePhrase(phrase: string): void {
        const words = phrase.toLowerCase().match(/\p{L}+/gu) ?? [];
        const command = words.find((word) => word in commands);

        if (command !== undefined) {
            commands[command]();
        }
    }

    function start(): void {
        if (RecognitionConstructor === undefined) {
            return;
        }

        recognition = new RecognitionConstructor();
        recognition.continuous = true;
        recognition.interimResults = false;
        recognition.lang = document.documentElement.lang || 'en';
        recognition.onresult = (event) => {
            for (
                let index = event.resultIndex;
                index < event.results.length;
                index++
            ) {
                handlePhrase(event.results[index][0].transcript);
            }
        };
        // Browsers end sessions after silence; keep listening until turned off.
        recognition.onend = () => {
            if (isListening.value) {
                recognition?.start();
            }
        };
        recognition.onerror = (event) => {
            if (
                event.error === 'not-allowed' ||
                event.error === 'service-not-allowed'
            ) {
                stop();
            }
        };

        isListening.value = true;
        recognition.start();
    }

    function stop(): void {
        isListening.value = false;
        recognition?.stop();
        recognition = null;
    }

    function toggle(): void {
        if (isListening.value) {
            stop();
        } else {
            start();
        }
    }

    onMounted(() => {
        const speechWindow = window as unknown as {
            SpeechRecognition?: SpeechRecognitionConstructor;
            webkitSpeechRecognition?: SpeechRecognitionConstructor;
        };

        RecognitionConstructor =
            speechWindow.SpeechRecognition ??
            speechWindow.webkitSpeechRecognition;
        isSupported.value = RecognitionConstructor !== undefined;
    });

    onBeforeUnmount(stop);

    return { isSupported, isListening, toggle };
}
