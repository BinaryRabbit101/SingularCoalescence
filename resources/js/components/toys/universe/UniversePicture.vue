<script setup lang="ts">
import CategoryEmblem from '@/components/toys/universe/CategoryEmblem.vue';
import { UNI_CATEGORIES } from '@/components/toys/universe/universe';
import UniverseEffect from '@/components/toys/universe/UniverseEffect.vue';
import type { UniverseCategory, UniverseEffect as Effect } from '@/types/toys';

// An entry's painting filling its parent (which must be positioned and sized),
// or, until the painting exists, a designed empty frame tinted in its
// category's colour with the category emblem. The picture is decorative: the
// entry's name is always written beside it.
//
// Inside a .uni-trigger that is pointed at it drifts with --uni-px / --uni-py
// (see useDrift) and its effect plays; inside a .uni-live page it rests a
// little dimmed until pointed at. Neither happens under reduced motion.
const props = defineProps<{
    image?: string | null;
    category: UniverseCategory;
    effect?: Effect | null;
    /** Load the painting straight away (the hero, the first cards). */
    eager?: boolean;
}>();

const tint = UNI_CATEGORIES[props.category].color;
</script>

<template>
    <div
        class="uni-pic"
        :class="[effect ? `uni-pic-${effect}` : '', { 'is-empty': !image }]"
        :style="{ '--uni-tint': tint }"
    >
        <img
            v-if="image"
            class="uni-pic-img"
            :src="`/storage/${image}`"
            alt=""
            :loading="eager ? 'eager' : 'lazy'"
            decoding="async"
        />
        <div v-else class="uni-pic-img uni-pic-empty">
            <CategoryEmblem :kind="category" />
        </div>
        <UniverseEffect v-if="effect" :effect="effect" />
    </div>
</template>

<style>
.uni-pic {
    position: absolute;
    inset: 0;
    overflow: hidden;
    background: #0d0d14;
}

.uni-pic-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    max-width: none;
    object-fit: cover;
}

/* No painting yet: a frame that still looks meant. */
.uni-pic-empty {
    display: grid;
    place-items: center;
    background:
        radial-gradient(
            circle at 50% 46%,
            color-mix(in srgb, var(--uni-tint) 22%, transparent),
            transparent 55%
        ),
        radial-gradient(
            circle,
            color-mix(in srgb, var(--uni-tint) 28%, transparent) 1px,
            transparent 1.5px
        ),
        linear-gradient(
            160deg,
            color-mix(in srgb, var(--uni-tint) 16%, #0d0d14),
            #0b0b11 70%
        );
    background-size:
        100% 100%,
        22px 22px,
        100% 100%;
    color: color-mix(in srgb, var(--uni-tint) 55%, transparent);
}

.uni-pic-empty .uni-emblem {
    width: clamp(48px, 22%, 120px);
    height: auto;
    aspect-ratio: 1;
    margin-bottom: 12%;
    filter: drop-shadow(
        0 0 18px color-mix(in srgb, var(--uni-tint) 45%, transparent)
    );
}

@media (prefers-reduced-motion: no-preference) {
    /* Slightly oversized so the drift never shows an edge. */
    .uni-pic-img {
        inset: -3%;
        width: 106%;
        height: 106%;
        transform: translate3d(
            calc(var(--uni-px, 0) * -9px),
            calc(var(--uni-py, 0) * -7px),
            0
        );
        transition:
            transform 0.6s cubic-bezier(0.2, 0.7, 0.2, 1),
            filter 0.45s ease-out;
    }

    /* Stasis holds its picture perfectly still. */
    .uni-pic-stasis .uni-pic-img {
        transform: none;
    }

    @media (hover: hover) {
        /* Gallery cards and tiles rest a little dimmed (an entry page's
           hero does not), so the one pointed at feels lit. */
        .uni-live :is(.uni-card, .uni-tile) .uni-pic-img {
            filter: brightness(0.7) saturate(0.88);
        }
        .uni-live
            :is(.uni-card, .uni-tile):is(:hover, :focus-visible)
            .uni-pic-img {
            filter: none;
        }
    }
}
</style>
