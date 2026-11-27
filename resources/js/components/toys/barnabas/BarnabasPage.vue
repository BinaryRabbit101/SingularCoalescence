<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AudioPlayer from '@/components/AudioPlayer.vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import CollectionCases from '@/components/toys/barnabas/CollectionCases.vue';
import DustMotes from '@/components/toys/barnabas/DustMotes.vue';
import StasisClock from '@/components/toys/barnabas/StasisClock.vue';
import FactBoard from '@/components/toys/FactBoard.vue';
import FactCard from '@/components/toys/FactCard.vue';
import HeldTool from '@/components/toys/HeldTool.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import ToyHero from '@/components/toys/ToyHero.vue';
import { useHeldTool } from '@/components/toys/useHeldTool';
import { useReveals } from '@/components/toys/useReveals';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys } from '@/types/toys';

// Barnabas's page: the Curator, his collection and the scepter of stasis
// (toys switch on). The page is a gallery: his traits, abilities and cons are
// specimens behind fogged, dusty glass, and the glass wipes clear as the
// pointer passes over a case (a tap on touch). Dust drifts through the room
// and a small gilt clock ticks in the corner.
//
// His emerald scepter (real art, cut from a painting of him) rests in a
// velvet case. Pick it up and it follows the pointer; strike anywhere and
// time stops: a gold shockwave rings out from the strike point, the dust
// freezes mote by mote as the wave reaches it, the clock's second hand halts
// and the page holds a gold tint. While time is stopped the hidden secret
// hangs in the air (it is not in the page at all while time runs): something
// that was moving too fast to see. Point at it to catch it. Strike again to
// let time go. His collection is shown at the foot of the page: a case for
// every secret on the site, filled once found.
//
// Touch: drag the scepter out of its case and let go to strike where it lands;
// a plain tap strikes from the case. Keyboard and screen readers: the case is
// a button that strikes from where it rests; every fact card is a button named
// by its line. Before scripts run and with reduced motion every card is
// already clear and nothing moves; the strike still works, without motion.

interface DiaryEntry {
    id: number;
    entry_number: number;
    title: string;
    content: string;
    entry_date?: string;
    published: boolean;
}

