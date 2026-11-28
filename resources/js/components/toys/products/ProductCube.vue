<script setup lang="ts">
import { computed } from 'vue';
import StorageCube from '@/components/toys/StorageCube.vue';
import type { StallProduct } from '@/types/toys';

// A real product on the stall's top shelf: a Storage Cube that unfolds when
// pointed at (mouse or pen over it; a tap or keyboard focus too) and stays
// open for the visit. Its first picture, name, tagline and link form out of
// the box's light and stand above it.
//
// The cube is the button: focusing or pressing it shows the product's full
// panel under the stall (the page owns which panel is shown). The little card
// above the cube is only a sighted shortcut (its link is reachable by pointer);
// keyboards and screen readers get the same content, and more, in the panel,
// which is in the DOM from the start.

const props = defineProps<{
    product: StallProduct;
    open: boolean;
    opening: boolean;
    active: boolean;
    panelId: string;
    seam: string;
}>();

const emit = defineEmits<{
    point: [event: PointerEvent];
    select: [];
}>();

const image = computed(() =>
    props.product.images?.[0] ? `/storage/${props.product.images[0]}` : null,
);

const linkLabel = computed(() =>
    props.product.type === 'app' ? 'View App' : 'Learn More',
);
</script>

<template>
    <div
        class="stall-product"
        :class="{ open, opening, active }"
        :style="{ '--seam': seam }"
    >
        <div class="stall-item" aria-hidden="true">
            <div class="stall-item-pic">
                <img v-if="image" :src="image" alt="" draggable="false" />
                <span v-else class="stall-item-blank">{{
                    product.type === 'app' ? '📱' : '◈'
                }}</span>
            </div>
            <span class="stall-item-name">{{ product.name }}</span>
            <span v-if="product.tagline" class="stall-item-tagline">{{
                product.tagline
            }}</span>
            <a
                v-if="product.url"
                class="stall-item-link"
                :href="product.url"
                target="_blank"
                rel="noopener noreferrer"
                tabindex="-1"
                >{{ linkLabel }} <span>↗</span></a
            >
        </div>

        <button
            type="button"
            class="stall-product-cube"
            :aria-label="`Cube: ${product.name}`"
            :aria-expanded="active"
            :aria-controls="panelId"
            @pointerenter="emit('point', $event)"
            @focus="emit('select')"
            @click="emit('select')"
        >
            <StorageCube :open="open" :seam="seam" />
        </button>
    </div>
</template>

<style scoped>
.stall-product {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.stall-product-cube {
    position: relative;
    display: block;
    margin-bottom: calc(var(--cube-s) * -0.13);
    border-radius: 10px;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
}

.stall-product-cube:focus-visible {
    outline: 2px solid #f4e3c1;
    outline-offset: 2px;
}

/* What came out of the box: a small card of light standing over the open
   cube. Hidden (but laid out) until the cube is open. */
.stall-item {
    position: absolute;
    bottom: calc(var(--cube-s) * 0.8);
    left: 50%;
    z-index: 3;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
    width: var(--item-w, 168px);
    padding: 7px 7px 9px;
    translate: -50% 0;
    border: 1px solid color-mix(in srgb, var(--seam) 45%, transparent);
    border-radius: 10px;
    background:
        radial-gradient(
            120% 70% at 50% 110%,
            color-mix(in srgb, var(--seam) 28%, transparent),
            transparent 70%
        ),
        rgba(14, 12, 18, 0.9);
    box-shadow:
        0 0 22px color-mix(in srgb, var(--seam) 28%, transparent),
        0 10px 24px rgba(0, 0, 0, 0.6);
    text-align: center;
    visibility: hidden;
    opacity: 0;
    /* It stands over the top of the cube's button: a press on the card goes
       through to the cube (and its panel), only the link takes its own. */
    pointer-events: none;
}

.open .stall-item {
    visibility: visible;
    opacity: 1;
}

.active .stall-item {
    border-color: color-mix(in srgb, var(--seam) 80%, #fff);
}

.stall-item-pic {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.04);
}

.stall-item-pic img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.stall-item-blank {
    display: grid;
    height: 100%;
    place-items: center;
    font-size: 1.5rem;
    opacity: 0.3;
}

.stall-item-name {
    margin-top: 3px;
    font-size: 0.86rem;
    font-weight: 700;
    line-height: 1.15;
    color: #f2ece0;
}

.stall-item-tagline {
    font-size: 0.72rem;
    font-style: italic;
    line-height: 1.2;
    color: #b7ad9c;
}

.stall-item-link {
    pointer-events: auto;
    margin-top: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    background: linear-gradient(135deg, #8b5cf6, #f97316);
    font-size: 0.62rem;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: #fff;
}

@media (prefers-reduced-motion: no-preference) {
    /* It forms out of the cube's light: rises from the mouth as a flat bright
       sliver, opens out and the picture and words sharpen out of the glow. */
    .opening .stall-item {
        animation: stall-form 0.95s cubic-bezier(0.2, 0.8, 0.25, 1) 0.3s both;
    }

    .opening .stall-item > * {
        animation: stall-sharpen 0.7s ease-out 0.62s both;
    }
}

@keyframes stall-form {
    0% {
        opacity: 0;
        transform: translateY(calc(var(--cube-s) * 0.9)) scale(0.12, 0.04);
        filter: brightness(3) blur(3px);
    }
    35% {
        opacity: 1;
        transform: translateY(calc(var(--cube-s) * 0.3)) scale(0.85, 0.08);
        filter: brightness(2.6) blur(2px);
    }
    70% {
        transform: translateY(-4px) scale(1, 1.03);
        filter: brightness(1.4) blur(0.5px);
    }
    100% {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

@keyframes stall-sharpen {
    from {
        opacity: 0;
        filter: blur(4px);
    }
    to {
        opacity: 1;
        filter: none;
    }
}
</style>
