<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CategoryEmblem from '@/components/toys/universe/CategoryEmblem.vue';
import { UNI_CATEGORIES, useDrift } from '@/components/toys/universe/universe';
import UniversePicture from '@/components/toys/universe/UniversePicture.vue';
import type { UniverseEffect, UniverseEntry } from '@/types/toys';

// One big picture card on the /universe gallery: a real link to the entry,
// named by the entry's name and described by its description (in the DOM from
// the start). Pointed at, the painting lights up and drifts with the pointer,
// the entry's own effect plays and the first lines of the description rise.
const props = defineProps<{
    entry: UniverseEntry;
    effect?: UniverseEffect | null;
    wide?: boolean;
    eager?: boolean;
}>();

const category = UNI_CATEGORIES[props.entry.category];
const drift = useDrift();
const nameId = `uni-name-${props.entry.slug}`;
const descId = `uni-desc-${props.entry.slug}`;
</script>

<template>
    <Link
        :href="`/universe/${entry.slug}`"
        class="uni-card uni-trigger"
        :class="{ 'is-wide': wide }"
        :style="{ '--uni-tint': category.color }"
        :aria-labelledby="nameId"
        :aria-describedby="entry.description ? descId : undefined"
        @pointermove="drift.move"
        @pointerleave="drift.leave"
    >
        <UniversePicture
            :image="entry.image"
            :category="entry.category"
            :effect="effect"
            :eager="eager"
        />
        <span class="uni-card-shade" aria-hidden="true"></span>

        <span class="uni-card-mark">
            <CategoryEmblem :kind="entry.category" />
            {{ category.mark }}
        </span>

        <span class="uni-card-foot">
            <span :id="nameId" class="uni-card-name">{{ entry.name }}</span>
            <span v-if="entry.description" class="uni-card-more">
                <span class="uni-card-fold">
                    <span :id="descId" class="uni-card-desc">{{
                        entry.description
                    }}</span>
                </span>
            </span>
        </span>
    </Link>
</template>

<style>
.uni-card {
    position: relative;
    display: block;
    aspect-ratio: 16 / 11;
    overflow: hidden;
    border: 1px solid rgb(255 255 255 / 0.08);
    border-radius: 14px;
    background: #0d0d14;
    isolation: isolate;
    color: #e8e8f0;
    transition:
        border-color 0.3s ease-out,
        box-shadow 0.3s ease-out;
}

@media (min-width: 768px) {
    .uni-card {
        aspect-ratio: 16 / 9.5;
    }

    .uni-card.is-wide {
        grid-column: 1 / -1;
        aspect-ratio: 21 / 8;
    }
}

.uni-card:hover,
.uni-card:focus-visible {
    border-color: color-mix(in srgb, var(--uni-tint) 55%, transparent);
    box-shadow:
        0 0 0 1px color-mix(in srgb, var(--uni-tint) 30%, transparent),
        0 18px 50px -18px color-mix(in srgb, var(--uni-tint) 55%, transparent);
}

.uni-card:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.uni-card-shade {
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    background: linear-gradient(
        to top,
        rgb(8 8 13 / 0.95) 0%,
        rgb(8 8 13 / 0.72) 26%,
        rgb(8 8 13 / 0.1) 55%,
        transparent 70%
    );
}

.uni-card-mark {
    position: absolute;
    z-index: 2;
    top: 14px;
    left: 14px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px 4px 8px;
    border: 1px solid color-mix(in srgb, var(--uni-tint) 45%, transparent);
    border-radius: 999px;
    background: rgb(10 10 15 / 0.62);
    -webkit-backdrop-filter: blur(6px);
    backdrop-filter: blur(6px);
    color: color-mix(in srgb, var(--uni-tint) 70%, #fff);
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.uni-card-mark .uni-emblem {
    width: 14px;
    height: 14px;
}

.uni-card-foot {
    position: absolute;
    z-index: 2;
    right: 0;
    bottom: 0;
    left: 0;
    display: block;
    padding: 0 18px 16px;
}

.uni-card-name {
    display: block;
    font-size: clamp(1.35rem, 1.1rem + 1vw, 2rem);
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.01em;
    text-shadow: 0 2px 14px rgb(0 0 0 / 0.75);
}

.uni-card.is-wide .uni-card-name {
    font-size: clamp(1.5rem, 1.1rem + 1.6vw, 2.6rem);
}

/* The description's first lines, always readable (touch, reduced motion,
   before scripts run); a .uni-live page with a pointer keeps them folded away
   until the card is pointed at. */
.uni-card-more {
    display: grid;
    grid-template-rows: 1fr;
}

.uni-card-fold {
    display: block;
    min-height: 0;
    overflow: hidden;
}

.uni-card-desc {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    padding-top: 6px;
    color: #c4c4d0;
    font-size: 0.9rem;
    line-height: 1.5;
    text-shadow: 0 1px 8px rgb(0 0 0 / 0.8);
}

@media (min-width: 768px) {
    .uni-card-desc {
        -webkit-line-clamp: 3;
        line-clamp: 3;
        max-width: 62ch;
    }
}

@media (prefers-reduced-motion: no-preference) and (hover: hover) {
    .uni-live .uni-card-more {
        grid-template-rows: 0fr;
        opacity: 0;
        transform: translateY(12px);
        transition:
            grid-template-rows 0.45s cubic-bezier(0.2, 0.7, 0.2, 1),
            opacity 0.35s ease-out,
            transform 0.45s cubic-bezier(0.2, 0.7, 0.2, 1);
    }

    .uni-live .uni-card:is(:hover, :focus-visible) .uni-card-more {
        grid-template-rows: 1fr;
        opacity: 1;
        transform: none;
    }

    .uni-live .uni-card-shade {
        opacity: 0.85;
        transition: opacity 0.4s ease-out;
    }

    .uni-live .uni-card:is(:hover, :focus-visible) .uni-card-shade {
        opacity: 1;
    }
}
</style>
