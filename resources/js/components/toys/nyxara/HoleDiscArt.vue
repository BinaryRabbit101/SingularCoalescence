<script setup lang="ts">
import { useId } from 'vue';

// One Hole Disc, drawn: a small matte dark disc with a violet rim and faint
// rings swirling into a dark centre. Decoration only; the button or the
// dragged copy around it carries the meaning.

withDefaults(defineProps<{ size?: number }>(), { size: 52 });

const uid = useId().replace(/[^a-zA-Z0-9_-]/g, '');
const id = (name: string): string => `disc-${uid}-${name}`;
</script>

<template>
    <svg
        viewBox="0 0 52 52"
        :width="size"
        :height="size"
        aria-hidden="true"
        focusable="false"
        class="disc-art"
    >
        <defs>
            <radialGradient :id="id('face')" cx="42%" cy="38%" r="65%">
                <stop offset="0" stop-color="#2a2540" />
                <stop offset="0.6" stop-color="#151223" />
                <stop offset="1" stop-color="#0a0912" />
            </radialGradient>
            <radialGradient :id="id('well')" cx="50%" cy="50%" r="50%">
                <stop offset="0" stop-color="#000" />
                <stop offset="0.7" stop-color="#05040a" />
                <stop offset="1" stop-color="#3b2a6e" stop-opacity="0.6" />
            </radialGradient>
        </defs>

        <circle cx="26" cy="26" r="24" :fill="`url(#${id('face')})`" />
        <circle
            cx="26"
            cy="26"
            r="23"
            fill="none"
            stroke="#8b5cf6"
            stroke-width="2.4"
        />
        <circle
            cx="26"
            cy="26"
            r="24.6"
            fill="none"
            stroke="#000"
            stroke-opacity="0.6"
            stroke-width="1"
        />
        <g fill="none" stroke="#8b5cf6" stroke-linecap="round">
            <circle
                cx="26"
                cy="26"
                r="17.5"
                stroke-opacity="0.28"
                stroke-width="1"
            />
            <circle
                cx="26"
                cy="26"
                r="12"
                stroke-opacity="0.38"
                stroke-width="1"
            />
            <path
                d="M26 9.5 C36 9.5 42.5 17 42 26 M42.5 26 C42 34 35.5 39.5 28 39 M26 15 C33 15 37.5 20 37 26.5 M26 37 C19 37 14.5 32 15 25.5 M10 26 C10.5 17.5 17 12.5 24 13"
                stroke-opacity="0.55"
                stroke-width="1.3"
            />
        </g>
        <circle cx="26" cy="26" r="6.5" :fill="`url(#${id('well')})`" />
        <ellipse
            cx="19"
            cy="15.5"
            rx="7"
            ry="3"
            fill="#ffffff"
            fill-opacity="0.06"
            transform="rotate(-30 19 15.5)"
        />
    </svg>
</template>

<style scoped>
.disc-art {
    display: block;
}
</style>
