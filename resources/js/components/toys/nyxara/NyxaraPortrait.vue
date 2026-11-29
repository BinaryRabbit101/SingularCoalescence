<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { EyePoint, HoleDisc, HolePoint as Hole } from '@/types/toys';

// Nyxara's portrait in the dark: only her eyes glow and the pupils follow the
// pointer; moving over it works as a torch. A finger dragged on it moves the
// torch and never scrolls (touch-action none; the page scrolls from the
// gutters beside the portrait, see ToyHero). `lit` shows the whole painting.
// When a Hole Disc is on the painting (`hole`, placed and dragged by the page),
// one round hole shows the picture behind the painting, aligned to the same
// frame. The hole itself can be grabbed to drag the disc again (`grab`).
// `target` marks the frame as the place to drop a disc that is being carried;
// `holeAway` hides the hole while its disc is dragged off the painting.
// Before the page is interactive (no scripts) the painting simply shows lit.

defineProps<{
    image: string;
    alt: string;
    eyes: EyePoint[];
    lit: boolean;
    target: boolean;
    hole: Hole | null;
    holeAway: boolean;
    holeDisc: HoleDisc | null;
}>();

const emit = defineEmits<{ grab: [event: PointerEvent] }>();

// The hole is 30% of the frame's width across; the frame is 3:4.
const HOLE_W = 30;
const HOLE_H = (HOLE_W * 3) / 4;

const ready = ref(false);
const frame = ref<HTMLElement | null>(null);
const eyeEls = ref<HTMLElement[]>([]);
let frameRequest = 0;
let pointer: { x: number; y: number } | null = null;

function look(): void {
    frameRequest = 0;

    if (!pointer) {
        return;
    }

    for (const eye of eyeEls.value) {
        const r = eye.getBoundingClientRect();
        const dx = pointer.x - (r.left + r.width / 2);
        const dy = pointer.y - (r.top + r.height / 2);
        const d = Math.hypot(dx, dy) || 1;
        const pull = Math.min(1, d / 160);
        eye.style.setProperty('--ex', `${((dx / d) * 150 * pull).toFixed(0)}%`);
        eye.style.setProperty('--ey', `${((dy / d) * 12 * pull).toFixed(0)}%`);
    }
}

function onWindowPointer(event: PointerEvent): void {
    pointer = { x: event.clientX, y: event.clientY };

    if (!frameRequest) {
        frameRequest = requestAnimationFrame(look);
    }
}

/** Move the torch light on the dark painting to a point on screen. */
function pointAt(x: number, y: number): void {
    const el = frame.value;

    if (!el) {
        return;
    }

    const r = el.getBoundingClientRect();
    el.style.setProperty('--mx', `${x - r.left}px`);
    el.style.setProperty('--my', `${y - r.top}px`);
}

function onMove(event: PointerEvent): void {
    pointAt(event.clientX, event.clientY);
}

function onDown(event: PointerEvent): void {
    pointAt(event.clientX, event.clientY);
    onWindowPointer(event);
}

/** The frame's box on screen, for the page to tell when a disc is over it. */
function rect(): DOMRect | null {
    return frame.value?.getBoundingClientRect() ?? null;
}

defineExpose({ rect, pointAt });

// Place the behind picture inside a hole so it lines up with the frame.
function behindStyle(at: Hole): Record<string, string> {
    return {
        width: `${(100 / HOLE_W) * 100}%`,
        height: `${(100 / HOLE_H) * 100}%`,
        left: `${(-(at.x - HOLE_W / 2) / HOLE_W) * 100}%`,
        top: `${(-(at.y - HOLE_H / 2) / HOLE_H) * 100}%`,
    };
}

