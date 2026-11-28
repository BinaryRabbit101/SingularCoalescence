<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import BookPage from '@/components/toys/novel/BookPage.vue';
import { blurbParagraphs, paginate } from '@/components/toys/novel/bookPages';
import BookRibbon from '@/components/toys/novel/BookRibbon.vue';
import type { NovelBookmark } from '@/types/toys';

// The /novel book (toys switch on). A hardback built in CSS 3D: the real cover
// picture on the front board, a spine, a page block with visible page edges,
// and the cast's bookmark ribbons hanging out of it. At rest it stands angled
// so its thickness shows; the pointer tilts it and slides a sheen over the
// cover. Pointing at it (keyboard focus, or a tap) swings the cover open onto
// a two-page spread of the blurb; it closes when the pointer leaves the whole
// book. With reduced motion, and before scripts run, everything is simply
// shown: the cover flat, the blurb on a paper page and the cast as links.

interface Novel {
    title: string;
    tagline?: string;
    description?: string;
    cover_image?: string;
    status: 'draft' | 'published';
}

const props = defineProps<{
    novel: Novel;
    bookmarks: NovelBookmark[];
}>();

const cover = computed(() =>
    props.novel.cover_image ? `/storage/${props.novel.cover_image}` : null,
);
const draft = computed(() => props.novel.status !== 'published');
const paragraphs = computed(() => blurbParagraphs(props.novel.description));
const pages = computed(() => paginate(props.novel.description));

/** Page pairs: [left, right] as page indexes (a lone page goes on the right). */
const spreads = computed<[number | null, number | null][]>(() => {
    const count = pages.value.length;

    if (count <= 1) {
        return [[null, count ? 0 : null]];
    }

    const out: [number | null, number | null][] = [];

    for (let i = 0; i < count; i += 2) {
        out.push([i, i + 1 < count ? i + 1 : null]);
    }

    return out;
});

// Where each ribbon hangs, a little uneven so they read as real ribbons.
const DROPS = [0, 3.2, 1.2, 4.2, 2];
const SWAYS = [-1.6, 1.1, -0.6, 1.5, -1.1];

const ribbons = computed(() => {
    const n = props.bookmarks.length;

    return props.bookmarks.map((bookmark, i) => ({
        bookmark,
        at: n > 1 ? 10 + (80 * i) / (n - 1) : 50,
        drop: DROPS[i % DROPS.length],
        sway: SWAYS[i % SWAYS.length],
    }));
});

// ---- State: every visit starts with the book closed at rest. ----

const live = ref(false);
const open = ref(false);
const pointing = ref(false);
const tilt = ref({ x: 0, y: 0 });
const stage = ref<HTMLElement | null>(null);

let lastPointer = 'mouse';
let keyboardInside = false;
let frame = 0;
let pending: { x: number; y: number } | null = null;

onMounted(() => {
    live.value = true;
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
});

const stageVars = computed(() => {
    const { x, y } = tilt.value;
    // Closed it stands turned so the page edges show, and leans toward the
    // pointer; open it lies almost flat and only breathes with it.
    const rx = open.value ? -y * 2 : -15 - y * 5;
    const ry = open.value ? x * 2 : -28 + x * 10;

    return {
        '--rx': `${rx.toFixed(2)}deg`,
        '--ry': `${ry.toFixed(2)}deg`,
        '--sx': `${(46.7 - x * 20).toFixed(1)}%`,
    };
});

function clamp(n: number): number {
    return Math.max(-1, Math.min(1, n));
}

function onMove(event: PointerEvent) {
    if (event.pointerType === 'touch' || !stage.value) {
        return;
    }

    const frameEl = stage.value.querySelector<HTMLElement>('.book-frame');
    const rect = (frameEl ?? stage.value).getBoundingClientRect();
    pointing.value = true;
    pending = {
        x: clamp(
            (event.clientX - (rect.left + rect.width / 2)) / (rect.width / 2),
        ),
        y: clamp(
            (event.clientY - (rect.top + rect.height / 2)) / (rect.height / 2),
        ),
    };

    if (!frame) {
        frame = requestAnimationFrame(() => {
            frame = 0;

            if (pending) {
                tilt.value = pending;
                pending = null;
            }
        });
    }
}

function onLeave(event: PointerEvent) {
    if (event.pointerType === 'touch') {
        return;
    }

    pointing.value = false;
    pending = null;
    tilt.value = { x: 0, y: 0 };

    if (!keyboardInside) {
        close();
    }
}

function onEnterBook(event: PointerEvent) {
    if (event.pointerType !== 'touch') {
        open.value = true;
    }
}

function onDown(event: PointerEvent) {
    lastPointer = event.pointerType;
}

