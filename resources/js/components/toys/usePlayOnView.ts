import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { CardEffect } from '@/types/toys';

// How long the play-once (no hover) run holds each card effect before letting go.
const PLAY_MS: Record<CardEffect, number> = {
    merge: 3200,
    stars: 2400,
    aura: 2400,
    scan: 3600,
    glare: 1200,
};

/**
 * On devices with no hover, a cast card effect plays once when its element
 * scrolls into view, then returns to rest. Never under prefers-reduced-motion.
 * Bind the returned flag as the `is-playing` class on the `.toy-trigger`
 * element that holds the ToyPortrait.
 */
export function usePlayOnView(
    element: () => HTMLElement | null | undefined,
    effect: () => CardEffect | undefined,
) {
    const playing = ref(false);
    let observer: IntersectionObserver | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;

    onMounted(() => {
        const el = element();
        const name = effect();

        if (
            !name ||
            !el ||
            typeof IntersectionObserver === 'undefined' ||
            !window.matchMedia('(hover: none)').matches ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) {
                    return;
                }

                observer?.disconnect();
                observer = null;
                playing.value = true;
                timer = setTimeout(
                    () => (playing.value = false),
                    PLAY_MS[name] ?? 2000,
                );
            },
            { threshold: 0.6 },
        );
        observer.observe(el);
    });

    onBeforeUnmount(() => {
        observer?.disconnect();

        if (timer) {
            clearTimeout(timer);
        }
    });

    return playing;
}
