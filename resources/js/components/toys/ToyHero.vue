<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

// The top of a character toy page, the part a visitor must understand at a
// glance: back link, portrait (slot), name, tagline, the page's objects
// (`tools` slot), a polite live hint line and the Subject File. Colours come
// from CSS variables the page sets: --toy-accent (eyebrows, file edge),
// --toy-name-from / --toy-name-to (the name's gradient), --toy-hint.
// The `corner` slot sits at the far end of the back-link row, out of the flow
// (it does not push the hero down), for small things like a hidden panel.

defineProps<{
    name: string;
    tagline?: string;
    description?: string;
    hint?: string;
}>();
</script>

<template>
    <div class="hero">
        <div class="top">
            <Link href="/characters" class="back">
                <span aria-hidden="true">‹</span> All Characters
            </Link>
            <div v-if="$slots.corner" class="corner">
                <slot name="corner" />
            </div>
        </div>

        <div class="who">
            <div class="portrait"><slot name="portrait" /></div>
            <div>
                <p class="eyebrow">Character</p>
                <h1 class="name">{{ name }}</h1>
                <p v-if="tagline" class="lead">{{ tagline }}</p>
                <slot name="tools" />
                <p v-if="hint !== undefined" class="hint" aria-live="polite">
                    {{ hint }}
                </p>
                <div v-if="description" class="file">
                    <h2 class="eyebrow">Subject File</h2>
                    <p>{{ description }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.hero {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.top {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 24px;
}

.corner {
    position: absolute;
    right: 0;
    top: -6px;
    z-index: 5;
}

.back {
    color: #6b7280;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.back:hover,
.back:focus-visible {
    color: var(--toy-accent, #a78bfa);
}

.who {
    display: grid;
    grid-template-columns: minmax(0, 380px) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}

@media (max-width: 700px) {
    .who {
        grid-template-columns: minmax(0, 1fr);
    }
}

.portrait {
    min-width: 0;
}

/* Interactive portraits take every finger drag (touch-action none), so on a
   phone they stop short of the edges and leave gutters the page scrolls by. */
@media (max-width: 700px) {
    .portrait {
        width: 78%;
        margin-inline: auto;
    }
}

.eyebrow {
    margin: 0 0 10px;
    color: var(--toy-accent, #8b5cf6);
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

.name {
    margin: 4px 0 8px;
    background: linear-gradient(
        90deg,
        var(--toy-name-from, #8b5cf6),
        var(--toy-name-to, #f97316)
    );
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    width: fit-content;
    font-size: clamp(2.2rem, 9vw, 3.6rem);
    font-weight: 800;
    line-height: 1.05;
}

.lead {
    margin: 0 0 14px;
    color: #e8e8f0;
    font-size: 1.1rem;
}

.hint {
    min-height: 1.5em;
    margin: 10px 0 0;
    color: var(--toy-hint, #ff9a1f);
    font-size: 0.82rem;
}

.file {
    margin-top: 20px;
    padding: 16px;
    border-left: 4px solid var(--toy-accent, #8b5cf6);
    border-radius: 12px;
    background: color-mix(in srgb, var(--toy-accent, #8b5cf6) 5%, transparent);
}

.file p {
    margin: 0;
    color: #a3a3ad;
    line-height: 1.65;
    white-space: pre-wrap;
}
</style>
