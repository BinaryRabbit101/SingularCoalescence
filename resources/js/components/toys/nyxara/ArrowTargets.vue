<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useCollection } from '@/composables/useCollection';
import type { ToyTargetGroup } from '@/types/toys';

// Her traits, abilities and cons as archery targets: pointing at one (or
// tapping it on a touch screen) fires an
// arrow into it and reveals the line. Every line is in the HTML from the start
// (screen readers and keyboards reach it through the button), and targets start
// revealed before scripts run, under reduced motion, and once already found.

defineProps<{
    groups: ToyTargetGroup[];
}>();

const { has, find } = useCollection();

const interactive = ref(false);
const revealed = ref<Record<string, boolean>>({});
const busy = ref<Record<string, boolean>>({});
// Only a target hit just now gives the little thunk.
const justHit = ref<Record<string, boolean>>({});
let still = false;

onMounted(() => {
    still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    interactive.value = !still;
});

function isOpen(id: string): boolean {
    return !interactive.value || revealed.value[id] === true || has(id);
}

function land(id: string): void {
    revealed.value = { ...revealed.value, [id]: true };
    justHit.value = { ...justHit.value, [id]: true };
    find(id);
}

function shoot(id: string, event: MouseEvent): void {
    if (isOpen(id)) {
        // Already showing (reduced motion or found before): still counts.
        find(id);

        return;
    }

    if (busy.value[id]) {
        return;
    }

    const target = event.currentTarget as HTMLElement;
    const range = target.closest('.range') as HTMLElement | null;
    const bull = target.querySelector('.bull');

    if (!range || !bull || typeof range.animate !== 'function') {
        land(id);

        return;
    }

    busy.value = { ...busy.value, [id]: true };
    const box = range.getBoundingClientRect();
    const b = bull.getBoundingClientRect();
    const y = b.top - box.top + b.height / 2 - 2;
    const x = b.left - box.left + b.width / 2 - 70;

    const arrow = document.createElement('div');
    arrow.className = 'toy-arrow';
    arrow.setAttribute('aria-hidden', 'true');
    range.appendChild(arrow);
    arrow.animate(
        [
            { transform: `translate(-90px, ${y}px)` },
            { transform: `translate(${x}px, ${y}px)` },
        ],
        { duration: 230 + Math.max(0, x) * 0.35, easing: 'linear' },
    ).onfinish = () => {
        arrow.remove();
        busy.value = { ...busy.value, [id]: false };
        land(id);
    };
}
</script>

<template>
    <div class="groups">
        <section v-for="group in groups" :key="group.group" class="group">
            <h3 :class="`heading-${group.group}`">
                <span aria-hidden="true" style="opacity: 0.6">▌</span>
                {{ group.heading }}
            </h3>
            <ul class="range">
                <li v-for="item in group.items" :key="item.id">
                    <button
                        type="button"
                        class="target"
                        :class="{
                            hit: isOpen(item.id),
                            'just-hit': justHit[item.id],
                        }"
                        @mouseenter="shoot(item.id, $event)"
                        @click="shoot(item.id, $event)"
                    >
                        <span class="bull" aria-hidden="true"></span>
                        <span v-if="isOpen(item.id)" class="line">{{
                            item.text
                        }}</span>
                        <template v-else>
                            <span class="sr-only">{{ item.text }}</span>
                            <span class="prompt" aria-hidden="true"
                                >Aim here</span
                            >
                        </template>
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>

<style scoped>
.groups {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.group h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 12px;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.heading-traits {
    color: #8b5cf6;
}

.heading-abilities {
    color: #f97316;
}

.heading-cons {
    color: #ef4444;
}

.range {
    position: relative;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
    margin: 0;
    padding: 4px 0;
    overflow: hidden;
    list-style: none;
}

.range li {
    display: flex;
}

.target {
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    min-height: 150px;
    padding: 14px 12px;
    border: 1px solid #2a2838;
    border-radius: 12px;
    background: #14131d;
    text-align: center;
    cursor: crosshair;
}

.target:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.bull {
    position: relative;
    flex-shrink: 0;
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: radial-gradient(
        circle,
        #f97316 0 14%,
        #1c1a28 15% 38%,
        #f97316 39% 52%,
        #1c1a28 53% 78%,
        #f97316 79% 100%
    );
}

.prompt {
    color: #9590a8;
    font-size: 0.82rem;
}

.line {
    color: #e8e8f0;
    font-size: 0.85rem;
    font-weight: 600;
}

.target.hit {
    border-color: #f97316;
    cursor: default;
}

.target.hit .bull::after {
    content: '';
    position: absolute;
    left: -34px;
    top: 30px;
    width: 66px;
    height: 4px;
    border-radius: 2px;
    background: linear-gradient(90deg, #7a4a22, #d9b38c);
    transform: rotate(-8deg);
    transform-origin: 100% 50%;
}

.range :deep(.toy-arrow) {
    position: absolute;
    left: 0;
    top: 0;
    z-index: 2;
    width: 70px;
    height: 4px;
    border-radius: 2px;
    background: linear-gradient(90deg, #7a4a22, #d9b38c);
    pointer-events: none;
}

.range :deep(.toy-arrow)::after {
    content: '';
    position: absolute;
    right: -8px;
    top: -4px;
    border: 6px solid transparent;
    border-left: 10px solid #cfd3da;
}

@media (prefers-reduced-motion: no-preference) {
    .target.just-hit {
        animation: target-thunk 0.3s;
    }
}

@keyframes target-thunk {
    30% {
        transform: translateX(7px) rotate(1deg);
    }
    60% {
        transform: translateX(-3px);
    }
}
</style>
