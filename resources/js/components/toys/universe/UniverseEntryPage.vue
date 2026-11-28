<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import CategoryEmblem from '@/components/toys/universe/CategoryEmblem.vue';
import { UNI_CATEGORIES, useDrift } from '@/components/toys/universe/universe';
import UniversePicture from '@/components/toys/universe/UniversePicture.vue';
import type {
    UniverseEntry,
    UniverseEntryToys,
    UniverseTile,
} from '@/types/toys';

// One /universe/{slug} entry while the toys are on: the painting as a wide
// hero with the name over its foot (it drifts and plays the entry's effect
// when pointed at), the description at a comfortable reading width, then the
// entries either side as small picture tiles, and the Teleportation Disc back
// to the gallery.
const props = defineProps<{
    entry: UniverseEntry;
    toys: UniverseEntryToys;
}>();

const category = computed(() => UNI_CATEGORIES[props.entry.category]);
const paragraphs = computed(() =>
    (props.entry.description ?? '')
        .split(/\n\s*\n/)
        .map((p) => p.trim())
        .filter(Boolean),
);
const tiles = computed(() =>
    [
        { tile: props.toys.prev, side: 'prev' as const },
        { tile: props.toys.next, side: 'next' as const },
    ].filter((t): t is { tile: UniverseTile; side: 'prev' | 'next' } =>
        Boolean(t.tile),
    ),
);

const drift = useDrift();
const live = ref(false);

onMounted(() => {
    live.value = true;
});
</script>

<template>
    <article
        class="uni-entry overflow-x-clip pb-12"
        :class="{ 'uni-live': live }"
        :style="{ '--uni-tint': category.color }"
    >
        <header
            class="uni-hero uni-trigger"
            @pointermove="drift.move"
            @pointerleave="drift.leave"
        >
            <UniversePicture
                :image="entry.image"
                :category="entry.category"
                :effect="toys.effect"
                eager
            />
            <span class="uni-hero-shade" aria-hidden="true"></span>
            <div class="uni-hero-foot mx-auto max-w-5xl px-4 md:px-6">
                <Link href="/universe" class="uni-hero-mark">
                    <CategoryEmblem :kind="entry.category" />
                    {{ category.mark }}
                </Link>
                <h1 class="uni-hero-name">{{ entry.name }}</h1>
            </div>
        </header>

        <div class="mx-auto max-w-5xl px-4 md:px-6">
            <div class="uni-entry-text">
                <div class="uni-entry-rule" aria-hidden="true"></div>
                <p v-for="(p, i) in paragraphs" :key="i">{{ p }}</p>
            </div>

            <nav v-if="tiles.length" class="uni-tiles" aria-label="Universe">
                <Link
                    v-for="t in tiles"
                    :key="t.side"
                    :href="`/universe/${t.tile.slug}`"
                    class="uni-tile uni-trigger"
                    :class="`is-${t.side}`"
                    :style="{
                        '--uni-tint': UNI_CATEGORIES[t.tile.category].color,
                    }"
                    :aria-label="t.tile.name"
                    @pointermove="drift.move"
                    @pointerleave="drift.leave"
                >
                    <UniversePicture
                        :image="t.tile.image"
                        :category="t.tile.category"
                    />
                    <span class="uni-tile-shade" aria-hidden="true"></span>
                    <span class="uni-tile-name">
                        <span
                            v-if="t.side === 'prev'"
                            class="uni-tile-arrow"
                            aria-hidden="true"
                            >←</span
                        >
                        {{ t.tile.name }}
                        <span
                            v-if="t.side === 'next'"
                            class="uni-tile-arrow"
                            aria-hidden="true"
                            >→</span
                        >
                    </span>
                </Link>
            </nav>
        </div>

        <TeleportDisc href="/universe" label="Back to Universe" />
    </article>
</template>

<style>
.uni-hero {
    position: relative;
    height: clamp(260px, 52vw, min(64vh, 640px));
    overflow: hidden;
    isolation: isolate;
}

.uni-hero-shade {
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    background:
        linear-gradient(
            to top,
            #0a0a0f 0%,
            rgb(10 10 15 / 0.82) 18%,
            rgb(10 10 15 / 0.15) 50%,
            transparent 70%
        ),
        linear-gradient(to bottom, rgb(10 10 15 / 0.35), transparent 22%);
}

.uni-hero-foot {
    position: absolute;
    z-index: 2;
    right: 0;
    bottom: 0;
    left: 0;
    padding-bottom: 18px;
}

.uni-hero-mark {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 10px;
    padding: 4px 10px 4px 8px;
    border: 1px solid color-mix(in srgb, var(--uni-tint) 45%, transparent);
    border-radius: 999px;
    background: rgb(10 10 15 / 0.62);
    -webkit-backdrop-filter: blur(6px);
    backdrop-filter: blur(6px);
    color: color-mix(in srgb, var(--uni-tint) 70%, #fff);
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.uni-hero-mark .uni-emblem {
    width: 14px;
    height: 14px;
}

.uni-hero-mark:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.uni-hero-name {
    color: #f3f3f8;
    font-size: clamp(2rem, 1.4rem + 3vw, 3.75rem);
    font-weight: 800;
    line-height: 1.05;
    letter-spacing: -0.015em;
    text-shadow: 0 3px 24px rgb(0 0 0 / 0.7);
}

.uni-entry-text {
    max-width: 66ch;
    padding-top: 20px;
    color: #b4b4c2;
    font-size: 1.075rem;
    line-height: 1.75;
}

.uni-entry-text p + p {
    margin-top: 1.1em;
}

.uni-entry-rule {
    width: 64px;
    height: 1px;
    margin-bottom: 22px;
    background: linear-gradient(90deg, var(--uni-tint), transparent);
}

.uni-tiles {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    max-width: 640px;
    margin-top: 44px;
}

.uni-tile {
    position: relative;
    display: block;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    border: 1px solid rgb(255 255 255 / 0.08);
    border-radius: 10px;
    isolation: isolate;
    transition: border-color 0.3s ease-out;
}

.uni-tile:hover,
.uni-tile:focus-visible {
    border-color: color-mix(in srgb, var(--uni-tint) 55%, transparent);
}

.uni-tile:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.uni-tile-shade {
    position: absolute;
    inset: 0;
    z-index: 1;
    background: linear-gradient(
        to top,
        rgb(8 8 13 / 0.92),
        rgb(8 8 13 / 0.2) 60%,
        transparent
    );
}

.uni-tile-name {
    position: absolute;
    z-index: 2;
    right: 10px;
    bottom: 8px;
    left: 10px;
    display: flex;
    align-items: baseline;
    gap: 6px;
    color: #e8e8f0;
    font-size: 0.85rem;
    font-weight: 700;
    line-height: 1.2;
    text-shadow: 0 1px 8px rgb(0 0 0 / 0.8);
}

.uni-tile.is-next .uni-tile-name {
    justify-content: flex-end;
    text-align: right;
}

.uni-tile-arrow {
    color: color-mix(in srgb, var(--uni-tint) 70%, #fff);
}

@media (min-width: 768px) {
    .uni-tile-name {
        font-size: 0.95rem;
    }
}
</style>