interface Ring {
    id: number;
    x: number;
    y: number;
    stop: boolean;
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

const START_HINT = 'Dust hangs in the gallery. His scepter rests in its case.';
const HELD_HINT = 'Strike anywhere with the scepter.';
const STOP_HINT =
    'Time has stopped. Something is hanging in the air that was not there before.';
const STOP_FOUND_HINT = 'Time has stopped. Strike again to let it go.';
const GO_HINT = 'Time moves again.';
const BACK_HINT = 'The scepter is back in its case.';
const CAUGHT_HINT =
    'Caught. A sketch that was moving too fast to see. It is in his collection now.';

const { find } = useCollection();
const { isOpen, reveal } = useReveals();

const hint = ref(START_HINT);
const stopped = ref(false);
const rings = ref<Ring[]>([]);
const wiping = ref<Record<string, boolean>>({});
const caught = ref(false);
const fresh = ref<string | null>(null);

const stand = ref<HTMLButtonElement | null>(null);
const motes = ref<InstanceType<typeof DustMotes> | null>(null);
const scepter = ref<InstanceType<typeof HeldTool> | null>(null);

let ringId = 0;
let lastDrag: { x: number; y: number } | null = null;

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

const secretShown = computed(
    () => stopped.value && !!props.toys.secret && !caught.value,
);

const tool = useHeldTool({
    onMove: (x, y) => {
        lastDrag = tool.dragging.value ? { x, y } : null;
    },
    onPick: () => say(HELD_HINT),
    onPutBack: () => {
        if (lastDrag) {
            // A touch drag ended: the scepter strikes where it was let go.
            const at = lastDrag;
            lastDrag = null;
            strike(at.x, at.y);

            return;
        }

        say(BACK_HINT);
    },
    onTap: () => strikeFromCase(),
});

function say(text: string): void {
    hint.value = text;
}

function reduced(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function strike(x: number, y: number): void {
    stopped.value = !stopped.value;
    scepter.value?.turn(-18);
    motes.value?.wave(x, y, stopped.value);

    if (!reduced()) {
        const ring = { id: ++ringId, x, y, stop: stopped.value };
        rings.value = [...rings.value, ring];
        setTimeout(() => {
            rings.value = rings.value.filter((r) => r.id !== ring.id);
        }, 1200);
    }

    if (stopped.value) {
        say(caught.value || !props.toys.secret ? STOP_FOUND_HINT : STOP_HINT);
    } else {
        say(GO_HINT);
    }
}

function strikeFromCase(): void {
    const r = stand.value?.getBoundingClientRect();

    if (r) {
        strike(r.left + r.width / 2, r.top + r.height / 2);
    }
}

/** The case: a mouse or pen press picks the scepter up; a keyboard or screen
 *  reader press strikes from where it rests (nothing to carry it with). */
function onStandClick(event: MouseEvent): void {
    if (event.detail === 0) {
        strikeFromCase();

        return;
    }

    tool.rest.onClick(event);
}

/** While carried (mouse or pen), a press anywhere but the case is a strike. */
function onWindowDown(event: PointerEvent): void {
    if (
        !tool.held.value ||
        event.pointerType === 'touch' ||
        event.button !== 0 ||
        (event.target instanceof Node && stand.value?.contains(event.target))
    ) {
        return;
    }

    strike(event.clientX, event.clientY);
}

function catchSecret(): void {
    if (!secretShown.value || !props.toys.secret) {
        return;
    }

    caught.value = true;
    fresh.value = props.toys.secret.id;
    find(props.toys.secret.id);
    say(CAUGHT_HINT);
}

function onSecretPoint(event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        catchSecret();
    }
}

function wipe(id: string): void {
    if (!reveal(id)) {
        return;
    }

    wiping.value = { ...wiping.value, [id]: true };
    setTimeout(() => {
        const next = { ...wiping.value };
        delete next[id];
        wiping.value = next;
    }, 1100);
}

/** The pointer passed over a case: its glass wipes clear (tap on touch, so a
 *  scrolling finger does not clear everything it brushes). */
function onPoint(id: string, event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        wipe(id);
    }
}

onMounted(() => {
    window.addEventListener('pointerdown', onWindowDown, true);
});

onBeforeUnmount(() => {
    window.removeEventListener('pointerdown', onWindowDown, true);
});
</script>

