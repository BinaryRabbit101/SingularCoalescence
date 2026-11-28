<script setup lang="ts">
import { useId } from 'vue';
import type { UniverseEffect } from '@/types/toys';

// One entry's own effect, layered over its painting (the entries and their
// effects are listed in config/story.php universe_effects). It plays while the
// nearest .uni-trigger (a gallery card, an entry page hero) is pointed at or
// has keyboard focus, and only for people who have not asked for less motion;
// otherwise it draws nothing. Abstract light only, never on the painting.
defineProps<{ effect: UniverseEffect }>();

// The swirl's warp filter needs an id of its own on every card.
const warp = `uni-warp-${useId()}`;

// The swirl: eight spiral arms, light and dark blue in turn, wound two
// full turns out from the middle (an Archimedean spiral in a 200 unit box).
const armStyles = [
    { color: '#bae6fd', width: 9, opacity: 0.9 },
    { color: '#0b2a6f', width: 12, opacity: 0.8 },
    { color: '#38bdf8', width: 7, opacity: 0.75 },
    { color: '#1e3a8a', width: 11, opacity: 0.8 },
    { color: '#e0f2fe', width: 6, opacity: 0.85 },
    { color: '#0a1a4a', width: 12, opacity: 0.8 },
    { color: '#7dd3fc', width: 8, opacity: 0.8 },
    { color: '#172554', width: 11, opacity: 0.8 },
];
const arms = armStyles.map((style, k) => {
    const start = (k / armStyles.length) * Math.PI * 2;
    const points: string[] = [];

    for (let t = 0; t <= 4 * Math.PI; t += Math.PI / 24) {
        const r = 3 + t * 7.4;
        const a = start + t;
        points.push(
            `${(Math.cos(a) * r).toFixed(1)} ${(Math.sin(a) * r).toFixed(1)}`,
        );
    }

    return { ...style, d: `M${points.join(' L')}` };
});

// Snow specks: across (%), size (px), fall time (s), start offset (s), drift (px).
const specks: [number, number, number, number, number][] = [
    [6, 2.5, 7.2, 0, 10],
    [14, 1.8, 9.4, -3.1, -8],
    [23, 3, 8.1, -5.6, 12],
    [31, 2, 10.2, -1.4, -10],
    [42, 2.6, 7.8, -6.3, 8],
    [50, 1.6, 9.9, -2.2, -6],
    [58, 2.8, 8.6, -4.4, 14],
    [66, 2, 7.4, -0.8, -12],
    [74, 3.2, 9.1, -7.1, 9],
    [82, 1.8, 8.3, -3.7, -9],
    [90, 2.4, 10.6, -5.0, 7],
    [96, 2, 7.9, -1.9, -7],
];
</script>

<template>
    <div class="uni-fx" :class="`uni-fx-${effect}`" aria-hidden="true">
        <svg
            v-if="effect === 'swirl'"
            class="uni-swirl"
            viewBox="-100 -100 200 200"
            focusable="false"
        >
            <defs>
                <filter :id="warp" x="-30%" y="-30%" width="160%" height="160%">
                    <feTurbulence
                        type="fractalNoise"
                        baseFrequency="0.02"
                        numOctaves="2"
                        seed="7"
                    />
                    <feDisplacementMap in="SourceGraphic" scale="12" />
                    <feGaussianBlur stdDeviation="3" />
                </filter>
                <radialGradient :id="`${warp}-fade`">
                    <stop offset="0" stop-color="#fff" />
                    <stop offset="0.3" stop-color="#fff" stop-opacity="0.85" />
                    <stop offset="0.7" stop-color="#fff" stop-opacity="0.3" />
                    <stop offset="1" stop-color="#fff" stop-opacity="0" />
                </radialGradient>
                <mask :id="`${warp}-mask`">
                    <circle r="96" :fill="`url(#${warp}-fade)`" />
                </mask>
            </defs>
            <g :mask="`url(#${warp}-mask)`">
                <g :filter="`url(#${warp})`" fill="none" stroke-linecap="round">
                    <path
                        v-for="(arm, i) in arms"
                        :key="i"
                        :d="arm.d"
                        :stroke="arm.color"
                        :stroke-width="arm.width"
                        :stroke-opacity="arm.opacity"
                    />
                </g>
            </g>
        </svg>

        <template v-else-if="effect === 'core'">
            <span class="uni-core-rays"></span>
            <span class="uni-core-glow"></span>
        </template>

        <template v-else-if="effect === 'stasis'">
            <span class="uni-stasis-gel"></span>
            <span class="uni-stasis-edge"></span>
        </template>

        <span v-else-if="effect === 'glare'" class="uni-glare"></span>

        <span v-else-if="effect === 'snow'" class="uni-snowfield">
            <span
                v-for="(s, i) in specks"
                :key="i"
                class="uni-snow"
                :style="{
                    left: `${s[0]}%`,
                    '--uni-snow-size': `${s[1]}px`,
                    '--uni-snow-time': `${s[2]}s`,
                    '--uni-snow-delay': `${s[3]}s`,
                    '--uni-snow-drift': `${s[4]}px`,
                }"
                ><i></i
            ></span>
        </span>
    </div>
</template>

<style>
.uni-fx {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    display: none;
}

