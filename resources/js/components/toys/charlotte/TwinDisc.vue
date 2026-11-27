<script setup lang="ts">
// One of Charlotte's Teleportation Discs: "small adhesive discs carried by
// both bodies; when both are activated simultaneously they create an instant
// bridge". Only the picture of it: a brushed steel rim, a lit ring in its
// body's colour and a dished centre with the twin's colour deep inside. It
// fills whatever box it is put in (the tray, the carried disc, the disc lying
// on her portrait's floor); the page makes the buttons and handles.

defineProps<{
    color: string;
    twin: string;
}>();
</script>

<template>
    <span
        class="char-td"
        :style="{ '--c': color, '--t': twin }"
        aria-hidden="true"
    >
        <i class="char-td-ring"></i>
        <i class="char-td-dish"></i>
        <i class="char-td-core"></i>
        <i class="char-td-sheen"></i>
    </span>
</template>

<style scoped>
.char-td {
    position: relative;
    display: block;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    /* Brushed steel rim, stuck down: a hard shadow right under it. */
    background:
        repeating-conic-gradient(
            from 10deg,
            #ffffff08 0 4deg,
            #00000010 4deg 9deg
        ),
        linear-gradient(145deg, #8d8e98, #3b3c44 45%, #1b1b20 75%, #5b5c66);
    box-shadow:
        0 2px 0 #000,
        0 6px 14px #000b,
        0 0 18px color-mix(in srgb, var(--c) 35%, transparent);
}

.char-td i {
    position: absolute;
    border-radius: 50%;
}

/* The lit ring: a bright arc chasing round a dimmer track. */
.char-td-ring {
    inset: 9%;
    background: conic-gradient(
        from 0deg,
        var(--c),
        color-mix(in srgb, var(--c) 30%, #000) 30%,
        color-mix(in srgb, var(--c) 55%, #000) 60%,
        #fff 92%,
        var(--c)
    );
    -webkit-mask: radial-gradient(
        circle,
        transparent 62%,
        #000 64% 99%,
        transparent 100%
    );
    mask: radial-gradient(
        circle,
        transparent 62%,
        #000 64% 99%,
        transparent 100%
    );
    filter: drop-shadow(0 0 3px var(--c));
}

/* The dished centre, with fine grooves. */
.char-td-dish {
    inset: 22%;
    background:
        repeating-radial-gradient(circle, #ffffff0a 0 1px, transparent 1px 4px),
        radial-gradient(circle at 40% 35%, #2c2c34, #0b0b0e 70%);
    box-shadow:
        inset 0 3px 6px #000,
        inset 0 -1px 0 #ffffff1c;
}

/* Deep in the dish: its own colour with the twin's waiting in the middle. */
.char-td-core {
    inset: 36%;
    background: radial-gradient(
        circle,
        #fff 0 10%,
        var(--t) 28%,
        color-mix(in srgb, var(--c) 60%, transparent) 50%,
        transparent 74%
    );
}

.char-td-sheen {
    inset: 0;
    background: linear-gradient(150deg, #ffffff40, transparent 35%);
}

@media (prefers-reduced-motion: no-preference) {
    .char-td-ring {
        animation: char-td-spin 6s linear infinite;
    }
}

@keyframes char-td-spin {
    to {
        rotate: 1turn;
    }
}
</style>
