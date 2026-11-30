<script setup lang="ts">
// A small gilt gallery clock, ticking. When his scepter stops time the second
// hand halts where it is and the clock glows; it picks up again from the same
// second when time is let go. Decoration only (the scepter carries the name).
// Without motion the hands simply stand still.

defineProps<{
    stopped: boolean;
}>();

const now = new Date();
const seconds = now.getSeconds();
const minuteAngle = now.getMinutes() * 6 + seconds * 0.1;
const hourAngle = (now.getHours() % 12) * 30 + now.getMinutes() * 0.5;
const ticks = Array.from({ length: 12 }, (_, i) => i * 30);
</script>

<template>
    <span class="barn-clock" :class="{ stopped }" aria-hidden="true">
        <svg viewBox="0 0 64 64" width="44" height="44">
            <defs>
                <radialGradient id="barn-bezel" cx="38%" cy="32%" r="75%">
                    <stop offset="0" stop-color="#fff1bf" />
                    <stop offset="0.45" stop-color="#d7a93e" />
                    <stop offset="1" stop-color="#6b4a12" />
                </radialGradient>
                <radialGradient id="barn-face" cx="45%" cy="40%" r="70%">
                    <stop offset="0" stop-color="#fbf6ea" />
                    <stop offset="1" stop-color="#d9cfb8" />
                </radialGradient>
            </defs>
            <circle cx="32" cy="32" r="31" fill="url(#barn-bezel)" />
            <circle cx="32" cy="32" r="26.5" fill="#3b2a0c" />
            <circle cx="32" cy="32" r="25.5" fill="url(#barn-face)" />
            <line
                v-for="a in ticks"
                :key="a"
                x1="32"
                y1="9.5"
                x2="32"
                :y2="a % 90 === 0 ? 14 : 12.5"
                stroke="#3b2a0c"
                :stroke-width="a % 90 === 0 ? 2 : 1.2"
                stroke-linecap="round"
                :transform="`rotate(${a} 32 32)`"
            />
            <line
                x1="32"
                y1="32"
                x2="32"
                y2="19"
                stroke="#2a1d08"
                stroke-width="2.6"
                stroke-linecap="round"
                :transform="`rotate(${hourAngle} 32 32)`"
            />
            <line
                x1="32"
                y1="32"
                x2="32"
                y2="13"
                stroke="#2a1d08"
                stroke-width="1.8"
                stroke-linecap="round"
                :transform="`rotate(${minuteAngle} 32 32)`"
            />
            <g
                class="barn-second"
                :style="{
                    '--start': `${-seconds}s`,
                    '--deg': `${seconds * 6}deg`,
                }"
            >
                <line
                    x1="32"
                    y1="37"
                    x2="32"
                    y2="11"
                    stroke="#b91c1c"
                    stroke-width="1"
                    stroke-linecap="round"
                />
            </g>
            <circle cx="32" cy="32" r="2" fill="#2a1d08" />
            <path
                d="M14 22 A21 21 0 0 1 30 11"
                stroke="#ffffff"
                stroke-opacity="0.55"
                stroke-width="2.2"
                fill="none"
                stroke-linecap="round"
            />
        </svg>
    </span>
</template>

<style scoped>
.barn-clock {
    display: block;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    filter: drop-shadow(0 3px 4px #000a);
    transition: filter 0.4s;
}

.barn-clock.stopped {
    filter: drop-shadow(0 0 10px #e9c46acc) drop-shadow(0 3px 4px #000a);
}

.barn-second {
    transform-origin: 32px 32px;
    transform-box: view-box;
    rotate: var(--deg);
}

@media (prefers-reduced-motion: no-preference) {
    .barn-second {
        rotate: none;
        animation: barn-tick 60s steps(60, end) var(--start) infinite;
    }

    .stopped .barn-second {
        animation-play-state: paused;
    }
}

@keyframes barn-tick {
    from {
        rotate: 0deg;
    }
    to {
        rotate: 360deg;
    }
}
</style>
