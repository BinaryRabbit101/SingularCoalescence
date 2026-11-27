<script setup lang="ts">
import { computed } from 'vue';

// A string of work-light bulbs slung across the top of Liam's page, one bulb
// for every fact card. Each fix lights the next bulb, so the page brightens a
// little at a time. The wire sags in a gentle curve; bulbs hang from it.
// Pure light and glass (CSS and SVG), decoration only.

const props = defineProps<{
    total: number;
    lit: number;
}>();

const SAG = 26;

const bulbs = computed(() =>
    Array.from({ length: props.total }, (_, i) => {
        const t = (i + 0.5) / props.total;

        return {
            left: t * 100,
            top: 4 + SAG * (1 - (2 * t - 1) ** 2),
            tilt: (t - 0.5) * -14,
        };
    }),
);
</script>

<template>
    <div class="string" aria-hidden="true">
        <svg class="wire" viewBox="0 0 100 40" preserveAspectRatio="none">
            <path
                :d="`M0 4 Q50 ${4 + SAG * 2} 100 4`"
                vector-effect="non-scaling-stroke"
            />
        </svg>
        <span
            v-for="(bulb, i) in bulbs"
            :key="i"
            class="bulb"
            :class="{ on: i < lit }"
            :style="{
                left: `${bulb.left}%`,
                top: `${bulb.top}px`,
                rotate: `${bulb.tilt}deg`,
            }"
        >
            <i class="cap"></i>
            <i class="glass"></i>
        </span>
    </div>
</template>

<style scoped>
.string {
    position: relative;
    height: 58px;
    pointer-events: none;
}

.wire {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 40px;
    overflow: visible;
}

.wire path {
    fill: none;
    stroke: #2c2a27;
    stroke-width: 2;
}

.bulb {
    position: absolute;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 14px;
    margin-left: -7px;
    transform-origin: 50% 0;
}

.cap {
    width: 7px;
    height: 6px;
    border-radius: 1px 1px 2px 2px;
    background: linear-gradient(90deg, #2b2b2e, #6d6a64 45%, #2b2b2e);
}

.glass {
    position: relative;
    width: 12px;
    height: 15px;
    border-radius: 45% 45% 50% 50% / 35% 35% 65% 65%;
    background: radial-gradient(
        circle at 35% 30%,
        #ffffff30,
        #4a4d55 40%,
        #23252b 100%
    );
    box-shadow: inset 0 -2px 3px #0008;
}

/* The filament, dark until lit. */
.glass::after {
    content: '';
    position: absolute;
    left: 4px;
    top: 4px;
    width: 4px;
    height: 5px;
    border: 1px solid #5b5148;
    border-top: 0;
    border-radius: 0 0 3px 3px;
}

.on .glass {
    background: radial-gradient(
        circle at 40% 40%,
        #fffbe8,
        #ffd27a 45%,
        #f59e0b 100%
    );
    box-shadow:
        0 0 10px 3px #ffb34780,
        0 0 26px 8px #f59e0b40;
}

.on .glass::after {
    border-color: #fff8e0;
}

@media (prefers-reduced-motion: no-preference) {
    .glass {
        transition:
            background 0.5s,
            box-shadow 0.5s;
    }
}
</style>
