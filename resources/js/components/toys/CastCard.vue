<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ToyPortrait from '@/components/toys/ToyPortrait.vue';
import { usePlayOnView } from '@/components/toys/usePlayOnView';
import type { CardToy } from '@/types/toys';

// A home page cast card with its character's mouse-over effect (toys switch on).
// The effect plays on hover and keyboard focus only. On devices with no hover
// one card at a time (the one nearest the screen's middle) plays while it is
// the spotlight, then returns to rest. Under
// prefers-reduced-motion nothing moves (all effect CSS sits in a
// no-preference media query) and the card is a plain link. The effect layers
// themselves live in ToyPortrait, shared with the /characters select screen.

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

const effect = computed(() => props.toy?.effect);
const card = ref<{ $el: HTMLElement } | null>(null);
const playing = usePlayOnView(
    () => card.value?.$el,
    () => effect.value,
);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);
</script>

<template>
    <Link
        ref="card"
        :href="`/characters/${character.slug}`"
        class="toy-card toy-trigger group overflow-hidden rounded-xl border transition-all duration-300"
        :class="{ 'is-playing': playing }"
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
            <ToyPortrait
                v-if="effect"
                :portrait="portrait"
                :alt="character.name"
                :toy="toy"
            />
            <template v-else>
                <img
                    v-if="portrait"
                    :src="portrait"
                    class="absolute inset-0 h-full w-full object-cover object-top transition-opacity duration-500"
                    :class="
                        character.action_image
                            ? 'opacity-100 group-hover:opacity-0'
                            : ''
                    "
                    :alt="character.name"
                />
                <img
                    v-if="character.action_image"
                    :src="`/storage/${character.action_image}`"
                    class="absolute inset-0 h-full w-full object-cover object-top opacity-0 transition-opacity duration-500 group-hover:opacity-100"
                    :alt="`${character.name} action`"
                />
            </template>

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
