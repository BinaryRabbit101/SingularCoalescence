<script setup lang="ts">
import { useId } from 'vue';

// One hex bolt on its washer, seen from the front, light from the top left.
// Loose: cold steel with a little rust, sitting a quarter turn off. Tight: it
// has been given a turn and warms to polished brass. Drawn in layers (washer,
// chamfered hex head, rim light, glint) so it reads as metal, not an icon.
// The brass coat fades in over the steel one, so the change can transition.

defineProps<{
    tight: boolean;
}>();

const uid = useId().replace(/[^a-zA-Z0-9_-]/g, '');
const id = (name: string): string => `${name}-${uid}`;

// A regular hexagon of radius r around (20, 20).
function hex(r: number): string {
    return Array.from({ length: 6 }, (_, i) => {
        const a = (Math.PI / 3) * i + Math.PI / 6;

        return `${(20 + r * Math.cos(a)).toFixed(2)},${(20 + r * Math.sin(a)).toFixed(2)}`;
    }).join(' ');
}
</script>

<template>
    <svg
        class="hexbolt"
        :class="{ tight }"
        viewBox="0 0 40 40"
        aria-hidden="true"
    >
        <defs>
            <radialGradient :id="id('washer')" cx="38%" cy="32%" r="75%">
                <stop offset="0" stop-color="#9aa1ab" />
                <stop offset="0.55" stop-color="#5b616b" />
                <stop offset="1" stop-color="#2a2d33" />
            </radialGradient>
            <linearGradient :id="id('steel')" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#b9c0c9" />
                <stop offset="0.45" stop-color="#737a85" />
                <stop offset="1" stop-color="#363a42" />
            </linearGradient>
            <radialGradient :id="id('steelTop')" cx="40%" cy="35%" r="70%">
                <stop offset="0" stop-color="#a7aeb8" />
                <stop offset="1" stop-color="#5d636d" />
            </radialGradient>
            <linearGradient :id="id('brass')" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#fff1c2" />
                <stop offset="0.4" stop-color="#e3a63e" />
                <stop offset="1" stop-color="#7a4a12" />
            </linearGradient>
            <radialGradient :id="id('brassTop')" cx="40%" cy="35%" r="70%">
                <stop offset="0" stop-color="#ffe08a" />
                <stop offset="1" stop-color="#b9771f" />
            </radialGradient>
            <radialGradient :id="id('rust')" cx="50%" cy="50%" r="50%">
                <stop offset="0" stop-color="#8a4a22" stop-opacity="0.75" />
                <stop offset="1" stop-color="#8a4a22" stop-opacity="0" />
            </radialGradient>
        </defs>

        <!-- Washer: a dished ring, its own shadow first. -->
        <circle cx="20.6" cy="21.4" r="17" fill="#000" opacity="0.45" />
        <circle cx="20" cy="20" r="16.5" :fill="`url(#${id('washer')})`" />
        <circle
            cx="20"
            cy="20"
            r="15.6"
            fill="none"
            stroke="#ffffff"
            stroke-opacity="0.18"
            stroke-width="0.8"
        />

        <g class="head">
            <!-- Steel coat -->
            <polygon
                :points="hex(12.4)"
                fill="#000"
                opacity="0.4"
                transform="translate(0.8 1.2)"
            />
            <polygon :points="hex(12)" :fill="`url(#${id('steel')})`" />
            <circle cx="20" cy="20" r="9.3" :fill="`url(#${id('steelTop')})`" />
            <circle cx="15" cy="23" r="3.4" :fill="`url(#${id('rust')})`" />
            <circle cx="24.5" cy="15" r="2.2" :fill="`url(#${id('rust')})`" />

            <!-- Brass coat (tight) -->
            <g class="brass">
                <polygon :points="hex(12)" :fill="`url(#${id('brass')})`" />
                <circle
                    cx="20"
                    cy="20"
                    r="9.3"
                    :fill="`url(#${id('brassTop')})`"
                />
            </g>

            <!-- Rim light on the upper left edges, glint on the chamfer. -->
            <polyline
                :points="hex(11.4).split(' ').slice(2, 5).join(' ')"
                fill="none"
                stroke="#fff"
                stroke-opacity="0.45"
                stroke-width="0.9"
                stroke-linejoin="round"
            />
            <path
                d="M14.2 17.2 A 6.6 6.6 0 0 1 19.2 13.6"
                fill="none"
                stroke="#fff"
                stroke-opacity="0.7"
                stroke-width="1.3"
                stroke-linecap="round"
            />
        </g>
    </svg>
</template>

<style scoped>
.hexbolt {
    display: block;
    width: 100%;
    height: 100%;
    overflow: visible;
}

.head {
    transform-origin: 20px 20px;
    transform: rotate(21deg);
}

.brass {
    opacity: 0;
}

.tight .head {
    transform: rotate(81deg);
}

.tight .brass {
    opacity: 1;
}

@media (prefers-reduced-motion: no-preference) {
    .head {
        transition: transform 0.45s cubic-bezier(0.3, 0.7, 0.3, 1);
    }

    .brass {
        transition: opacity 0.6s 0.15s;
    }
}
</style>