function onCoverClick(event: MouseEvent) {
    // A keyboard press (detail 0) or a tap opens and closes it; a mouse
    // click only ever opens (pointing has usually opened it already).
    if (event.detail === 0 || lastPointer === 'touch') {
        if (open.value) {
            close();
        } else {
            open.value = true;
        }
    } else {
        open.value = true;
    }
}

function onStageClick(event: MouseEvent) {
    // A tap on the open pages (not on a ribbon or a page corner) closes it.
    const target = event.target as HTMLElement;

    if (lastPointer === 'touch' && open.value && !target.closest('a, button')) {
        close();
    }
}

function onFocusIn(event: FocusEvent) {
    const target = event.target as HTMLElement;

    if (target.matches(':focus-visible')) {
        keyboardInside = true;
        open.value = true;
    }
}

function onFocusOut(event: FocusEvent) {
    const next = event.relatedTarget as Node | null;

    if (!next || !stage.value?.contains(next)) {
        keyboardInside = false;

        if (!pointing.value) {
            close();
        }
    }
}

function close() {
    open.value = false;
    spread.value = 0;
    leaf.value = null;
    shown.value = { left: null, right: null };
}

// ---- Page turning, only when the blurb runs past one spread. ----

const spread = ref(0);
/** Pages on show while a leaf is mid-turn (null = the spread's own). */
const shown = ref<{ left: number | null; right: number | null }>({
    left: null,
    right: null,
});
const leaf = ref<{
    dir: 'next' | 'prev';
    front: number | null;
    back: number | null;
} | null>(null);

const leftPage = computed(() =>
    shown.value.left !== null
        ? shown.value.left
        : (spreads.value[spread.value]?.[0] ?? null),
);
const rightPage = computed(() =>
    shown.value.right !== null
        ? shown.value.right
        : (spreads.value[spread.value]?.[1] ?? null),
);
const hasNext = computed(() => spread.value < spreads.value.length - 1);
const hasPrev = computed(() => spread.value > 0);

function turn(dir: 'next' | 'prev') {
    if (leaf.value || !open.value) {
        return;
    }

    const target = spread.value + (dir === 'next' ? 1 : -1);
    const to = spreads.value[target];
    const from = spreads.value[spread.value];

    if (!to || !from) {
        return;
    }

    if (dir === 'next') {
        // The old right page lifts and turns over onto the left, showing the
        // new left page on its back; the new right page is under it.
        leaf.value = { dir, front: from[1], back: to[0] };
        shown.value = { left: from[0] ?? -1, right: to[1] ?? -1 };
    } else {
        leaf.value = { dir, front: to[1], back: from[0] };
        shown.value = { left: to[0] ?? -1, right: from[1] ?? -1 };
    }

    spread.value = target;
}

function onLeafDone() {
    leaf.value = null;
    shown.value = { left: null, right: null };
}

function onCornerEnter(event: PointerEvent, dir: 'next' | 'prev') {
    if (event.pointerType !== 'touch') {
        turn(dir);
    }
}

function pageParas(index: number | null): string[] | null {
    return index !== null && index >= 0 ? (pages.value[index] ?? null) : null;
}

function folio(index: number | null): number | null {
    return index !== null && index >= 0 ? index + 1 : null;
}

const lastPage = computed(() => pages.value.length - 1);
</script>

