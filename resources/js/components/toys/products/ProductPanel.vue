<script setup lang="ts">
import { computed, ref } from 'vue';
import type { StallProduct } from '@/types/toys';

// Everything the plain /products page shows for one product: its picture
// gallery (previous / next and dots), type, name, tagline, description and
// link. Always in the DOM so screen readers have every product from the
// start; `shown` false keeps it readable to them but off screen (the stall
// shows one panel at a time), and then nothing in it takes keyboard focus.

const props = defineProps<{
    product: StallProduct;
    shown: boolean;
}>();

const index = ref(0);

const images = computed(() => props.product.images ?? []);

const current = computed(() =>
    images.value[index.value] ? `/storage/${images.value[index.value]}` : null,
);

function step(by: number): void {
    const len = images.value.length;

    if (len) {
        index.value = (index.value + by + len) % len;
    }
}
</script>

<template>
    <article class="stall-panel" :class="{ 'stall-panel-off': !shown }">
        <div class="stall-panel-pic">
            <img
                v-if="current"
                :src="current"
                :alt="
                    images.length > 1
                        ? `${product.name}, picture ${index + 1} of ${images.length}`
                        : product.name
                "
            />
            <div v-else class="stall-panel-blank" aria-hidden="true">
                {{ product.type === 'app' ? '📱' : '◈' }}
            </div>

            <template v-if="shown && images.length > 1">
                <button
                    type="button"
                    class="stall-panel-step stall-panel-prev"
                    :aria-label="`Previous picture of ${product.name}`"
                    @click="step(-1)"
                >
                    ‹
                </button>
                <button
                    type="button"
                    class="stall-panel-step stall-panel-next"
                    :aria-label="`Next picture of ${product.name}`"
                    @click="step(1)"
                >
                    ›
                </button>
                <div class="stall-panel-dots" aria-hidden="true">
                    <i
                        v-for="(_, i) in images"
                        :key="i"
                        :class="{ on: i === index }"
                    ></i>
                </div>
            </template>

            <span
                class="stall-panel-type"
                :class="{ app: product.type === 'app' }"
                >{{ product.type }}</span
            >
        </div>

        <div class="stall-panel-info">
            <h2 class="stall-panel-name">{{ product.name }}</h2>
            <p v-if="product.tagline" class="stall-panel-tagline">
                {{ product.tagline }}
            </p>
            <div class="stall-panel-rule" aria-hidden="true"></div>
            <p v-if="product.description" class="stall-panel-description">
                {{ product.description }}
            </p>
            <a
                v-if="product.url"
                class="stall-panel-link"
                :href="product.url"
                target="_blank"
                rel="noopener noreferrer"
                :tabindex="shown ? undefined : -1"
            >
                {{ product.type === 'app' ? 'View App' : 'Learn More' }}
                <span aria-hidden="true">↗</span>
            </a>
        </div>
    </article>
</template>

<style scoped>
.stall-panel {
    display: grid;
    gap: 28px;
    padding: 22px;
    border: 1px solid rgba(244, 227, 193, 0.14);
    border-radius: 16px;
    background:
        radial-gradient(
            90% 60% at 0% 0%,
            rgba(249, 115, 22, 0.08),
            transparent 70%
        ),
        radial-gradient(
            70% 60% at 100% 100%,
            rgba(45, 212, 191, 0.07),
            transparent 70%
        ),
        rgba(13, 13, 19, 0.92);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
}

@media (min-width: 1024px) {
    .stall-panel {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        align-items: center;
        gap: 40px;
        padding: 28px;
    }
}

/* Off screen but still read (the same as Tailwind's sr-only). */
.stall-panel-off {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
    border: 0;
}

.stall-panel-pic {
    position: relative;
    overflow: hidden;
    aspect-ratio: 16 / 10;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.03);
}

.stall-panel-pic img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.stall-panel-blank {
    display: grid;
    height: 100%;
    place-items: center;
    font-size: 2.25rem;
    opacity: 0.2;
}

.stall-panel-step {
    position: absolute;
    top: 50%;
    display: grid;
    width: 40px;
    height: 40px;
    margin-top: -20px;
    place-items: center;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    font-size: 1.1rem;
    color: #fff;
}

.stall-panel-step:focus-visible {
    outline: 2px solid #f4e3c1;
    outline-offset: 2px;
}

.stall-panel-prev {
    left: 10px;
}

.stall-panel-next {
    right: 10px;
}

.stall-panel-dots {
    position: absolute;
    bottom: 12px;
    left: 50%;
    display: flex;
    gap: 6px;
    translate: -50% 0;
}

.stall-panel-dots i {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.3);
}

.stall-panel-dots i.on {
    width: 16px;
    background: #8b5cf6;
}

.stall-panel-type {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 1px 8px;
    border: 1px solid rgba(139, 92, 246, 0.4);
    border-radius: 4px;
    background: rgba(10, 10, 15, 0.7);
    backdrop-filter: blur(4px);
    font-family: ui-monospace, monospace;
    font-size: 0.75rem;
    text-transform: capitalize;
    color: #8b5cf6;
}

.stall-panel-type.app {
    border-color: rgba(249, 115, 22, 0.4);
    color: #f97316;
}

.stall-panel-name {
    margin-bottom: 6px;
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.15;
    color: #e8e8f0;
}

.stall-panel-tagline {
    margin-bottom: 18px;
    font-size: 1.05rem;
    font-style: italic;
    color: #9a927f;
}

.stall-panel-rule {
    width: 48px;
    height: 1px;
    margin-bottom: 18px;
    background: linear-gradient(90deg, #8b5cf6, #f97316);
}

.stall-panel-description {
    margin-bottom: 24px;
    line-height: 1.65;
    white-space: pre-wrap;
    color: #a3a3ad;
}

.stall-panel-link {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 12px 24px;
    border-radius: 4px;
    background: linear-gradient(135deg, #8b5cf6, #f97316);
    font-size: 0.875rem;
    font-weight: 500;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #fff;
}

.stall-panel-link:focus-visible {
    outline: 2px solid #f4e3c1;
    outline-offset: 3px;
}
</style>