onMounted(() => {
    ready.value = true;
    window.addEventListener('pointermove', onWindowPointer, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('pointermove', onWindowPointer);

    if (frameRequest) {
        cancelAnimationFrame(frameRequest);
    }
});
</script>

<template>
    <div
        ref="frame"
        class="frame"
        :class="{ day: lit || !ready, target }"
        @pointermove="onMove"
        @pointerdown="onDown"
    >
        <img class="dark" :src="image" alt="" draggable="false" />
        <img class="lit" :src="image" :alt="alt" draggable="false" />

        <div
            v-if="hole && holeDisc"
            class="hole"
            :class="{ away: holeAway }"
            :style="{
                left: `${hole.x}%`,
                top: `${hole.y}%`,
                width: `${HOLE_W}%`,
                height: `${HOLE_H}%`,
            }"
            @pointerdown="emit('grab', $event)"
        >
            <img
                :src="`/storage/${holeDisc.image}`"
                :alt="holeDisc.alt"
                :style="behindStyle(hole)"
                draggable="false"
            />
        </div>

        <span
            v-for="(eye, i) in eyes"
            :key="i"
            ref="eyeEls"
            class="eyeball"
            :style="{ left: `${eye.left}%`, top: `${eye.top}%` }"
            aria-hidden="true"
        ></span>
    </div>
</template>

<style scoped>
.frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 1px solid #2a2838;
    border-radius: 12px;
    background: #000;
    touch-action: none;
    cursor: crosshair;
    user-select: none;
    -webkit-user-select: none;
}

.frame.target {
    box-shadow: 0 0 0 2px #8b5cf6;
}

.frame > img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}

.dark {
    filter: brightness(0.07);
}

.lit {
    -webkit-mask-image: radial-gradient(
        circle 95px at var(--mx, -200px) var(--my, -200px),
        #000 35%,
        transparent 100%
    );
    mask-image: radial-gradient(
        circle 95px at var(--mx, -200px) var(--my, -200px),
        #000 35%,
        transparent 100%
    );
}

.frame.day .lit {
    -webkit-mask-image: none;
    mask-image: none;
}

.eyeball {
    position: absolute;
    width: 5.6%;
    aspect-ratio: 1.4;
    margin: -2% 0 0 -2.8%;
    overflow: hidden;
    border-radius: 50%;
    background: radial-gradient(circle, #ffd27a, #ff9a1f 60%);
    box-shadow: 0 0 18px 5px #ff9a1f;
    transition: opacity 0.4s;
    pointer-events: none;
}

.eyeball::after {
    content: '';
    position: absolute;
    left: 42%;
    top: 8%;
    width: 16%;
    height: 84%;
    border-radius: 50%;
    background: #120700;
    transform: translate(var(--ex, 0%), var(--ey, 0%));
}

.frame.day .eyeball {
    opacity: 0;
}

.hole {
    position: absolute;
    z-index: 1;
    overflow: hidden;
    transform: translate(-50%, -50%);
    border-radius: 50%;
    box-shadow:
        0 0 0 2px #8b5cf6,
        0 0 14px 2px #8b5cf666;
    /* The hole is the disc: grab it to drag again. Only here, so the rest of
       the painting still lets the page scroll. */
    touch-action: none;
    cursor: grab;
}

.hole:active {
    cursor: grabbing;
}

.hole.away {
    opacity: 0;
}

.hole::after {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 50%;
    box-shadow:
        inset 0 0 0 4px #000,
        inset 0 0 18px 8px #0009;
}

.hole img {
    position: absolute;
    max-width: none;
    object-fit: cover;
}

.eyeball {
    z-index: 2;
}

@media (prefers-reduced-motion: no-preference) {
    .eyeball {
        animation: eye-blink 6.5s infinite;
    }

    .eyeball::after {
        transition: transform 0.12s;
    }

    .hole {
        animation: hole-bore 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
        transition: opacity 0.15s;
    }
}

@keyframes eye-blink {
    0%,
    94%,
    100% {
        transform: none;
    }
    97% {
        transform: scaleY(0.08);
    }
}

@keyframes hole-bore {
    from {
        transform: translate(-50%, -50%) scale(0) rotate(-180deg);
    }
}
</style>
