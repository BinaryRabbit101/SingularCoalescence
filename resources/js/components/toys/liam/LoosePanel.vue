<script setup lang="ts">
import { ref } from 'vue';
import LooseBolt from '@/components/toys/liam/LooseBolt.vue';
import type { ToySecret } from '@/types/toys';

// Liam's hidden secret: a small access panel up in the corner of the page,
// held by one good bolt and one loose one. The wrench (passed over the loose
// bolt, which the page hit-tests through `boltEl`) or a press opens it: the
// panel swings down on its good bolt and the sketch tucked behind it shows.
// Pointing at the open recess (or focusing it) leans in for a closer look.

defineProps<{
    secret: ToySecret;
    open: boolean;
}>();

const emit = defineEmits<{ open: [] }>();

const loose = ref<HTMLElement | null>(null);

defineExpose({ boltEl: () => loose.value });
</script>

<template>
    <div class="spot" :class="{ open }">
        <div class="recess">
            <img
                v-if="open && secret.image"
                :src="`/storage/${secret.image}`"
                :alt="secret.alt"
                draggable="false"
                tabindex="0"
                class="sketch"
            />
        </div>
        <button
            type="button"
            class="plate"
            :aria-label="
                open ? 'The loose panel, open' : 'A loose panel in the corner'
            "
            :aria-expanded="open"
            @click="emit('open')"
        >
            <span class="louvres" aria-hidden="true"></span>
            <span class="bolt good" aria-hidden="true">
                <LooseBolt :tight="true" class="steel" />
            </span>
            <span ref="loose" class="bolt bad" aria-hidden="true">
                <LooseBolt :tight="open" />
            </span>
        </button>
    </div>
</template>

<style scoped>
.spot {
    position: relative;
    flex-shrink: 0;
    width: 104px;
    height: 76px;
}

@media (max-width: 479px) {
    .spot {
        width: 76px;
        height: 54px;
        margin-top: -6px;
    }
}

.recess {
    position: absolute;
    inset: 0;
    border-radius: 6px;
    background: #050506;
    box-shadow:
        inset 0 4px 10px #000,
        inset 0 0 0 1px #ffffff10;
}

.sketch {
    position: absolute;
    inset: 5px;
    width: calc(100% - 10px);
    height: calc(100% - 10px);
    object-fit: cover;
    border-radius: 3px;
    box-shadow: 0 2px 6px #000a;
    transform-origin: 100% 0;
    cursor: zoom-in;
}

.sketch:hover,
.sketch:focus-visible {
    z-index: 30;
    transform: scale(2.6);
    box-shadow: 0 12px 30px #000c;
    outline: none;
    cursor: default;
}

.plate {
    position: absolute;
    inset: 0;
    z-index: 2;
    padding: 0;
    border: 1px solid #3a3d45;
    border-radius: 6px;
    background:
        linear-gradient(160deg, #ffffff14, transparent 40%),
        linear-gradient(180deg, #4a4e57, #2b2e35);
    box-shadow:
        0 3px 8px #000a,
        inset 0 1px 0 #ffffff1f;
    transform-origin: 13px 13px;
    transform: rotate(-4deg);
    cursor: pointer;
}

.plate:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

/* Vent slots: dark grooves with a lit lower lip. */
.louvres {
    position: absolute;
    inset: 24px 16px 10px;
    background: repeating-linear-gradient(
        180deg,
        #0d0e11 0 3px,
        #5d626c 3px 4px,
        transparent 4px 8px
    );
    border-radius: 2px;
    opacity: 0.85;
}

.bolt {
    position: absolute;
    top: 3px;
    width: 20px;
    height: 20px;
}

.good {
    left: 3px;
}

.bad {
    right: 3px;
    transform: translate(2px, 2px) rotate(8deg);
}

.steel :deep(.brass) {
    opacity: 0.25;
}

.open .plate {
    transform: rotate(96deg);
    pointer-events: none;
}

.spot {
    z-index: 5;
}

@media (prefers-reduced-motion: no-preference) {
    .plate {
        transition: transform 0.9s cubic-bezier(0.34, 1.4, 0.5, 1) 0.25s;
    }

    .plate:not(:disabled):hover .bad {
        animation: panel-rattle 0.3s;
    }

    .sketch {
        transition:
            transform 0.35s cubic-bezier(0.3, 0.7, 0.3, 1),
            box-shadow 0.35s;
    }
}

@keyframes panel-rattle {
    30% {
        transform: translate(2px, 2px) rotate(16deg);
    }
    70% {
        transform: translate(2px, 2px) rotate(2deg);
    }
}
</style>
