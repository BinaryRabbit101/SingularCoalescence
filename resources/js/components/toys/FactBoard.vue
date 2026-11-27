<script setup lang="ts">
import { computed } from 'vue';
import type { ToyTarget, ToyTargetGroup } from '@/types/toys';

// A character's traits, abilities and cons laid out in their three headed
// groups, with each card drawn by the page through the default slot (usually a
// FactCard). `index` runs across all groups, so a page can vary its cards
// (Liam's tilts) without repeating. Colours and sizes come from CSS variables
// the page may set: --fact-traits, --fact-abilities, --fact-cons, --fact-min
// (narrowest card), --fact-gap.

const props = defineProps<{
    groups: ToyTargetGroup[];
}>();

defineSlots<{
    default(props: {
        item: ToyTarget;
        group: ToyTargetGroup['group'];
        index: number;
    }): unknown;
}>();

const starts = computed(() => {
    let n = 0;

    return props.groups.map((group) => {
        const start = n;
        n += group.items.length;

        return start;
    });
});
</script>

<template>
    <div class="board">
        <section v-for="(group, g) in groups" :key="group.group" class="group">
            <h3 :class="`heading-${group.group}`">
                <span aria-hidden="true" class="bar">▌</span>
                {{ group.heading }}
            </h3>
            <ul class="cards">
                <li v-for="(item, i) in group.items" :key="item.id">
                    <slot
                        :item="item"
                        :group="group.group"
                        :index="starts[g] + i"
                    />
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.board {
    display: flex;
    flex-direction: column;
    gap: 28px;
}

.group h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 14px;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.bar {
    opacity: 0.6;
}

.heading-traits {
    color: var(--fact-traits, #8b5cf6);
}

.heading-abilities {
    color: var(--fact-abilities, #f97316);
}

.heading-cons {
    color: var(--fact-cons, #ef4444);
}

.cards {
    display: grid;
    grid-template-columns: repeat(
        auto-fill,
        minmax(min(100%, var(--fact-min, 180px)), 1fr)
    );
    gap: var(--fact-gap, 14px);
    margin: 0;
    padding: 0;
    list-style: none;
}

.cards li {
    display: flex;
    min-width: 0;
}
</style>
