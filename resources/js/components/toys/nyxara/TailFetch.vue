<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, ref } from 'vue';
import { useAudioPlayer } from '@/composables/useAudioPlayer';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { FetchItem } from '@/types/toys';

// "What the Garage holds of hers": one item at a time; the button has her tail
// sweep in and drag the next one over. Each item shown counts as found.

const FigureViewer = defineAsyncComponent(
    () => import('@/components/toys/FigureViewer.vue'),
);

const props = defineProps<{
    items: FetchItem[];
    tracks: Track[];
}>();

const { find } = useCollection();
const audio = useAudioPlayer();

const at = ref(0);
const fetching = ref(false);
const card = ref<HTMLElement | null>(null);
const tail = ref<SVGSVGElement | null>(null);

const item = computed(() => props.items[at.value]);

// Her album plays when the site holds her tracks; otherwise it is a list.
const isSameTrackSet = computed(
    () =>
        audio.tracks.length === props.tracks.length &&
        props.tracks.every((t, i) => audio.tracks[i]?.id === t.id),
);

function play(index: number): void {
    if (isSameTrackSet.value && audio.currentIndex === index) {
        audio.togglePlay();

        return;
    }

    if (!isSameTrackSet.value) {
        audio.forceTracks(props.tracks);
    }

    audio.playIndex(index);
}

function isPlaying(index: number): boolean {
    return (
        isSameTrackSet.value && audio.currentIndex === index && audio.playing
    );
}

onMounted(() => {
    if (item.value) {
        find(item.value.id);
    }
});

function show(index: number): void {
    at.value = index;
    find(props.items[index].id);
}

function next(): void {
    if (fetching.value || props.items.length < 2) {
        return;
    }

    const to = (at.value + 1) % props.items.length;
    const el = card.value;

    if (
        !el ||
        typeof el.animate !== 'function' ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        show(to);

        return;
    }

    fetching.value = true;
    tail.value?.animate(
        [
            { transform: 'translateX(110%)' },
            { transform: 'translateX(-10%)', offset: 0.45 },
            { transform: 'translateX(-10%)', offset: 0.55 },
            { transform: 'translateX(110%)' },
        ],
        { duration: 1500, easing: 'ease-in-out' },
    );
    el.animate(
        [
            { transform: 'none', opacity: 1 },
            { transform: 'translateX(-40%) rotate(-5deg)', opacity: 0 },
        ],
        { duration: 420, delay: 420, fill: 'forwards', easing: 'ease-in' },
    ).onfinish = () => {
        show(to);
        el.animate(
            [
                { transform: 'translateX(70%) rotate(4deg)', opacity: 0 },
                { transform: 'none', opacity: 1 },
            ],
            {
                duration: 520,
                fill: 'forwards',
                easing: 'cubic-bezier(.2,.8,.2,1)',
            },
        ).onfinish = () => {
            fetching.value = false;
        };
    };
}
</script>