<template>
    <div class="book-root" :class="{ 'is-live': live }">
        <!-- The whole blurb for screen readers, from the start. -->
        <div class="sr-only">
            <p v-for="(paragraph, i) in paragraphs" :key="i">
                {{ paragraph }}
            </p>
            <p v-if="draft">Being written now</p>
        </div>

        <!-- Motion: the book you can handle. -->
        <div class="book-anim">
            <div
                ref="stage"
                class="book-stage"
                :class="{
                    'is-open': open,
                    'is-pointing': pointing,
                    'is-turning': !!leaf,
                }"
                :style="stageVars"
                @pointerdown="onDown"
                @pointermove="onMove"
                @pointerleave="onLeave"
                @focusin="onFocusIn"
                @focusout="onFocusOut"
                @keydown.esc="close"
                @click="onStageClick"
            >
                <div class="book-frame">
                    <div class="book-shadow" aria-hidden="true"></div>

                    <div class="book-shift">
                        <div class="book-volume" @pointerenter="onEnterBook">
                            <!-- First, for the tab order (depth decides what shows). The front board: the cover outside, the
                                 left-hand page inside. -->
                            <div class="book-cover">
                                <button
                                    type="button"
                                    class="book-cover-front"
                                    :aria-label="`${open ? 'Close' : 'Open'} ${novel.title}`"
                                    :aria-expanded="open"
                                    @click="onCoverClick"
                                >
                                    <img
                                        v-if="cover"
                                        :src="cover"
                                        alt=""
                                        class="book-cover-art"
                                        draggable="false"
                                    />
                                    <span v-else class="book-cover-plain">
                                        <span class="book-cover-plain-title">
                                            {{ novel.title }}
                                        </span>
                                    </span>
                                    <span
                                        class="book-cover-light"
                                        aria-hidden="true"
                                    ></span>
                                    <span
                                        class="book-cover-sheen"
                                        aria-hidden="true"
                                    ></span>
                                </button>
                                <span
                                    class="book-board-edge is-side"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    class="book-board-edge is-top"
                                    aria-hidden="true"
                                ></span>
                                <div class="book-cover-inside">
                                    <div
                                        class="book-paper is-left"
                                        aria-hidden="true"
                                    >
                                        <BookPage
                                            :paragraphs="pageParas(leftPage)"
                                            :folio="folio(leftPage)"
                                            :head="novel.title"
                                            :opening="leftPage === 0"
                                            :closing="leftPage === lastPage"
                                        />
                                    </div>
                                    <button
                                        v-if="hasPrev"
                                        type="button"
                                        class="book-corner is-prev"
                                        aria-label="Previous page"
                                        :tabindex="open ? 0 : -1"
                                        @pointerenter="
                                            onCornerEnter($event, 'prev')
                                        "
                                        @click="turn('prev')"
                                    >
                                        <span class="book-corner-curl"></span>
                                    </button>
                                </div>
                            </div>

                            <!-- Back board, spine and the page block's edges. -->
                            <div class="book-back" aria-hidden="true">
                                <span class="book-board-edge is-side"></span>
                                <span class="book-board-edge is-top"></span>
                            </div>
                            <div class="book-spine" aria-hidden="true"></div>
                            <div
                                class="book-edge is-fore"
                                aria-hidden="true"
                            ></div>
                            <div
                                class="book-edge is-top"
                                aria-hidden="true"
                            ></div>
                            <div
                                class="book-edge is-bottom"
                                aria-hidden="true"
                            ></div>

                            <!-- The printed slip tucked in at the top. -->
                            <div
                                v-if="draft"
                                class="book-slip"
                                aria-hidden="true"
                            >
                                <span>Being written now</span>
                            </div>

                            <!-- The cast's ribbons, hanging out of the pages. -->
                            <nav class="book-ribbons" aria-label="The cast">
                                <BookRibbon
                                    v-for="ribbon in ribbons"
                                    :key="ribbon.bookmark.slug"
                                    :bookmark="ribbon.bookmark"
                                    :at="ribbon.at"
                                    :drop="ribbon.drop"
                                    :sway="ribbon.sway"
                                />
                            </nav>

                            <!-- The right-hand page (the top of the block). -->
                            <div class="book-page is-right">
                                <div class="book-paper" aria-hidden="true">
                                    <BookPage
                                        :paragraphs="pageParas(rightPage)"
                                        :folio="folio(rightPage)"
                                        :opening="rightPage === 0"
                                        :closing="rightPage === lastPage"
                                    />
                                </div>
                                <button
                                    v-if="hasNext"
                                    type="button"
                                    class="book-corner is-next"
                                    aria-label="Next page"
                                    :tabindex="open ? 0 : -1"
                                    @pointerenter="
                                        onCornerEnter($event, 'next')
                                    "
                                    @click="turn('next')"
                                >
                                    <span class="book-corner-curl"></span>
                                </button>
                            </div>

                            <!-- A leaf mid-turn. -->
                            <div
                                v-if="leaf"
                                class="book-leaf"
                                :class="`is-${leaf.dir}`"
                                aria-hidden="true"
                                @animationend="onLeafDone"
                            >
                                <div class="book-leaf-face is-front">
                                    <BookPage
                                        :paragraphs="pageParas(leaf.front)"
                                        :folio="folio(leaf.front)"
                                        :opening="leaf.front === 0"
                                        :closing="leaf.front === lastPage"
                                    />
                                </div>
                                <div class="book-leaf-face is-back">
                                    <BookPage
                                        :paragraphs="pageParas(leaf.back)"
                                        :folio="folio(leaf.back)"
                                        :head="novel.title"
                                        :opening="leaf.back === 0"
                                        :closing="leaf.back === lastPage"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Phones: the spread is too small to read, so the blurb is one
                 page under the book. -->
            <div class="book-sheet" aria-hidden="true">
                <BookPage
                    :paragraphs="paragraphs"
                    :head="novel.title"
                    opening
                    closing
                />
            </div>
        </div>

        <!-- Reduced motion, and before scripts run: everything simply shown. -->
        <div class="book-flat">
            <div class="book-flat-row">
                <div class="book-flat-cover">
                    <img
                        v-if="cover"
                        :src="cover"
                        :alt="novel.title"
                        class="book-cover-art"
                    />
                    <span v-else class="book-cover-plain">
                        <span class="book-cover-plain-title">
                            {{ novel.title }}
                        </span>
                    </span>
                </div>
                <div class="book-flat-page">
                    <div v-if="draft" class="book-flat-slip" aria-hidden="true">
                        Being written now
                    </div>
                    <div aria-hidden="true">
                        <BookPage
                            :paragraphs="paragraphs"
                            :head="novel.title"
                            opening
                            closing
                        />
                    </div>
                </div>
            </div>
            <nav class="book-flat-cast" aria-label="The cast">
                <Link
                    v-for="ribbon in ribbons"
                    :key="ribbon.bookmark.slug"
                    :href="`/characters/${ribbon.bookmark.slug}`"
                    class="book-flat-link"
                    :style="{
                        '--fl-top': ribbon.bookmark.accent[0],
                        '--fl-end':
                            ribbon.bookmark.accent[
                                ribbon.bookmark.accent.length - 1
                            ],
                    }"
                >
                    <span
                        v-if="ribbon.bookmark.portrait"
                        class="book-flat-face"
                        aria-hidden="true"
                        :style="{
                            backgroundImage: `url(/storage/${ribbon.bookmark.portrait})`,
                            backgroundPosition: `${ribbon.bookmark.focus?.x ?? 50}% ${ribbon.bookmark.focus?.y ?? 10}%`,
                        }"
                    ></span>
                    <span>{{ ribbon.bookmark.name }}</span>
                </Link>
            </nav>
        </div>
    </div>
