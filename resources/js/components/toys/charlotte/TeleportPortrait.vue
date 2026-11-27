<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import TwinDisc from '@/components/toys/charlotte/TwinDisc.vue';
import type {
    Body,
    Layout,
    Place,
    Spot,
} from '@/components/toys/charlotte/useTwinDiscs';
import type { TeleportArt } from '@/types/toys';

// Charlotte's portrait as a teleport toy. At rest it is simply the painting.
// When a Teleportation Disc lands on it, the painting is swapped for the same
// cockpit with nobody in it plus a cut-out of each of her, standing exactly
// where she was painted; the body whose disc landed blinks out in a squash of
// light (a ring on the floor, a few sparks in her colour) and arrives standing
// on her disc a moment later. Both discs together and the two of her arrive
// as one, in a swirl of both colours. When everyone is home again the
// painting comes back.
//
// Bodies stand with their feet on the disc and get smaller the higher up the
// picture they stand (further back). The frame clips them.
//
// The page owns the discs (`layout`, `discs`); this only draws and animates.
// Reduced motion: the bodies just move, no flash. Before scripts run, or
// without all the art, only the painting shows. The default slot sits on top
// of everything (the stray cube and its sketch).

type Key = Body | 'merged';

const props = defineProps<{
    image: string;
    alt: string;
    art: TeleportArt | null;
    layout: Layout;
    /** Discs lying on the picture (null: not on it, or being carried). */
    discs: Record<Body, Spot | null>;
    /** A disc is being carried: show the picture as the place to drop it. */
    target: boolean;
}>();

const emit = defineEmits<{ grab: [event: PointerEvent, who: Body] }>();

const COLOURS: Record<Key, string> = {
    solaris: '#f97316',
    eclipse: '#8b5cf6',
    merged: '#ef4444',
};
const TWIN: Record<Body, string> = { solaris: '#8b5cf6', eclipse: '#f97316' };
const BODIES: Body[] = ['solaris', 'eclipse'];
const KEYS: Key[] = ['solaris', 'eclipse', 'merged'];

// Disc size on the floor (percent of the frame's width, at full scale).
const DISC = 17;
const OUT_MS = 280;
const IN_MS = 340;

const ready = ref(false);
const frame = ref<HTMLElement | null>(null);
const fx = ref<HTMLElement | null>(null);
const imgs: Partial<Record<Key, HTMLElement>> = {};

const shown = reactive<Record<Key, Place>>({
    solaris: 'home',
    eclipse: 'home',
    merged: 'gone',
});
const wanted: Record<Key, Place> = {
    solaris: 'home',
    eclipse: 'home',
    merged: 'gone',
};
const runs: Record<Key, number> = { solaris: 0, eclipse: 0, merged: 0 };
const busy = ref(0);

const live = computed(() => ready.value && props.art !== null);

/** Everyone where they were painted and nothing moving: show the painting. */
const atRest = computed(
    () =>
        shown.solaris === 'home' &&
        shown.eclipse === 'home' &&
        shown.merged === 'gone' &&
        busy.value === 0,
);