<template>
    <div
        class="barn"
        :class="{
            stopped,
            holding: tool.held.value && tool.at.value,
        }"
    >
        <DustMotes ref="motes" />

        <div class="barn-wrap">
            <ToyHero
                :name="character.name"
                :tagline="character.tagline"
                :description="character.description"
                :hint="toys.tool ? hint : undefined"
            >
                <template #corner>
                    <StasisClock :stopped="stopped" />
                </template>

                <template v-if="portrait" #portrait>
                    <div class="barn-frame">
                        <img
                            :src="portrait"
                            :alt="`${character.name}, a tall goat-horned nobleman in white and gold robes with a fleece cape, standing in a marble hall`"
                            draggable="false"
                        />
                        <span
                            class="barn-frame-glare"
                            aria-hidden="true"
                        ></span>
                    </div>
                </template>

                <template v-if="toys.tool" #tools>
                    <div class="barn-tools">
                        <button
                            ref="stand"
                            type="button"
                            class="barn-stand"
                            :class="{ empty: tool.held.value }"
                            :aria-label="
                                stopped
                                    ? `${toys.tool.alt}: strike again to let time go`
                                    : `${toys.tool.alt}: strike to stop time`
                            "
                            :title="
                                tool.held.value
                                    ? 'Put the scepter back'
                                    : 'Pick up the scepter'
                            "
                            @pointerdown="tool.rest.onPointerdown"
                            @pointerup="tool.rest.onPointerup"
                            @click="onStandClick"
                            @keydown="tool.rest.onKeydown"
                        >
                            <span class="barn-velvet" aria-hidden="true">
                                <img
                                    class="barn-outline"
                                    :src="`/storage/${toys.tool.image}`"
                                    alt=""
                                    draggable="false"
                                />
                                <img
                                    class="barn-staff"
                                    :src="`/storage/${toys.tool.image}`"
                                    alt=""
                                    draggable="false"
                                />
                                <i class="barn-hook barn-hook-a"></i>
                                <i class="barn-hook barn-hook-b"></i>
                                <span class="barn-case-glass"></span>
                            </span>
                        </button>

                        <!-- Only in the page while time is stopped. -->
                        <button
                            v-if="secretShown && toys.secret"
                            type="button"
                            class="barn-fleeting"
                            :aria-label="`Something hanging in the air: catch it`"
                            @pointerenter="onSecretPoint"
                            @click="catchSecret"
                        >
                            <span class="barn-streaks" aria-hidden="true">
                                <i></i><i></i><i></i>
                            </span>
                            <img
                                v-if="toys.secret.image"
                                :src="`/storage/${toys.secret.image}`"
                                alt=""
                                draggable="false"
                            />
                        </button>
                    </div>
                </template>
            </ToyHero>

            <section aria-labelledby="barn-facts">
                <h2 id="barn-facts" class="barn-eyebrow">The catalogue</h2>
                <FactBoard
                    class="barn-board"
                    :groups="toys.targets"
                    v-slot="{ item, index }"
                >
                    <FactCard
                        :text="item.text"
                        :open="isOpen(item.id)"
                        class="barn-card"
                        :class="{ wiping: wiping[item.id] }"
                        @point="onPoint(item.id, $event)"
                        @press="wipe(item.id)"
                    >
                        <template #hardware>
                            <span class="barn-plaque"
                                >No.
                                {{ String(index + 1).padStart(2, '0') }}</span
                            >
                            <span class="barn-glass"></span>
                            <span class="barn-glare"></span>
                        </template>
                        <template #cover>
                            <span class="barn-bar"></span>
                            <span class="barn-bar barn-short"></span>
                        </template>
                    </FactCard>
                </FactBoard>
            </section>

            <section aria-labelledby="barn-collection">
                <h2 id="barn-collection" class="barn-eyebrow">
                    His collection
                </h2>
                <p class="barn-lede">
                    He calls everything he keeps a friend. Every hidden thing
                    found on the site ends up here, under glass.
                </p>
                <CollectionCases :fresh="fresh" />
            </section>

            <section
                v-if="character.music_tracks.length"
                aria-labelledby="barn-music"
            >
                <h2 id="barn-music" class="barn-eyebrow">His music</h2>
                <AudioPlayer :tracks="character.music_tracks" />
            </section>

            <section
                v-if="character.diary_entries.length"
                aria-labelledby="barn-diary"
            >
                <h2 id="barn-diary" class="barn-eyebrow">His diary</h2>
                <DiaryPageFlip :entries="character.diary_entries" />
            </section>
        </div>

        <!-- The held gold of stopped time, over everything on the page. -->
        <div class="barn-tint" aria-hidden="true"></div>

        <TeleportDisc />

        <Teleport to="body">
            <div
                v-for="ring in rings"
                :key="ring.id"
                class="barn-ring"
                :class="{ release: !ring.stop }"
                :style="{ left: `${ring.x}px`, top: `${ring.y}px` }"
                aria-hidden="true"
            >
                <i class="barn-ring-flash"></i>
                <i class="barn-ring-a"></i>
                <i class="barn-ring-b"></i>
            </div>
        </Teleport>

        <HeldTool
            v-if="toys.tool"
            ref="scepter"
            :image="`/storage/${toys.tool.image}`"
            :at="tool.at.value"
            :grip="{ x: 0.5, y: 0.12 }"
            :angle="-28"
            :height="230"
        />
    </div>
</template>