</template>

<style scoped>
/* ---------------------------------------------------------------------------
   Sizes. Everything is measured from the book's width (--bw); the cover art
   is 864 x 1247, so the height is 1.443 widths.
--------------------------------------------------------------------------- */
.book-root {
    --bw: min(176px, calc((100vw - 32px) / 2));
    --bh: calc(var(--bw) * 1.443);
    /* Total thickness, board thickness, and how far the page block sits in
       from the boards' edges. */
    --bt: calc(var(--bw) * 0.13);
    --bb: calc(var(--bw) * 0.009);
    --bin: calc(var(--bw) * 0.014);
    /* The page block's depth between the boards. */
    --bd: calc(var(--bt) - var(--bb) * 2 - 2px);
    --paper: #ddd2bc;
    --paper-shade: #c6b89b;
    --board: #1b1522;
    --board-edge: #2a2130;
    /* Ribbon sizes (BookRibbon.vue). */
    --rb-w: max(13px, calc(var(--bw) * 0.042));
    --rb-c: max(26px, calc(var(--bw) * 0.084));
    --rb-hide: calc(var(--rb-pull) + var(--bw) * 0.03);
    --rb-rest: max(52px, calc(var(--bw) * 0.18));
    --rb-pull: max(78px, calc(var(--bw) * 0.21));
    --rb-font: max(8.5px, calc(var(--bw) * 0.025));
    width: 100%;
}

@media (min-width: 768px) {
    .book-root {
        --bw: min(320px, calc((100vw - 48px) / 2));
    }
}

@media (min-width: 1024px) {
    .book-root {
        --bw: min(
            calc((100vh - 116px) / 2.02),
            calc((min(100vw, 1280px) - 436px) / 2),
            430px
        );
        width: calc(var(--bw) * 2);
    }
}

/* Which version shows: the flat one until scripts run, and always with
   reduced motion. */
.book-anim {
    display: none;
}

@media (prefers-reduced-motion: no-preference) {
    .book-root.is-live .book-anim {
        display: block;
    }

    .book-root.is-live .book-flat {
        display: none;
    }
}

/* ---------------------------------------------------------------------------
   The stage: one hover zone the size of the open spread, plus the slip above
   and the ribbons below.
--------------------------------------------------------------------------- */
.book-stage {
    position: relative;
    width: calc(var(--bw) * 2);
    margin: 0 auto;
    padding: calc(var(--bw) * 0.1) 0
        calc(var(--rb-rest) + var(--rb-pull) + var(--bw) * 0.03);
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
}

/* On touch screens the ribbons already hang drawn out. */
@media (hover: none) {
    .book-stage {
        padding-bottom: calc(
            var(--rb-rest) + var(--rb-pull) + var(--bw) * 0.08
        );
    }
}

.book-frame {
    position: relative;
    width: calc(var(--bw) * 2);
    height: var(--bh);
    perspective: calc(var(--bw) * 5);
    perspective-origin: 50% 15%;
}

