<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AudioPlayer from '@/components/AudioPlayer.vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import StorageCube from '@/components/toys/charlotte/StorageCube.vue';
import TeleportPortrait from '@/components/toys/charlotte/TeleportPortrait.vue';
import TwinDisc from '@/components/toys/charlotte/TwinDisc.vue';
import { useTwinDiscs } from '@/components/toys/charlotte/useTwinDiscs';
import type { Body } from '@/components/toys/charlotte/useTwinDiscs';
import FactBoard from '@/components/toys/FactBoard.vue';
import FactCard from '@/components/toys/FactCard.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import ToyHero from '@/components/toys/ToyHero.vue';
import { useReveals } from '@/components/toys/useReveals';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys } from '@/types/toys';

// Charlotte's page: one mind in two bodies, Solaris (orange) and Eclipse
// (purple), and the things she carries (toys switch on).
//
// Teleportation Discs: her two discs, one orange and one purple, rest in a
// tray by her name. Drag one onto her portrait and drop it: that body blinks
// out where she stands and arrives standing on the disc. Pick a disc up off
// the picture to move it (she jumps again); drag it off the picture and it
// goes back to its tray and she goes home. Both discs on the same spot and the
// two of her arrive there as one; move one away and she splits again. Each
// tray is also a button: a tap, Enter or Space puts its disc on the picture,
// the arrow keys move it, the button or Escape puts it back (useTwinDiscs).
//
// Storage Cubes: every fact is packed in a small matte-black cube on a shelf.
// Pointing at a cube (a tap on touch) unfolds it: the lid flips back, the
// walls fall flat, folded-space light bursts out and the fact forms out of
// that light above it. Cubes stay open for the visit; sweeping the pointer
// along a row opens them one after another without stopping.
//
// Hidden secret: one cube that is not on the shelves. It sits on the desk in
// her portrait, above everything on it; opening it brings out a sketch of both
// of her.
//
// Keyboard and screen readers: each card is a button named by its fact; the
// two trays and the desk cube are buttons. Before scripts run and with reduced
// motion every cube is already open and nothing moves; the discs still work,
// the bodies just move without a flash.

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

const SOLARIS = '#f97316';
const ECLIPSE = '#8b5cf6';

const MOUSE_HINT =
    'Put a disc on her picture, or point at a Storage Cube to open it.';
const TOUCH_HINT =
    'Put a disc on her picture, or touch a Storage Cube to open it.';
const PLAIN_HINT = 'Everything she keeps is folded into Storage Cubes.';
const SECRET_HINT =
    'A cube left on her desk. Inside, a sketch of both of her. Barnabas has it now.';

const TRAYS: { who: Body; color: string; twin: string; name: string }[] = [
    { who: 'solaris', color: SOLARIS, twin: ECLIPSE, name: 'orange' },
    { who: 'eclipse', color: ECLIPSE, twin: SOLARIS, name: 'purple' },
];

const { find } = useCollection();
const { isOpen, reveal, count } = useReveals();

const ready = ref(false);
const hint = ref(MOUSE_HINT);
const opening = ref<Record<string, boolean>>({});
const secretOpen = ref(false);

const frame = ref<InstanceType<typeof TeleportPortrait> | null>(null);
const trays = {
    solaris: ref<HTMLElement | null>(null),
    eclipse: ref<HTMLElement | null>(null),
};

const total = computed(() =>
    props.toys.targets.reduce((n, group) => n + group.items.length, 0),
);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

// The discs only come out when the teleport art is all published.
const teleport = computed(() => (portrait.value ? props.toys.teleport : null));

function say(text: string): void {
    hint.value = text;
}

const { discs, layout, carry, over, flyer, grab, onTrayClick, onTrayKey } =
    useTwinDiscs({ rect: () => frame.value?.rect() ?? null, trays, say });

const onPicture = computed(() => ({
    solaris: discs.solaris.state === 'placed' ? discs.solaris.at : null,
    eclipse: discs.eclipse.state === 'placed' ? discs.eclipse.at : null,
}));

const holding = computed(
    () => discs.solaris.state === 'held' || discs.eclipse.state === 'held',
);

