<script setup lang="ts">
import CharacterSlice from '@/components/toys/CharacterSlice.vue';
import type { CharactersToys } from '@/types/toys';

// The /characters select screen (toys switch on): the cast stands side by side
// as tall slices, like picking a fighter. Pointing at (or keyboard-focusing) a
// slice widens it, dims the others, shows its tagline and plays that
// character's home card effect. On a phone the slices are stacked bands with
// everything shown; a tap is a plain link. Under reduced motion it is a still
// row (or stack) of five links with every name and tagline visible.

interface Character {
    id: number;
    slug: string;
    name: string;
    tagline?: string;
    profile_image?: string;
}

defineProps<{
    characters: Character[];
    toys: CharactersToys;
}>();
</script>

<template>
    <div class="cs-row">
        <CharacterSlice
            v-for="character in characters"
            :key="character.id"
            :character="character"
            :slice="toys.slices[character.slug]"
        />
    </div>
</template>

<style scoped>
.cs-row {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

@media (min-width: 768px) {
    .cs-row {
        flex-direction: row;
        gap: 0;
        height: clamp(420px, 70vh, 760px);
        /* Each slice pads itself 4px a side, so the pointer never falls into
           a gap between two of them. */
        margin: 0 -4px;
    }
}

/* The others step back while one is pointed at. */
@media (min-width: 768px) and (prefers-reduced-motion: no-preference) {
    .cs-row:has(> .cs-slice:is(:hover, :focus-visible))
        > .cs-slice:not(:hover, :focus-visible) {
        filter: brightness(0.5) saturate(0.55);
    }
}
</style>