.book-shadow {
    position: absolute;
    top: calc(var(--bh) - var(--bw) * 0.05);
    left: 50%;
    width: calc(var(--bw) * 1.15);
    height: calc(var(--bw) * 0.16);
    transform: translateX(-50%);
    border-radius: 50%;
    background: radial-gradient(
        closest-side,
        rgba(0, 0, 0, 0.85),
        rgba(0, 0, 0, 0.5) 50%,
        transparent
    );
    filter: blur(calc(var(--bw) * 0.014));
    pointer-events: none;
}

.is-open .book-shadow {
    width: calc(var(--bw) * 2.15);
}

.book-shift {
    position: absolute;
    top: 0;
    left: var(--bw);
    width: var(--bw);
    height: var(--bh);
    transform: translateX(calc(var(--bw) * -0.5));
    transform-style: preserve-3d;
}

.is-open .book-shift {
    transform: translateX(0);
}

.book-volume {
    position: absolute;
    inset: 0;
    transform: rotateX(var(--rx, -15deg)) rotateY(var(--ry, -28deg));
    transform-style: preserve-3d;
}

.book-volume > * {
    position: absolute;
}

/* Hit testing in a 3D scene follows the page order, not depth: the faces
   that never need the pointer let it through to the cover, and the
   right-hand page only takes it once the cover is open. */
.book-back,
.book-spine,
.book-edge,
.book-slip,
.book-leaf,
.book-stage:not(.is-open) .book-page.is-right {
    pointer-events: none;
}

