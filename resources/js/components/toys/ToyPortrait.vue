<script setup lang="ts">
import { computed } from 'vue';
import type { CardToy } from '@/types/toys';

// A character portrait with its cast card effect layers (merge, stars, aura,
// scan, glare), shared by the home cast cards and the /characters slices.
// It fills its parent, which must be positioned and shaped 3:4 like the
// portrait (the eye points and layers are in the portrait's own percent).
//
// The effect plays while the nearest ancestor with the class `toy-trigger`
// is hovered, keyboard-focused or has the class `is-playing` (see
// usePlayOnView). All effect CSS sits in a prefers-reduced-motion:
// no-preference query, so under reduced motion nothing moves. The styles are
// unscoped because the trigger lives in the parent; every class is prefixed
// `toy-` or `layer-` to keep them apart from the rest of the site.

const props = defineProps<{
    portrait: string | null;
    alt: string;
    toy?: CardToy;
}>();

const effect = computed(() => props.toy?.effect);

// Nyxara's aura is centred between her eyes.
const eyes = computed(() => props.toy?.eyes ?? []);
const auraCentre = computed(() => {
    if (!eyes.value.length) {
        return '50% 20%';
    }

    const x =
        eyes.value.reduce((sum, e) => sum + e.left, 0) / eyes.value.length;
    const y = eyes.value.reduce((sum, e) => sum + e.top, 0) / eyes.value.length;

    return `${x}% ${y}%`;
});
</script>

<template>
    <div class="toy-art" :class="effect ? `toy-${effect}` : ''">
        <img
            v-if="portrait"
            :src="portrait"
            class="toy-base absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-500"
            :alt="alt"
        />

        <!-- Charlotte: two copies drift a short way apart, then she is one -->
        <template v-if="effect === 'merge' && portrait">
            <img :src="portrait" class="toy-layer toy-twin toy-twin-a" alt="" />
            <img :src="portrait" class="toy-layer toy-twin toy-twin-b" alt="" />
            <span class="toy-layer toy-glow" aria-hidden="true"></span>
            <img
                v-if="toy?.merged_image"
                :src="`/storage/${toy.merged_image}`"
                class="toy-layer toy-one"
                alt=""
            />
        </template>

        <!-- Liam: the sky darkens and the stars come out -->
        <span
            v-if="effect === 'stars'"
            class="toy-layer layer-stars"
            aria-hidden="true"
        ></span>

        <!-- Nyxara: dark, except a warm aura round her glowing eyes -->
        <template v-if="effect === 'aura' && portrait">
            <img
                :src="portrait"
                class="toy-layer layer-aura"
                :style="{
                    maskImage: `radial-gradient(ellipse 38% 21% at ${auraCentre}, #000 25%, transparent 100%)`,
                    WebkitMaskImage: `radial-gradient(ellipse 38% 21% at ${auraCentre}, #000 25%, transparent 100%)`,
                }"
                alt=""
            />
            <span
                v-for="(eye, i) in eyes"
                :key="i"
                class="toy-dot"
                :style="{ left: `${eye.left}%`, top: `${eye.top}%` }"
                aria-hidden="true"
            ></span>
        </template>

        <!-- Clyde: a red scan line sweeps down and up -->
        <span
            v-if="effect === 'scan'"
            class="toy-layer layer-scan"
            aria-hidden="true"
        ></span>

        <!-- Barnabas: one streak of glare, like light on a display case -->
        <span
            v-if="effect === 'glare'"
            class="toy-layer layer-glare"
            aria-hidden="true"
        ></span>
    </div>
</template>

<style>
.toy-art {
    position: absolute;
    inset: 0;
}

.toy-art .toy-layer {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    pointer-events: none;
    opacity: 0;
}

.toy-art .toy-dot {
    position: absolute;
    width: 5.4%;
    aspect-ratio: 1.4;
    margin: -1.9% 0 0 -2.7%;
    border-radius: 50%;
    background: #ff9a1f;
    box-shadow: 0 0 12px 3px #ff9a1f;
    opacity: 0;
    pointer-events: none;
}

