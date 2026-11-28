<script setup lang="ts">
// The string of small lanterns under the stall's awning: three swags of wire
// between four hooks, two lanterns hanging from each swag. Static glow, no
// flicker. Pure decoration.
//
// The wire is one stretched SVG path (its stroke kept even with
// non-scaling-stroke); each lantern is placed on the curve in percent, so the
// lanterns keep their shape at any width.

const SWAGS = 3;
const SAG = 22; // in viewBox units (the box is 300 x 40)
const TOP = 2;
const ON_SWAG = [0.3, 0.7];

const width = 300 / SWAGS;

const path = Array.from({ length: SWAGS }, (_, i) => {
    const x0 = i * width;

    return `M${x0},${TOP} Q${x0 + width / 2},${TOP + SAG * 2} ${x0 + width},${TOP}`;
}).join(' ');

// A point at t along a swag of a quadratic with its control in the middle:
// x is linear in t, y = TOP + 4 * SAG * t(1 - t).
const lanterns = Array.from({ length: SWAGS }, (_, i) =>
    ON_SWAG.map((t) => ({
        left: ((i + t) / SWAGS) * 100,
        top: ((TOP + 4 * SAG * t * (1 - t)) / 40) * 100,
    })),
).flat();
</script>

<template>
    <div class="stall-lanterns" aria-hidden="true">
        <svg viewBox="0 0 300 40" preserveAspectRatio="none">
            <path
                :d="path"
                fill="none"
                stroke="#121212"
                stroke-width="1.6"
                vector-effect="non-scaling-stroke"
            />
            <path
                :d="path"
                fill="none"
                stroke="#6b5a44"
                stroke-width="0.6"
                stroke-opacity="0.7"
                vector-effect="non-scaling-stroke"
                transform="translate(0 -0.4)"
            />
        </svg>
        <span
            v-for="(l, i) in lanterns"
            :key="i"
            class="stall-lantern"
            :style="{ left: `${l.left}%`, top: `${l.top}%` }"
        >
            <i class="stall-lantern-halo"></i>
            <i class="stall-lantern-hook"></i>
            <i class="stall-lantern-cap"></i>
            <i class="stall-lantern-glass"></i>
            <i class="stall-lantern-base"></i>
        </span>
    </div>
</template>

<style scoped>
.stall-lanterns {
    --lan: 12px;

    position: absolute;
    left: 0;
    right: 0;
    height: 44px;
    pointer-events: none;
}

.stall-lanterns svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
}

.stall-lantern {
    position: absolute;
    width: 0;
    height: 0;
}

.stall-lantern > i {
    position: absolute;
    left: 0;
    display: block;
    translate: -50% 0;
}

/* The warm pool of light around each lantern. */
.stall-lantern-halo {
    top: calc(var(--lan) * -2.2);
    width: calc(var(--lan) * 9);
    height: calc(var(--lan) * 9);
    border-radius: 50%;
    background: radial-gradient(
        circle,
        rgba(255, 186, 96, 0.32) 0,
        rgba(255, 140, 50, 0.12) 32%,
        transparent 66%
    );
    mix-blend-mode: screen;
}

.stall-lantern-hook {
    top: 0;
    width: 1.5px;
    height: calc(var(--lan) * 0.45);
    background: #1a1a1a;
}

.stall-lantern-cap {
    top: calc(var(--lan) * 0.4);
    width: calc(var(--lan) * 1.15);
    height: calc(var(--lan) * 0.38);
    clip-path: polygon(28% 0, 72% 0, 100% 100%, 0 100%);
    background: linear-gradient(180deg, #4c4136, #1d1813);
}

/* Glass with a lit wick: white-gold at the heart through amber to the dark
   frame, two thin frame bars and a little rim light. */
.stall-lantern-glass {
    top: calc(var(--lan) * 0.76);
    width: var(--lan);
    height: calc(var(--lan) * 1.3);
    border-radius: calc(var(--lan) * 0.28);
    background:
        linear-gradient(
            90deg,
            transparent 30%,
            rgba(40, 22, 10, 0.55) 30% 36%,
            transparent 36% 64%,
            rgba(40, 22, 10, 0.55) 64% 70%,
            transparent 70%
        ),
        radial-gradient(
            circle at 50% 58%,
            #fff7dc 0,
            #ffd27a 22%,
            #f2962f 58%,
            #8a4212 100%
        );
    box-shadow:
        inset 0 0 0 1px rgba(60, 34, 14, 0.85),
        0 0 6px 1px rgba(255, 176, 80, 0.75),
        0 0 16px 4px rgba(255, 140, 50, 0.3);
}

.stall-lantern-base {
    top: calc(var(--lan) * 2.02);
    width: calc(var(--lan) * 0.9);
    height: calc(var(--lan) * 0.26);
    clip-path: polygon(0 0, 100% 0, 80% 100%, 20% 100%);
    background: #2a221b;
}

@media (max-width: 639px) {
    .stall-lanterns {
        --lan: 10px;
    }
}
</style>
