<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { NovelBookmark } from '@/types/toys';

// One bookmark ribbon hanging out of the novel's page block: a satin ribbon in
// the character's accent colour(s) with a small round portrait pinned near its
// swallowtail end, linking to their page. The top of the ribbon (where the name
// is printed) is tucked inside the book; pointing at it draws the ribbon out
// and the name comes into view.

const props = defineProps<{
    bookmark: NovelBookmark;
    /** Where it hangs along the page block, in percent of its width. */
    at: number;
    /** A little extra drop so the five do not hang in a ruler-straight line. */
    drop: number;
    /** A slight sway, in degrees. */
    sway: number;
}>();

/** Dark ink on a light ribbon (Barnabas's gold), light ink on the rest. */
function isLight(hex: string): boolean {
    const m = /^#?([0-9a-f]{6})$/i.exec(hex.trim());

    if (!m) {
        return false;
    }

    const n = parseInt(m[1], 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255];

    return 0.299 * r + 0.587 * g + 0.114 * b > 160;
}

const vars = computed(() => {
    const accent = props.bookmark.accent.length
        ? props.bookmark.accent
        : ['#8b5cf6'];
    const focus = props.bookmark.focus ?? { x: 50, y: 10 };

    return {
        '--rb-at': `${props.at}%`,
        '--rb-drop': String(props.drop),
        '--rb-sway': `${props.sway}deg`,
        '--rb-top': accent[0],
        '--rb-end': accent[accent.length - 1],
        '--rb-ink': isLight(accent[0]) ? '#2a1d06' : '#fdf8ee',
        '--rb-fx': `${focus.x}%`,
        '--rb-fy': `${focus.y}%`,
    };
});

const face = computed(() =>
    props.bookmark.portrait
        ? { backgroundImage: `url(/storage/${props.bookmark.portrait})` }
        : null,
);
</script>

<template>
    <Link
        :href="`/characters/${bookmark.slug}`"
        class="book-ribbon"
        :style="vars"
    >
        <span class="book-ribbon-band">
            <span class="book-ribbon-name">{{ bookmark.name }}</span>
        </span>
        <span class="book-ribbon-hit" aria-hidden="true"></span>
        <span class="book-ribbon-charm" aria-hidden="true">
            <span v-if="face" class="book-ribbon-face" :style="face"></span>
        </span>
    </Link>
</template>

<style scoped>
/* Sizes come from the book (--bw, its width) and NovelBook's ribbon vars:
   --rb-w ribbon width, --rb-c charm size, --rb-hide the length tucked inside
   the book, --rb-rest the length hanging out at rest, --rb-pull how far a
   point draws it out. */
.book-ribbon {
    position: absolute;
    top: 0;
    left: var(--rb-at);
    width: var(--rb-c);
    height: calc(
        var(--rb-hide) + var(--rb-rest) + var(--rb-drop) * var(--bw) * 0.01
    );
    margin-left: calc(var(--rb-c) / -2);
    transform: rotate(var(--rb-sway));
    transform-origin: 50% 0;
    outline: none;
    /* Only the part hanging out of the book takes the pointer (see
       .book-ribbon-hit), so the tucked-in top never steals it from the cover. */
    pointer-events: none;
    -webkit-tap-highlight-color: transparent;
}

.book-ribbon-band {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 50%;
    width: var(--rb-w);
    margin-left: calc(var(--rb-w) / -2);
    /* Satin: the colour runs down the ribbon, with a soft sheen along its
       middle and darker selvedges. */
    background:
        linear-gradient(
            90deg,
            rgba(0, 0, 0, 0.32) 0%,
            rgba(255, 255, 255, 0) 22%,
            rgba(255, 255, 255, 0.22) 46%,
            rgba(255, 255, 255, 0) 64%,
            rgba(0, 0, 0, 0.35) 100%
        ),
        linear-gradient(180deg, var(--rb-top) 30%, var(--rb-end) 100%);
    clip-path: polygon(
        0 0,
        100% 0,
        100% 100%,
        50% calc(100% - var(--rb-w) * 0.75),
        0 100%
    );
    box-shadow: 0 0 0 0.5px rgba(0, 0, 0, 0.4);
}

/* The name, printed down the tucked-in part of the ribbon. */
.book-ribbon-name {
    position: absolute;
    top: calc(var(--rb-hide) - var(--rb-pull) + var(--bw) * 0.012);
    left: 0;
    width: 100%;
    height: calc(var(--rb-pull) - var(--bw) * 0.024);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--rb-ink);
    font-size: var(--rb-font);
    font-weight: 700;
    letter-spacing: 0.14em;
    line-height: 1;
    text-transform: uppercase;
    text-shadow: 0 0 2px rgba(0, 0, 0, 0.25);
    white-space: nowrap;
    writing-mode: vertical-rl;
}

/* The pointer area: the length below the book. Once drawn out it reaches
   back up to the book's edge, so the ribbon stays drawn while pointed at. */
.book-ribbon-hit {
    position: absolute;
    top: var(--rb-hide);
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 1;
    pointer-events: auto;
}

.book-ribbon:is(:hover, :focus-visible) .book-ribbon-hit {
    top: calc(var(--rb-hide) - var(--rb-pull));
}

/* The round portrait pinned near the end, in a rim of the ribbon's colour. */
.book-ribbon-charm {
    position: absolute;
    bottom: calc(var(--rb-w) * 0.95);
    left: 0;
    width: var(--rb-c);
    height: var(--rb-c);
    border-radius: 50%;
    background:
        radial-gradient(circle at 35% 30%, #3a3346, #15121b) padding-box,
        linear-gradient(160deg, var(--rb-top), var(--rb-end)) border-box;
    border: max(2px, calc(var(--bw) * 0.006)) solid transparent;
    box-shadow:
        0 calc(var(--bw) * 0.006) calc(var(--bw) * 0.014) rgba(0, 0, 0, 0.55),
        inset 0 0 0 1px rgba(0, 0, 0, 0.35);
    overflow: hidden;
}

.book-ribbon-face {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background-repeat: no-repeat;
    background-size: 220% auto;
    background-position: var(--rb-fx) var(--rb-fy);
}

.book-ribbon:focus-visible .book-ribbon-charm {
    outline: 2px solid #e8e8f0;
    outline-offset: 2px;
}

/* Touch screens cannot point: the ribbons hang drawn out, names showing. */
@media (hover: none) {
    .book-ribbon {
        transform: rotate(var(--rb-sway)) translateY(var(--rb-pull));
    }

    .book-ribbon-hit {
        top: calc(var(--rb-hide) - var(--rb-pull));
    }
}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {
    .book-ribbon {
        transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1);
    }

    .book-ribbon:is(:hover, :focus-visible) {
        transform: rotate(0deg) translateY(var(--rb-pull));
    }
}

@media (hover: hover) {
    .book-ribbon:focus-visible {
        transform: rotate(0deg) translateY(var(--rb-pull));
    }
}
</style>
