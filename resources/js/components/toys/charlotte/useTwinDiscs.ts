import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue';
import type { Ref } from 'vue';

// Charlotte's two Teleportation Discs as things you carry: each rests in its
// tray by her name and can be dragged (mouse, pen or touch, with pointer
// capture, the Hole Disc's pattern from Nyxara's page) onto her portrait.
// Dropped on the picture it stays there and its body jumps to it; a disc on
// the picture can be picked up and moved again; dropped off the picture it
// flies back to its tray and its body goes home.
//
// Without dragging, each tray is a button: a tap, Enter or Space puts its disc
// on the picture (orange in the left third, purple in the right third), the
// arrow keys move it, and the same button (or Escape) puts it back.
//
// This file only keeps the discs; the portrait turns `layout` into bodies.

export type Body = 'solaris' | 'eclipse';

/** A point on the portrait, in percent of the frame's width and height. */
export interface Spot {
    x: number;
    y: number;
}

/** Where each body is: at a disc, at home (where she was painted) or gone
 *  (both discs together: the two of her are the merged body). */
export type Place = Spot | 'home' | 'gone';

export interface Layout {
    solaris: Place;
    eclipse: Place;
    merged: Spot | null;
}

interface Disc {
    /** In its tray, carried by the pointer, or lying on the picture. */
    state: 'tray' | 'held' | 'placed';
    /** Where the disc lies on the picture (drawn there while placed). */
    at: Spot | null;
    /** Where its body is: follows `at`, a moment later for arrow keys. */
    spot: Spot | null;
}

const NAMES: Record<Body, string> = { solaris: 'Solaris', eclipse: 'Eclipse' };
const COLOURS: Record<Body, string> = { solaris: 'orange', eclipse: 'purple' };
const DEFAULTS: Record<Body, Spot> = {
    solaris: { x: 28, y: 95 },
    eclipse: { x: 74, y: 95 },
};

// How far a press must move before it is a drag (px); one arrow key press
// (percent of the picture); how long arrow keys wait before the body jumps.
const DRAG_START = 5;
const NUDGE = 4;
const SETTLE = 220;
// Discs closer than this (percent of the frame's width) are "together".
const TOGETHER = 15;

export const HINTS = {
    held: 'Let go on her picture.',
    keys: 'Arrow keys move it.',
    together:
        'Both discs at once: an instant bridge, and the two of her arrive as one.',
    apart: 'Apart again. One mind, two bodies.',
    jumped: (who: Body) => `${NAMES[who]} jumps to the ${COLOURS[who]} disc.`,
    home: (who: Body) => `${NAMES[who]} is back where she started.`,
};

