<script setup lang="ts">
import { ref, useId, watch } from 'vue';

// The torch beside Nyxara's name: a wall torch you click. Unlit it is a dark
// iron cup on a wooden handle with a thin wisp over cold coals; lit, a layered
// flame grows out of the cup, glows and flickers. Putting it out shrinks the
// flame and lets off one puff of smoke. Movement only runs when the visitor
// has not asked for reduced motion; otherwise it simply switches state.

const props = defineProps<{ lit: boolean }>();

const emit = defineEmits<{ toggle: [] }>();

const uid = useId().replace(/[^a-zA-Z0-9_-]/g, '');
const id = (name: string): string => `torch-${uid}-${name}`;

// Set when the torch goes out, so the smoke puff plays once.
const doused = ref(false);

watch(
    () => props.lit,
    (lit, was) => {
        doused.value = !lit && was;
    },
);
</script>

<template>
    <button
        type="button"
        class="torch"
        :class="{ on: lit, doused }"
        :aria-pressed="lit"
        :aria-label="lit ? 'Put the torch out' : 'Light the torch'"
        :title="lit ? 'Put the torch out' : 'Light the torch'"
        @click="emit('toggle')"
    >
        <svg
            viewBox="0 0 64 104"
            width="42"
            height="68"
            aria-hidden="true"
            focusable="false"
        >
            <defs>
                <radialGradient :id="id('glow')" cx="50%" cy="50%" r="50%">
                    <stop offset="0" stop-color="#ffb347" stop-opacity="0.55" />
                    <stop
                        offset="0.45"
                        stop-color="#f97316"
                        stop-opacity="0.2"
                    />
                    <stop offset="1" stop-color="#f97316" stop-opacity="0" />
                </radialGradient>
                <linearGradient :id="id('outer')" x1="0" y1="1" x2="0" y2="0">
                    <stop offset="0" stop-color="#ea580c" />
                    <stop offset="1" stop-color="#9a3412" />
                </linearGradient>
                <linearGradient :id="id('mid')" x1="0" y1="1" x2="0" y2="0">
                    <stop offset="0" stop-color="#fdba74" />
                    <stop offset="0.5" stop-color="#fb923c" />
                    <stop offset="1" stop-color="#f97316" />
                </linearGradient>
                <radialGradient :id="id('core')" cx="50%" cy="78%" r="60%">
                    <stop offset="0" stop-color="#fffbeb" />
                    <stop offset="0.5" stop-color="#fef08a" />
                    <stop offset="1" stop-color="#facc15" />
                </radialGradient>
                <linearGradient :id="id('wood')" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stop-color="#3b2414" />
                    <stop offset="0.45" stop-color="#7a4a26" />
                    <stop offset="0.7" stop-color="#5c3519" />
                    <stop offset="1" stop-color="#2b190d" />
                </linearGradient>
                <linearGradient :id="id('iron')" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stop-color="#1b1c22" />
                    <stop offset="0.35" stop-color="#4a4d58" />
                    <stop offset="0.6" stop-color="#2c2e36" />
                    <stop offset="1" stop-color="#121318" />
                </linearGradient>
                <radialGradient :id="id('coals')" cx="50%" cy="50%" r="50%">
                    <stop offset="0" stop-color="#ffcf6b" />
                    <stop offset="0.5" stop-color="#e2541b" />
                    <stop offset="1" stop-color="#5a1a08" />
                </radialGradient>
            </defs>

            <!-- Warm light thrown round the flame. -->
            <circle
                class="glow"
                cx="32"
                cy="34"
                r="31"
                :fill="`url(#${id('glow')})`"
            />

            <!-- Handle: a tapered stick with two leather wraps. -->
            <path
                d="M27.5 54 L36.5 54 L34.6 100 Q32 102.5 29.4 100 Z"
                :fill="`url(#${id('wood')})`"
            />
            <path
                d="M27.3 66 L36.7 66 L36.4 71 L27.6 71 Z M28 84 L36 84 L35.8 88 L28.2 88 Z"
                fill="#24160c"
                opacity="0.85"
            />

            <!-- Iron cup with a rim, a band and two rivets. -->
            <path
                d="M17 41 L47 41 L41.5 56 Q32 59 22.5 56 Z"
                :fill="`url(#${id('iron')})`"
            />
            <path
                d="M19.8 48.5 L44.2 48.5 L43.3 51 L20.7 51 Z"
                fill="#0d0e12"
                opacity="0.7"
            />
            <circle cx="24" cy="45" r="1.2" fill="#6b6f7c" />
            <circle cx="40" cy="45" r="1.2" fill="#6b6f7c" />
            <ellipse cx="32" cy="41" rx="15.5" ry="3.4" fill="#2a2c34" />
            <ellipse
                class="coals"
                cx="32"
                cy="41"
                rx="12.5"
                ry="2.4"
                fill="#14110f"
            />
            <ellipse
                class="embers"
                cx="32"
                cy="41"
                rx="12.5"
                ry="2.4"
                :fill="`url(#${id('coals')})`"
            />

            <!-- Unlit: one thin wisp over cold coals. -->
            <path
                class="wisp"
                d="M32 38 C29.5 33 34.5 30 32 25 C30.5 22 32.5 19.5 31.5 17"
                fill="none"
                stroke="#8a8796"
                stroke-width="1.1"
                stroke-linecap="round"
            />

            <!-- Going out: one puff of smoke. -->
            <g class="smoke" fill="none" stroke-linecap="round">
                <path
                    d="M31 38 C26 31 36 27 30 19 C27 15 31 10 29 6"
                    stroke="#9a97a6"
                    stroke-width="2.4"
                />
                <path
                    d="M34 37 C38 31 31 27 35.5 21 C37.5 18 35 14 36.5 11"
                    stroke="#6f6c7b"
                    stroke-width="1.6"
                />
            </g>

            <!-- The flame: deep orange, orange, yellow core. -->
            <g class="flame">
                <path
                    class="tongue outer"
                    d="M32 3 C34.5 11 43.5 16.5 44.6 27.5 C45.6 37 39.5 44 32 44 C24.5 44 18.5 37.5 19.4 29.5 C20.1 23 24.4 20 25.6 13.5 C27.8 17 28.6 19.5 28.8 22.5 C30.8 17 29.4 9.5 32 3 Z"
                    :fill="`url(#${id('outer')})`"
                />
                <path
                    class="tongue mid"
                    d="M32 12 C34 18.5 40 22.5 40 30.5 C40 37.5 36.5 42.5 32 42.5 C27.5 42.5 24 38.5 24.4 32.5 C24.8 27.5 28.4 25 29.2 20.5 C30.6 23 31 25 31 27 C32.6 23 31.4 17 32 12 Z"
                    :fill="`url(#${id('mid')})`"
                />
                <path
                    class="tongue core"
                    d="M32 24 C33.6 28 36.6 30.6 36.6 35 C36.6 39 34.5 42 32 42 C29.5 42 27.4 39.4 27.4 36.2 C27.4 32.6 30.5 30.5 32 24 Z"
                    :fill="`url(#${id('core')})`"
                />
            </g>
        </svg>
    </button>