/* ---------------------------------------------------------------------------
   Boards, spine and page edges.
--------------------------------------------------------------------------- */
.book-back {
    inset: 0;
    transform: translateZ(calc(var(--bt) / -2 + var(--bb)));
    transform-style: preserve-3d;
    /* No border-radius here: on a preserve-3d box Chrome then flattens it and
       draws it over the page edges. */
    background: linear-gradient(90deg, #120e17, var(--board) 12%, #221a2a);
}

.book-spine {
    top: 0;
    left: 0;
    width: var(--bt);
    height: var(--bh);
    transform: translateZ(calc(var(--bt) / -2)) rotateY(-90deg);
    transform-origin: left center;
    border-radius: 3px;
    background: linear-gradient(
        90deg,
        #17131c 0%,
        #3a3242 35%,
        #2a2331 60%,
        #141017 100%
    );
}

.book-board-edge {
    position: absolute;
    background: var(--board-edge);
}

.book-board-edge.is-side {
    top: 0;
    left: 100%;
    width: var(--bb);
    height: 100%;
    transform: rotateY(90deg);
    transform-origin: left center;
    background: linear-gradient(180deg, #3a2f3f, #1f1925);
}

.book-board-edge.is-top {
    top: 0;
    left: 0;
    width: 100%;
    height: var(--bb);
    transform: translateZ(calc(var(--bb) * -1)) rotateX(90deg);
    transform-origin: center top;
    background: linear-gradient(90deg, #2c2433, #4a3d4f);
}

.book-back .book-board-edge.is-top {
    transform: rotateX(90deg);
}

.book-back .book-board-edge.is-side {
    transform: translateZ(calc(var(--bb) * -1)) rotateY(90deg);
}

/* The page edges: fine lines of paper, a touch darker toward the boards. */
.book-edge.is-fore {
    top: var(--bin);
    left: calc(var(--bw) - var(--bin));
    width: var(--bd);
    height: calc(var(--bh) - var(--bin) * 2);
    transform: translateZ(calc(var(--bd) / 2)) rotateY(90deg);
    transform-origin: left center;
    background:
        linear-gradient(
            90deg,
            rgba(60, 45, 30, 0.35),
            transparent 18%,
            transparent 82%,
            rgba(60, 45, 30, 0.35)
        ),
        linear-gradient(
            180deg,
            rgba(255, 250, 240, 0.12),
            transparent 30%,
            rgba(40, 30, 20, 0.18)
        ),
        repeating-linear-gradient(
            90deg,
            #e0d6c1 0 1px,
            #cbbd9f 1px 1.6px,
            #d8cdb5 1.6px 2.4px
        );
}

.book-edge.is-top,
.book-edge.is-bottom {
    left: 0;
    width: calc(var(--bw) - var(--bin));
    height: var(--bd);
    transform-origin: center top;
    background:
        linear-gradient(
            180deg,
            rgba(60, 45, 30, 0.3),
            transparent 20%,
            transparent 80%,
            rgba(60, 45, 30, 0.3)
        ),
        linear-gradient(90deg, rgba(40, 30, 20, 0.25), transparent 12%),
        repeating-linear-gradient(
            180deg,
            #e2d8c4 0 1px,
            #d3c6aa 1px 2px,
            #dcd1ba 2px 3px
        );
}

.book-edge.is-top {
    top: var(--bin);
    transform: translateZ(calc(var(--bd) / -2)) rotateX(90deg);
}

.book-edge.is-bottom {
    top: calc(var(--bh) - var(--bin));
    transform: translateZ(calc(var(--bd) / 2)) rotateX(-90deg);
}

/* ---------------------------------------------------------------------------
   The status slip: a printed paper slip tucked into the pages.
--------------------------------------------------------------------------- */
.book-slip {
    top: calc(var(--bw) * -0.085);
    right: calc(var(--bw) * 0.07);
    width: max(118px, calc(var(--bw) * 0.38));
    height: calc(var(--bw) * 0.2);
    transform: translateZ(0) rotate(3.5deg);
    transform-origin: 50% 100%;
    padding-top: max(4px, calc(var(--bw) * 0.016));
    background: linear-gradient(180deg, #efe6d2, #ddd0b4);
    box-shadow:
        0 -1px 0 rgba(255, 255, 255, 0.5) inset,
        0 calc(var(--bw) * -0.004) calc(var(--bw) * 0.012) rgba(0, 0, 0, 0.35);
    color: #5a2f10;
    font-family:
        ui-monospace, 'Cascadia Mono', Consolas, 'Courier New', monospace;
    font-size: max(8.5px, calc(var(--bw) * 0.024));
    font-weight: 700;
    letter-spacing: 0.16em;
    text-align: center;
    text-transform: uppercase;
    white-space: nowrap;
}

.book-slip::before {
    content: '';
    position: absolute;
    top: max(2px, calc(var(--bw) * 0.007));
    right: 8%;
    left: 8%;
    border-top: 1px solid rgba(160, 70, 20, 0.45);
}

/* ---------------------------------------------------------------------------
   Ribbons.
--------------------------------------------------------------------------- */
.book-ribbons {
    top: calc(var(--bh) - var(--rb-hide));
    left: 0;
    width: calc(var(--bw) - var(--bin));
    height: var(--rb-hide);
    /* Just behind the top page, so they come out between the first leaves. */
    transform: translateZ(calc(var(--bd) / 2 - 3px));
    transform-style: preserve-3d;
}

/* ---------------------------------------------------------------------------
   Pages.
--------------------------------------------------------------------------- */
.book-page.is-right {
    top: var(--bin);
    left: 0;
    width: calc(var(--bw) - var(--bin));
    height: calc(var(--bh) - var(--bin) * 2);
    transform: translateZ(calc(var(--bd) / 2));
}

.book-paper,
.book-leaf-face {
    --pg-font: calc(var(--bw) * 0.05);
    --pg-pad-x: 1.9em;
    --pg-pad-top: 2.8em;
    --pg-pad-bottom: 2.4em;
    position: absolute;
    inset: 0;
    overflow: hidden;
    /* Warm paper, shaded into the gutter on the spine side. */
    background:
        linear-gradient(
            90deg,
            rgba(70, 50, 30, 0.34) 0%,
            rgba(70, 50, 30, 0.1) 5%,
            transparent 14%,
            transparent 94%,
            rgba(70, 50, 30, 0.08) 100%
        ),
        radial-gradient(
            ellipse at 60% 40%,
            rgba(255, 252, 240, 0.25),
            transparent 70%
        ),
        var(--paper);
}

.book-paper.is-left,
.book-leaf-face.is-back {
    background:
        linear-gradient(
            270deg,
            rgba(70, 50, 30, 0.34) 0%,
            rgba(70, 50, 30, 0.1) 5%,
            transparent 14%,
            transparent 94%,
            rgba(70, 50, 30, 0.08) 100%
        ),
        radial-gradient(
            ellipse at 40% 40%,
            rgba(255, 252, 240, 0.25),
            transparent 70%
        ),
        var(--paper);
}

/* The page you turn. It travels just above the open board so it lands on
   top of the left-hand page. */
.book-leaf {
    top: var(--bin);
    left: 0;
    width: calc(var(--bw) - var(--bin));
    height: calc(var(--bh) - var(--bin) * 2);
    transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px));
    transform-origin: left center;
    transform-style: preserve-3d;
}

.book-leaf.is-prev {
    transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px))
        rotateY(-180deg);
}

.book-leaf-face {
    backface-visibility: hidden;
}

.book-leaf-face.is-back {
    transform: rotateY(180deg);
}

/* A page corner that curls up a little: the way to the next spread. */
.book-corner {
    position: absolute;
    bottom: 0;
    width: calc(var(--bw) * 0.15);
    height: calc(var(--bw) * 0.15);
    padding: 0;
    border: 0;
    background: none;
    cursor: pointer;
    outline: none;
}