<style scoped>
.barn {
    --toy-accent: #e9c46a;
    --toy-name-from: #fff3c4;
    --toy-name-to: #d4a72c;
    --toy-hint: #f1d58a;
    --fact-traits: #e9c46a;
    --fact-abilities: #34d399;
    --fact-cons: #f0a3a3;
    --fact-min: 210px;
    --fact-gap: 18px;

    position: relative;
    overflow: hidden;
    background:
        radial-gradient(ellipse 70% 40% at 50% 0%, #3a2c1255, transparent 70%),
        linear-gradient(180deg, #0f0c09, #0b0a0c 40%);
    color: #e8e8f0;
}

.barn.holding,
.barn.holding * {
    cursor: none;
}

.barn-wrap {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    gap: 34px;
    max-width: 1080px;
    margin: 0 auto;
    padding: 24px max(16px, env(safe-area-inset-right, 0px)) 110px
        max(16px, env(safe-area-inset-left, 0px));
}

.barn-eyebrow {
    margin: 0 0 14px;
    color: #e9c46a;
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

.barn-lede {
    max-width: 60ch;
    margin: -4px 0 14px;
    color: #a8a294;
    line-height: 1.6;
}

/* The portrait in a gilt frame. */
.barn-frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 3px solid #b58a2c;
    border-radius: 6px;
    background: #000;
    box-shadow:
        0 0 0 1px #3d2d0e,
        0 0 0 5px #0f0c09,
        0 0 0 6px #e9c46a55,
        0 18px 40px #000c;
}

.barn-frame img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}

.barn-frame-glare {
    position: absolute;
    top: -20%;
    bottom: -20%;
    left: 0;
    width: 38%;
    background: linear-gradient(
        90deg,
        transparent,
        #ffffff55 45%,
        #ffffff1a 60%,
        transparent
    );
    transform: translateX(-160%) skewX(-18deg);
    pointer-events: none;
}

/* The scepter's case: dark red velvet behind glass, two gold hooks, and the
   scepter's pale outline where it lies (so the empty case says what goes in
   it). */
.barn-stand {
    position: relative;
    display: block;
    margin-top: 6px;
    padding: 0;
    border: 0;
    border-radius: 8px;
    background: transparent;
    touch-action: none;
    cursor: grab;
    user-select: none;
    -webkit-user-select: none;
}

.barn-stand:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.barn-velvet {
    position: relative;
    display: block;
    overflow: hidden;
    width: 246px;
    height: 66px;
    border: 2px solid #b58a2c;
    border-radius: 8px;
    background:
        radial-gradient(ellipse 60% 80% at 40% 30%, #6b1f2e, transparent 75%),
        linear-gradient(180deg, #4a1220, #2a0912);
    box-shadow:
        0 6px 14px #000a,
        inset 0 0 0 1px #00000080,
        inset 0 6px 14px #0008;
}

.barn-velvet img {
    position: absolute;
    left: 50%;
    top: 50%;
    height: 228px;
    width: auto;
    max-width: none;
    translate: -50% -50%;
    rotate: -90deg;
    pointer-events: none;
}

.barn-outline {
    filter: brightness(0) invert(0.85);
    opacity: 0.14;
}

.barn-staff {
    filter: drop-shadow(0 3px 2px #000c) drop-shadow(0 0 6px #34d39955);
}

.barn-hook {
    position: absolute;
    top: 25px;
    width: 12px;
    height: 11px;
    border: 2px solid #e9c46a;
    border-top: 0;
    border-radius: 0 0 6px 6px;
    box-shadow: 0 2px 2px #0008;
}

/* The little gold post the hook stands on. */
.barn-hook::after {
    content: '';
    position: absolute;
    left: 50%;
    top: 100%;
    width: 3px;
    height: 40px;
    margin-left: -1.5px;
    background: linear-gradient(90deg, #8a6418, #f1d58a, #8a6418);
}

.barn-hook-a {
    left: 112px;
}

.barn-hook-b {
    right: 40px;
}

.barn-case-glass {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        112deg,
        transparent 20%,
        #ffffff22 27%,
        #ffffff08 36%,
        transparent 42%
    );
    pointer-events: none;
}

.barn-stand.empty {
    cursor: pointer;
}

.barn-stand.empty .barn-staff {
    opacity: 0;
}

.barn-stand.empty .barn-outline {
    opacity: 0.28;
}

/* The secret, frozen mid-flight with its motion streaks behind it, up in the
   air near the scepter's case (so it is on screen wherever the strike was
   made from). */
.barn-tools {
    position: relative;
}

.barn-fleeting {
    position: absolute;
    z-index: 6;
    top: -112px;
    right: 0;
    width: 128px;
    padding: 0;
    border: 0;
    background: transparent;
    rotate: -13deg;
    cursor: pointer;
}

.barn-fleeting img {
    position: relative;
    display: block;
    width: 100%;
    height: auto;
    border-radius: 2px;
    box-shadow:
        0 0 0 1px #e9c46a99,
        0 0 22px #e9c46a88,
        0 10px 18px #000c;
}

.barn-fleeting:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 6px;
}

.barn-streaks {
    position: absolute;
    top: 0;
    bottom: 0;
    right: 92%;
    width: 120px;
}

.barn-streaks i {
    position: absolute;
    right: 0;
    height: 2px;
    border-radius: 2px;
    background: linear-gradient(90deg, transparent, #fff3c4cc);
}

.barn-streaks i:nth-child(1) {
    top: 22%;
    width: 100%;
}

.barn-streaks i:nth-child(2) {
    top: 50%;
    width: 70%;
}

.barn-streaks i:nth-child(3) {
    top: 78%;
    width: 86%;
}

@media (max-width: 700px) {
    .barn-fleeting {
        top: -16px;
        right: -4px;
        width: 100px;
    }
}

/* Fact cards: specimens on dark velvet behind glass, each with a brass
   plaque. Until the pointer passes, the glass is fogged with dust. */
.barn-card {
    gap: 10px;
    min-height: 112px;
    padding: 38px 16px 18px;
    overflow: hidden;
    border: 1px solid #e9c46a40;
    border-radius: 6px;
    background:
        radial-gradient(ellipse 90% 60% at 50% 0%, #ffffff0d, transparent 70%),
        linear-gradient(180deg, #1b1520, #110d14);
    box-shadow:
        0 8px 18px #0009,
        inset 0 0 0 1px #00000080,
        inset 0 1px 0 #ffffff14;
    cursor: default;
}

.barn-plaque {
    position: absolute;
    z-index: 3;
    left: 12px;
    top: 11px;
    padding: 2px 7px;
    border-radius: 2px;
    background: linear-gradient(180deg, #e6c66e, #a77f27);
    box-shadow:
        inset 0 1px 0 #fff6,
        0 1px 1px #0008;
    color: #2b1d05;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 0.66rem;
    letter-spacing: 0.06em;
}

/* Fogged glass: a grey haze with specks of dust, blurring what is behind. */
.barn-glass {
    position: absolute;
    z-index: 2;
    inset: 0;
    background:
        radial-gradient(circle, #ffffff30 0.7px, transparent 1.3px) 0 0 / 9px
            9px,
        radial-gradient(circle, #ffffff1c 0.6px, transparent 1.2px) 4px 5px /
            13px 13px,
        linear-gradient(135deg, #c9c2b03a, #8a837430 50%, #c9c2b036);
    clip-path: inset(0 0 0 0);
    pointer-events: none;
}

.barn-card.open .barn-glass {
    clip-path: inset(0 0 0 100%);
}

/* Clear glass keeps a faint sheen once opened. */
.barn-card::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(
        115deg,
        transparent 30%,
        #ffffff0e 38%,
        transparent 46%
    );
    pointer-events: none;
}

.barn-glare {
    position: absolute;
    z-index: 3;
    top: -20%;
    bottom: -20%;
    left: 0;
    width: 34%;
    background: linear-gradient(
        90deg,
        transparent,
        #ffffffa0 45%,
        #ffffff30 60%,
        transparent
    );
    opacity: 0;
    transform: translateX(-160%) skewX(-18deg);
    pointer-events: none;
}

.barn-card :deep(.cover) {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 6px;
    filter: blur(2.5px);
}

.barn-bar {
    display: block;
    width: 86%;
    height: 9px;
    border-radius: 4px;
    background: #4a4252;
}

.barn-bar.barn-short {
    width: 52%;
}

.barn-card :deep(.line) {
    position: relative;
    z-index: 1;
    color: #f5efe0;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 1rem;
    line-height: 1.45;
}

.barn-card.open {
    border-color: #e9c46a80;
}

@media (max-width: 560px) {
    .barn {
        --fact-min: 150px;
        --fact-gap: 12px;
    }

    .barn-card {
        min-height: 104px;
        padding: 36px 12px 14px;
    }

    .barn-card :deep(.line) {
        font-size: 0.9rem;
    }
}

/* Stopped time: everything takes a held gold. */
.barn-tint {
    position: fixed;
    inset: 0;
    z-index: 30;
    background:
        radial-gradient(ellipse at center, transparent 45%, #3a2600aa), #d6a93a;
    mix-blend-mode: color;
    opacity: 0;
    pointer-events: none;
}

.barn.stopped .barn-tint {
    opacity: 0.42;
}

.barn.stopped .barn-frame {
    border-color: #e9c46a;
}

/* The strike: a flash, a bright gold ring and a softer one behind it. */
.barn-ring {
    position: fixed;
    z-index: 84;
    width: 0;
    height: 0;
    pointer-events: none;
}

.barn-ring i {
    position: absolute;
    left: 0;
    top: 0;
    border-radius: 50%;
    translate: -50% -50%;
}

.barn-ring-flash {
    width: 520px;
    height: 520px;
    background: radial-gradient(
        circle,
        #fff3c4aa,
        #e9c46a33 35%,
        transparent 65%
    );
    animation: barn-flash 0.6s ease-out both;
}

.barn-ring-a,
.barn-ring-b {
    width: 20px;
    height: 20px;
    border: 3px solid #f6d77a;
    box-shadow:
        0 0 14px #e9c46a,
        inset 0 0 10px #e9c46a99;
    animation: barn-ring 0.75s cubic-bezier(0.15, 0.7, 0.3, 1) both;
}

.barn-ring-b {
    border-width: 1.5px;
    animation-duration: 1s;
    animation-delay: 0.08s;
}

.barn-ring.release .barn-ring-a,
.barn-ring.release .barn-ring-b {
    border-color: #f5f0e0;
    box-shadow: 0 0 10px #ffffff88;
}

.barn-ring.release .barn-ring-flash {
    background: radial-gradient(circle, #ffffff55, transparent 55%);
}

@keyframes barn-ring {
    from {
        opacity: 1;
        transform: scale(1);
    }
    to {
        opacity: 0;
        transform: scale(22);
        border-width: 0.5px;
    }
}

@keyframes barn-flash {
    from {
        opacity: 1;
        transform: scale(0.3);
    }
    to {
        opacity: 0;
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: no-preference) {
    .barn-tint {
        transition: opacity 0.7s ease-out;
    }

    .barn-card.open .barn-glass {
        transition: clip-path 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .barn-card.wiping .barn-glare {
        animation: barn-wipe 0.75s ease-out both;
    }

    .barn-card.wiping :deep(.line) {
        animation: barn-line-in 0.7s ease-out both;
    }

    .barn-frame:hover .barn-frame-glare {
        transform: translateX(330%) skewX(-18deg);
        transition: transform 0.9s ease-out;
    }

    .barn-stand:not(.empty):hover .barn-staff {
        translate: -50% calc(-50% - 3px);
        filter: drop-shadow(0 6px 4px #000c) drop-shadow(0 0 10px #34d39988);
    }

    .barn-velvet img {
        transition:
            opacity 0.2s,
            translate 0.2s,
            filter 0.2s;
    }

    .barn-fleeting {
        animation: barn-appear 0.35s ease-out both;
    }
}

@keyframes barn-wipe {
    0% {
        opacity: 1;
        transform: translateX(-160%) skewX(-18deg);
    }
    100% {
        opacity: 1;
        transform: translateX(330%) skewX(-18deg);
    }
}

@keyframes barn-line-in {
    from {
        opacity: 0.3;
        filter: blur(4px);
    }
}

@keyframes barn-appear {
    from {
        opacity: 0;
        scale: 0.8;
    }
}
</style>
