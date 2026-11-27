<script setup lang="ts">
import { ref } from 'vue';

// The carried object drawn at the pointer (see useHeldTool). `grip` is the
// point of the image that sits on the pointer, in fractions of its width and
// height (the wrench's jaw); the image is turned `angle` degrees about that
// point. `turn()` plays one short twist about the grip (a bolt being turned).
// It is decoration only: the page's rest-place button carries the name.

const props = withDefaults(
    defineProps<{
        image: string;
        at: { x: number; y: number } | null;
        grip?: { x: number; y: number };
        angle?: number;
        height?: number;
    }>(),
    { grip: () => ({ x: 0.5, y: 0.5 }), angle: 0, height: 150 },
);

const art = ref<HTMLImageElement | null>(null);

function turn(degrees = 55): void {
    const el = art.value;

    if (
        !el ||
        typeof el.animate !== 'function' ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    el.animate(
        [
            { rotate: `${props.angle}deg` },
            { rotate: `${props.angle + degrees}deg`, offset: 0.45 },
            { rotate: `${props.angle}deg` },
        ],
        { duration: 420, easing: 'cubic-bezier(0.3, 0.7, 0.3, 1)' },
    );
}

defineExpose({ turn });
</script>

<template>
    <Teleport to="body">
        <div
            v-if="at"
            class="held"
            :style="{ transform: `translate(${at.x}px, ${at.y}px)` }"
            aria-hidden="true"
        >
            <img
                ref="art"
                :src="image"
                alt=""
                draggable="false"
                :style="{
                    height: `${height}px`,
                    translate: `${-grip.x * 100}% ${-grip.y * 100}%`,
                    transformOrigin: `${grip.x * 100}% ${grip.y * 100}%`,
                    rotate: `${angle}deg`,
                }"
            />
        </div>
    </Teleport>
</template>

<style scoped>
.held {
    position: fixed;
    left: 0;
    top: 0;
    z-index: 85;
    pointer-events: none;
}

.held img {
    display: block;
    width: auto;
    max-width: none;
    filter: drop-shadow(0 10px 8px #000a);
    user-select: none;
}
</style>