.book-corner.is-next {
    right: 0;
}

.book-corner.is-prev {
    left: var(--bin);
    bottom: var(--bin);
}

.book-corner-curl {
    position: absolute;
    bottom: 0;
    width: calc(var(--bw) * 0.065);
    height: calc(var(--bw) * 0.065);
    filter: drop-shadow(
        calc(var(--bw) * -0.006) calc(var(--bw) * -0.006)
            calc(var(--bw) * 0.008) rgba(40, 25, 10, 0.45)
    );
}

.book-corner.is-next .book-corner-curl {
    right: 0;
    background: linear-gradient(
        315deg,
        transparent 50%,
        #efe6d3 50%,
        #d2c4a6 78%,
        #b9a684 100%
    );
    border-radius: 0 0 0 40% / 0 0 0 40%;
}

.book-corner.is-prev .book-corner-curl {
    left: 0;
    background: linear-gradient(
        45deg,
        transparent 50%,
        #efe6d3 50%,
        #d2c4a6 78%,
        #b9a684 100%
    );
}

.book-corner:is(:hover, :focus-visible) .book-corner-curl {
    width: calc(var(--bw) * 0.1);
    height: calc(var(--bw) * 0.1);
}

.book-corner:focus-visible {
    outline: 2px solid #8b5cf6;
    outline-offset: -2px;
}

/* ---------------------------------------------------------------------------
   The front board.
--------------------------------------------------------------------------- */
.book-cover {
    inset: 0;
    transform: translateZ(calc(var(--bt) / 2));
    transform-origin: left center;
    transform-style: preserve-3d;
}

.is-open .book-cover {
    transform: translateZ(calc(var(--bt) / 2)) rotateY(-180deg);
}

.book-cover-front {
    position: absolute;
    inset: 0;
    display: block;
    padding: 0;
    border: 0;
    border-radius: 2px 4px 4px 2px;
    overflow: hidden;
    background: #241b2a;
    cursor: pointer;
    backface-visibility: hidden;
    outline: none;
}

.book-cover-front:focus-visible {
    outline: 2px solid #a78bfa;
    outline-offset: 4px;
}

.book-cover-art {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    user-select: none;
    pointer-events: none;
}

.book-cover-plain {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12%;
    background: linear-gradient(
        160deg,
        rgba(139, 92, 246, 0.45),
        rgba(249, 115, 22, 0.3) 50%,
        #0a0a0f
    );
}

.book-cover-plain-title {
    color: #f3eefc;
    font-size: calc(var(--bw) * 0.09);
    font-weight: 700;
    line-height: 1.1;
    text-align: center;
    text-transform: uppercase;
}

/* The board's own light: the hinge groove by the spine, a soft roll-off at
   the edges and a faint gloss. */
.book-cover-light {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(
            90deg,
            rgba(0, 0, 0, 0.45) 0%,
            rgba(255, 255, 255, 0.16) 1.4%,
            rgba(0, 0, 0, 0.28) 3.6%,
            rgba(255, 255, 255, 0.1) 5%,
            transparent 7.5%,
            transparent 97%,
            rgba(0, 0, 0, 0.25) 100%
        ),
        linear-gradient(
            180deg,
            rgba(255, 255, 255, 0.06),
            transparent 25%,
            transparent 85%,
            rgba(0, 0, 0, 0.18)
        );
    pointer-events: none;
}

.book-cover-sheen {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        112deg,
        transparent 30%,
        rgba(255, 244, 228, 0.08) 38%,
        rgba(255, 244, 228, 0.3) 46%,
        rgba(255, 255, 255, 0.36) 48%,
        rgba(255, 255, 255, 0.16) 52%,
        transparent 62%
    );
    background-size: 250% 100%;
    background-position: var(--sx, 46.7%) 0;
    mix-blend-mode: screen;
    opacity: 0;
    pointer-events: none;
}

.is-pointing .book-cover-sheen {
    opacity: 1;
}

/* Its inside: the board lined with the left-hand page. */
.book-cover-inside {
    position: absolute;
    inset: 0;
    transform: translateZ(calc(var(--bb) * -1)) rotateY(180deg);
    border-radius: 4px 2px 2px 4px;
    background: var(--board);
    backface-visibility: hidden;
}

.book-paper.is-left {
    top: var(--bin);
    right: 0;
    bottom: var(--bin);
    left: var(--bin);
}

/* ---------------------------------------------------------------------------
   Phones: the blurb as one page under the book.
--------------------------------------------------------------------------- */
.book-sheet {
    display: none;
}