function setTray(who: Body, el: unknown): void {
    trays[who].value = el instanceof HTMLElement ? el : null;
}

function trayLabel(who: Body, name: string): string {
    return discs[who].state === 'tray'
        ? `${name === 'orange' ? 'Orange' : 'Purple'} Teleportation Disc: put it on her picture`
        : `Put the ${name} disc back in its tray`;
}

function openedLine(n: number): string {
    if (n < total.value) {
        return n === 1
            ? 'One cube open.'
            : `${n} of ${total.value} cubes open.`;
    }

    return props.toys.secret && !secretOpen.value
        ? 'Every cube on the shelves is open. She never keeps everything on a shelf.'
        : 'Every cube is open.';
}

function open(id: string): void {
    if (!reveal(id)) {
        return;
    }

    opening.value = { ...opening.value, [id]: true };
    setTimeout(() => {
        const next = { ...opening.value };
        delete next[id];
        opening.value = next;
    }, 1600);

    say(openedLine(count.value));
}

/** The pointer came onto a cube: with a mouse or pen it opens (a scrolling
 *  finger only opens what it taps). */
function onPoint(id: string, event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        open(id);
    }
}

function openSecret(): void {
    if (secretOpen.value || !props.toys.secret) {
        return;
    }

    secretOpen.value = true;
    find(props.toys.secret.id);
    say(SECRET_HINT);
}

function onSecretPoint(event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        openSecret();
    }
}

onMounted(() => {
    ready.value = true;

    if (!teleport.value) {
        hint.value = PLAIN_HINT;
    } else if (window.matchMedia('(hover: none)').matches) {
        hint.value = TOUCH_HINT;
    }
});
</script>

