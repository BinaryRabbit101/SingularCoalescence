import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';
import type { CardEffect } from '@/types/toys';

// A card must be at least this much on screen to be the spotlight.
const MIN_VISIBLE = 0.6;
// A card in the left column of a row counts as this fraction of its own height
// higher than it is. Cards in one grid row share a centre Y, so without the
// nudge the nearest-to-centre pick would stay on one of them for the whole
// scroll past the row. With it, scrolling down lights the left card first and
// then the right one (a single column is unaffected: the nudge is a constant).
const LEFT_BIAS = 0.25;

interface Entry {
    el: HTMLElement;
    playing: Ref<boolean>;
}

const entries = new Set<Entry>();
let frame = 0;
let listening = false;

function visibleShare(r: DOMRect): number {
    const seen = Math.min(r.bottom, window.innerHeight) - Math.max(r.top, 0);

    return r.height > 0 ? Math.max(0, seen) / r.height : 0;
}

/** Pick the one card nearest the viewport's vertical centre that is mostly in view. */
function choose(): void {
    frame = 0;
    const mid = window.innerHeight / 2;
    let best: Entry | null = null;
    let bestDistance = Infinity;
    const rows = [...entries].map((entry) => ({
        entry,
        rect: entry.el.getBoundingClientRect(),
    }));

    for (const { entry, rect } of rows) {
        if (visibleShare(rect) < MIN_VISIBLE) {
            continue;
        }

        // A card is "left" when another card in its row sits to its right.
        const left = rows.some(
            (o) =>
                o.entry !== entry &&
                Math.abs(o.rect.top - rect.top) < rect.height / 2 &&
                o.rect.left > rect.left + rect.width / 2,
        );
        const centre =
            rect.top + rect.height / 2 - (left ? rect.height * LEFT_BIAS : 0);
        const distance = Math.abs(centre - mid);

        // Strictly less: on a tie the earlier card (DOM order) keeps it.
        if (distance < bestDistance) {
            best = entry;
            bestDistance = distance;
        }
    }

    for (const entry of entries) {
        entry.playing.value = entry === best;
    }
}

function request(): void {
    if (!frame) {
        frame = requestAnimationFrame(choose);
    }
}

function listen(): void {
    if (!listening) {
        listening = true;
        window.addEventListener('scroll', request, { passive: true });
        window.addEventListener('resize', request, { passive: true });
    }
}

function unlisten(): void {
    listening = false;
    window.removeEventListener('scroll', request);
    window.removeEventListener('resize', request);

    if (frame) {
        cancelAnimationFrame(frame);
        frame = 0;
    }
}

/**
 * On devices with no hover, one cast card at a time is the spotlight: the card
 * nearest the middle of the screen (and mostly in view) holds `is-playing`
 * while it is, and returns to rest when the spotlight moves on. The choice is
 * shared across every registered card. Never under prefers-reduced-motion.
 * Bind the returned flag as the `is-playing` class on the `.toy-trigger`
 * element that holds the ToyPortrait.
 */
export function usePlayOnView(
    element: () => HTMLElement | null | undefined,
    effect: () => CardEffect | undefined,
) {
    const playing = ref(false);
    let entry: Entry | null = null;

    onMounted(() => {
        const el = element();

        if (
            !effect() ||
            !el ||
            !window.matchMedia('(hover: none)').matches ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        entry = { el, playing };
        entries.add(entry);
        listen();
        request();
    });

    onBeforeUnmount(() => {
        if (entry) {
            entries.delete(entry);
            entry = null;
            request();
        }

        if (!entries.size) {
            unlisten();
        }
    });

    return playing;
}
