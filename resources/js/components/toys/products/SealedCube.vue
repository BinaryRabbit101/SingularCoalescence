<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import StorageCube from '@/components/toys/StorageCube.vue';

// A sealed Storage Cube on the stall: something that is not ready yet. A paper
// tag on a string hangs from it over the shelf's edge with a short hint.
//
// Pointing at it (mouse or pen over it, keyboard focus, a tap) makes it react
// without opening: it rattles once, a thin line of light leaks along the seam
// under its lid and the tag swings once, then everything settles. It never
// opens and does nothing else. Under reduced motion only the seam light shows.

const props = defineProps<{
    hint: string;
    seam: string;
}>();

const stir = ref(0);
const swinging = ref(false);
let last = 0;
let swingTimer = 0;

function shake(): void {
    const now = Date.now();

    // A click also focuses the button: one reaction per touch, not two.
    if (now - last < 700) {
        return;
    }

    last = now;
    stir.value++;

    swinging.value = false;
    window.clearTimeout(swingTimer);
    requestAnimationFrame(() => {
        swinging.value = true;
        swingTimer = window.setTimeout(() => {
            swinging.value = false;
        }, 1700);
    });
}

function onPoint(event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        shake();
    }
}

onBeforeUnmount(() => window.clearTimeout(swingTimer));
</script>

<template>
    <button
        type="button"
        class="stall-sealed"
        :aria-label="`Sealed cube: ${props.hint}`"
        @pointerenter="onPoint"
        @focus="shake"
        @click="shake"
    >
        <StorageCube
            class="stall-sealed-cube"
            :open="false"
            sealed
            :stir="stir"
            :seam="seam"
        />
        <span class="stall-string" aria-hidden="true"></span>
        <span class="stall-tag-swing" :class="{ swinging }" aria-hidden="true">
            <span class="stall-tag">
                <span class="stall-tag-hole"></span>
                <span class="stall-tag-text">{{ hint }}</span>
            </span>
        </span>
    </button>
</template>

<style scoped>
/* The button is the cube's footprint on the shelf; the tag hangs below it,
   over the shelf's front lip. The stall sets the plank's sizes: --surf (its
   top as seen from above), --lip (its front) and --sink (how far back on the
   top the cubes stand). */
.stall-sealed {
    position: relative;
    display: block;
    margin-bottom: calc(var(--cube-s) * -0.13);
    border-radius: 10px;
    font: inherit;
    color: inherit;
    cursor: default;
    -webkit-tap-highlight-color: transparent;
}

.stall-sealed:focus-visible {
    outline: 2px solid #f4e3c1;
    outline-offset: 2px;
}

/* The string: from the cube's foot across the plank and down its lip. */
.stall-string {
    position: absolute;
    left: 50%;
    top: calc(100% - var(--cube-s) * 0.13);
    width: 1.5px;
    height: calc(var(--surf) - var(--sink) + var(--lip) + 3px);
    margin-left: -0.75px;
    background: linear-gradient(180deg, #8a7a62, #c9b48e);
    box-shadow: 1px 0 1px #0008;
}

/* What swings: the string below the lip and the tag, from the lip's edge. */
.stall-tag-swing {
    position: absolute;
    left: 50%;
    top: calc(
        100% - var(--cube-s) * 0.13 + var(--surf) - var(--sink) + var(--lip) +
            2px
    );
    width: 0;
    height: 0;
    transform-origin: 0 0;
    rotate: -3deg;
}

.stall-tag-swing::before {
    content: '';
    position: absolute;
    left: -0.75px;
    top: 0;
    width: 1.5px;
    height: 14px;
    background: #c9b48e;
    box-shadow: 1px 0 1px #0008;
}

/* A luggage tag of old card: clipped top corners, a reinforced hole, foxed
   edges and a soft shadow on the plank face behind it. */
.stall-tag {
    position: absolute;
    left: 0;
    top: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: var(--tag-w, 118px);
    padding: 15px 9px 9px;
    translate: -50% 0;
    clip-path: polygon(22% 0, 78% 0, 100% 16px, 100% 100%, 0 100%, 0 16px);
    background:
        radial-gradient(
            120% 80% at 50% 0%,
            transparent 55%,
            rgba(120, 82, 40, 0.28)
        ),
        radial-gradient(
            30% 40% at 85% 85%,
            rgba(150, 100, 50, 0.22),
            transparent 70%
        ),
        linear-gradient(176deg, #f1e4c6, #e2cfa6);
    filter: drop-shadow(0 6px 5px rgba(0, 0, 0, 0.55));
    color: #3b2a19;
}

.stall-tag-hole {
    position: absolute;
    top: 5px;
    left: 50%;
    width: 8px;
    height: 8px;
    margin-left: -4px;
    border-radius: 50%;
    background: #1d1712;
    box-shadow: 0 0 0 2.5px #c9a86a;
}

.stall-tag-text {
    font-size: 0.78rem;
    font-style: italic;
    font-weight: 600;
    line-height: 1.2;
    text-align: center;
    letter-spacing: 0.01em;
}

@media (prefers-reduced-motion: no-preference) {
    .stall-tag-swing.swinging {
        animation: stall-swing 1.6s cubic-bezier(0.36, 0, 0.4, 1) both;
    }
}

/* One swing, dying away, then back to its resting lean. */
@keyframes stall-swing {
    0% {
        rotate: -3deg;
    }
    14% {
        rotate: 13deg;
    }
    32% {
        rotate: -12deg;
    }
    50% {
        rotate: 6deg;
    }
    68% {
        rotate: -6deg;
    }
    84% {
        rotate: -1.5deg;
    }
    100% {
        rotate: -3deg;
    }
}
</style>
