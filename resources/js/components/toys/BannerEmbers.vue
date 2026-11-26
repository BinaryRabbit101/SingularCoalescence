<script setup lang="ts">
import { onMounted, ref } from 'vue';

// Small orange embers drifting up the storytime banner. Decorative only:
// hidden from assistive tech and never drawn under prefers-reduced-motion.

interface Ember {
    left: string;
    dx: string;
    duration: string;
    delay: string;
}

const COUNT = 14;
const embers = ref<Ember[]>([]);

// Built after mount so the random spread never differs between server and client.
onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    embers.value = Array.from({ length: COUNT }, () => ({
        left: `${5 + Math.random() * 90}%`,
        dx: `${Math.random() * 80 - 40}px`,
        duration: `${5 + Math.random() * 6}s`,
        delay: `${-Math.random() * 10}s`,
    }));
});
</script>

<template>
    <div class="embers" aria-hidden="true">
        <span
            v-for="(ember, i) in embers"
            :key="i"
            class="ember"
            :style="{
                left: ember.left,
                '--dx': ember.dx,
                animationDuration: ember.duration,
                animationDelay: ember.delay,
            }"
        ></span>
    </div>
</template>

<style scoped>
.embers {
    position: absolute;
    inset: 0 0 auto 0;
    aspect-ratio: 21 / 9;
    overflow: hidden;
    border-radius: 0.75rem;
    pointer-events: none;
}

.ember {
    position: absolute;
    bottom: -8px;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #f97316;
    box-shadow: 0 0 8px #f97316;
    opacity: 0;
    animation: ember-rise linear infinite;
}

@keyframes ember-rise {
    10% {
        opacity: 0.9;
    }
    100% {
        transform: translate(var(--dx), -420px);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ember {
        display: none;
    }
}
</style>
