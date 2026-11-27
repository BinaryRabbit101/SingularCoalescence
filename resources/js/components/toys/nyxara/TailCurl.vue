<script setup lang="ts">
import {
    computed,
    defineAsyncComponent,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    useId,
} from 'vue';
import type { ComponentPublicInstance } from 'vue';
import { useAudioPlayer } from '@/composables/useAudioPlayer';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { FetchItem } from '@/types/toys';

// "What the Garage holds of hers": every item sits out as a plain card, all of
// it readable and playable straight away. Point at a card (mouse over, keyboard
// focus or a tap) and her black tail reaches in from the dark corner, curls
// round that card and lifts it a little; move away and it lets go. Nothing
// moves on its own, and with reduced motion they are just cards. The first
// time a card is pointed at, its item counts as found for Barnabas.
//
// The tail is one SVG over the whole section. Its centre line is worked out in
// pixels from the card's box (so it fits any card size), drawn as stacked
// strokes that get thinner towards the tip, and revealed base to tip with one
// shared stroke-dashoffset.

const FigureViewer = defineAsyncComponent(
    () => import('@/components/toys/FigureViewer.vue'),
);

const props = defineProps<{
    items: FetchItem[];
    tracks: Track[];
}>();

const { find } = useCollection();
const audio = useAudioPlayer();
const uid = useId().replace(/[^a-zA-Z0-9_-]/g, '');

// Layout numbers shared with the CSS below (.holds padding, .grid gap).
const PAD_SIDE = 20;
const GAP = 26;
// How far the tail's centre line runs outside the card's border, how far the
// sides bow out, how far it cuts across each corner (in front of the card, so
// it reads as wrapped round, not as a frame), and how far the card lifts.
const HUG = 3;
const BOW = 9;
const CUT = 12;
const LIFT = 5;

// Thick to thin. `trail` is how far behind the tip each stroke stops, so the
// taper always sits at the tip, however far the tail has reached.
const STAGES = [
    { width: 28, trail: 320 },
    { width: 23, trail: 200 },
    { width: 17, trail: 116 },
    { width: 11, trail: 52 },
    { width: 5, trail: 0 },
];

// Each coat draws every stage again, back to front: a ragged dark fur edge,
// the near-black body, and a soft sheen nudged up and left (light from the top
// left) for roundness. Behind them, pale hair strands stick out all round.
const COATS = [
    { name: 'fringe', filter: 'fringe', scale: 1, extra: 4, shift: undefined },
    { name: 'fur', filter: 'fur', scale: 1, extra: 0, shift: undefined },
    {
        name: 'sheen',
        filter: 'fur',
        scale: 0.3,
        extra: 0,
        shift: 'translate(-2 -3)',
    },
];
const STRANDS = 12;

const holds = ref<HTMLElement | null>(null);
const spine = ref<SVGPathElement | null>(null);
const cards = new Map<string, HTMLElement>();

const active = ref<string | null>(null);
const shape = ref<{ d: string; total: number; w: number; h: number } | null>(
    null,
);
const offset = ref(0);
const snap = ref(true);
const figureWanted = ref(false);
let token = 0;

function setCard(id: string, el: Element | ComponentPublicInstance | null) {
    if (el instanceof HTMLElement) {
        cards.set(id, el);
    } else {
        cards.delete(id);
    }
}

// Her album plays when the site holds her tracks; otherwise it is a list.
const isSameTrackSet = computed(
    () =>
        audio.tracks.length === props.tracks.length &&
        props.tracks.every((t, i) => audio.tracks[i]?.id === t.id),
);

function play(index: number): void {
    if (isSameTrackSet.value && audio.currentIndex === index) {
        audio.togglePlay();

        return;
    }

    if (!isSameTrackSet.value) {
        audio.forceTracks(props.tracks);
    }

    audio.playIndex(index);
}

function isPlaying(index: number): boolean {
    return (
        isSameTrackSet.value && audio.currentIndex === index && audio.playing
    );
}

type Point = [number, number];

// A polyline with its corners rounded off, as an SVG path.
function rounded(raw: Point[], radius: number): string {
    const points = raw.filter((p, i) => {
        const prev = raw[i - 1];

        return !prev || Math.hypot(p[0] - prev[0], p[1] - prev[1]) > 0.5;
    });
    let d = `M${points[0][0]} ${points[0][1]}`;

    for (let i = 1; i < points.length - 1; i++) {
        const [ax, ay] = points[i - 1];
        const [px, py] = points[i];
        const [bx, by] = points[i + 1];
        const l1 = Math.hypot(px - ax, py - ay);
        const l2 = Math.hypot(bx - px, by - py);
        const r = Math.min(radius, l1 / 2, l2 / 2);
        const sx = px - ((px - ax) / l1) * r;
        const sy = py - ((py - ay) / l1) * r;
        const ex = px + ((bx - px) / l2) * r;
        const ey = py + ((by - py) / l2) * r;
        d += ` L${sx} ${sy} Q${px} ${py} ${ex} ${ey}`;
    }

    const last = points[points.length - 1];

    return `${d} L${last[0]} ${last[1]}`;
}

