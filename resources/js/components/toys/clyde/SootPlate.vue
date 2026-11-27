<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { ToySecret } from '@/types/toys';

// Clyde's hidden secret: a soot-black plate up in the corner of the page. Under
// the red light of his beams the outline of a drawing shows through the soot,
// and holding the beams on the plate burns the soot away from the spot they
// touch (`heat`, 0 to 1, run by the page) until the drawing is uncovered
// (`found`). `light` is where the beams land, in px from the plate's top left
// (null when they are off). Pointing at the uncovered drawing, or focusing it,
// leans in for a closer look. The page hit-tests the plate through `el`.

const props = defineProps<{
    secret: ToySecret;
    heat: number;
    found: boolean;
    light: { x: number; y: number } | null;
}>();

const emit = defineEmits<{ press: [event: MouseEvent] }>();

const plate = ref<HTMLElement | null>(null);

// Where the burn spreads from: the last point the beams touched.
const burn = ref({ x: 36, y: 48 });

watch(
    () => props.light,
    (light) => {
        const el = plate.value;
        const on =
            light &&
            el &&
            light.x >= 0 &&
            light.y >= 0 &&
            light.x <= el.clientWidth &&
            light.y <= el.clientHeight;

        if (on && !props.found) {
            burn.value = { x: light.x, y: light.y };
        }
    },
);

const vars = computed(() => {
    const light = props.light ?? { x: -400, y: -400 };

    return {
        '--lx': `${light.x}px`,
        '--ly': `${light.y}px`,
        '--bx': `${burn.value.x}px`,
        '--by': `${burn.value.y}px`,
        '--heat': props.found ? 1 : props.heat,
        // The burn starts as a pinhole and spreads faster as it heats up.
        '--burn': `${(props.found ? 1 : props.heat) ** 1.7 * 130}px`,
    };
});

defineExpose({ el: () => plate.value });
</script>

<template>
    <div class="soot-spot" :class="{ found }" :style="vars">
        <div ref="plate" class="soot-face">
            <span class="under" aria-hidden="true">
                <img
                    v-if="secret.image && !found"
                    :src="`/storage/${secret.image}`"
                    alt=""
                    draggable="false"
                />
            </span>
            <span class="soot" aria-hidden="true"></span>
            <span class="ghost" aria-hidden="true">
                <img
                    v-if="secret.image"
                    :src="`/storage/${secret.image}`"
                    alt=""
                    draggable="false"
                />
            </span>
            <span class="ember" aria-hidden="true"></span>
            <i class="rivet tl" aria-hidden="true"></i>
            <i class="rivet tr" aria-hidden="true"></i>
            <i class="rivet bl" aria-hidden="true"></i>
            <i class="rivet br" aria-hidden="true"></i>
        </div>

        <img
            v-if="found && secret.image"
            :src="`/storage/${secret.image}`"
            :alt="secret.alt"
            draggable="false"
            tabindex="0"
            class="soot-drawing"
        />
        <button
            v-else
            type="button"
            class="soot-button"
            aria-label="A soot-black plate in the corner"
            @click="emit('press', $event)"
        ></button>
    </div>
</template>

<style scoped>
.soot-spot {
    position: relative;
    z-index: 5;
    width: 72px;
    height: 96px;
    /* Clear of the fixed site header. */
    margin-top: 14px;
}

@media (max-width: 479px) {
    .soot-spot {
        width: 48px;
        height: 64px;
        margin-top: 10px;
    }
}

.soot-face {
    position: absolute;
    inset: 0;
    overflow: hidden;
    border: 1px solid #1c1c20;
    border-radius: 5px;
    background: #050506;
    box-shadow:
        0 3px 8px #000a,
        inset 0 1px 0 #ffffff0d;
}

.soot-face img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* What the soot hides: the drawing on a faint red grid. */
.under,
.soot,
.ghost,
.ember {
    position: absolute;
    inset: 0;
}