function still(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/** Further up the picture is further back: a body there is smaller. */
function scaleAt(y: number, feetY: number): number {
    return Math.min(1.03, Math.max(0.35, y / feetY));
}

function same(a: Place, b: Place): boolean {
    if (typeof a === 'string' || typeof b === 'string') {
        return a === b;
    }

    return Math.abs(a.x - b.x) < 0.01 && Math.abs(a.y - b.y) < 0.01;
}

/** Where a body's feet are and how big it is, for a place. */
function feetAt(key: Key, place: Place): { x: number; y: number; s: number } {
    const body = props.art![key];

    if (place === 'home' || place === 'gone') {
        return { x: body.feet.x, y: body.feet.y, s: 1 };
    }

    return { x: place.x, y: place.y, s: scaleAt(place.y, body.feet.y) };
}

function origin(key: Key): string {
    const { box, feet } = props.art![key];

    return `${((feet.x - box.left) / box.width) * 100}% ${((feet.y - box.top) / box.height) * 100}%`;
}

function bodyStyle(key: Key): Record<string, string> {
    const { box, feet } = props.art![key];
    const place = shown[key];
    const style: Record<string, string> = {
        left: `${box.left}%`,
        top: `${box.top}%`,
        width: `${box.width}%`,
        height: `${box.height}%`,
        transformOrigin: origin(key),
    };

    if (typeof place !== 'string') {
        const s = scaleAt(place.y, feet.y);
        const dx = ((place.x - feet.x) / box.width) * 100;
        const dy = ((place.y - feet.y) / box.height) * 100;
        style.transform = `translate(${dx}%, ${dy}%) scale(${s})`;
    }

    return style;
}

function discStyle(at: Spot): Record<string, string> {
    return {
        left: `${at.x}%`,
        top: `${at.y}%`,
        width: `${DISC * scaleAt(at.y, 99)}%`,
    };
}

// ---- Light effects: small elements made, played once and removed.

function spawn(
    style: Record<string, string>,
    frames: Keyframe[],
    options: KeyframeAnimationOptions,
): void {
    const layer = fx.value;

    if (!layer) {
        return;
    }

    const el = document.createElement('span');
    Object.assign(
        el.style,
        { position: 'absolute', pointerEvents: 'none' },
        style,
    );
    layer.appendChild(el);
    el.animate(frames, { fill: 'forwards', ...options }).onfinish = () =>
        el.remove();
}

/** Blink-out or arrival light at a body's feet. */
function burst(kind: 'out' | 'in', key: Key, place: Place): void {
    const { x, y, s } = feetAt(key, place);
    const c = COLOURS[key];
    const height = 92 * s;

    // The column of light the body squashes into (or out of).
    spawn(
        {
            left: `${x}%`,
            bottom: `${100 - y}%`,
            width: `${11 * s}%`,
            height: `${height}%`,
            borderRadius: '50% 50% 40% 40% / 8% 8% 4% 4%',
            background: `linear-gradient(0deg, color-mix(in srgb, ${c} 70%, #fff) 0%, ${c} 30%, color-mix(in srgb, ${c} 40%, transparent) 75%, transparent)`,
            boxShadow: `0 0 24px 6px color-mix(in srgb, ${c} 55%, transparent), inset 0 0 0 2px #ffffff55`,
            mixBlendMode: 'screen',
            transformOrigin: '50% 100%',
        },
        kind === 'out'
            ? [
                  { transform: 'translateX(-50%) scaleX(1.6)', opacity: 0 },
                  {
                      transform: 'translateX(-50%) scaleX(0.8)',
                      opacity: 0.9,
                      offset: 0.55,
                  },
                  {
                      transform: 'translateX(-50%) scaleX(0.05) scaleY(1.1)',
                      opacity: 0,
                  },
              ]
            : [
                  {
                      transform: 'translateX(-50%) scaleX(0.05) scaleY(1.1)',
                      opacity: 0.9,
                  },
                  {
                      transform: 'translateX(-50%) scaleX(1)',
                      opacity: 0.7,
                      offset: 0.45,
                  },
                  { transform: 'translateX(-50%) scaleX(1.5)', opacity: 0 },
              ],
        {
            duration: kind === 'out' ? OUT_MS + 40 : IN_MS + 60,
            easing: 'ease-out',
        },
    );

    // A ring on the floor at the feet.
    spawn(
        {
            left: `${x}%`,
            top: `${y}%`,
            width: `${24 * s}%`,
            aspectRatio: '1',
            borderRadius: '50%',
            border: `2px solid color-mix(in srgb, ${c} 60%, #fff)`,
            boxShadow: `0 0 14px 3px ${c}, inset 0 0 14px 2px color-mix(in srgb, ${c} 70%, transparent)`,
        },
        [
            {
                transform: 'translate(-50%, -50%) scaleY(0.36) scale(0.25)',
                opacity: 1,
            },
            {
                transform: 'translate(-50%, -50%) scaleY(0.36) scale(1.35)',
                opacity: 0,
            },
        ],
        { duration: 480, easing: 'cubic-bezier(0.2, 0.7, 0.3, 1)' },
    );

    // A few sparks in her colour.
    const reach = (frame.value?.clientWidth ?? 380) * s;

    for (let i = 0; i < 7; i++) {
        const dx = (Math.random() - 0.5) * 0.32 * reach;
        const dy =
            -(0.08 + Math.random() * 0.42) *
            reach *
            (kind === 'in' ? 1.2 : 0.8);
        const size = 2 + Math.random() * 3;
        spawn(
            {
                left: `${x + (Math.random() - 0.5) * 6 * s}%`,
                top: `${y - Math.random() * 30 * s}%`,
                width: `${size}px`,
                height: `${size}px`,
                borderRadius: '50%',
                background: '#fff',
                boxShadow: `0 0 6px 2px ${c}`,
            },
            [
                { transform: 'translate(-50%, -50%)', opacity: 1 },
                {
                    transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px))`,
                    opacity: 0,
                },
            ],
            {
                duration: 420 + Math.random() * 200,
                delay: Math.random() * 90,
                easing: 'cubic-bezier(0.2, 0.6, 0.4, 1)',
            },
        );
    }

    if (key === 'merged') {
        swirl(x, y, s, kind);
    }
}

/** Where both colours meet: the bridge opening (or letting go). */
function swirl(x: number, y: number, s: number, kind: 'out' | 'in'): void {
    const size = 46 * s;
    spawn(
        {
            left: `${x}%`,
            top: `${y - 44 * s}%`,
            width: `${size}%`,
            aspectRatio: '1',
            borderRadius: '50%',
            background: [
                'radial-gradient(circle, #fff 0 6%, transparent 30%)',
                `conic-gradient(from 0deg, ${COLOURS.solaris}, transparent 60deg, ${COLOURS.eclipse} 120deg, transparent 180deg, ${COLOURS.solaris} 240deg, transparent 300deg, ${COLOURS.eclipse})`,
            ].join(', '),
            filter: 'blur(6px)',
            mixBlendMode: 'screen',
            WebkitMask: 'radial-gradient(circle, #000 35%, transparent 70%)',
            mask: 'radial-gradient(circle, #000 35%, transparent 70%)',
        } as Record<string, string>,
        [
            {
                transform: 'translate(-50%, -50%) scale(0.2) rotate(0deg)',
                opacity: 0,
            },
            {
                transform: 'translate(-50%, -50%) scale(1) rotate(-200deg)',
                opacity: 1,
                offset: 0.5,
            },
            {
                transform: 'translate(-50%, -50%) scale(1.25) rotate(-320deg)',
                opacity: 0,
            },
        ],
        { duration: kind === 'in' ? 720 : 520, easing: 'ease-out' },
    );

    for (const key of BODIES) {
        spawn(
            {
                left: `${x}%`,
                top: `${y}%`,
                width: `${30 * s}%`,
                aspectRatio: '1',
                borderRadius: '50%',
                border: `2px solid ${COLOURS[key]}`,
                boxShadow: `0 0 16px 4px ${COLOURS[key]}`,
            },
            [
                {
                    transform: `translate(-50%, -50%) scaleY(0.36) scale(${key === 'solaris' ? 1.4 : 0.2})`,
                    opacity: 0,
                },
                {
                    transform: 'translate(-50%, -50%) scaleY(0.36) scale(0.8)',
                    opacity: 1,
                },
                {
                    transform: `translate(-50%, -50%) scaleY(0.36) scale(${key === 'solaris' ? 0.2 : 1.5})`,
                    opacity: 0,
                },
            ],
            { duration: 560, easing: 'ease-in-out' },
        );
    }
}

// ---- The bodies: blink out where they are, arrive where they are wanted.

const OUT: Keyframe[] = [
    { transform: 'none', filter: 'none', opacity: 1 },
    {
        transform: 'scale(0.82, 1.04)',
        filter: 'brightness(2) saturate(1.3)',
        opacity: 1,
        offset: 0.4,
    },
    { transform: 'scale(0.02, 1.22)', filter: 'brightness(5)', opacity: 0 },
];
const IN: Keyframe[] = [
    { transform: 'scale(0.02, 1.22)', filter: 'brightness(5)', opacity: 0 },
    {
        transform: 'scale(1.1, 0.96)',
        filter: 'brightness(1.7) saturate(1.2)',
        opacity: 1,
        offset: 0.55,
    },
    { transform: 'none', filter: 'none', opacity: 1 },
];

function play(
    el: HTMLElement,
    frames: Keyframe[],
    duration: number,
): Promise<unknown> {
    return el
        .animate(frames, {
            duration,
            easing: 'cubic-bezier(0.4, 0, 0.3, 1)',
            fill: 'forwards',
        })
        .finished.catch(() => undefined);
}

function wait(ms: number): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

function stop(el: HTMLElement | undefined): void {
    el?.getAnimations().forEach((a) => a.cancel());
}

async function move(key: Key, to: Place): Promise<void> {
    const run = ++runs[key];
    const el = imgs[key];
    const from = shown[key];
    stop(el);

    if (!el || still() || typeof el.animate !== 'function') {
        shown[key] = to;

        return;
    }

    busy.value++;

    try {
        if (from !== 'gone') {
            burst('out', key, from);
            await play(el, OUT, OUT_MS);
        } else {
            // Arrivals wait for whoever is leaving at the same moment.
            await wait(OUT_MS);
        }

        if (run !== runs[key]) {
            return;
        }

        shown[key] = to;
        await nextTick();

        if (run !== runs[key]) {
            return;
        }

        stop(el);

        if (to !== 'gone') {
            burst('in', key, to);
            await play(el, IN, IN_MS);
        }

        if (run === runs[key]) {
            stop(el);
        }
    } finally {
        busy.value--;
    }
}

watch(
    () => props.layout,
    (next) => {
        if (!live.value) {
            return;
        }

        for (const key of KEYS) {
            const to: Place =
                key === 'merged' ? (next.merged ?? 'gone') : next[key];

            if (!same(to, wanted[key])) {
                wanted[key] = to;
                void move(key, to);
            }
        }
    },
    { deep: true },
);

function setImg(key: Key, el: unknown): void {
    if (el instanceof HTMLElement) {
        imgs[key] = el;
    }
}

/** The frame's box on screen, for the page to tell when a disc is over it. */
function rect(): DOMRect | null {
    return frame.value?.getBoundingClientRect() ?? null;
}

defineExpose({ rect });

onMounted(() => {
    ready.value = true;
});
</script>

<template>
    <div ref="frame" class="char-frame" :class="{ target }">
        <img class="char-portrait" :src="image" :alt="alt" draggable="false" />

        <template v-if="live && art">
            <div class="tp-stage" :class="{ rest: atRest }" aria-hidden="true">
                <img
                    class="tp-room"
                    :src="`/storage/${art.room}`"
                    alt=""
                    draggable="false"
                />
                <!-- The discs lying on her floor, under the bodies standing on
                     them: grab one to move it again. -->
                <template v-for="who in BODIES" :key="who">
                    <span
                        v-if="discs[who]"
                        class="tp-disc"
                        :class="`tp-disc-${who}`"
                        :style="discStyle(discs[who]!)"
                        @pointerdown="emit('grab', $event, who)"
                    >
                        <TwinDisc :color="COLOURS[who]" :twin="TWIN[who]" />
                    </span>
                </template>
                <div
                    v-for="key in KEYS"
                    :key="key"
                    class="tp-body"
                    :class="[`tp-${key}`, { gone: shown[key] === 'gone' }]"
                    :style="bodyStyle(key)"
                >
                    <img
                        :ref="(el) => setImg(key, el)"
                        :src="`/storage/${art[key].image}`"
                        :style="{ transformOrigin: origin(key) }"
                        alt=""
                        draggable="false"
                    />
                </div>
            </div>

            <div ref="fx" class="tp-fx" aria-hidden="true"></div>
        </template>

        <slot />
    </div>
</template>

<style scoped>
/* The portrait, framed half in each of her colours. */
.char-frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 2px solid transparent;
    border-radius: 14px;
    background:
        linear-gradient(#000, #000) padding-box,
        linear-gradient(90deg, #f97316, #8b5cf6) border-box;
    box-shadow:
        -8px 0 26px -10px #f9731666,
        8px 0 26px -10px #8b5cf688,
        0 18px 40px #000c;
    user-select: none;
    -webkit-user-select: none;
}

.char-frame.target {
    box-shadow:
        0 0 0 2px #fdba74,
        -8px 0 30px -6px #f97316aa,
        8px 0 30px -6px #8b5cf6cc,
        0 18px 40px #000c;
}

.char-portrait,
.tp-room {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    border-radius: 12px;
    object-fit: cover;
    object-position: top;
}

.tp-stage,
.tp-fx {
    position: absolute;
    inset: 0;
    overflow: hidden;
    border-radius: 12px;
    pointer-events: none;
}

.tp-stage {
    z-index: 1;
}

/* At rest the painting itself shows; the stage stays loaded underneath. */
.tp-stage.rest {
    visibility: hidden;
}

.tp-body {
    position: absolute;
}

.tp-body img {
    display: block;
    width: 100%;
    height: 100%;
}

.tp-body.gone {
    visibility: hidden;
}

/* Eclipse's arm rests over Solaris's shoulder; the merged body on top. */
.tp-solaris {
    z-index: 1;
}

.tp-eclipse {
    z-index: 2;
}

.tp-merged {
    z-index: 3;
}

/* The discs lie under the bodies (a body stands on its disc) and are the
   only part of the picture that takes the pointer. */
.tp-disc {
    position: absolute;
    z-index: 0;
    visibility: visible;
    display: block;
    aspect-ratio: 1;
    transform: translate(-50%, -50%) scaleY(0.42);
    filter: drop-shadow(0 3px 2px #000c);
    pointer-events: auto;
    touch-action: none;
    cursor: grab;
}

.tp-disc:active {
    cursor: grabbing;
}

.tp-fx {
    z-index: 2;
}
</style>