// A smooth curve through the points (Catmull-Rom as cubic Béziers), without
// the leading M. `before` steers the direction it sets off in.
function smooth(before: Point, points: Point[]): string {
    const all = [before, ...points, points[points.length - 1]];
    let d = '';

    for (let i = 1; i < all.length - 2; i++) {
        const [ax, ay] = all[i - 1];
        const [px, py] = all[i];
        const [qx, qy] = all[i + 1];
        const [bx, by] = all[i + 2];
        d += ` C${px + (qx - ax) / 6} ${py + (qy - ay) / 6} ${qx - (bx - px) / 6} ${qy - (by - py) / 6} ${qx} ${qy}`;
    }

    return d;
}

// From the section's bottom-left corner, along the gaps between cards, to the
// card. Then a loose loop: up the left side, across the front of the top-left
// corner, over the top, across the top-right corner, down the right side,
// across the bottom-right corner and back along the bottom, the tip curling
// up over the card's foot.
function tailPath(card: HTMLElement, h: number): string {
    // offset* ignore the lift transform, so the box is the card at rest.
    const x = card.offsetLeft;
    const y = card.offsetTop;
    const cw = card.offsetWidth;
    const ch = card.offsetHeight;

    const x0 = x - HUG;
    const x1 = x + cw + HUG;
    const y0 = y - HUG - LIFT;
    const y1 = y + ch + HUG - LIFT;
    const lane = PAD_SIDE - HUG;
    const floor = h - GAP / 2;
    const under = y + ch + GAP / 2;
    const travel = Math.abs(under - floor) > 2 ? under : floor;
    const midX = (x0 + x1) / 2;
    const midY = (y0 + y1) / 2;
    const cut = Math.min(CUT, cw * 0.08, ch * 0.08);
    const tipX = x0 + Math.min(cw * 0.3, 110);

    const route: Point[] = [
        [0, h],
        [lane, floor],
        [lane, travel],
        [x0, travel],
    ];
    const kept = route.filter((p, i) => {
        const prev = route[i - 1];

        return !prev || Math.hypot(p[0] - prev[0], p[1] - prev[1]) > 0.5;
    });
    // A point a short way back along the route, so the curve sets off from
    // the route's heading without swinging wide into the card.
    const [ex, ey] = kept[kept.length - 1];
    const [px, py] = kept.length > 1 ? kept[kept.length - 2] : [0, h + 40];
    const back = Math.hypot(px - ex, py - ey) || 1;
    const before: Point = [
        ex + ((px - ex) / back) * 30,
        ey + ((py - ey) / back) * 30,
    ];

    return (
        rounded(kept, 22) +
        smooth(before, [
            kept[kept.length - 1],
            [x0 - BOW * 0.6, y1 - ch * 0.22],
            [x0 - BOW, midY],
            [x0 + cut, y0 + cut],
            [midX, y0 - BOW],
            [x1 - cut, y0 + cut],
            [x1 + BOW, midY],
            [x1 - cut, y1 - cut],
            [midX, y1 + BOW * 0.4],
            [tipX, y1 - 2],
            [tipX - 12, y1 - 15],
        ])
    );
}

function frame(): Promise<void> {
    return new Promise((resolve) => requestAnimationFrame(() => resolve()));
}

// Lays the tail's path out round the held card and measures it. False when
// the card changed while waiting.
async function measure(): Promise<boolean> {
    const id = active.value;
    const box = holds.value;
    const card = id ? cards.get(id) : undefined;

    if (!box || !card) {
        return false;
    }

    const w = box.clientWidth;
    const h = box.clientHeight;
    shape.value = { d: tailPath(card, h), total: 0, w, h };
    await nextTick();

    if (active.value !== id || !spine.value || !shape.value) {
        return false;
    }

    shape.value = { ...shape.value, total: spine.value.getTotalLength() };

    return true;
}

async function reach(): Promise<void> {
    const mine = ++token;

    if (!(await measure()) || mine !== token || !shape.value) {
        return;
    }

    snap.value = true;
    offset.value = shape.value.total;
    await frame();
    await frame();

    if (mine !== token) {
        return;
    }

    snap.value = false;
    offset.value = 0;
}

