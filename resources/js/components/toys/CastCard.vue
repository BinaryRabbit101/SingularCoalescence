<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { CardToy } from '@/types/toys';

// A home page cast card with its character's mouse-over effect (toys switch on).
// The effect plays on hover and keyboard focus only. On devices with no hover
// it plays once when the card scrolls into view, then returns to rest. Under
// prefers-reduced-motion nothing moves (all effect CSS sits in a
// no-preference media query) and the card is a plain link.

interface Character {
    id: number;
    slug: string;
    name: string;
    tagline?: string;
    profile_image?: string;
    action_image?: string;
}

const props = defineProps<{
    character: Character;
    toy?: CardToy;
}>();

// How long the play-once (no hover) run holds the effect before letting go.
const PLAY_MS: Record<string, number> = {
    merge: 3200,
    stars: 2400,
    aura: 2400,
    scan: 3600,
    glare: 1200,
};

const effect = computed(() => props.toy?.effect);
const card = ref<{ $el: HTMLElement } | null>(null);
const playing = ref(false);
let observer: IntersectionObserver | null = null;
let timer: ReturnType<typeof setTimeout> | null = null;

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

// Nyxara's aura is centred between her eyes.
const eyes = computed(() => props.toy?.eyes ?? []);
const auraCentre = computed(() => {
    if (!eyes.value.length) {
        return '50% 20%';
    }

    const x =
        eyes.value.reduce((sum, e) => sum + e.left, 0) / eyes.value.length;
    const y = eyes.value.reduce((sum, e) => sum + e.top, 0) / eyes.value.length;

    return `${x}% ${y}%`;
});

onMounted(() => {
    const el = card.value?.$el;

    if (
        !effect.value ||
        !el ||
        typeof IntersectionObserver === 'undefined' ||
        !window.matchMedia('(hover: none)').matches ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            observer?.disconnect();
            observer = null;
            playing.value = true;
            timer = setTimeout(
                () => (playing.value = false),
                PLAY_MS[effect.value ?? ''] ?? 2000,
            );
        },
        { threshold: 0.6 },
    );
    observer.observe(el);
});

onBeforeUnmount(() => {
    observer?.disconnect();

    if (timer) {
        clearTimeout(timer);
    }
});
</script>

<template>
    <Link
        ref="card"
        :href="`/characters/${character.slug}`"
        class="toy-card group overflow-hidden rounded-xl border transition-all duration-300"
        :class="[effect ? `toy-${effect}` : '', { 'is-playing': playing }]"
        style="
            border-color: rgba(255, 255, 255, 0.08);
            background: rgba(255, 255, 255, 0.02);
        "
        onmouseenter="
            this.style.borderColor = 'rgba(139,92,246,0.3)';
            this.style.transform = 'translateY(-4px)';
        "
        onmouseleave="
            this.style.borderColor = 'rgba(255,255,255,0.08)';
            this.style.transform = '';
        "
    >
        <!-- Portrait -->
        <div
            class="relative aspect-[3/4] overflow-hidden"
            style="
                background: linear-gradient(
                    160deg,
                    rgba(139, 92, 246, 0.2) 0%,
                    rgba(10, 10, 15, 1) 100%
                );
            "
        >
            <img
                v-if="portrait"
                :src="portrait"
                class="toy-base absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-500"
                :class="
                    character.action_image && !effect
                        ? 'opacity-100 group-hover:opacity-0'
                        : ''
                "
                :alt="character.name"
            />
            <img
                v-if="character.action_image && !effect"
                :src="`/storage/${character.action_image}`"
                class="absolute inset-0 h-full w-full object-cover object-top opacity-0 transition-opacity duration-500 group-hover:opacity-100"
                :alt="`${character.name} action`"
            />

            <!-- Charlotte: two copies drift a short way apart, then she is one -->
            <template v-if="effect === 'merge' && portrait">
                <img
                    :src="portrait"
                    class="toy-layer toy-twin toy-twin-a"
                    alt=""
                />
                <img
                    :src="portrait"
                    class="toy-layer toy-twin toy-twin-b"
                    alt=""
                />
                <span class="toy-layer toy-glow" aria-hidden="true"></span>
                <img
                    v-if="toy?.merged_image"
                    :src="`/storage/${toy.merged_image}`"
                    class="toy-layer toy-one"
                    alt=""
                />
            </template>

            <!-- Liam: the sky darkens and the stars come out -->
            <span
                v-if="effect === 'stars'"
                class="toy-layer layer-stars"
                aria-hidden="true"
            ></span>

            <!-- Nyxara: dark, except a warm aura round her glowing eyes -->
            <template v-if="effect === 'aura' && portrait">
                <img
                    :src="portrait"
                    class="toy-layer layer-aura"
                    :style="{
                        maskImage: `radial-gradient(ellipse 38% 21% at ${auraCentre}, #000 25%, transparent 100%)`,
                        WebkitMaskImage: `radial-gradient(ellipse 38% 21% at ${auraCentre}, #000 25%, transparent 100%)`,
                    }"
                    alt=""
                />
                <span
                    v-for="(eye, i) in eyes"
                    :key="i"
                    class="toy-dot"
                    :style="{ left: `${eye.left}%`, top: `${eye.top}%` }"
                    aria-hidden="true"
                ></span>
            </template>

            <!-- Clyde: a red scan line sweeps down and up -->
            <span
                v-if="effect === 'scan'"
                class="toy-layer layer-scan"
                aria-hidden="true"
            ></span>

            <!-- Barnabas: one streak of glare, like light on a display case -->
            <span
                v-if="effect === 'glare'"
                class="toy-layer layer-glare"
                aria-hidden="true"
            ></span>

            <div
                class="absolute inset-0"
                style="
                    background: linear-gradient(
                        to top,
                        rgba(10, 10, 15, 0.6),
                        transparent
                    );
                "
            ></div>
        </div>

        <div class="p-5">
            <h3 class="mb-1 text-lg font-bold" style="color: #e8e8f0">
                {{ character.name }}
            </h3>
            <p v-if="character.tagline" class="text-sm" style="color: #6b7280">
                {{ character.tagline }}
            </p>
        </div>
    </Link>