@media (prefers-reduced-motion: no-preference) {
    .uni-fx {
        display: block;
    }

    .uni-fx > * {
        position: absolute;
        opacity: 0;
    }

    /* Portal Discs: light and dark blue stirred through each other, like food
       dye in a mixing bowl. Spiral arms, warped and softened, turning slowly
       and fading out towards the rim. */
    .uni-swirl {
        left: 50%;
        top: 50%;
        width: auto;
        height: 150%;
        aspect-ratio: 1;
        translate: -50% -50%;
        overflow: visible;
        scale: 0.85;
        transition:
            opacity 0.8s ease-out,
            scale 1.4s cubic-bezier(0.2, 0.7, 0.2, 1);
        animation: uni-stir 16s linear infinite;
        animation-play-state: paused;
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-swirl {
        opacity: 0.68;
        scale: 1;
        animation-play-state: running;
    }

    /* Hyperdrive Core: a sun crammed into a can. A white-gold glow swells up
       from nothing, then breathes while it is held. */
    .uni-core-glow,
    .uni-core-rays {
        left: 50%;
        top: 52%;
        width: 120%;
        aspect-ratio: 1;
        margin-left: -60%;
        translate: 0 -50%;
        border-radius: 50%;
        mix-blend-mode: screen;
        scale: 0.25;
        transition:
            opacity 0.5s ease-out,
            scale 1.6s cubic-bezier(0.2, 0.7, 0.2, 1);
    }
    .uni-core-glow {
        background: radial-gradient(
            circle,
            rgb(255 255 255 / 0.95) 0 3%,
            rgb(255 249 219 / 0.85) 7%,
            rgb(253 224 71 / 0.55) 15%,
            rgb(245 158 11 / 0.3) 26%,
            rgb(180 83 9 / 0.12) 38%,
            transparent 52%
        );
    }
    .uni-core-rays {
        background: repeating-conic-gradient(
            rgb(255 236 170 / 0.22) 0 1.2deg,
            transparent 1.2deg 9deg
        );
        -webkit-mask: radial-gradient(
            circle,
            transparent 0 4%,
            #000 9%,
            transparent 40%
        );
        mask: radial-gradient(
            circle,
            transparent 0 4%,
            #000 9%,
            transparent 40%
        );
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-core-glow {
        opacity: 1;
        scale: 1;
        animation: uni-core-breathe 2.8s ease-in-out 1.6s infinite alternate;
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-core-rays {
        opacity: 1;
        scale: 1;
    }

    /* Stasis: a lime-green glow closes in from the edges and holds the
       picture still, like a statue set in gel. */
    .uni-stasis-edge,
    .uni-stasis-gel {
        inset: 0;
    }
    .uni-stasis-edge {
        box-shadow:
            inset 0 0 0 0 rgb(163 230 53 / 0),
            inset 0 0 0 0 rgb(190 242 100 / 0);
        transition:
            box-shadow 1.1s cubic-bezier(0.3, 0.6, 0.2, 1),
            opacity 0.3s ease-out;
    }
    .uni-stasis-gel {
        background:
            linear-gradient(
                115deg,
                transparent 30%,
                rgb(236 252 203 / 0.16) 44%,
                transparent 52%
            ),
            radial-gradient(
                ellipse at center,
                rgb(132 204 22 / 0.05) 35%,
                rgb(132 204 22 / 0.3) 100%
            );
        transition: opacity 1.1s ease-out 0.35s;
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-stasis-edge {
        opacity: 1;
        box-shadow:
            inset 0 0 0 2px rgb(190 242 100 / 0.85),
            inset 0 0 70px 18px rgb(132 204 22 / 0.55);
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-stasis-gel {
        opacity: 1;
    }

    /* The Menagerie: one streak of glare, like light on a display case. */
    .uni-glare {
        top: -20%;
        bottom: -20%;
        left: 0;
        width: 30%;
        opacity: 1;
        background: linear-gradient(
            90deg,
            transparent,
            rgb(255 255 255 / 0.5) 45%,
            rgb(255 255 255 / 0.18) 60%,
            transparent
        );
        transform: translateX(-160%) skewX(-18deg);
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-glare {
        transform: translateX(420%) skewX(-18deg);
        transition: transform 1.1s ease-out;
    }

    /* The Forbidden Plains: a few specks of snow that melt away before they
       reach the bare ground. */
    .uni-snowfield {
        inset: 0;
        transition: opacity 0.6s ease-out;
    }
    .uni-snow {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 0;
        animation: uni-snow-fall var(--uni-snow-time) linear
            var(--uni-snow-delay) infinite;
        animation-play-state: paused;
    }
    .uni-snow i {
        position: absolute;
        top: 0;
        left: 0;
        width: var(--uni-snow-size);
        height: var(--uni-snow-size);
        border-radius: 50%;
        background: #f8fafc;
        box-shadow: 0 0 4px rgb(255 255 255 / 0.8);
        animation: uni-snow-sway 3.4s ease-in-out infinite alternate;
        animation-play-state: paused;
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-snowfield {
        opacity: 0.9;
    }
    .uni-trigger:is(:hover, :focus-visible) .uni-snow,
    .uni-trigger:is(:hover, :focus-visible) .uni-snow i {
        animation-play-state: running;
    }
}

@keyframes uni-stir {
    to {
        rotate: 360deg;
    }
}

@keyframes uni-core-breathe {
    from {
        scale: 1;
    }
    to {
        scale: 1.08;
    }
}

@keyframes uni-snow-fall {
    0% {
        transform: translateY(-4%);
        opacity: 0;
    }
    12% {
        opacity: 1;
    }
    50% {
        opacity: 1;
    }
    68% {
        transform: translateY(64%);
        opacity: 0;
    }
    100% {
        transform: translateY(64%);
        opacity: 0;
    }
}

@keyframes uni-snow-sway {
    to {
        translate: var(--uni-snow-drift) 0;
    }
}
</style>
