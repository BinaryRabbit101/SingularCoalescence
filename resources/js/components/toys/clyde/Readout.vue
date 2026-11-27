<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

// A fact line printed out like a status readout: the characters appear one
// after another behind a small block cursor. The rest of the line is already
// there, only transparent, so the card never changes size and a screen reader
// always gets the whole line. With `print` off it simply shows the line.

const props = defineProps<{
    text: string;
    print: boolean;
}>();

// The whole line prints in about this long, however long it is.
const TOTAL_MS = 1100;
const MAX_STEP_MS = 32;

const shown = ref(props.print ? 0 : props.text.length);
let timer = 0;

onMounted(() => {
    if (shown.value >= props.text.length) {
        return;
    }

    const step = Math.min(MAX_STEP_MS, TOTAL_MS / props.text.length);
    const started = performance.now();

    timer = window.setInterval(() => {
        shown.value = Math.min(
            props.text.length,
            Math.floor((performance.now() - started) / step) + 1,
        );

        if (shown.value >= props.text.length) {
            window.clearInterval(timer);
            timer = 0;
        }
    }, step);
});

onBeforeUnmount(() => {
    if (timer) {
        window.clearInterval(timer);
    }
});
</script>

<template>
    <span class="readout" :class="{ printing: shown < text.length }"
        ><span class="ink">{{ text.slice(0, shown) }}</span
        ><span class="cursor" aria-hidden="true"></span
        ><span class="rest">{{ text.slice(shown) }}</span></span
    >
</template>

<style scoped>
.rest {
    color: transparent;
}

.cursor {
    display: none;
}

/* Takes no room, so the line never reflows while it prints. */
.printing .cursor {
    position: relative;
    display: inline-block;
    width: 0;
    height: 1em;
    vertical-align: -0.15em;
}

.printing .cursor::after {
    content: '';
    position: absolute;
    left: 1px;
    top: 0;
    width: 0.5em;
    height: 1em;
    background: #ff4d4d;
    box-shadow: 0 0 6px #ff3b3b;
}
</style>