@media (max-width: 767px) {
    .book-sheet {
        --pg-font: 1.0625rem;
        --pg-pad-x: 1.35rem;
        --pg-pad-top: 3rem;
        --pg-pad-bottom: 1.75rem;
        --pg-head-top: 1.25rem;
        display: block;
        border-radius: 3px;
        background:
            radial-gradient(
                ellipse at 50% 30%,
                rgba(255, 252, 240, 0.22),
                transparent 70%
            ),
            var(--paper);
        box-shadow:
            0 18px 40px rgba(0, 0, 0, 0.5),
            0 0 0 1px rgba(0, 0, 0, 0.3);
    }
}

/* ---------------------------------------------------------------------------
   The flat version.
--------------------------------------------------------------------------- */
.book-flat-row {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
}

.book-flat-cover {
    position: relative;
    width: min(16rem, 70%);
    aspect-ratio: 864 / 1247;
    overflow: hidden;
    border-radius: 3px 6px 6px 3px;
    box-shadow:
        0 25px 60px rgba(0, 0, 0, 0.5),
        0 0 0 1px rgba(255, 255, 255, 0.06);
}

.book-flat-page {
    --pg-font: 1.0625rem;
    --pg-pad-x: 1.35rem;
    --pg-pad-top: 3rem;
    --pg-pad-bottom: 1.75rem;
    --pg-head-top: 1.25rem;
    position: relative;
    width: 100%;
    border-radius: 3px;
    background: var(--paper);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
}

.book-flat-slip {
    position: absolute;
    top: -0.9rem;
    right: 1rem;
    padding: 0.3rem 0.8rem;
    transform: rotate(3deg);
    background: linear-gradient(180deg, #efe6d2, #ddd0b4);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4);
    color: #5a2f10;
    font-family:
        ui-monospace, 'Cascadia Mono', Consolas, 'Courier New', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
}

.book-flat-cast {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.75rem 1.25rem;
    margin-top: 1.75rem;
}

.book-flat-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.25rem 0;
    border-bottom: 2px solid transparent;
    border-image: linear-gradient(90deg, var(--fl-top), var(--fl-end)) 1;
    color: #e8e8f0;
    font-size: 0.875rem;
    letter-spacing: 0.08em;
}

.book-flat-link:focus-visible {
    outline: 2px solid #a78bfa;
    outline-offset: 3px;
}

.book-flat-face {
    width: 1.75rem;
    height: 1.75rem;
    border-radius: 50%;
    background-repeat: no-repeat;
    background-size: 220% auto;
    box-shadow: 0 0 0 2px var(--fl-top);
}

@media (min-width: 1024px) {
    .book-flat-row {
        flex-direction: row;
        align-items: flex-start;
        gap: 0;
    }

    .book-flat-cover {
        width: var(--bw);
        flex: none;
        border-radius: 3px 0 0 3px;
    }

    .book-flat-page {
        --pg-font: calc(var(--bw) * 0.046);
        --pg-pad-x: 2.3em;
        --pg-pad-top: 3em;
        --pg-pad-bottom: 2.6em;
        --pg-head-top: 1.5em;
        width: var(--bw);
        min-height: var(--bh);
        flex: none;
        border-radius: 0 3px 3px 0;
    }
}

/* ---------------------------------------------------------------------------
   Motion, only for people who have not asked for less.
--------------------------------------------------------------------------- */
@media (prefers-reduced-motion: no-preference) {
    .book-volume {
        transition: transform 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
    }

    .book-shift {
        transition: transform 0.9s cubic-bezier(0.45, 0.05, 0.2, 1);
    }

    .book-cover {
        transition: transform 0.9s cubic-bezier(0.45, 0.05, 0.2, 1);
    }

    .book-shadow {
        transition: width 0.9s cubic-bezier(0.45, 0.05, 0.2, 1);
    }

    .book-cover-sheen {
        transition:
            opacity 0.4s,
            background-position 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
    }

    .book-corner-curl {
        transition:
            width 0.25s,
            height 0.25s;
    }

    .book-leaf.is-next {
        animation: book-turn-next 0.8s cubic-bezier(0.45, 0.05, 0.3, 1) forwards;
    }

    .book-leaf.is-prev {
        animation: book-turn-prev 0.8s cubic-bezier(0.45, 0.05, 0.3, 1) forwards;
    }
}

@keyframes book-turn-next {
    from {
        transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px))
            rotateY(0deg);
    }

    to {
        transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px))
            rotateY(-180deg);
    }
}

@keyframes book-turn-prev {
    from {
        transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px))
            rotateY(-180deg);
    }

    to {
        transform: translateZ(calc(var(--bt) / 2 + var(--bb) + 2px))
            rotateY(0deg);
    }
}
</style>