</template>

<style scoped>
.toy-layer {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    pointer-events: none;
    opacity: 0;
}

.toy-dot {
    position: absolute;
    width: 5.4%;
    aspect-ratio: 1.4;
    margin: -1.9% 0 0 -2.7%;
    border-radius: 50%;
    background: #ff9a1f;
    box-shadow: 0 0 12px 3px #ff9a1f;
    opacity: 0;
    pointer-events: none;
}

.layer-scan,
.layer-glare {
    inset: auto;
}

/* Effects only for people who have not asked for less motion. */
@media (prefers-reduced-motion: no-preference) {
    /* Charlotte */
    .toy-merge .toy-base {
        transition: filter 0.7s;
    }
    .toy-twin {
        mix-blend-mode: lighten;
        transition:
            transform 1.2s cubic-bezier(0.3, 0, 0.2, 1),
            opacity 0.7s;
    }
    .toy-glow {
        background: radial-gradient(
            ellipse 45% 60% at 52% 45%,
            color-mix(in srgb, #8b5cf6 55%, #f97316),
            transparent 75%
        );
        mix-blend-mode: soft-light;
        transition: opacity 1.2s 0.3s;
    }
    .toy-one {
        z-index: 2;
        transition: opacity 0.5s;
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-base {
        filter: brightness(0.12);
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-twin {
        opacity: 0.92;
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-twin-a {
        transform: translateX(-7.75%);
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-twin-b {
        transform: translateX(7.75%);
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-glow {
        opacity: 1;
    }
    .toy-merge:is(:hover, :focus-visible, .is-playing) .toy-one {
        opacity: 1;
        transition: opacity 1s 0.7s;
    }

    /* Liam */
    .toy-stars .toy-base {
        transition: filter 0.8s;
    }
    .layer-stars {
        inset: 0 0 50% 0;
        height: 50%;
        z-index: 1;
        transition: opacity 0.9s 0.3s;
        background:
            radial-gradient(circle 2px at 12% 22%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 28% 55%, #fff 98%, transparent),
            radial-gradient(circle 2.5px at 46% 14%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 63% 40%, #fff 98%, transparent),
            radial-gradient(circle 2px at 80% 18%, #fff 98%, transparent),
            radial-gradient(circle 1.5px at 90% 60%, #fff 98%, transparent);
        filter: drop-shadow(0 0 4px #fff);
    }
    .toy-stars:is(:hover, :focus-visible, .is-playing) .toy-base {
        filter: brightness(0.28) saturate(0.8);
    }
    .toy-stars:is(:hover, :focus-visible, .is-playing) .layer-stars {
        opacity: 1;
    }

    /* Nyxara */
    .toy-aura .toy-base {
        transition: filter 0.5s;
    }
    .layer-aura {
        filter: sepia(0.35) saturate(1.3);
        transition: opacity 0.7s 0.15s;
    }
    .toy-dot {
        transition: opacity 0.5s;
    }
    .toy-aura:is(:hover, :focus-visible, .is-playing) .toy-base {
        filter: brightness(0.1);
    }
    .toy-aura:is(:hover, :focus-visible, .is-playing) .layer-aura {
        opacity: 0.9;
    }
    .toy-aura:is(:hover, :focus-visible, .is-playing) .toy-dot {
        opacity: 1;
    }

    /* Clyde */
    .layer-scan {
        left: 0;
        right: 0;
        top: 0;
        width: auto;
        height: 3px;
        z-index: 1;
        background: #ff3b3b;
        box-shadow: 0 0 14px 4px #ff3b3b;
    }
    .toy-scan:is(:hover, :focus-visible, .is-playing) .layer-scan {
        opacity: 1;
        animation: toy-scan 3.6s linear infinite;
    }

    /* Barnabas */
    .layer-glare {
        top: -20%;
        bottom: -20%;
        left: 0;
        width: 38%;
        height: auto;
        z-index: 1;
        opacity: 1;
        background: linear-gradient(
            90deg,
            transparent,
            #ffffffb0 45%,
            #ffffff40 60%,
            transparent
        );
        transform: translateX(-160%) skewX(-18deg);
    }
    .toy-glare:is(:hover, :focus-visible, .is-playing) .layer-glare {
        transform: translateX(330%) skewX(-18deg);
        transition: transform 0.9s ease-out;
    }
}

@keyframes toy-scan {
    0% {
        top: 0;
    }
    50% {
        top: 100%;
    }
    100% {
        top: 0;
    }
}
</style>
