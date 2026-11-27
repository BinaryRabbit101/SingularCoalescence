<script setup lang="ts">
// Clyde's eye beams, drawn over the whole window (fixed, no pointer events).
// One beam leaves each eye (`eyes`, screen px) and both meet at `to`. Each beam
// is layered: a soft red bloom, a red body and a hot white core, and where the
// beams land there is a small glowing impact point. A flare sits on each eye.
// The page moves the points every frame; `on` fades the whole thing in or out.

interface Point {
    x: number;
    y: number;
}

defineProps<{
    eyes: Point[];
    to: Point | null;
    on: boolean;
}>();
</script>

<template>
    <svg class="clyde-beams" :class="{ on: on && to }" aria-hidden="true">
        <defs>
            <radialGradient id="clyde-impact-bloom">
                <stop offset="0" stop-color="#ff6a4d" stop-opacity="0.75" />
                <stop offset="0.35" stop-color="#ff2a1f" stop-opacity="0.35" />
                <stop offset="1" stop-color="#ff0000" stop-opacity="0" />
            </radialGradient>
            <radialGradient id="clyde-impact-hot">
                <stop offset="0" stop-color="#ffffff" />
                <stop offset="0.3" stop-color="#ffe2d6" />
                <stop offset="0.65" stop-color="#ff5a3c" stop-opacity="0.9" />
                <stop offset="1" stop-color="#ff2a1f" stop-opacity="0" />
            </radialGradient>
            <radialGradient id="clyde-eye-flare">
                <stop offset="0" stop-color="#ffffff" />
                <stop offset="0.25" stop-color="#ffd2c4" />
                <stop offset="0.6" stop-color="#ff3b2f" stop-opacity="0.5" />
                <stop offset="1" stop-color="#ff0000" stop-opacity="0" />
            </radialGradient>
        </defs>

        <template v-if="to">
            <g class="bloom">
                <line
                    v-for="(eye, i) in eyes"
                    :key="`b${i}`"
                    :x1="eye.x"
                    :y1="eye.y"
                    :x2="to.x"
                    :y2="to.y"
                />
            </g>
            <g class="glow">
                <line
                    v-for="(eye, i) in eyes"
                    :key="`g${i}`"
                    :x1="eye.x"
                    :y1="eye.y"
                    :x2="to.x"
                    :y2="to.y"
                />
            </g>
            <g class="body">
                <line
                    v-for="(eye, i) in eyes"
                    :key="`r${i}`"
                    :x1="eye.x"
                    :y1="eye.y"
                    :x2="to.x"
                    :y2="to.y"
                />
            </g>
            <g class="core">
                <line
                    v-for="(eye, i) in eyes"
                    :key="`c${i}`"
                    :x1="eye.x"
                    :y1="eye.y"
                    :x2="to.x"
                    :y2="to.y"
                />
            </g>

            <g
                v-for="(eye, i) in eyes"
                :key="`f${i}`"
                :transform="`translate(${eye.x} ${eye.y})`"
            >
                <circle r="11" fill="url(#clyde-eye-flare)" />
                <ellipse class="streak" rx="20" ry="1.2" />
            </g>

            <g :transform="`translate(${to.x} ${to.y})`">
                <g class="impact">
                    <circle r="34" fill="url(#clyde-impact-bloom)" />
                    <circle r="10" fill="url(#clyde-impact-hot)" />
                    <circle r="2.6" fill="#ffffff" />
                </g>
            </g>
        </template>
    </svg>
</template>

<style scoped>
.clyde-beams {
    position: fixed;
    inset: 0;
    z-index: 40;
    width: 100%;
    height: 100%;
    overflow: visible;
    pointer-events: none;
    opacity: 0;
    mix-blend-mode: screen;
}

.clyde-beams.on {
    opacity: 1;
}

line {
    fill: none;
    stroke-linecap: round;
}

.bloom line {
    stroke: #ff1a1a;
    stroke-width: 18;
    stroke-opacity: 0.1;
}

.bloom {
    filter: blur(3px);
}

.glow line {
    stroke: #ff2a20;
    stroke-width: 6;
    stroke-opacity: 0.38;
}

.body line {
    stroke: #ff3b2f;
    stroke-width: 2.6;
}

.core line {
    stroke: #fff4ef;
    stroke-width: 1;
    stroke-opacity: 0.95;
}

.streak {
    fill: #ffd9cf;
    opacity: 0.7;
}

@media (prefers-reduced-motion: no-preference) {
    .clyde-beams {
        transition: opacity 0.18s ease-out;
    }

    /* A slight flicker where the beams burn: small, never large motion. */
    .impact {
        animation: clyde-impact-flicker 0.24s infinite alternate;
    }
}

@keyframes clyde-impact-flicker {
    from {
        transform: scale(0.92);
        opacity: 0.88;
    }
    to {
        transform: scale(1.06);
        opacity: 1;
    }
}
</style>