.toy-art .layer-scan,
.toy-art .layer-glare {
    inset: auto;
}

/* Effects only for people who have not asked for less motion. */
@media (prefers-reduced-motion: no-preference) {
    /* Charlotte */
    .toy-merge .toy-base {
        transition: filter 0.7s;
    }
    .toy-merge .toy-twin {
        mix-blend-mode: lighten;
        transition:
            transform 1.2s cubic-bezier(0.3, 0, 0.2, 1),
            opacity 0.7s;
    }
    .toy-merge .toy-glow {
        background: radial-gradient(
            ellipse 45% 60% at 52% 45%,
            color-mix(in srgb, #8b5cf6 55%, #f97316),
            transparent 75%
        );
        mix-blend-mode: soft-light;
        transition: opacity 1.2s 0.3s;
    }
    .toy-merge .toy-one {
        z-index: 2;
        transition: opacity 0.5s;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-merge .toy-base {
        filter: brightness(0.12);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-merge .toy-twin {
        opacity: 0.92;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing)
        .toy-merge
        .toy-twin-a {
        transform: translateX(-7.75%);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing)
        .toy-merge
        .toy-twin-b {
        transform: translateX(7.75%);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-merge .toy-glow {
        opacity: 1;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-merge .toy-one {
        opacity: 1;
        transition: opacity 1s 0.7s;
    }

    /* Liam */
    .toy-stars .toy-base {
        transition: filter 0.8s;
    }
    .toy-stars .layer-stars {
        inset: 0 0 50% 0;
        height: 50%;
        z-index: 1;
        transition: opacity 0.9s 0.3s;
        background:
            radial-gradient(circle 2px at 12% 22%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 28% 55%, #fff 98%, transparent),
            radial-gradient(circle 2.5px at 46% 14%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 63% 40%, #fff 98%, transparent),
            radial-gradient(circle 2px at 80% 18%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 90% 60%, #fff 98%, transparent);
        filter: drop-shadow(0 0 4px #fff);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-stars .toy-base {
        filter: brightness(0.28) saturate(0.8);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing)
        .toy-stars
        .layer-stars {
        opacity: 1;
    }

    /* Nyxara */
    .toy-aura .toy-base {
        transition: filter 0.5s;
    }
    .toy-aura .layer-aura {
        filter: sepia(0.35) saturate(1.3);
        transition: opacity 0.7s 0.15s;
    }
    .toy-aura .toy-dot {
        transition: opacity 0.5s;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-aura .toy-base {
        filter: brightness(0.1);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-aura .layer-aura {
        opacity: 0.9;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-aura .toy-dot {
        opacity: 1;
    }

    /* Clyde */
    .toy-scan .layer-scan {
        left: 0;
        right: 0;
        top: 0;
        width: auto;
        height: 3px;
        z-index: 1;
        background: #ff3b3b;
        box-shadow: 0 0 14px 4px #ff3b3b;
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing) .toy-scan .layer-scan {
        opacity: 1;
        animation: toy-scan 3.6s linear infinite;
    }

    /* Barnabas */
    .toy-glare .layer-glare {
        top: -20%;
        bottom: -20%;
        left: 0;
        width: 38%;
        height: auto;
        z-index: 1;
        opacity: 1;
        background: linear-gradient(
            90deg,
            transparent,
            #ffffffb0 45%,
            #ffffff40 60%,
            transparent
        );
        transform: translateX(-160%) skewX(-18deg);
    }
    .toy-trigger:is(:hover, :focus-visible, .is-playing)
        .toy-glare
        .layer-glare {
        transform: translateX(330%) skewX(-18deg);
        transition: transform 0.9s ease-out;
    }
}

@keyframes toy-scan {
    0% {
        top: 0;
    }
    50% {
        top: 100%;
    }
    100% {
        top: 0;
    }
}
</style>