function curl(item: FetchItem): void {
    find(item.id);

    if (item.key === 'figure') {
        figureWanted.value = true;
    }

    if (active.value === item.id) {
        return;
    }

    active.value = item.id;
    void reach();
}

function letGo(id?: string): void {
    if (!active.value || (id && active.value !== id)) {
        return;
    }

    token++;
    active.value = null;
    snap.value = false;
    offset.value = shape.value?.total ?? 0;
}

function onPointerEnter(event: PointerEvent, item: FetchItem): void {
    // Touch has no hover: a tap (focus or click) does the same job.
    if (event.pointerType !== 'touch') {
        curl(item);
    }
}

function onPointerLeave(event: PointerEvent, item: FetchItem): void {
    if (event.pointerType !== 'touch') {
        letGo(item.id);
    }
}

function onFocusOut(event: FocusEvent, item: FetchItem): void {
    const to = event.relatedTarget;
    const card = cards.get(item.id);

    if (!(to instanceof Node) || !card?.contains(to)) {
        letGo(item.id);
    }
}

// A tap anywhere outside the cards lets go (touch and pen; the mouse lets go
// by leaving). Passive, so it never gets in the way of scrolling.
function onDocumentPointerDown(event: PointerEvent): void {
    if (event.pointerType === 'mouse' || !active.value) {
        return;
    }

    const target = event.target;
    const inside =
        target instanceof Node &&
        Array.from(cards.values()).some((card) => card.contains(target));

    if (!inside) {
        letGo();
    }
}

let resizer: ResizeObserver | null = null;
let watcher: IntersectionObserver | null = null;

onMounted(() => {
    document.addEventListener('pointerdown', onDocumentPointerDown, {
        passive: true,
    });

    if (holds.value && typeof ResizeObserver !== 'undefined') {
        resizer = new ResizeObserver(() => {
            if (active.value) {
                void measure();
            }
        });
        resizer.observe(holds.value);
    }

    // The 3D figure is a heavy download: fetch it once its card comes near
    // the screen (or is pointed at), with a light stand-in until then.
    const figure = props.items.find((i) => i.key === 'figure');
    const figureCard = figure ? cards.get(figure.id) : undefined;

    if (!figureCard) {
        return;
    }

    if (typeof IntersectionObserver === 'undefined') {
        figureWanted.value = true;

        return;
    }

    watcher = new IntersectionObserver(
        (entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                figureWanted.value = true;
                watcher?.disconnect();
                watcher = null;
            }
        },
        { rootMargin: '200px 0px' },
    );
    watcher.observe(figureCard);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    resizer?.disconnect();
    watcher?.disconnect();
    token++;
});
</script>

