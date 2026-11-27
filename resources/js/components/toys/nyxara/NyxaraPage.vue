<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import ArrowTargets from '@/components/toys/nyxara/ArrowTargets.vue';
import HoleDiscArt from '@/components/toys/nyxara/HoleDiscArt.vue';
import NyxaraPortrait from '@/components/toys/nyxara/NyxaraPortrait.vue';
import TailCurl from '@/components/toys/nyxara/TailCurl.vue';
import WallTorch from '@/components/toys/nyxara/WallTorch.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys, HolePoint } from '@/types/toys';

// Nyxara's page rebuilt around her abilities (toys switch on): eyes in the
// dark and a wall torch, arrows that reveal her traits, abilities and cons,
// what the Garage holds of hers laid out as cards her tail curls round when
// pointed at, a Hole Disc to drag onto her picture, and a Teleportation Disc
// home. Every piece of content from the plain page is still here.
//
// The Hole Disc sits in a tray beside the torch. Drag it (mouse or touch, with
// pointer capture) onto the portrait and the hole opens under the pointer and
// follows it; let go over the portrait and it stays there, and the hole itself
// can be grabbed to drag again. Off the portrait it goes back to its tray.
// Without dragging, the tray is a button: Enter or Space puts the hole in the
// middle of the picture, the arrow keys move it, Enter, Space or Escape puts it
// away.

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
const DRAG_HINT = 'Drag the disc onto her picture.';
const LOOK_HINT =
    'You are looking through the painting. Barnabas kept what was behind it.';
const KEYS_HINT = `${LOOK_HINT} Arrow keys move the disc.`;
const AWAY_HINT = 'The disc is back in its tray.';

// How far a press has to move before it counts as a drag, and how far one
// arrow key press moves the hole (percent of the picture).
const DRAG_START = 5;
const NUDGE = 4;

const lit = ref(false);
const hint = ref(DARK_HINT);

// 'tray': the disc is in its tray. 'held': it is being dragged. 'placed': it
// is stuck to the portrait at `holeAt`.
const disc = ref<'tray' | 'held' | 'placed'>('tray');
const holeAt = ref<HolePoint | null>(null);
// While held: is the pointer over the portrait?
const over = ref(false);
// While held off the portrait: where the carried disc is drawn (screen px).
const carry = ref<{ x: number; y: number } | null>(null);

const frame = ref<InstanceType<typeof NyxaraPortrait> | null>(null);
const tray = ref<HTMLButtonElement | null>(null);
const flyer = ref<HTMLElement | null>(null);

let drag: {
    id: number;
    from: 'tray' | 'hole';
    x: number;
    y: number;
} | null = null;
let eatClick = false;

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

function say(text: string): void {
    if (hint.value !== text) {
        hint.value = text;
    }
}

function toggleTorch(): void {
    lit.value = !lit.value;
    say(
        lit.value
            ? 'Torch lit. Put it out and she is only a pair of eyes again.'
            : DARK_HINT,
    );
}

/** The hole has opened on the painting: the one find on this page. */
function opened(text: string): void {
    say(text);

    if (props.toys.hole_disc) {
        find(props.toys.hole_disc.id);
    }
}

function stillMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/** Back to the tray; the carried disc flies home from `from` when it can. */
function putAway(from: { x: number; y: number } | null = null): void {
    disc.value = 'tray';
    holeAt.value = null;
    over.value = false;
    say(AWAY_HINT);

    const slot = tray.value?.getBoundingClientRect();

    if (!from || !slot || stillMotion()) {
        carry.value = null;

        return;
    }

    carry.value = from;
    void nextTick(() => {
        const el = flyer.value;

        if (!el || typeof el.animate !== 'function') {
            carry.value = null;

            return;
        }

        el.animate(
            [
                { transform: `translate(${from.x}px, ${from.y}px) scale(1.1)` },
                {
                    transform: `translate(${slot.left + slot.width / 2}px, ${slot.top + slot.height / 2}px) scale(1)`,
                },
            ],
            { duration: 260, easing: 'cubic-bezier(0.3, 0.7, 0.4, 1)' },
        ).onfinish = () => {
            if (disc.value === 'tray') {
                carry.value = null;
            }
        };
    });
}