export function useTwinDiscs(options: {
    /** The portrait frame's box on screen. */
    rect: () => DOMRect | null;
    /** The tray buttons, for the disc to fly home to. */
    trays: Record<Body, Ref<HTMLElement | null>>;
    say: (text: string) => void;
}) {
    const discs = reactive<Record<Body, Disc>>({
        solaris: { state: 'tray', at: null, spot: null },
        eclipse: { state: 'tray', at: null, spot: null },
    });

    /** The disc drawn under the pointer while carried, or flying home. */
    const carry = ref<{ who: Body; x: number; y: number } | null>(null);
    /** While carried: is it over the picture? */
    const over = ref(false);
    const flyer = ref<HTMLElement | null>(null);

    let drag: {
        id: number;
        who: Body;
        from: 'tray' | 'picture';
        x: number;
        y: number;
    } | null = null;
    let eatClick = false;
    const settle: Partial<Record<Body, number>> = {};

    const layout = computed<Layout>(() => {
        const a = discs.solaris.spot;
        const b = discs.eclipse.spot;

        if (a && b && Math.hypot(a.x - b.x, ((a.y - b.y) * 4) / 3) < TOGETHER) {
            return {
                solaris: 'gone',
                eclipse: 'gone',
                merged: { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 },
            };
        }

        return { solaris: a ?? 'home', eclipse: b ?? 'home', merged: null };
    });

    const together = computed(() => layout.value.merged !== null);

    function still(): boolean {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    /** Move a body to its disc (or home) and say what happened. */
    function commit(who: Body, spot: Spot | null, extra = ''): void {
        const was = together.value;
        discs[who].spot = spot;
        const now = together.value;
        let line: string;

        if (now && !was) {
            line = HINTS.together;
        } else if (was && !now) {
            line = HINTS.apart;
        } else if (now) {
            line = HINTS.together;
        } else {
            line = spot ? HINTS.jumped(who) : HINTS.home(who);
        }

        options.say(extra ? `${line} ${extra}` : line);
    }

    /** A point on screen to a spot on the picture (null when off it). */
    function toSpot(x: number, y: number): Spot | null {
        const r = options.rect();

        if (
            !r ||
            r.width <= 0 ||
            x < r.left ||
            x > r.right ||
            y < r.top ||
            y > r.bottom
        ) {
            return null;
        }

        // Keep the feet on the lower part of the picture and off its edges.
        return {
            x: Math.min(97, Math.max(3, ((x - r.left) / r.width) * 100)),
            y: Math.min(99, Math.max(40, ((y - r.top) / r.height) * 100)),
        };
    }

    function putAway(
        who: Body,
        from: { x: number; y: number } | null = null,
    ): void {
        const disc = discs[who];
        disc.state = 'tray';
        disc.at = null;
        over.value = false;
        commit(who, null);

        const slot = options.trays[who].value?.getBoundingClientRect();

        if (!from || !slot || still()) {
            carry.value = null;

            return;
        }

        carry.value = { who, ...from };
        void nextTick(() => {
            const el = flyer.value;

            if (!el || typeof el.animate !== 'function') {
                carry.value = null;

                return;
            }

            el.animate(
                [
                    {
                        transform: `translate(${from.x}px, ${from.y}px) scale(1.1)`,
                    },
                    {
                        transform: `translate(${slot.left + slot.width / 2}px, ${slot.top + slot.height / 2}px) scale(1)`,
                    },
                ],
                { duration: 260, easing: 'cubic-bezier(0.3, 0.7, 0.4, 1)' },
            ).onfinish = () => {
                if (disc.state === 'tray' && carry.value?.who === who) {
                    carry.value = null;
                }
            };
        });
    }

    function track(x: number, y: number): void {
        if (!drag) {
            return;
        }

        carry.value = { who: drag.who, x, y };
        over.value = toSpot(x, y) !== null;
    }

    function noSelect(event: Event): void {
        event.preventDefault();
    }

    function stopListening(): void {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('selectstart', noSelect);
    }

    /** A press on a tray disc or on a disc lying on the picture. */
    function grab(
        event: PointerEvent,
        who: Body,
        from: 'tray' | 'picture',
    ): void {
        if (drag || !event.isPrimary || event.button !== 0) {
            return;
        }

        if (from === 'tray' && discs[who].state !== 'tray') {
            // An empty tray: its click puts the disc away.
            return;
        }

        const el = event.currentTarget as Element | null;

        try {
            el?.setPointerCapture(event.pointerId);
        } catch {
            // Capture refused (pointer already gone): window listeners still work.
        }

        drag = {
            id: event.pointerId,
            who,
            from,
            x: event.clientX,
            y: event.clientY,
        };
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('selectstart', noSelect);

        if (from === 'picture') {
            // Picked up off the picture: held straight away; its body waits
            // where it is until the disc lands again.
            event.preventDefault();
            discs[who].state = 'held';
            options.say(HINTS.held);
            track(event.clientX, event.clientY);
        }
    }

    function onMove(event: PointerEvent): void {
        if (!drag || event.pointerId !== drag.id) {
            return;
        }

        const disc = discs[drag.who];

        if (disc.state !== 'held') {
            if (
                Math.hypot(event.clientX - drag.x, event.clientY - drag.y) <
                DRAG_START
            ) {
                return;
            }

            disc.state = 'held';
            options.say(HINTS.held);
        }

        track(event.clientX, event.clientY);
    }

    function finish(event: PointerEvent, dropped: boolean): void {
        if (!drag || event.pointerId !== drag.id) {
            return;
        }

        const { who, from } = drag;
        drag = null;
        stopListening();
        const disc = discs[who];

        if (disc.state !== 'held') {
            // A press on the tray that never moved: its click handler takes it.
            return;
        }

        if (from === 'tray') {
            // The click that follows this pointerup belongs to the drag.
            eatClick = true;
            setTimeout(() => (eatClick = false), 0);
        }

        const spot = dropped ? toSpot(event.clientX, event.clientY) : null;
        over.value = false;

        if (spot) {
            disc.state = 'placed';
            disc.at = spot;
            carry.value = null;
            commit(who, spot);

            return;
        }

        putAway(who, carry.value ?? { x: event.clientX, y: event.clientY });
    }

    function onUp(event: PointerEvent): void {
        finish(event, true);
    }

    function onCancel(event: PointerEvent): void {
        finish(event, false);
    }

    function onTrayClick(who: Body): void {
        if (eatClick) {
            eatClick = false;

            return;
        }

        const disc = discs[who];

        if (disc.state === 'tray') {
            const spot = { ...DEFAULTS[who] };
            disc.state = 'placed';
            disc.at = spot;
            commit(who, spot, HINTS.keys);
        } else if (disc.state === 'placed') {
            putAway(who);
        }
    }

    function onTrayKey(who: Body, event: KeyboardEvent): void {
        const disc = discs[who];

        if (disc.state !== 'placed' || !disc.at) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            putAway(who);

            return;
        }

        const moves: Record<string, [number, number]> = {
            ArrowLeft: [-NUDGE, 0],
            ArrowRight: [NUDGE, 0],
            ArrowUp: [0, -NUDGE],
            ArrowDown: [0, NUDGE],
        };
        const move = moves[event.key];

        if (!move) {
            return;
        }

        event.preventDefault();
        const at = {
            x: Math.min(97, Math.max(3, disc.at.x + move[0])),
            y: Math.min(99, Math.max(40, disc.at.y + move[1])),
        };
        disc.at = at;

        // The disc moves at once; its body jumps when the keys rest.
        window.clearTimeout(settle[who]);
        settle[who] = window.setTimeout(() => {
            if (disc.state === 'placed' && disc.at) {
                commit(who, { ...disc.at });
            }
        }, SETTLE);
    }

    onBeforeUnmount(() => {
        stopListening();
        window.clearTimeout(settle.solaris);
        window.clearTimeout(settle.eclipse);
    });

    return {
        discs,
        layout,
        carry,
        over,
        flyer,
        grab,
        onTrayClick,
        onTrayKey,
    };
}