</template>

<style scoped>
.torch {
    display: inline-grid;
    place-items: center;
    min-width: 56px;
    min-height: 76px;
    padding: 4px 7px;
    border: 1px solid transparent;
    border-radius: 14px;
    background: transparent;
    cursor: pointer;
}

.torch:hover {
    border-color: #2a2838;
    background: #ffffff06;
}

.torch:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

svg {
    display: block;
    overflow: visible;
}

.flame,
.glow,
.embers,
.smoke {
    opacity: 0;
}

.on .flame,
.on .embers {
    opacity: 1;
}

.on .glow {
    opacity: 1;
}

.on .wisp {
    opacity: 0;
}

.wisp {
    opacity: 0.3;
}

.on svg {
    filter: drop-shadow(0 0 6px #f9731680);
}

@media (prefers-reduced-motion: no-preference) {
    .flame {
        transform: scale(0.15, 0.05);
        transform-box: fill-box;
        transform-origin: 50% 100%;
        transition:
            transform 0.3s ease-in,
            opacity 0.25s ease-in;
    }

    .on .flame {
        transform: none;
        transition:
            transform 0.55s cubic-bezier(0.2, 1.4, 0.4, 1),
            opacity 0.2s ease-out;
    }

    .glow,
    .embers,
    .wisp,
    svg {
        transition:
            opacity 0.45s,
            filter 0.45s;
    }

    .tongue {
        transform-box: fill-box;
        transform-origin: 50% 100%;
    }

    .on .outer {
        animation: lick-outer 1.9s ease-in-out infinite;
    }

    .on .mid {
        animation: lick-mid 1.3s ease-in-out infinite;
    }

    .on .core {
        animation: lick-core 0.95s ease-in-out infinite;
    }

    .on .glow {
        transform-box: fill-box;
        transform-origin: 50% 50%;
        animation: glow-breathe 2.3s ease-in-out infinite;
    }

    .doused .smoke {
        transform-box: fill-box;
        transform-origin: 50% 100%;
        animation: smoke-puff 1.3s ease-out;
    }
}

@keyframes lick-outer {
    0%,
    100% {
        transform: scale(1, 1) skewX(0deg);
    }
    30% {
        transform: scale(0.97, 1.05) skewX(-2deg);
    }
    65% {
        transform: scale(1.02, 0.96) skewX(2.5deg);
    }
}

@keyframes lick-mid {
    0%,
    100% {
        transform: scale(1, 1) skewX(0deg);
    }
    40% {
        transform: scale(0.95, 1.07) skewX(2deg);
    }
    75% {
        transform: scale(1.03, 0.95) skewX(-1.5deg);
    }
}

@keyframes lick-core {
    0%,
    100% {
        transform: scale(1, 1);
    }
    50% {
        transform: scale(0.92, 1.1);
    }
}

@keyframes glow-breathe {
    0%,
    100% {
        opacity: 0.85;
        transform: scale(1);
    }
    45% {
        opacity: 1;
        transform: scale(1.06);
    }
}

@keyframes smoke-puff {
    0% {
        opacity: 0;
        transform: translateY(4px) scale(0.6);
    }
    25% {
        opacity: 0.75;
    }
    100% {
        opacity: 0;
        transform: translateY(-14px) scale(1.15);
    }
}
</style>