/** Follow the pointer while the disc is held. */
function track(x: number, y: number): void {
    const r = frame.value?.rect();
    frame.value?.pointAt(x, y);

    if (
        r &&
        x >= r.left &&
        x <= r.right &&
        y >= r.top &&
        y <= r.bottom &&
        r.width > 0
    ) {
        holeAt.value = {
            x: ((x - r.left) / r.width) * 100,
            y: ((y - r.top) / r.height) * 100,
        };
        carry.value = null;

        if (!over.value) {
            over.value = true;
            opened(LOOK_HINT);
        }

        return;
    }

    carry.value = { x, y };

    if (over.value) {
        over.value = false;
        say(DRAG_HINT);
    }
}

function noSelect(event: Event): void {
    event.preventDefault();
}

function stopListening(): void {
    window.removeEventListener('pointermove', onDragMove);
    window.removeEventListener('pointerup', onDragUp);
    window.removeEventListener('pointercancel', onDragCancel);
    window.removeEventListener('selectstart', noSelect);
}

function grab(event: PointerEvent, from: 'tray' | 'hole'): void {
    if (drag || !event.isPrimary || event.button !== 0) {
        return;
    }

    const el = event.currentTarget as Element | null;

    try {
        el?.setPointerCapture(event.pointerId);
    } catch {
        // Capture refused (pointer already gone): window listeners still work.
    }

    drag = { id: event.pointerId, from, x: event.clientX, y: event.clientY };
    window.addEventListener('pointermove', onDragMove);
    window.addEventListener('pointerup', onDragUp);
    window.addEventListener('pointercancel', onDragCancel);
    window.addEventListener('selectstart', noSelect);

    // Picking the disc up off the painting: it is held straight away.
    if (from === 'hole') {
        disc.value = 'held';
        over.value = true;
        track(event.clientX, event.clientY);
    }
}

function onDragMove(event: PointerEvent): void {
    if (!drag || event.pointerId !== drag.id) {
        return;
    }

    if (disc.value !== 'held') {
        // From the tray: only a real move turns a press into a drag.
        if (
            Math.hypot(event.clientX - drag.x, event.clientY - drag.y) <
            DRAG_START
        ) {
            return;
        }

        disc.value = 'held';
        holeAt.value = null;
        over.value = false;
        say(DRAG_HINT);
    }

    track(event.clientX, event.clientY);
}

function finish(event: PointerEvent, dropped: boolean): void {
    if (!drag || event.pointerId !== drag.id) {
        return;
    }

    const from = drag.from;
    drag = null;
    stopListening();

    if (disc.value !== 'held') {
        // A press on the tray that never moved: the click handler takes it.
        return;
    }

    if (from === 'tray') {
        // The click that follows this pointerup belongs to the drag.
        eatClick = true;
        setTimeout(() => (eatClick = false), 0);
    }

    if (dropped && over.value && holeAt.value) {
        disc.value = 'placed';
        over.value = false;
        carry.value = null;
        say(LOOK_HINT);

        return;
    }

    putAway(carry.value ?? { x: event.clientX, y: event.clientY });
}

function onDragUp(event: PointerEvent): void {
    finish(event, true);
}

function onDragCancel(event: PointerEvent): void {
    finish(event, false);
}

function onTrayClick(): void {
    if (eatClick) {
        eatClick = false;

        return;
    }

    if (disc.value === 'tray') {
        holeAt.value = { x: 50, y: 50 };
        disc.value = 'placed';
        opened(KEYS_HINT);
    } else if (disc.value === 'placed') {
        putAway();
    }
}

function onTrayKey(event: KeyboardEvent): void {
    if (disc.value !== 'placed' || !holeAt.value) {
        return;
    }

    const moves: Record<string, [number, number]> = {
        ArrowLeft: [-NUDGE, 0],
        ArrowRight: [NUDGE, 0],
        ArrowUp: [0, -NUDGE],
        ArrowDown: [0, NUDGE],
    };

    if (event.key === 'Escape') {
        event.preventDefault();
        putAway();

        return;
    }

    const move = moves[event.key];

    if (!move) {
        return;
    }

    event.preventDefault();
    const clamp = (n: number): number => Math.min(100, Math.max(0, n));
    holeAt.value = {
        x: clamp(holeAt.value.x + move[0]),
        y: clamp(holeAt.value.y + move[1]),
    };
}

