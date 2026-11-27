<script setup lang="ts">
// One of Charlotte's Teleportation Discs: "small adhesive discs carried by
// both bodies; when both are activated simultaneously they create an instant
// bridge". A real button stuck flat on the page: a brushed steel rim, a lit
// ring in its body's colour and a dished centre. Its twin is the other colour.
// Pointing at it spins the ring up and shows the twin's colour deep in the
// dish (the bridge waiting). The page does the crossing itself.

defineProps<{
    color: string;
    twin: string;
    label: string;
    caption: string;
}>();

const emit = defineEmits<{ go: [event: MouseEvent] }>();
</script>

<template>
    <button
        type="button"
        class="char-td"
        :style="{ '--c': color, '--t': twin }"
        :aria-label="label"
        @click="emit('go', $event)"
    >
        <span class="char-td-disc" aria-hidden="true">
            <i class="char-td-ring"></i>
            <i class="char-td-dish"></i>
            <i class="char-td-core"></i>
            <i class="char-td-sheen"></i>
        </span>
        <span class="char-td-cap" aria-hidden="true">{{ caption }}</span>
    </button>
</template>

<style scoped>
.char-td {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 4px 6px 4px 4px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: #b9b4c8;
    font: inherit;
    cursor: pointer;
}

.char-td:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.char-td-disc {
    position: relative;
    display: block;
    flex-shrink: 0;
    width: 54px;
    height: 54px;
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

.char-td-disc i {
    position: absolute;
    border-radius: 50%;
}

/* The lit ring: a bright arc chasing round a dimmer track. */
.char-td-ring {
    inset: 5px;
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
    inset: 12px;
    background:
        repeating-radial-gradient(circle, #ffffff0a 0 1px, transparent 1px 4px),
        radial-gradient(circle at 40% 35%, #2c2c34, #0b0b0e 70%);
    box-shadow:
        inset 0 3px 6px #000,
        inset 0 -1px 0 #ffffff1c;
}

/* Deep in the dish: its own colour, and the twin's when it is ready. */
.char-td-core {
    inset: 21px;
    background: radial-gradient(
        circle,
        #fff 0 12%,
        var(--c) 30%,
        transparent 72%
    );
    opacity: 0.85;
}

.char-td-sheen {
    inset: 0;
    background: linear-gradient(150deg, #ffffff40, transparent 35%);
    pointer-events: none;
}

.char-td-cap {
    font-size: 0.72rem;
    letter-spacing: 0.12em;
    text-transform: uppercase;
}

.char-td:hover .char-td-core,
.char-td:focus-visible .char-td-core {
    background: radial-gradient(
        circle,
        #fff 0 10%,
        var(--t) 28%,
        color-mix(in srgb, var(--c) 60%, transparent) 50%,
        transparent 74%
    );
    opacity: 1;
}

.char-td:hover .char-td-cap,
.char-td:focus-visible .char-td-cap {
    color: color-mix(in srgb, var(--c) 70%, #fff);
}

@media (prefers-reduced-motion: no-preference) {
    .char-td-ring {
        animation: char-td-spin 6s linear infinite;
    }

    .char-td:hover .char-td-ring,
    .char-td:focus-visible .char-td-ring {
        animation-duration: 0.7s;
    }

    .char-td-disc {
        transition: transform 0.2s cubic-bezier(0.3, 1.6, 0.5, 1);
    }

    .char-td:hover .char-td-disc {
        transform: scale(1.06);
    }

    .char-td:active .char-td-disc {
        transform: scale(0.94);
    }
}

@keyframes char-td-spin {
    to {
        rotate: 1turn;
    }
}
</style>