.under {
    background:
        linear-gradient(#ff3b2f14 1px, transparent 1px) 0 0 / 9px 9px,
        linear-gradient(90deg, #ff3b2f14 1px, transparent 1px) 0 0 / 9px 9px,
        #140606;
}

/* The soot: dull, uneven and nearly the colour of the wall. The burn is a
   hole in it that grows with the heat. */
.soot {
    background:
        radial-gradient(ellipse 60% 40% at 30% 25%, #1a1a1d, transparent 70%),
        radial-gradient(ellipse 50% 60% at 75% 70%, #141416, transparent 70%),
        radial-gradient(circle at 60% 35%, #0f0f11 0 6%, transparent 7%),
        linear-gradient(170deg, #121214, #0a0a0b);
    -webkit-mask-image: radial-gradient(
        circle var(--burn) at var(--bx) var(--by),
        transparent 62%,
        #000 100%
    );
    mask-image: radial-gradient(
        circle var(--burn) at var(--bx) var(--by),
        transparent 62%,
        #000 100%
    );
}

/* Under the red light, the outline of the drawing shows through the soot. */
.ghost {
    opacity: 0.32;
    -webkit-mask-image: radial-gradient(
        circle 40px at var(--lx) var(--ly),
        #000 10%,
        transparent 100%
    );
    mask-image: radial-gradient(
        circle 40px at var(--lx) var(--ly),
        #000 10%,
        transparent 100%
    );
}

.ghost img {
    filter: grayscale(1) brightness(0.9) contrast(1.6) sepia(1)
        hue-rotate(-40deg) saturate(5);
    mix-blend-mode: screen;
}

/* The glowing edge of the burn while it spreads. */
.ember {
    opacity: calc(var(--heat) * 1.4);
    background: radial-gradient(
        circle var(--burn) at var(--bx) var(--by),
        transparent 52%,
        #ff8a4a99 64%,
        #ff3b2f40 76%,
        transparent 92%
    );
}

.rivet {
    position: absolute;
    z-index: 1;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #3a3a40, #121214 70%);
    box-shadow: 0 1px 0 #ffffff10;
}

.tl {
    left: 4px;
    top: 4px;
}

.tr {
    right: 4px;
    top: 4px;
}

.bl {
    left: 4px;
    bottom: 4px;
}

.br {
    right: 4px;
    bottom: 4px;
}

.found .soot,
.found .ghost,
.found .ember {
    opacity: 0;
}

.soot-button {
    position: absolute;
    inset: 0;
    z-index: 2;
    padding: 0;
    border: 0;
    border-radius: 5px;
    background: transparent;
    cursor: crosshair;
}

.soot-button:focus-visible,
.soot-drawing:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

/* The uncovered drawing, on its grid, ready for a closer look. */
.soot-drawing {
    position: absolute;
    inset: 0;
    z-index: 2;
    width: 100%;
    height: 100%;
    object-fit: cover;
    border: 1px solid #5a1a14;
    border-radius: 5px;
    background:
        linear-gradient(#ff3b2f1c 1px, transparent 1px) 0 0 / 9px 9px,
        linear-gradient(90deg, #ff3b2f1c 1px, transparent 1px) 0 0 / 9px 9px,
        #140606;
    box-shadow:
        0 3px 10px #000a,
        0 0 16px #ff3b2f40;
    transform-origin: 100% 0;
    cursor: zoom-in;
}

.soot-drawing:hover,
.soot-drawing:focus-visible {
    z-index: 30;
    transform: scale(2.8);
    box-shadow:
        0 12px 30px #000c,
        0 0 24px #ff3b2f55;
    cursor: default;
}

@media (prefers-reduced-motion: no-preference) {
    .soot,
    .ghost,
    .ember {
        transition: opacity 0.6s;
    }

    .soot-drawing {
        animation: soot-clear 0.7s ease-out;
        transition:
            transform 0.35s cubic-bezier(0.3, 0.7, 0.3, 1),
            box-shadow 0.35s;
    }
}

@keyframes soot-clear {
    from {
        filter: brightness(2.2) saturate(0.4);
    }
}
</style>