onBeforeUnmount(stopListening);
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
                    ref="frame"
                    :image="portrait"
                    :alt="`${character.name}, a tall black-furred archer in a forest`"
                    :eyes="toys.eyes"
                    :lit="lit"
                    :target="disc === 'held'"
                    :hole="disc === 'tray' ? null : holeAt"
                    :hole-away="disc === 'held' && !over"
                    :hole-disc="toys.hole_disc"
                    @grab="grab($event, 'hole')"
                />
                <div>
                    <p class="eyebrow">Character</p>
                    <h1 class="grad">{{ character.name }}</h1>
                    <p v-if="character.tagline" class="lead">
                        {{ character.tagline }}
                    </p>
                    <div v-if="portrait" class="tools">
                        <WallTorch :lit="lit" @toggle="toggleTorch" />
                        <button
                            v-if="toys.hole_disc"
                            ref="tray"
                            type="button"
                            class="tray"
                            :class="{
                                empty: disc !== 'tray' || carry !== null,
                            }"
                            :aria-label="
                                disc === 'tray'
                                    ? 'Hole Disc: put it on her picture'
                                    : 'Put the Hole Disc away'
                            "
                            :title="
                                disc === 'tray'
                                    ? 'Hole Disc: drag it onto her picture'
                                    : 'Put the Hole Disc away'
                            "
                            @pointerdown="grab($event, 'tray')"
                            @click="onTrayClick"
                            @keydown="onTrayKey"
                        >
                            <span class="slot" aria-hidden="true">
                                <HoleDiscArt class="tray-disc" />
                            </span>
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
                    :tail="toys.tail"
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

        <Teleport to="body">
            <div
                v-if="carry"
                ref="flyer"
                class="carried"
                :style="{
                    transform: `translate(${carry.x}px, ${carry.y}px) scale(1.1)`,
                }"
                aria-hidden="true"
            >
                <HoleDiscArt />
            </div>
        </Teleport>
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
    align-items: center;
    gap: 14px;
}

/* The Hole Disc's tray: a recessed slot the disc sits in. The disc is the
   only thing on the page with touch-action none, so it can be dragged. */
.tray {
    display: grid;
    place-items: center;
    min-width: 72px;
    min-height: 72px;
    padding: 0;
    border: 0;
    border-radius: 14px;
    background: transparent;
    touch-action: none;
    cursor: grab;
    user-select: none;
    -webkit-user-select: none;
}

.tray:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.slot {
    position: relative;
    display: grid;
    place-items: center;
    width: 66px;
    height: 66px;
    border: 1px solid #2a2838;
    border-radius: 50%;
    background: radial-gradient(circle, #050409 55%, #15131f 100%);
    box-shadow:
        inset 0 3px 8px #000,
        inset 0 -1px 0 #ffffff0d;
}

/* An empty tray still shows where the disc goes. */
.slot::before {
    content: '';
    position: absolute;
    inset: 8px;
    border: 1px dashed #8b5cf680;
    border-radius: 50%;
    opacity: 0;
}

.tray-disc {
    filter: drop-shadow(0 2px 3px #000);
}

.tray:hover .tray-disc {
    filter: drop-shadow(0 0 6px #8b5cf699);
}

.tray.empty {
    cursor: pointer;
}

.tray.empty .tray-disc {
    opacity: 0;
}

.tray.empty .slot::before {
    opacity: 1;
}

.carried {
    position: fixed;
    left: 0;
    top: 0;
    z-index: 80;
    margin: -26px 0 0 -26px;
    pointer-events: none;
    filter: drop-shadow(0 8px 10px #000a) drop-shadow(0 0 8px #8b5cf666);
}

@media (prefers-reduced-motion: no-preference) {
    .tray-disc {
        transition:
            opacity 0.2s,
            filter 0.2s,
            transform 0.2s;
    }

    .tray:not(.empty):hover .tray-disc {
        transform: translateY(-2px);
    }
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
