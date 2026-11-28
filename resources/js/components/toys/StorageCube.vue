<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';

// One of Charlotte's Storage Cubes: "a small matte-black cube that folds space
// to absorb inanimate objects". Pure decoration (the page wraps it in a real
// button). Built as a box net in CSS 3D: the floor is a square lying flat,
// the four walls are hinged on its edges and the lid on the back wall's top
// edge. Closed, the walls stand and the lid lies on top; open, everything
// falls flat into a cross on the floor.
//
// When `open` turns true the cube plays its unfolding once: it lifts and
// shivers, the lid flips back, the walls fall open with a little bounce, a
// burst of folded-space light pours out of it, a ring ripples across the
// floor and motes of light fly up to where the page forms the fact. A cube
// that starts open (before scripts run, reduced motion) is simply drawn flat.
// `seam` is the faint light leaking from its seams (orange or purple).
//
// Shared by Charlotte's page and the /products market stall. A `sealed` cube
// (the stall's things that are not ready yet) never opens: each time `stir`
// goes up it rattles once in place while a thin line of light leaks along the
// seam under its lid, then it settles.

const props = withDefaults(
    defineProps<{
        open: boolean;
        seam?: string;
        size?: number;
        sealed?: boolean;
        stir?: number;
    }>(),
    { seam: '#8b5cf6', size: 40, sealed: false, stir: 0 },
);

const bursting = ref(false);
const rattling = ref(false);
let timer = 0;
let rattleTimer = 0;

watch(
    () => props.stir,
    (stir, was) => {
        if (!props.sealed || stir <= was) {
            return;
        }

        // Restart the rattle from its first frame even mid-way through.
        rattling.value = false;
        window.clearTimeout(rattleTimer);
        requestAnimationFrame(() => {
            rattling.value = true;
            rattleTimer = window.setTimeout(() => {
                rattling.value = false;
            }, 1100);
        });
    },
);

watch(
    () => props.open,
    (open, was) => {
        if (!open || was) {
            return;
        }

        bursting.value = true;
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            bursting.value = false;
        }, 1500);
    },
);

onBeforeUnmount(() => {
    window.clearTimeout(timer);
    window.clearTimeout(rattleTimer);
});
</script>

<template>
    <span
        class="char-sc"
        :class="{ open: open && !sealed, bursting, rattling }"
        :style="{ '--seam': seam, '--s': `var(--cube-s, ${size}px)` }"
        aria-hidden="true"
    >
        <span class="char-sc-glow"></span>
        <span class="char-sc-shadow"></span>
        <span class="char-sc-view">
            <span class="char-sc-lift">
                <span class="char-sc-floor">
                    <i class="char-sc-ripple"></i>
                    <i class="char-sc-ripple char-sc-ripple-b"></i>
                    <span class="char-sc-face char-sc-front"
                        ><i v-if="sealed" class="char-sc-leak"></i
                    ></span>
                    <span class="char-sc-face char-sc-right"></span>
                    <span class="char-sc-face char-sc-left"></span>
                    <span class="char-sc-face char-sc-back">
                        <span class="char-sc-face char-sc-lid"></span>
                    </span>
                </span>
            </span>
        </span>
        <span class="char-sc-motes">
            <i v-for="n in 12" :key="n"></i>
        </span>
    </span>
</template>

<style scoped>
.char-sc {
    --s: 40px;
    --seam: #8b5cf6;

    position: relative;
    display: block;
    width: calc(var(--s) * 3);
    height: calc(var(--s) * 1.9);
    pointer-events: none;
}

/* The camera: a little above, turned a little, with real perspective. */
.char-sc-view {
    position: absolute;
    left: 50%;
    bottom: calc(var(--s) * 0.42);
    width: var(--s);
    height: var(--s);
    margin-left: calc(var(--s) * -0.5);
    perspective: calc(var(--s) * 14);
    perspective-origin: 50% -60%;
}

.char-sc-lift {
    position: absolute;
    inset: 0;
    transform-style: preserve-3d;
    transform: rotateX(-26deg) rotateY(38deg);
}

/* The floor: lies flat (its face points up) at the cube's foot. Every other
   face hangs off it, so the whole box is one hinged net. */