<template>
    <div v-if="items.length" ref="holds" class="holds">
        <div class="grid">
            <article
                v-for="item in items"
                :key="item.id"
                :ref="(el) => setCard(item.id, el)"
                class="card"
                :class="{ held: active === item.id }"
                tabindex="0"
                :aria-labelledby="`${uid}-${item.id}`"
                @pointerenter="onPointerEnter($event, item)"
                @pointerleave="onPointerLeave($event, item)"
                @click="curl(item)"
                @focusin="curl(item)"
                @focusout="onFocusOut($event, item)"
            >
                <div class="art" :class="{ wide: item.key === 'figure' }">
                    <img
                        v-if="item.image"
                        :src="`/storage/${item.image}`"
                        :alt="item.image_alt ?? ''"
                        class="bow"
                        draggable="false"
                    />
                    <svg
                        v-else-if="item.key === 'album'"
                        viewBox="0 0 60 60"
                        aria-hidden="true"
                    >
                        <circle cx="26" cy="32" r="20" />
                        <circle cx="26" cy="32" r="5" />
                        <path
                            d="M40 18a20 20 0 0 1 12 26M46 14a26 26 0 0 1 10 22"
                        />
                    </svg>
                    <template v-else-if="item.key === 'figure'">
                        <FigureViewer
                            v-if="item.model && figureWanted"
                            :src="`/storage/${item.model}`"
                            :label="item.name"
                        />
                        <div v-else class="stand-in" aria-hidden="true">
                            <svg viewBox="0 0 60 60">
                                <path d="M14 54h32M20 54v-6h20v6" />
                                <path d="M30 48V30" />
                                <circle cx="30" cy="20" r="7" />
                                <path d="M24 15l-3-7 7 3M36 15l3-7-7 3" />
                                <path
                                    d="M30 34l-9 6M30 34l9 6M32 46c10 2 16-4 14-14"
                                />
                            </svg>
                        </div>
                    </template>
                    <svg v-else viewBox="0 0 60 60" aria-hidden="true">
                        <path d="M16 6c28 6 28 42 0 48" />
                        <path d="M16 6v48" />
                        <path d="M8 30h40m-7-6 7 6-7 6" />
                    </svg>
                </div>

                <div class="words">
                    <small>{{ item.kind }}</small>
                    <h3 :id="`${uid}-${item.id}`">{{ item.name }}</h3>
                    <p
                        v-if="
                            item.text && (item.key !== 'figure' || item.model)
                        "
                    >
                        {{ item.text }}
                    </p>
                    <p v-if="item.key === 'figure' && !item.model" class="note">
                        The figure is not on display yet.
                    </p>

                    <template v-if="item.key === 'album'">
                        <ol v-if="tracks.length" class="tracks">
                            <li v-for="(track, i) in tracks" :key="track.id">
                                <button
                                    type="button"
                                    class="track"
                                    :aria-pressed="isPlaying(i)"
                                    @click="play(i)"
                                >
                                    <svg
                                        class="icon"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            v-if="isPlaying(i)"
                                            d="M6 4h4v16H6zM14 4h4v16h-4z"
                                        />
                                        <path v-else d="M8 5v14l11-7z" />
                                    </svg>
                                    <span>{{ track.title }}</span>
                                    <span class="sr-only">{{
                                        isPlaying(i)
                                            ? '(playing, pause)'
                                            : '(play)'
                                    }}</span>
                                </button>
                            </li>
                        </ol>
                        <template v-else-if="item.titles?.length">
                            <ol class="titles">
                                <li v-for="title in item.titles" :key="title">
                                    {{ title }}
                                </li>
                            </ol>
                            <p class="note">Not on the site to play yet.</p>
                        </template>
                    </template>
                </div>
            </article>
        </div>

        <svg
            v-if="shape"
            class="tail"
            :class="{ snap }"
            :viewBox="`0 0 ${shape.w} ${shape.h}`"
            :style="{ '--off': `${offset}px` }"
            aria-hidden="true"
        >
            <defs>
                <radialGradient
                    :id="`${uid}-fade`"
                    gradientUnits="userSpaceOnUse"
                    cx="0"
                    :cy="shape.h"
                    r="64"
                >
                    <stop offset="0.3" stop-color="#000" />
                    <stop offset="1" stop-color="#fff" />
                </radialGradient>
                <mask
                    :id="`${uid}-mask`"
                    maskUnits="userSpaceOnUse"
                    x="-40"
                    y="-40"
                    :width="shape.w + 80"
                    :height="shape.h + 80"
                >
                    <rect
                        x="-40"
                        y="-40"
                        :width="shape.w + 80"
                        :height="shape.h + 80"
                        :fill="`url(#${uid}-fade)`"
                    />
                </mask>
                <mask
                    :id="`${uid}-reach`"
                    maskUnits="userSpaceOnUse"
                    x="-40"
                    y="-40"
                    :width="shape.w + 80"
                    :height="shape.h + 80"
                >
                    <path
                        v-for="stage in STAGES"
                        :key="stage.width"
                        class="layer reach"
                        :d="shape.d"
                        :stroke-width="stage.width + STRANDS"
                        :stroke-dasharray="`${Math.max(shape.total - stage.trail, 0)} ${shape.total * 3}`"
                    />
                </mask>
                <filter
                    :id="`${uid}-fringe`"
                    filterUnits="userSpaceOnUse"
                    x="-20"
                    y="-20"
                    :width="shape.w + 40"
                    :height="shape.h + 40"
                >
                    <feTurbulence
                        type="fractalNoise"
                        baseFrequency="0.85"
                        numOctaves="2"
                        seed="7"
                        result="noise"
                    />
                    <feDisplacementMap
                        in="SourceGraphic"
                        in2="noise"
                        scale="12"
                        xChannelSelector="R"
                        yChannelSelector="G"
                    />
                </filter>
                <filter
                    :id="`${uid}-fur`"
                    filterUnits="userSpaceOnUse"
                    x="-20"
                    y="-20"
                    :width="shape.w + 40"
                    :height="shape.h + 40"
                >
                    <feTurbulence
                        type="fractalNoise"
                        baseFrequency="0.85"
                        numOctaves="2"
                        seed="7"
                        result="noise"
                    />
                    <feDisplacementMap
                        in="SourceGraphic"
                        in2="noise"
                        scale="4"
                        xChannelSelector="R"
                        yChannelSelector="G"
                    />
                </filter>
            </defs>

            <path ref="spine" class="spine" :d="shape.d" />

            <g v-if="shape.total > 0" :mask="`url(#${uid}-mask)`">
                <!-- Hair: fine stripes across a wide stroke, cut to the
                     tail's grown, tapered outline by the reach mask. -->
                <g :mask="`url(#${uid}-reach)`">
                    <path
                        class="strands"
                        :d="shape.d"
                        :stroke-width="STAGES[0].width + STRANDS * 2"
                        :filter="`url(#${uid}-fringe)`"
                    />
                </g>
                <g
                    v-for="coat in COATS"
                    :key="coat.name"
                    :class="coat.name"
                    :transform="coat.shift"
                    :filter="`url(#${uid}-${coat.filter})`"
                >
                    <path
                        v-for="stage in STAGES"
                        :key="stage.width"
                        class="layer"
                        :d="shape.d"
                        :stroke-width="stage.width * coat.scale + coat.extra"
                        :stroke-dasharray="`${Math.max(shape.total - stage.trail, 0)} ${shape.total * 3}`"
                    />
                </g>
            </g>
        </svg>
    </div>
