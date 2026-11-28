<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useAudioPlayer } from '@/composables/useAudioPlayer';

// The Teleportation Disc: a fixed button, bottom left, that returns to the home
// page with a short violet flash (no flash under reduced motion).

const props = withDefaults(defineProps<{ href?: string; label?: string }>(), {
    href: '/',
    label: 'Back to everyone',
});
const audio = useAudioPlayer();

function flash(): void {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // On <body>, not in this component, so it outlives the page change.
    const el = document.createElement('div');
    el.setAttribute('aria-hidden', 'true');
    Object.assign(el.style, {
        position: 'fixed',
        inset: '0',
        zIndex: '80',
        background: '#8b5cf6',
        pointerEvents: 'none',
        opacity: '0',
    });
    document.body.appendChild(el);

    if (typeof el.animate !== 'function') {
        el.remove();

        return;
    }

    el.animate([{ opacity: 0.5 }, { opacity: 0 }], {
        duration: 450,
        easing: 'ease-out',
    }).onfinish = () => el.remove();
}

function go(): void {
    flash();
    router.visit(props.href);
}
</script>

<template>
    <button
        type="button"
        class="disc"
        :class="{ 'above-player': audio.started }"
        @click="go"
    >
        <i aria-hidden="true"></i>
        <span class="label">{{ label }}</span>
    </button>
</template>

<style scoped>
.disc {
    position: fixed;
    z-index: 40;
    left: max(16px, env(safe-area-inset-left, 0px));
    bottom: calc(14px + env(safe-area-inset-bottom, 0px));
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 16px 6px 6px;
    border: 1px solid #2a2838;
    border-radius: 999px;
    background: color-mix(in srgb, #0a0a0f 88%, transparent);
    color: #e8e8f0;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
}

.disc.above-player {
    bottom: calc(94px + env(safe-area-inset-bottom, 0px));
}

.disc:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.disc i {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border: 2px solid #8b5cf6;
    border-radius: 50%;
    background: radial-gradient(
        circle,
        #f97316 0 14%,
        transparent 16% 44%,
        color-mix(in srgb, #8b5cf6 45%, transparent) 46% 60%,
        transparent 62%
    );
    box-shadow: 0 0 18px #8b5cf6;
}

/* On a phone the gold collection button needs the room: show just the disc,
   keeping the words for screen readers. */
@media (max-width: 479px) {
    .disc {
        padding: 6px;
    }

    .label {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
    }
}
</style>
