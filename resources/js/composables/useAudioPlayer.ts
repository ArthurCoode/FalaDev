import { onBeforeUnmount, ref } from 'vue';

export type PlaybackState =
    | 'idle'
    | 'loading'
    | 'playing'
    | 'played'
    | 'failed';

/**
 * Something the interviewer says: a recording when there is one, otherwise
 * the text, read by the browser's own voice (Web Speech API). Questions
 * written by the LLM have no recording.
 */
export type SpokenLine = { url: string | null; text: string };

type Item = string | null | SpokenLine;

/** Whether this browser can read text aloud. */
export const canSpeak =
    typeof window !== 'undefined' && 'speechSynthesis' in window;

/**
 * An English voice, preferring American English, then any English one.
 * Voices load asynchronously in some browsers, so this is checked on use.
 */
function englishVoice(): SpeechSynthesisVoice | null {
    const voices = window.speechSynthesis.getVoices();

    return (
        voices.find((v) => v.lang === 'en-US') ??
        voices.find((v) => v.lang.startsWith('en')) ??
        null
    );
}

/**
 * Plays interviewer audio. Several lines play one after the other, e.g. the
 * opening and then the first question. Lines with neither a recording nor
 * browser speech are skipped; with none left the state is "failed", so the
 * page falls back to the text on screen (cursor/skills/FalaDev.md, section 8).
 *
 * When the browser blocks autoplay the state goes back to "idle" instead of
 * "failed": nothing is broken, the user only needs to click play.
 */
export function useAudioPlayer() {
    const state = ref<PlaybackState>('idle');

    let audio: HTMLAudioElement | null = null;
    // Each call gets a token, so a newer play/stop cancels the older sequence.
    let token = 0;

    function playUrl(url: string, current: number): Promise<void> {
        return new Promise((resolve, reject) => {
            audio = new Audio(url);
            audio.onended = () => resolve();
            audio.onerror = () => reject(new Error('audio error'));
            audio
                .play()
                .then(() => {
                    if (current === token) {
                        state.value = 'playing';
                    }
                })
                .catch(reject);
        });
    }

    function speak(text: string, current: number): Promise<void> {
        return new Promise((resolve, reject) => {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.voice = englishVoice();
            utterance.rate = 0.95;
            utterance.onstart = () => {
                if (current === token) {
                    state.value = 'playing';
                }
            };
            utterance.onend = () => resolve();
            utterance.onerror = (event) =>
                // "interrupted"/"canceled" come from stop(): not a failure.
                event.error === 'interrupted' || event.error === 'canceled'
                    ? resolve()
                    : reject(
                          event.error === 'not-allowed'
                              ? new DOMException('blocked', 'NotAllowedError')
                              : new Error(event.error),
                      );
            window.speechSynthesis.speak(utterance);
        });
    }

    function playable(item: Item): ((current: number) => Promise<void>) | null {
        if (typeof item === 'string') {
            return (current) => playUrl(item, current);
        }

        if (item === null) {
            return null;
        }

        if (item.url) {
            const url = item.url;

            return (current) => playUrl(url, current);
        }

        return canSpeak && item.text.trim()
            ? (current) => speak(item.text, current)
            : null;
    }

    async function playSequence(items: Item[]): Promise<void> {
        stop();
        const current = ++token;
        const queue = items
            .map(playable)
            .filter((play): play is (current: number) => Promise<void> =>
                Boolean(play),
            );

        if (queue.length === 0) {
            state.value = 'failed';

            return;
        }

        state.value = 'loading';

        for (const play of queue) {
            try {
                await play(current);
            } catch (e) {
                if (current === token) {
                    state.value =
                        e instanceof DOMException &&
                        e.name === 'NotAllowedError'
                            ? 'idle'
                            : 'failed';
                }

                return;
            }

            if (current !== token) {
                return;
            }
        }

        state.value = 'played';
    }

    function stop(): void {
        token++;
        audio?.pause();
        audio = null;

        if (canSpeak) {
            window.speechSynthesis.cancel();
        }

        if (state.value === 'loading' || state.value === 'playing') {
            state.value = 'idle';
        }
    }

    onBeforeUnmount(stop);

    return {
        state,
        play: (item: Item) => playSequence([item]),
        playSequence,
        stop,
    };
}