<template>
    <div class="char">
        <div class="char-stars" aria-hidden="true"></div>

        <div class="char-wrap">
            <ToyHero
                :name="character.name"
                :tagline="character.tagline"
                :description="character.description"
                :hint="ready && (total || teleport) ? hint : undefined"
            >
                <template v-if="portrait" #portrait>
                    <TeleportPortrait
                        ref="frame"
                        :image="portrait"
                        :alt="`${character.name}: Solaris with long orange hair and Eclipse with long purple hair, the same girl twice, in matching black dresses and camouflage boots, aboard her ship`"
                        :art="teleport"
                        :layout="layout"
                        :discs="onPicture"
                        :target="holding"
                        @grab="(event, who) => grab(event, who, 'picture')"
                    >
                        <!-- The one cube that is not on the shelves, above the
                             bodies so it can always be reached. -->
                        <button
                            v-if="toys.secret"
                            type="button"
                            class="char-stray"
                            :class="{ found: secretOpen }"
                            :aria-label="
                                secretOpen
                                    ? 'The cube on her desk, open'
                                    : 'A small cube on her desk'
                            "
                            :aria-expanded="secretOpen"
                            @pointerenter="onSecretPoint"
                            @click="openSecret"
                        >
                            <StorageCube
                                :open="secretOpen"
                                :seam="ECLIPSE"
                                :size="15"
                            />
                        </button>
                        <img
                            v-if="secretOpen && toys.secret?.image"
                            class="char-sketch"
                            :src="`/storage/${toys.secret.image}`"
                            :alt="toys.secret.alt"
                            draggable="false"
                            tabindex="0"
                        />
                    </TeleportPortrait>
                </template>

                <template v-if="teleport && ready" #tools>
                    <div class="char-tools">
                        <button
                            v-for="tray in TRAYS"
                            :key="tray.who"
                            :ref="(el) => setTray(tray.who, el)"
                            type="button"
                            class="char-tray"
                            :class="{
                                empty:
                                    discs[tray.who].state !== 'tray' ||
                                    carry?.who === tray.who,
                            }"
                            :style="{ '--c': tray.color }"
                            :aria-label="trayLabel(tray.who, tray.name)"
                            @pointerdown="grab($event, tray.who, 'tray')"
                            @click="onTrayClick(tray.who)"
                            @keydown="onTrayKey(tray.who, $event)"
                        >
                            <span class="char-slot" aria-hidden="true">
                                <span class="char-tray-disc">
                                    <TwinDisc
                                        :color="tray.color"
                                        :twin="tray.twin"
                                    />
                                </span>
                            </span>
                        </button>
                    </div>
                </template>
            </ToyHero>

            <section v-if="total" aria-labelledby="char-facts">
                <h2 id="char-facts" class="char-eyebrow">Storage Cubes</h2>
                <FactBoard
                    class="char-board"
                    :groups="toys.targets"
                    v-slot="{ item, index }"
                >
                    <FactCard
                        :text="item.text"
                        :open="isOpen(item.id)"
                        class="char-card"
                        :class="{
                            'char-opening': opening[item.id],
                            'char-eclipse': index % 2 === 1,
                        }"
                        @point="onPoint(item.id, $event)"
                        @press="open(item.id)"
                    >
                        <template #hardware>
                            <span class="char-tag">{{
                                String(index + 1).padStart(2, '0')
                            }}</span>
                            <span class="char-shelf"></span>
                            <StorageCube
                                class="char-cube"
                                :open="isOpen(item.id)"
                                :seam="index % 2 === 1 ? ECLIPSE : SOLARIS"
                            />
                        </template>
                    </FactCard>
                </FactBoard>
            </section>

            <section
                v-if="character.diary_entries.length"
                aria-labelledby="char-diary"
            >
                <h2 id="char-diary" class="char-eyebrow">Her diary</h2>
                <DiaryPageFlip :entries="character.diary_entries" />
            </section>

            <section
                v-if="character.music_tracks.length"
                aria-labelledby="char-music"
            >
                <h2 id="char-music" class="char-eyebrow">Her music</h2>
                <AudioPlayer :tracks="character.music_tracks" />
            </section>
        </div>

        <TeleportDisc />

        <Teleport to="body">
            <div
                v-if="carry"
                ref="flyer"
                class="char-carried"
                :class="{ over }"
                :style="{
                    transform: `translate(${carry.x}px, ${carry.y}px) scale(1.1)`,
                }"
                aria-hidden="true"
            >
                <TwinDisc
                    :color="carry.who === 'solaris' ? SOLARIS : ECLIPSE"
                    :twin="carry.who === 'solaris' ? ECLIPSE : SOLARIS"
                />
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.char {
    --toy-accent: #fb923c;
    --toy-name-from: #fb923c;
    --toy-name-to: #a78bfa;
    --toy-hint: #fdba74;
    --fact-traits: #fb923c;
    --fact-abilities: #a78bfa;
    --fact-cons: #f9a8d4;
    --fact-min: 200px;
    --fact-gap: 16px;

    position: relative;
    overflow: hidden;
    background:
        radial-gradient(ellipse 55% 38% at 8% 0%, #7c2d1240, transparent 70%),
        radial-gradient(ellipse 55% 38% at 92% 0%, #4c1d9550, transparent 70%),
        linear-gradient(180deg, #08070d, #060509 50%);
    color: #e8e8f0;
}

/* A thin scatter of still stars (she finds them boring; they do nothing). */
.char-stars {
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle, #ffffffaa 0.6px, transparent 1.2px) 0 0 / 173px
            149px,
        radial-gradient(circle, #ffffff66 0.5px, transparent 1px) 61px 87px /
            211px 197px,
        radial-gradient(circle, #fdba7466 0.6px, transparent 1.2px) 133px 41px /
            263px 241px,
        radial-gradient(circle, #c4b5fd66 0.6px, transparent 1.2px) 29px 167px /
            239px 283px;
    opacity: 0.6;
    pointer-events: none;
}

.char-wrap {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 30px;
    max-width: 1080px;
    margin: 0 auto;
    padding: 24px max(16px, env(safe-area-inset-right, 0px)) 110px
        max(16px, env(safe-area-inset-left, 0px));
}

.char-eyebrow {
    margin: 0 0 14px;
    color: #fb923c;
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

/* The stray cube, sitting on the console desk at the left of the painting
   (the foot of the cube on the desk top). A wide, invisible hit area. */
.char-stray {
    position: absolute;
    left: 6.4%;
    top: 55.2%;
    z-index: 4;
    display: grid;
    place-items: end center;
    width: 46px;
    height: 40px;
    padding: 0;
    border: 0;
    border-radius: 8px;
    background: transparent;
    translate: -50% -100%;
    cursor: default;
}

.char-stray :deep(.char-sc) {
    margin-bottom: -6px;
}

.char-stray:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 2px;
}

.char-stray.found {
    pointer-events: none;
}

/* The sketch, formed out of the stray cube's light, in front of the
   porthole. Leans in for a closer look when pointed at. */
.char-sketch {
    position: absolute;
    left: 2%;
    top: 13%;
    z-index: 3;
    width: 26%;
    height: auto;
    border-radius: 3px;
    box-shadow:
        0 0 0 1px #c4b5fd88,
        0 0 20px #8b5cf688,
        0 10px 18px #000c;
    rotate: -4deg;
    transform-origin: 0 0;
    cursor: zoom-in;
}

.char-sketch:hover,
.char-sketch:focus-visible {
    z-index: 30;
    transform: scale(2.8);
    outline: none;
    cursor: default;
}

@media (max-width: 700px) {
    .char-sketch:hover,
    .char-sketch:focus-visible {
        transform: scale(2.6);
    }
}

.char-tools {
    display: flex;
    gap: 12px;
    margin-top: 4px;
}

/* A disc's tray: a recessed slot it rests in, ringed faintly in its colour.
   The discs are the only things on the page with touch-action none, so they
   can be dragged without blocking the page's scroll anywhere else. */
.char-tray {
    display: grid;
    place-items: center;
    min-width: 70px;
    min-height: 70px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: transparent;
    touch-action: none;
    cursor: grab;
    user-select: none;
    -webkit-user-select: none;
}

.char-tray:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 2px;
}

.char-slot {
    position: relative;
    display: grid;
    place-items: center;
    width: 66px;
    height: 66px;
    border: 1px solid color-mix(in srgb, var(--c) 30%, #2a2838);
    border-radius: 50%;
    background: radial-gradient(circle, #050409 55%, #15131f 100%);
    box-shadow:
        inset 0 3px 8px #000,
        inset 0 -1px 0 #ffffff0d;
}

/* An empty tray still shows where its disc goes. */
.char-slot::before {
    content: '';
    position: absolute;
    inset: 8px;
    border: 1px dashed color-mix(in srgb, var(--c) 55%, transparent);
    border-radius: 50%;
    opacity: 0;
}

.char-tray-disc {
    display: block;
    width: 52px;
    height: 52px;
    filter: drop-shadow(0 2px 3px #000);
}

.char-tray:hover .char-tray-disc {
    filter: drop-shadow(0 0 7px var(--c));
}

.char-tray.empty {
    cursor: pointer;
}

.char-tray.empty .char-tray-disc {
    opacity: 0;
}

.char-tray.empty .char-slot::before {
    opacity: 1;
}

/* The disc in hand, following the pointer. */
.char-carried {
    position: fixed;
    left: 0;
    top: 0;
    z-index: 80;
    width: 52px;
    height: 52px;
    margin: -26px 0 0 -26px;
    pointer-events: none;
    filter: drop-shadow(0 8px 10px #000a);
}

.char-carried.over {
    filter: drop-shadow(0 8px 10px #000a) drop-shadow(0 0 10px #fdba74);
}

/* Fact cards: shelf cells. A cube sits on the shelf at the foot of each;
   once it opens the fact stands above it in a panel of light. */
.char-card {
    --seam: #f97316;

    justify-content: flex-start;
    min-height: 184px;
    padding: 28px 12px 100px;
    border: 1px solid #ffffff0f;
    border-radius: 10px;
    background:
        radial-gradient(
            ellipse 50% 60% at 50% 100%,
            color-mix(in srgb, var(--seam) 7%, transparent),
            transparent 75%
        ),
        linear-gradient(180deg, #0e0c14, #09080d);
    box-shadow:
        0 8px 18px #0009,
        inset 0 1px 0 #ffffff0d;
    cursor: default;
}

.char-card.char-eclipse {
    --seam: #8b5cf6;
}

.char-tag {
    position: absolute;
    top: 9px;
    left: 12px;
    color: #4b4658;
    font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace;
    font-size: 0.64rem;
    letter-spacing: 0.14em;
}

.char-shelf {
    position: absolute;
    left: 50%;
    bottom: 12px;
    width: 150px;
    height: 56px;
    margin-left: -75px;
    border-radius: 50%;
    background: radial-gradient(
        ellipse,
        color-mix(in srgb, var(--seam) 9%, #ffffff06),
        transparent 70%
    );
}

.char-cube {
    position: absolute;
    left: 50%;
    bottom: 30px;
    translate: -50% 0;
}

/* The fact itself: a panel of light standing over the open cube. */
.char-card :deep(.line) {
    position: relative;
    z-index: 2;
    padding: 9px 11px;
    border: 1px solid color-mix(in srgb, var(--seam) 45%, transparent);
    border-radius: 8px;
    background: linear-gradient(
        180deg,
        color-mix(in srgb, var(--seam) 14%, transparent),
        color-mix(in srgb, var(--seam) 4%, transparent)
    );
    box-shadow:
        0 0 18px color-mix(in srgb, var(--seam) 22%, transparent),
        inset 0 1px 0 #ffffff14;
    color: #f4f0ff;
    font-size: 0.95rem;
    line-height: 1.42;
    text-shadow: 0 0 10px color-mix(in srgb, var(--seam) 40%, transparent);
}

.char-card.open .char-tag {
    color: color-mix(in srgb, var(--seam) 80%, #fff);
}

.char-card.open {
    border-color: color-mix(in srgb, var(--seam) 28%, transparent);
}

@media (max-width: 560px) {
    .char {
        --fact-min: 150px;
        --fact-gap: 12px;
    }

    .char-card {
        min-height: 180px;
        padding: 26px 8px 88px;
    }

    .char-card :deep(.line) {
        padding: 7px 8px;
        font-size: 0.84rem;
    }

    .char-card {
        --cube-s: 34px;
    }

    .char-cube {
        bottom: 26px;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .char-tray-disc {
        transition:
            opacity 0.2s,
            filter 0.2s,
            transform 0.2s;
    }

    .char-tray:not(.empty):hover .char-tray-disc {
        transform: translateY(-2px);
    }

    .char-card {
        transition:
            border-color 0.5s,
            box-shadow 0.5s;
    }

    .char-card:not(.open):hover {
        border-color: color-mix(in srgb, var(--seam) 30%, transparent);
    }

    /* The fact forms out of the cube's light: it rises from the cube's mouth
       as a flat bright sliver, opens out into its panel and the words
       sharpen out of the glow. */
    .char-card.char-opening :deep(.line) {
        transform-origin: 50% 100%;
        animation: char-form 0.85s cubic-bezier(0.2, 0.8, 0.3, 1.15) 0.3s both;
    }

    .char-sketch {
        transition: transform 0.35s cubic-bezier(0.3, 0.7, 0.3, 1);
        animation: char-sketch-form 1s cubic-bezier(0.2, 0.8, 0.3, 1.1) 0.35s
            backwards;
    }
}

@keyframes char-form {
    0% {
        opacity: 0;
        transform: translateY(70px) scale(0.12, 0.04);
        filter: blur(6px) brightness(1.8);
    }
    35% {
        opacity: 1;
        transform: translateY(14px) scale(0.85, 0.3);
        filter: blur(3px) brightness(1.6);
    }
    70% {
        transform: translateY(-3px) scale(1.02, 1.04);
        filter: blur(0.5px) brightness(1.3);
    }
    100% {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

@keyframes char-sketch-form {
    0% {
        opacity: 0;
        transform: translate(-10%, 140%) scale(0.08, 0.03);
        filter: blur(6px) brightness(1.8);
    }
    40% {
        opacity: 1;
        transform: translate(0, 30%) scale(0.8, 0.3);
        filter: blur(3px) brightness(2);
    }
    100% {
        opacity: 1;
        transform: none;
        filter: none;
    }
}
</style>
