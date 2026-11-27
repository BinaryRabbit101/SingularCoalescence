<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import ArrowTargets from '@/components/toys/nyxara/ArrowTargets.vue';
import NyxaraPortrait from '@/components/toys/nyxara/NyxaraPortrait.vue';
import TailCurl from '@/components/toys/nyxara/TailCurl.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys } from '@/types/toys';

// Nyxara's page rebuilt around her abilities (toys switch on): eyes in the
// dark and a torch, arrows that reveal her traits, abilities and cons, what the
// Garage holds of hers laid out as cards her tail curls round when pointed at,
// a Hole Disc, and a Teleportation Disc home. Every piece of content from the plain page is still here.

interface DiaryEntry {
    id: number;
    entry_number: number;
    title: string;
    content: string;
    entry_date?: string;
    published: boolean;
}

const props = defineProps<{
    character: {
        name: string;
        tagline?: string;
        description?: string;
        profile_image?: string;
        diary_entries: DiaryEntry[];
        music_tracks: Track[];
    };
    toys: CharacterToys;
}>();

const { find } = useCollection();

const DARK_HINT = 'She sees you. Move over the dark, or tap it, to find her.';

const lit = ref(false);
const armed = ref(false);
const hint = ref(DARK_HINT);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

function toggleTorch(): void {
    lit.value = !lit.value;
    hint.value = lit.value
        ? 'Torches lit. Put them out and she is only a pair of eyes again.'
        : DARK_HINT;
}

function toggleDisc(): void {
    armed.value = !armed.value;
    hint.value = armed.value
        ? 'Disc out. Move it over her picture, like a magnifying glass.'
        : 'Disc put away.';
}

function bored(): void {
    hint.value =
        'You are looking through the painting. Barnabas kept what was behind it.';

    if (props.toys.hole_disc) {
        find(props.toys.hole_disc.id);
    }
}
</script>

<template>
    <div class="nyx">
        <div class="wrap">
            <Link href="/characters" class="back">
                <span aria-hidden="true">‹</span> All Characters
            </Link>

            <div class="who">
                <NyxaraPortrait
                    v-if="portrait"
                    :image="portrait"
                    :alt="`${character.name}, a tall black-furred archer in a forest`"
                    :eyes="toys.eyes"
                    :lit="lit"
                    :armed="armed"
                    :hole-disc="toys.hole_disc"
                    @bored="bored"
                />
                <div>
                    <p class="eyebrow">Character</p>
                    <h1 class="grad">{{ character.name }}</h1>
                    <p v-if="character.tagline" class="lead">
                        {{ character.tagline }}
                    </p>
                    <div v-if="portrait" class="tools">
                        <button
                            type="button"
                            class="pill"
                            :aria-pressed="lit"
                            @click="toggleTorch"
                        >
                            {{
                                lit
                                    ? 'Put the torches out'
                                    : 'Light the torches'
                            }}
                        </button>
                        <button
                            v-if="toys.hole_disc"
                            type="button"
                            class="pill"
                            :aria-pressed="armed"
                            @click="toggleDisc"
                        >
                            {{
                                armed
                                    ? 'Put the Hole Disc away'
                                    : 'Use a Hole Disc'
                            }}
                        </button>
                    </div>
                    <p v-if="portrait" class="hint" aria-live="polite">
                        {{ hint }}
                    </p>
                    <div v-if="character.description" class="file">
                        <h2 class="eyebrow">Subject File</h2>
                        <p>{{ character.description }}</p>
                    </div>
                </div>
            </div>

            <section v-if="toys.targets.length" aria-labelledby="nyx-range">
                <h2 id="nyx-range" class="eyebrow">
                    Loose an arrow to learn something
                </h2>
                <ArrowTargets :groups="toys.targets" />
            </section>

            <section v-if="toys.fetch.length" aria-labelledby="nyx-fetch">
                <h2 id="nyx-fetch" class="eyebrow">
                    What the Garage holds of hers
                </h2>
                <TailCurl
                    :items="toys.fetch"
                    :tracks="character.music_tracks"
                />
            </section>

            <section
                v-if="character.diary_entries.length"
                aria-labelledby="nyx-diary"
            >
                <h2 id="nyx-diary" class="eyebrow">Her diary</h2>
                <p class="diary-note">
                    Personal log entries. One mind, documenting the impossible.
                </p>
                <DiaryPageFlip :entries="character.diary_entries" />
            </section>
        </div>

        <TeleportDisc />
    </div>
</template>

<style scoped>
.nyx {
    background: #050508;
    color: #e8e8f0;
}

.wrap {
    display: flex;
    flex-direction: column;
    gap: 28px;
    max-width: 1080px;
    margin: 0 auto;
    padding: 20px max(16px, env(safe-area-inset-right, 0px)) 48px
        max(16px, env(safe-area-inset-left, 0px));
}

.back {
    align-self: start;
    color: #6b7280;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.back:hover,
.back:focus-visible {
    color: #a78bfa;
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

.eyebrow {
    margin: 0 0 10px;
    color: #8b5cf6;
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

.who h1 {
    margin: 4px 0 8px;
    font-size: clamp(2.2rem, 9vw, 3.6rem);
    font-weight: 800;
    line-height: 1;
}

.grad {
    background: linear-gradient(90deg, #8b5cf6, #f97316);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.lead {
    margin: 0 0 14px;
    color: #e8e8f0;
    font-size: 1.1rem;
}

.tools {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.pill {
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid #2a2838;
    border-radius: 999px;
    color: #e8e8f0;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
}

.pill[aria-pressed='true'] {
    border-color: #f97316;
    background: #f97316;
    color: #1a0d02;
}

.pill:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.hint {
    min-height: 1.5em;
    margin: 10px 0 0;
    color: #ff9a1f;
    font-size: 0.82rem;
}

.file {
    margin-top: 20px;
    padding: 16px;
    border-left: 4px solid #8b5cf6;
    border-radius: 12px;
    background: rgba(139, 92, 246, 0.04);
}

.file p {
    margin: 0;
    color: #9ca3af;
    line-height: 1.65;
    white-space: pre-wrap;
}

.diary-note {
    margin: 0 0 20px;
    color: #6b7280;
    font-size: 0.875rem;
}
</style>
