<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';

// Dust drifting slowly through Barnabas's gallery (small ambient motion; the
// owner allows dust). A layer over the whole page that never takes the
// pointer. `wave(x, y, stop)` is his scepter's strike: the motes freeze (or
// start again) one by one as the wave from the strike point (screen px)
// reaches them, so the stop visibly spreads out from where it was struck.
// Without motion the motes simply sit still and only change colour.

const COUNT = 110;
// How fast the wave travels (px per ms) and the longest it may take.
const SPEED = 1.5;
const MAX_DELAY = 950;

interface Mote {
    left: number;
    top: number;
    size: number;
    dx: number;
    dy: number;
    drift: number;
    twinkle: number;
    delay: number;
}

// A fixed seed, so the dust sits in the same places on every visit.
function seeded(seed: number): () => number {
    let s = seed;

    return () => {
        s = (s * 16807) % 2147483647;

        return s / 2147483647;
    };
}

const rand = seeded(424242);
const motes: Mote[] = Array.from({ length: COUNT }, () => ({
    left: rand() * 100,
    top: rand() * 100,
    size: 1.6 + rand() * 3.2,
    dx: (rand() - 0.5) * 90,
    dy: -20 - rand() * 60,
    drift: 18 + rand() * 16,
    twinkle: 4 + rand() * 5,
    delay: -rand() * 30,
}));

const layer = ref<HTMLElement | null>(null);
let timers: ReturnType<typeof setTimeout>[] = [];

function clear(): void {
    timers.forEach(clearTimeout);
    timers = [];
}

function wave(x: number, y: number, stop: boolean): void {
    const root = layer.value;

    if (!root) {
        return;
    }

    clear();

    for (const el of root.querySelectorAll<HTMLElement>('.barn-mote')) {
        const r = el.getBoundingClientRect();
        const dist = Math.hypot(
            r.left + r.width / 2 - x,
            r.top + r.height / 2 - y,
        );
        const delay = Math.min(MAX_DELAY, dist / SPEED);

        timers.push(
            setTimeout(() => {
                for (const a of el.getAnimations?.({ subtree: true }) ?? []) {
                    if (stop) {
                        a.pause();
                    } else {
                        a.play();
                    }
                }

                el.classList.toggle('held', stop);
            }, delay),
        );
    }
}

defineExpose({ wave });

onBeforeUnmount(clear);
</script>

<template>
    <div ref="layer" class="barn-motes" aria-hidden="true">
        <span
            v-for="(m, i) in motes"
            :key="i"
            class="barn-mote"
            :style="{
                left: `${m.left}%`,
                top: `${m.top}%`,
                width: `${m.size}px`,
                height: `${m.size}px`,
                '--dx': `${m.dx}px`,
                '--dy': `${m.dy}px`,
                '--drift': `${m.drift}s`,
                '--twinkle': `${m.twinkle}s`,
                '--delay': `${m.delay}s`,
            }"
        ></span>
    </div>
</template>

<style scoped>
.barn-motes {
    position: absolute;
    inset: 0;
    z-index: 1;
    overflow: hidden;
    pointer-events: none;
}

.barn-mote {
    position: absolute;
    border-radius: 50%;
    background: radial-gradient(
        circle,
        #fff8e6 0 35%,
        #f5deb366 70%,
        transparent
    );
    opacity: 0.45;
    transition:
        background 0.3s,
        box-shadow 0.3s;
}

/* Frozen: the mote turns gold and a fine ring settles round it. */
.barn-mote.held {
    background: radial-gradient(
        circle,
        #fff3c4 0 40%,
        #e9c46a 70%,
        transparent
    );
    box-shadow: 0 0 6px 1px #e9c46a99;
    opacity: 0.9;
}

.barn-mote::after {
    content: '';
    position: absolute;
    inset: -5px;
    border: 1px solid #e9c46a;
    border-radius: 50%;
    opacity: 0;
    transform: scale(2.2);
}

.barn-mote.held::after {
    opacity: 0.55;
    transform: scale(1);
}

@media (prefers-reduced-motion: no-preference) {
    .barn-mote {
        animation:
            barn-drift var(--drift) ease-in-out var(--delay) infinite alternate,
            barn-twinkle var(--twinkle) ease-in-out var(--delay) infinite
                alternate;
    }

    .barn-mote::after {
        transition:
            opacity 0.35s,
            transform 0.35s cubic-bezier(0.2, 0.9, 0.3, 1);
    }
}

@keyframes barn-drift {
    to {
        translate: var(--dx) var(--dy);
    }
}

@keyframes barn-twinkle {
    from {
        opacity: 0.32;
    }
    to {
        opacity: 0.7;
    }
}
</style>