</template>

<style scoped>
/* The padding gives the tail room to run round the outer cards; keep it in
   step with PAD_SIDE and GAP above. */
.holds {
    position: relative;
    padding: 30px 20px 26px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
    gap: 26px;
}

.card {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
    padding: 18px 16px;
    border: 1px solid #2a2838;
    border-radius: 12px;
    background: #14131d;
}

.card:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.art {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 120px;
}

.art.wide {
    display: block;
}

.art svg {
    width: 84px;
    height: 84px;
    fill: none;
    stroke: #f97316;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    filter: drop-shadow(0 0 10px #f97316);
}

.bow {
    width: auto;
    max-width: 100%;
    height: 160px;
    transform: rotate(12deg);
    filter: drop-shadow(0 0 10px rgba(249, 115, 22, 0.6));
}

/* Same footprint as FigureViewer's stage, so nothing jumps when it loads. */
.stand-in {
    display: grid;
    place-items: center;
    width: 100%;
    height: min(340px, 70vw);
    border-radius: 10px;
    background: radial-gradient(
        ellipse at 50% 40%,
        rgba(139, 92, 246, 0.18),
        transparent 70%
    );
}

.stand-in svg {
    opacity: 0.55;
}

.words small {
    color: #f97316;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.words h3 {
    margin: 0 0 4px;
    color: #e8e8f0;
    font-size: 1.2rem;
    font-weight: 800;
}

.words p,
.titles {
    margin: 0;
    color: #9590a8;
    font-size: 0.88rem;
}

.titles {
    padding-left: 1.3em;
    list-style: decimal;
}

.words .note {
    margin: 6px 0 0;
    font-size: 0.8rem;
}

.tracks {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 6px 0 0;
    padding: 0;
    list-style: none;
}

.track {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    padding: 6px 10px;
    border: 1px solid #2a2838;
    border-radius: 8px;
    color: #e8e8f0;
    font-size: 0.88rem;
    text-align: left;
    cursor: pointer;
}

.track[aria-pressed='true'] {
    border-color: #f97316;
}

.track .icon {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
    fill: #f97316;
}

.track:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

/* The tail only exists for people who are fine with motion. */
.tail {
    display: none;
}

.spine {
    fill: none;
    stroke: none;
}

.layer {
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dashoffset: var(--off);
}

/* Black fur: a near-black body with a ragged edge and a pale violet-grey rim
   on its lit side, so it still reads on the page's near-black background. */
.strands {
    fill: none;
    stroke: #574d74;
    stroke-dasharray: 1.2 2.6;
}

.reach {
    stroke: #fff;
}

.fringe .layer {
    stroke: #1b1825;
}

.fur .layer {
    stroke: #0c0a12;
}

.sheen .layer {
    stroke: #2f2a42;
}

@media (prefers-reduced-motion: no-preference) {
    .tail {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: block;
        width: 100%;
        height: 100%;
        /* The fur may spill a few px past the section's edge. */
        overflow: visible;
        pointer-events: none;
        filter: drop-shadow(0 0 6px rgba(139, 92, 246, 0.3));
    }

    .layer {
        transition: stroke-dashoffset 650ms cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    .tail.snap .layer {
        transition: none;
    }

    .card {
        transition:
            transform 280ms cubic-bezier(0.25, 0.8, 0.25, 1),
            box-shadow 280ms ease;
    }

    .card.held {
        transform: translateY(-5px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.45);
    }
}
</style>
