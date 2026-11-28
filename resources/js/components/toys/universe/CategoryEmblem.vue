<script setup lang="ts">
import type { UniverseCategory } from '@/types/toys';

// A small line emblem for a universe category, drawn in currentColor:
// a banner for factions, a ringed world for locations, a nut with a lit core
// for technology, and a four-point star for "All". Always decorative; the
// words beside it carry the meaning.
defineProps<{ kind: UniverseCategory | 'all' }>();
</script>

<template>
    <svg
        class="uni-emblem"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        focusable="false"
    >
        <template v-if="kind === 'faction'">
            <path d="M6 3.5h12v12.2L12 20.5l-6-4.8z" />
            <path d="M9 8.2 12 11l3-2.8" />
            <path d="M9 12.2 12 15l3-2.8" opacity="0.55" />
        </template>
        <template v-else-if="kind === 'location'">
            <circle cx="12" cy="12" r="5.2" />
            <path
                d="M3.2 15.4c-1-1.7 2.6-4.3 8-5.8s9.9-1.4 10.6.4c.5 1.4-1.6 3.2-5 4.6"
            />
            <path d="M9.3 9.8c1.4.2 2.6 1 3.3 2.2" opacity="0.55" />
        </template>
        <template v-else-if="kind === 'tech'">
            <path d="M12 2.8 20 7.4v9.2l-8 4.6-8-4.6V7.4z" />
            <circle cx="12" cy="12" r="3.1" />
            <circle cx="12" cy="12" r="0.9" fill="currentColor" stroke="none" />
        </template>
        <template v-else>
            <path
                d="M12 2.5c.7 4.6 2.4 6.8 7 9.5-4.6 2.7-6.3 4.9-7 9.5-.7-4.6-2.4-6.8-7-9.5 4.6-2.7 6.3-4.9 7-9.5z"
            />
            <circle cx="12" cy="12" r="1.3" fill="currentColor" stroke="none" />
        </template>
    </svg>
</template>

<style>
.uni-emblem {
    display: block;
    width: 1em;
    height: 1em;
    flex-shrink: 0;
}
</style>
