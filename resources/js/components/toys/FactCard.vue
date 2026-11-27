<script setup lang="ts">
// The shell of a fact card that a toy reveals (Liam's bolts, and the pages
// after his). It is a real button whose accessible name is the fact itself, so
// keyboards and screen readers have every line from the start; sighted
// visitors see the `cover` slot until the page opens it. The `hardware` slot
// is decoration that stays in both states (a bolt, a scan line, a glass case).
//
// The card does not decide anything: it reports `point` (the pointer came
// onto it, mouse or touch) and `press` (click, tap, Enter or Space) and the
// page chooses what reveals it. Style it from the page with :deep(.fact).
// The optional `line` slot draws the open line itself (Clyde's readout); it
// must keep the whole text in the DOM so the accessible name stays complete.

defineProps<{
    text: string;
    open: boolean;
}>();

const emit = defineEmits<{
    point: [event: PointerEvent];
    press: [event: MouseEvent];
}>();
</script>

<template>
    <button
        type="button"
        class="fact"
        :class="{ open }"
        @pointerenter="emit('point', $event)"
        @click="emit('press', $event)"
    >
        <span class="hardware" aria-hidden="true"
            ><slot name="hardware"
        /></span>
        <span v-if="open" class="line"
            ><slot name="line">{{ text }}</slot></span
        >
        <template v-else>
            <span class="sr-only">{{ text }}</span>
            <span class="cover" aria-hidden="true"><slot name="cover" /></span>
        </template>
    </button>
</template>

<style scoped>
.fact {
    position: relative;
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    text-align: left;
    font: inherit;
    color: inherit;
}

.fact:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.line {
    overflow-wrap: anywhere;
}
</style>