<template>
    <div v-if="item" class="fetch">
        <div ref="card" class="shown">
            <div class="thing">
                <div class="art" aria-hidden="true">
                    <img
                        v-if="item.image"
                        :src="`/storage/${item.image}`"
                        alt=""
                        class="bow"
                        draggable="false"
                    />
                    <svg v-else-if="item.key === 'album'" viewBox="0 0 60 60">
                        <circle cx="26" cy="32" r="20" />
                        <circle cx="26" cy="32" r="5" />
                        <path
                            d="M40 18a20 20 0 0 1 12 26M46 14a26 26 0 0 1 10 22"
                        />
                    </svg>
                    <svg v-else-if="item.key === 'figure'" viewBox="0 0 60 60">
                        <path d="M14 54h32M20 54v-6h20v6" />
                        <path d="M30 48V30" />
                        <circle cx="30" cy="20" r="7" />
                        <path d="M24 15l-3-7 7 3M36 15l3-7-7 3" />
                        <path d="M30 34l-9 6M30 34l9 6M32 46c10 2 16-4 14-14" />
                    </svg>
                    <svg v-else viewBox="0 0 60 60">
                        <path d="M16 6c28 6 28 42 0 48" />
                        <path d="M16 6v48" />
                        <path d="M8 30h40m-7-6 7 6-7 6" />
                    </svg>
                </div>
                <div class="words">
                    <small>{{ item.kind }}</small>
                    <h3>{{ item.name }}</h3>
                    <p v-if="item.text">{{ item.text }}</p>

                    <template v-if="item.key === 'album'">
                        <ol v-if="tracks.length" class="tracks">
                            <li v-for="(track, i) in tracks" :key="track.id">
                                <button
                                    type="button"
                                    class="track"
                                    :aria-pressed="isPlaying(i)"
                                    @click="play(i)"
                                >
                                    <svg
                                        class="icon"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            v-if="isPlaying(i)"
                                            d="M6 4h4v16H6zM14 4h4v16h-4z"
                                        />
                                        <path v-else d="M8 5v14l11-7z" />
                                    </svg>
                                    <span>{{ track.title }}</span>
                                    <span class="sr-only">{{
                                        isPlaying(i)
                                            ? '(playing, pause)'
                                            : '(play)'
                                    }}</span>
                                </button>
                            </li>
                        </ol>
                        <template v-else-if="item.titles?.length">
                            <ol class="titles">
                                <li v-for="title in item.titles" :key="title">
                                    {{ title }}
                                </li>
                            </ol>
                            <p class="note">Not on the site to play yet.</p>
                        </template>
                    </template>
                </div>
            </div>

            <FigureViewer
                v-if="item.key === 'figure' && item.model"
                :src="`/storage/${item.model}`"
                :label="item.name"
            />
            <p v-else-if="item.key === 'figure'" class="note">
                The figure is not on display yet.
            </p>
        </div>

        <button
            v-if="items.length > 1"
            type="button"
            class="pill"
            :disabled="fetching"
            @click="next"
        >
            Let her tail fetch the next one
        </button>
        <p class="sr-only" aria-live="polite">
            Showing {{ at + 1 }} of {{ items.length }}: {{ item.name }}
        </p>

        <svg
            ref="tail"
            class="tail"
            viewBox="0 0 600 200"
            preserveAspectRatio="none"
            aria-hidden="true"
        >
            <path
                d="M620 150 C 470 150 430 40 320 60 C 230 78 250 170 330 150 C 380 136 360 80 320 96"
            />
        </svg>
    </div>
</template>

<style scoped>
.fetch {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-height: 210px;
    padding: 18px 16px;
    overflow: hidden;
    border: 1px solid #2a2838;
    border-radius: 12px;
    background: #14131d;
}

.shown {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.thing {
    display: grid;
    grid-template-columns: 84px minmax(0, 1fr);
    gap: 14px;
    align-items: start;
}

.art {
    display: flex;
    justify-content: center;
}

.art svg {
    width: 84px;
    height: 84px;
    fill: none;
    stroke: #f97316;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    filter: drop-shadow(0 0 10px #f97316);
}

.bow {
    height: 170px;
    width: auto;
    transform: rotate(12deg);
    filter: drop-shadow(0 0 10px rgba(249, 115, 22, 0.6));
}

.words small {
    color: #f97316;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.words h3 {
    margin: 0 0 4px;
    color: #e8e8f0;
    font-size: 1.2rem;
    font-weight: 800;
}

.words p,
.titles {
    margin: 0;
    color: #9590a8;
    font-size: 0.88rem;
}

.titles {
    padding-left: 1.3em;
    list-style: decimal;
}

.note {
    margin: 6px 0 0;
    color: #9590a8;
    font-size: 0.8rem;
}

.tracks {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 6px 0 0;
    padding: 0;
    list-style: none;
}

.track {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    padding: 6px 10px;
    border: 1px solid #2a2838;
    border-radius: 8px;
    color: #e8e8f0;
    font-size: 0.88rem;
    text-align: left;
    cursor: pointer;
}

.track[aria-pressed='true'] {
    border-color: #f97316;
}

.track .icon {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
    fill: #f97316;
}

.pill {
    position: relative;
    z-index: 1;
    align-self: start;
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid #2a2838;
    border-radius: 999px;
    color: #e8e8f0;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
}

.pill:disabled {
    opacity: 0.6;
    cursor: wait;
}

.pill:focus-visible,
.track:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.tail {
    position: absolute;
    left: 0;
    top: 0;
    z-index: 2;
    width: 100%;
    height: 100%;
    pointer-events: none;
    transform: translateX(110%);
}

.tail path {
    fill: none;
    stroke: #23202f;
    stroke-width: 30;
    stroke-linecap: round;
    filter: drop-shadow(0 0 6px #8b5cf6);
}
</style>
