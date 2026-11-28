<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue';
import CategoryEmblem from '@/components/toys/universe/CategoryEmblem.vue';
import { UNI_CATEGORIES } from '@/components/toys/universe/universe';
import UniverseCard from '@/components/toys/universe/UniverseCard.vue';
import type {
    UniverseCategory,
    UniverseEntry,
    UniverseToys,
} from '@/types/toys';

// The /universe gallery while the toys are on: big picture cards, two across
// on wider screens, one on a phone. A category with an odd number of entries
// opens with one full-width card so every row is full. The filter is three
// small emblem buttons and "All"; changing it never moves the page under the
// visitor (see holdScroll).
const props = defineProps<{
    entries: UniverseEntry[];
    toys: UniverseToys;
}>();

type Filter = 'all' | UniverseCategory;

const filters: { key: Filter; label: string; color: string }[] = [
    { key: 'all', label: 'All', color: '#a78bfa' },
    ...(Object.keys(UNI_CATEGORIES) as UniverseCategory[]).map((key) => ({
        key,
        label: UNI_CATEGORIES[key].filter,
        color: UNI_CATEGORIES[key].color,
    })),
];

const active = ref<Filter>('all');
const live = ref(false);
const changed = ref(false);
const grid = ref<HTMLElement | null>(null);
const hold = ref(0);

const cards = computed(() => {
    const shown =
        active.value === 'all'
            ? props.entries
            : props.entries.filter((e) => e.category === active.value);

    // Entries arrive grouped by category; the first of an odd group spans.
    const counts: Record<string, number> = {};
    shown.forEach((e) => (counts[e.category] = (counts[e.category] ?? 0) + 1));

    return shown.map((entry, i) => ({
        entry,
        wide:
            counts[entry.category] % 2 === 1 &&
            (i === 0 || shown[i - 1].category !== entry.category),
    }));
});

/**
 * Keep the page tall enough that the current scroll position still exists
 * after the grid shrinks, so the filter stays exactly where it was pressed.
 */
function holdScroll(): void {
    const el = grid.value;

    if (!el) {
        return;
    }

    const doc = document.documentElement;
    const top = el.getBoundingClientRect().top + window.scrollY;
    const below = doc.scrollHeight - (top + el.offsetHeight);
    hold.value = Math.max(0, window.scrollY + window.innerHeight - top - below);
}

async function choose(key: Filter): Promise<void> {
    if (key === active.value) {
        return;
    }

    hold.value = 0;
    await nextTick();
    holdScroll();
    changed.value = true;
    active.value = key;
}

onMounted(() => {
    live.value = true;
});
</script>

<template>
    <div
        class="uni-gallery mx-auto max-w-7xl px-4 pt-8 pb-12 md:px-6 md:pt-10"
        :class="{ 'uni-live': live }"
    >
        <div class="uni-head">
            <div>
                <p
                    class="mb-2 text-xs tracking-widest uppercase"
                    style="color: #8b5cf6"
                >
                    World Building
                </p>
                <h1
                    class="mb-2 text-3xl font-bold md:text-4xl"
                    style="color: #e8e8f0"
                >
                    The Universe
                </h1>
                <p
                    class="max-w-2xl text-sm md:text-base"
                    style="color: #6b7280"
                >
                    Factions pulling strings, locations scarred by history, and
                    the technology that keeps it all barely together.
                </p>
            </div>

            <div class="uni-filters" role="group" aria-label="Categories">
                <button
                    v-for="f in filters"
                    :key="f.key"
                    type="button"
                    class="uni-filter"
                    :class="{ 'is-on': active === f.key }"
                    :style="{ '--uni-tint': f.color }"
                    :aria-pressed="active === f.key"
                    @click="choose(f.key)"
                >
                    <span class="uni-filter-badge">
                        <CategoryEmblem :kind="f.key" />
                    </span>
                    <span class="uni-filter-label">{{ f.label }}</span>
                </button>
            </div>
        </div>

        <div
            ref="grid"
            class="uni-grid"
            :class="{ 'is-changed': changed }"
            :style="hold ? { minHeight: `${hold}px` } : undefined"
        >
            <UniverseCard
                v-for="(card, i) in cards"
                :key="`${active}-${card.entry.id}`"
                :entry="card.entry"
                :effect="toys.effects[card.entry.slug] ?? null"
                :wide="card.wide"
                :eager="i < 4"
            />
        </div>

        <p
            v-if="!cards.length"
            class="py-20 text-center"
            style="color: #4b5563"
        >
            Nothing in this category yet.
        </p>
    </div>
</template>

<style>
.uni-head {
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin-bottom: 24px;
}

@media (min-width: 1024px) {
    .uni-head {
        flex-direction: row;
        align-items: flex-end;
        justify-content: space-between;
        gap: 32px;
    }
}

.uni-filters {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 4px;
    flex-shrink: 0;
}

.uni-filter {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    min-width: 0;
    padding: 6px 4px;
    border-radius: 12px;
    color: #6b7280;
    cursor: pointer;
    transition: color 0.25s ease-out;
}

@media (min-width: 1024px) {
    .uni-filter {
        width: 92px;
    }
}

.uni-filter-badge {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 1px solid rgb(255 255 255 / 0.1);
    border-radius: 50%;
    background: rgb(255 255 255 / 0.02);
    font-size: 22px;
    transition:
        border-color 0.25s ease-out,
        background 0.25s ease-out,
        box-shadow 0.25s ease-out,
        color 0.25s ease-out;
}

.uni-filter-label {
    font-size: 0.66rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    white-space: nowrap;
}

.uni-filter:hover {
    color: #c4c4d0;
}

.uni-filter:hover .uni-filter-badge {
    border-color: color-mix(in srgb, var(--uni-tint) 45%, transparent);
    color: var(--uni-tint);
}

.uni-filter.is-on {
    color: #e8e8f0;
}

.uni-filter.is-on .uni-filter-badge {
    border-color: var(--uni-tint);
    background: color-mix(in srgb, var(--uni-tint) 16%, transparent);
    box-shadow: 0 0 18px color-mix(in srgb, var(--uni-tint) 45%, transparent);
    color: color-mix(in srgb, var(--uni-tint) 75%, #fff);
}

.uni-filter:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 2px;
}

.uni-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-content: start;
    gap: 16px;
}

@media (min-width: 768px) {
    .uni-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .uni-grid.is-changed .uni-card {
        animation: uni-card-in 0.4s ease-out both;
    }
}

@keyframes uni-card-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
}
</style>