.char-sc-floor {
    position: absolute;
    inset: 0;
    transform-style: preserve-3d;
    transform: translateY(calc(var(--s) * 0.5)) rotateX(90deg);
}

.char-sc-face {
    position: absolute;
    width: var(--s);
    height: var(--s);
    transform-style: preserve-3d;
}

/* Each face has an inside (the element's front, which points into the box)
   and an outside (its back). Inside: a dark violet lining, lit when open.
   Outside: matte black with a soft top light and seams that leak colour. */
.char-sc-face::before,
.char-sc-face::after,
.char-sc-floor::before {
    content: '';
    position: absolute;
    inset: 0;
    backface-visibility: hidden;
}

.char-sc-floor::before {
    background:
        radial-gradient(
            circle at 50% 50%,
            #ffffff 0,
            var(--seam) 30%,
            transparent 72%
        ),
        #0c0a12;
    opacity: 0.18;
}

.char-sc-face::before {
    background:
        radial-gradient(
            ellipse 90% 70% at 50% 100%,
            color-mix(in srgb, var(--seam) 55%, #fff 10%),
            transparent 75%
        ),
        linear-gradient(180deg, #120f1b, #1a1426);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--seam) 40%, transparent);
    opacity: 0.55;
}

.char-sc-face::after {
    transform: rotateY(180deg);
    background: linear-gradient(155deg, #2a2a31 0%, #131317 38%, #08080a 100%);
    box-shadow:
        inset 0 0 0 1px color-mix(in srgb, var(--seam) 45%, transparent),
        inset 0 0 calc(var(--s) * 0.16)
            color-mix(in srgb, var(--seam) 22%, transparent);
}

/* Faces that catch more of the light: the lid is brightest, the side away
   from the light the darkest. */
.char-sc-lid::after {
    background: linear-gradient(135deg, #3a3a42 0%, #1c1c22 45%, #0e0e12 100%);
}

.char-sc-left::after {
    background: linear-gradient(165deg, #1b1b20, #070708 80%);
}

/* Walls, hinged on the floor's four edges (the floor's front edge is the
   one nearest the viewer). Closed they stand up; open they lie flat. */
.char-sc-front {
    left: 0;
    top: 100%;
    transform-origin: 50% 0;
    transform: rotateX(90deg);
}

.char-sc-back {
    left: 0;
    bottom: 100%;
    transform-origin: 50% 100%;
    transform: rotateX(-90deg);
}

.char-sc-left {
    top: 0;
    right: 100%;
    transform-origin: 100% 50%;
    transform: rotateY(90deg);
}

.char-sc-right {
    top: 0;
    left: 100%;
    transform-origin: 0 50%;
    transform: rotateY(-90deg);
}

/* The lid, hinged on the back wall's top edge. */
.char-sc-lid {
    left: 0;
    bottom: 100%;
    transform-origin: 50% 100%;
    transform: rotateX(-90deg);
}

.open .char-sc-face {
    transform: none;
}

.open .char-sc-face::before {
    opacity: 1;
}

/* A sealed cube's leak: a hairline of light along the top edge of its front
   wall, the seam under the lid. Dark until the cube is stirred. */
.char-sc-leak {
    position: absolute;
    left: 6%;
    right: 6%;
    bottom: -1px;
    height: 2px;
    /* A hair outside the wall's face, so it never fights the paint. */
    translate: 0 0 -1px;
    border-radius: 2px;
    background: linear-gradient(
        90deg,
        transparent,
        color-mix(in srgb, var(--seam) 60%, #fff) 30%,
        #fff 50%,
        color-mix(in srgb, var(--seam) 60%, #fff) 70%,
        transparent
    );
    box-shadow:
        0 0 4px 1px var(--seam),
        0 0 12px 2px color-mix(in srgb, var(--seam) 60%, transparent);
    opacity: 0;
}

/* Contact shadow on whatever it sits on. */
.char-sc-shadow {
    position: absolute;
    left: 50%;
    bottom: calc(var(--s) * 0.26);
    width: calc(var(--s) * 1.7);
    height: calc(var(--s) * 0.4);
    margin-left: calc(var(--s) * -0.85);
    border-radius: 50%;
    background: radial-gradient(ellipse, #000c, transparent 70%);
}

/* The leftover glow over an open cube, and the burst when it opens. */
.char-sc-glow {
    position: absolute;
    left: 50%;
    bottom: calc(var(--s) * 0.55);
    width: calc(var(--s) * 3.2);
    height: calc(var(--s) * 3.4);
    margin-left: calc(var(--s) * -1.6);
    background:
        radial-gradient(ellipse 18% 60% at 50% 100%, #fff, transparent 70%),
        radial-gradient(
            ellipse 45% 75% at 50% 100%,
            color-mix(in srgb, var(--seam) 80%, #fff),
            transparent 70%
        );
    opacity: 0;
    transform-origin: 50% 100%;
    mix-blend-mode: screen;
}

.open .char-sc-glow {
    opacity: 0.22;
}

/* Ripples: rings across the floor plane as space unfolds. */
.char-sc-ripple {
    position: absolute;
    inset: 0;
    border: 2px solid color-mix(in srgb, var(--seam) 70%, #fff);
    border-radius: 50%;
    box-shadow: 0 0 10px var(--seam);
    opacity: 0;
    transform: translateZ(1px);
}

.char-sc-motes {
    position: absolute;
    left: 50%;
    bottom: calc(var(--s) * 0.9);
    width: 0;
    height: 0;
}

.char-sc-motes i {
    position: absolute;
    left: -2px;
    top: -2px;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #fff;
    box-shadow:
        0 0 6px 1px var(--seam),
        0 0 2px #fff;
    opacity: 0;
}

@media (prefers-reduced-motion: no-preference) {
    .char-sc-face {
        transition: transform 0.55s cubic-bezier(0.3, 1.45, 0.55, 1);
    }

    /* Closing never happens on the page, but keep the order sensible: the
       lid flips first, then the walls fall, front last. */
    .open .char-sc-lid {
        transition-duration: 0.45s;
        transition-delay: 0.12s;
    }

    .open .char-sc-back {
        transition-delay: 0.3s;
    }

    .open .char-sc-left,
    .open .char-sc-right {
        transition-delay: 0.24s;
    }

    .open .char-sc-front {
        transition-delay: 0.34s;
    }

    .char-sc-face::before {
        transition: opacity 0.5s 0.2s;
    }

    .char-sc-glow {
        transition: opacity 0.8s;
    }

    .bursting .char-sc-lift {
        animation: char-sc-unlock 0.5s cubic-bezier(0.3, 0.6, 0.4, 1) both;
    }

    .bursting .char-sc-glow {
        animation: char-sc-burst 1.2s ease-out 0.16s both;
    }

    .bursting .char-sc-ripple {
        animation: char-sc-ripple 0.9s cubic-bezier(0.2, 0.7, 0.3, 1) 0.2s both;
    }

    .bursting .char-sc-ripple-b {
        animation-delay: 0.38s;
        animation-duration: 1.1s;
    }

    .bursting .char-sc-motes i {
        animation: char-sc-mote 0.95s cubic-bezier(0.15, 0.6, 0.35, 1) both;
    }

    .rattling .char-sc-lift {
        animation: char-sc-rattle 0.62s linear both;
    }

    .rattling .char-sc-leak {
        animation: char-sc-leak 1.05s ease-out both;
    }
}

/* Without motion a stirred sealed cube just shows its seam light briefly. */
@media (prefers-reduced-motion: reduce) {
    .rattling .char-sc-leak {
        opacity: 0.8;
    }
}

@keyframes char-sc-rattle {
    0% {
        transform: rotateX(-26deg) rotateY(38deg);
    }
    10% {
        transform: translate(calc(var(--s) * -0.05), calc(var(--s) * -0.06))
            rotateX(-26deg) rotateY(38deg) rotateZ(-4deg);
    }
    22% {
        transform: translate(calc(var(--s) * 0.05), calc(var(--s) * -0.02))
            rotateX(-26deg) rotateY(38deg) rotateZ(3.5deg);
    }
    34% {
        transform: translate(calc(var(--s) * -0.04), calc(var(--s) * -0.04))
            rotateX(-26deg) rotateY(38deg) rotateZ(-2.5deg);
    }
    48% {
        transform: translate(calc(var(--s) * 0.03), 0) rotateX(-26deg)
            rotateY(38deg) rotateZ(1.6deg);
    }
    62% {
        transform: translate(calc(var(--s) * -0.015), calc(var(--s) * -0.015))
            rotateX(-26deg) rotateY(38deg) rotateZ(-0.8deg);
    }
    78% {
        transform: rotateX(-26deg) rotateY(38deg) rotateZ(0.3deg);
    }
    100% {
        transform: rotateX(-26deg) rotateY(38deg);
    }
}

@keyframes char-sc-leak {
    0% {
        opacity: 0;
        transform: scaleX(0.2);
    }
    18% {
        opacity: 1;
        transform: scaleX(1);
    }
    55% {
        opacity: 0.85;
    }
    100% {
        opacity: 0;
        transform: scaleX(1);
    }
}

/* Where each mote flies to (relative to the cube's mouth), and when. */
.char-sc-motes i:nth-child(1) {
    --x: -64px;
    --y: -78px;
    animation-delay: 0.2s;
}
.char-sc-motes i:nth-child(2) {
    --x: 52px;
    --y: -92px;
    animation-delay: 0.24s;
}
.char-sc-motes i:nth-child(3) {
    --x: -18px;
    --y: -104px;
    animation-delay: 0.22s;
}
.char-sc-motes i:nth-child(4) {
    --x: 30px;
    --y: -60px;
    animation-delay: 0.3s;
}
.char-sc-motes i:nth-child(5) {
    --x: -44px;
    --y: -50px;
    animation-delay: 0.27s;
}
.char-sc-motes i:nth-child(6) {
    --x: 74px;
    --y: -70px;
    animation-delay: 0.33s;
}
.char-sc-motes i:nth-child(7) {
    --x: -80px;
    --y: -96px;
    animation-delay: 0.36s;
}
.char-sc-motes i:nth-child(8) {
    --x: 10px;
    --y: -84px;
    animation-delay: 0.26s;
}
.char-sc-motes i:nth-child(9) {
    --x: 60px;
    --y: -108px;
    animation-delay: 0.4s;
}
.char-sc-motes i:nth-child(10) {
    --x: -30px;
    --y: -70px;
    animation-delay: 0.42s;
}
.char-sc-motes i:nth-child(11) {
    --x: 36px;
    --y: -40px;
    animation-delay: 0.38s;
}
.char-sc-motes i:nth-child(12) {
    --x: -58px;
    --y: -110px;
    animation-delay: 0.31s;
}

@keyframes char-sc-unlock {
    0% {
        transform: rotateX(-26deg) rotateY(38deg);
    }
    30% {
        transform: translateY(calc(var(--s) * -0.16)) rotateX(-26deg)
            rotateY(30deg);
    }
    55% {
        transform: translateY(calc(var(--s) * -0.12)) rotateX(-26deg)
            rotateY(44deg);
    }
    100% {
        transform: rotateX(-26deg) rotateY(38deg);
    }
}

@keyframes char-sc-burst {
    0% {
        opacity: 0;
        transform: scale(0.2, 0.1);
    }
    22% {
        opacity: 1;
        transform: scale(1, 1.15);
    }
    100% {
        opacity: 0.22;
        transform: scale(1);
    }
}

@keyframes char-sc-ripple {
    0% {
        opacity: 0.9;
        transform: translateZ(1px) scale(0.6);
    }
    100% {
        opacity: 0;
        transform: translateZ(1px) scale(4.2);
    }
}

@keyframes char-sc-mote {
    0% {
        opacity: 0;
        transform: translate(0, 0) scale(1.4);
    }
    15% {
        opacity: 1;
    }
    70% {
        opacity: 1;
        transform: translate(var(--x), var(--y)) scale(0.8);
    }
    100% {
        opacity: 0;
        transform: translate(calc(var(--x) * 0.9), calc(var(--y) * 1.08))
            scale(0.2);
    }
}
</style>
