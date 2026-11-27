<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import AudioPlayer from '@/components/AudioPlayer.vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import EyeBeams from '@/components/toys/clyde/EyeBeams.vue';
import Readout from '@/components/toys/clyde/Readout.vue';
import SootPlate from '@/components/toys/clyde/SootPlate.vue';
import FactBoard from '@/components/toys/FactBoard.vue';
import FactCard from '@/components/toys/FactCard.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import ToyHero from '@/components/toys/ToyHero.vue';
import { useReveals } from '@/components/toys/useReveals';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys } from '@/types/toys';

// Clyde's page: eye beams (toys switch on). A dark page; two red beams leave
// the eyes of his portrait (eye positions in config, like Nyxara's) and meet
// wherever the pointer is. A fact card the beams land on is scanned: a scan
// line sweeps it and its line prints out like a readout. The hidden secret is
// a soot-black plate up in the corner: hold the beams on it and they burn the
// soot away from a drawing underneath.
//
// Mouse and pen: the beams follow the pointer and rest when it leaves the
// window (or comes too close to his own face). Touch: nothing to follow
// between touches, so the beams rest until a card (or the plate) is tapped,
// then hold on it; tapping empty page rests them again. Keyboard: every card
// is a button named by its line; Enter scans it, and on the plate Enter aims
// the beams there. Before scripts run and with reduced motion there are no
// beams and every card is simply shown. Scans reset on every visit.

interface DiaryEntry {
    id: number;
    entry_number: number;
    title: string;
    content: string;
    entry_date?: string;
    published: boolean;
}

interface Point {
    x: number;
    y: number;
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

const MOUSE_HINT = 'He is watching. Wherever you point, he looks.';
const TOUCH_HINT = 'He is watching. Pick a card and he looks at it.';
const ANOMALY_HINT = 'Anomaly… detected.';
const SECRET_HINT =
    'The beams burned the soot off the plate. Someone drew him underneath.';

// Beams rest when the pointer is this close (px) to the middle of his eyes.
const TOO_CLOSE = 70;
// How long (ms) the beams must stay on the plate to burn it clean, and how
// fast the heat fades (per second) once they leave it.
const BURN_MS = 1600;
const COOL_PER_S = 0.45;

const { find } = useCollection();
const { interactive, isOpen, reveal, count } = useReveals();

const hint = ref(MOUSE_HINT);
const scanning = ref<Record<string, boolean>>({});
const aimedId = ref<string | null>(null);
const heat = ref(0);
const secretFound = ref(false);
const plateLight = shallowRef<Point | null>(null);
const beams = shallowRef<{ eyes: Point[]; to: Point | null }>({
    eyes: [],
    to: null,
});
const beamsOn = ref(false);

const page = ref<HTMLElement | null>(null);
const frame = ref<HTMLElement | null>(null);
const plate = ref<InstanceType<typeof SootPlate> | null>(null);

let pointer: Point | null = null;
let aimEl: HTMLElement | null = null;
let loop = 0;
let last = 0;
let warned = false;
let lastKey = '';
let stillFrames = 0;

const total = computed(() =>
    props.toys.targets.reduce((n, group) => n + group.items.length, 0),
);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

function say(text: string): void {
    hint.value = text;
}

function scannedLine(n: number): string {
    if (n >= total.value) {
        return 'Scan complete. Every record archived.';
    }

    return n === 1
        ? 'Record… archived.'
        : `${n} of ${total.value} records archived.`;
}

function scan(id: string): void {
    if (!reveal(id)) {
        return;
    }

    scanning.value = { ...scanning.value, [id]: true };
    setTimeout(() => {
        const next = { ...scanning.value };
        delete next[id];
        scanning.value = next;
    }, 1300);

    say(scannedLine(count.value));
}

function findSecret(): void {
    if (secretFound.value || !props.toys.secret) {
        return;
    }

    secretFound.value = true;
    heat.value = 1;
    find(props.toys.secret.id);
    say(SECRET_HINT);
}

/** The eye centres on screen, from the portrait frame and the config. */
function eyePoints(): Point[] {
    const el = frame.value;

    if (!el) {
        return [];
    }

    const r = el.getBoundingClientRect();

    return props.toys.eyes.map((eye) => ({
        x: r.left + (r.width * eye.left) / 100,
        y: r.top + (r.height * eye.top) / 100,
    }));
}

function centre(el: Element): Point {
    const r = el.getBoundingClientRect();

    return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
}

function inside(p: Point, r: DOMRect, slack = 0): boolean {
    return (
        p.x >= r.left - slack &&
        p.x <= r.right + slack &&
        p.y >= r.top - slack &&
        p.y <= r.bottom + slack
    );
}

function frameTick(now: number): void {
    const dt = last ? Math.min(0.05, (now - last) / 1000) : 0;
    last = now;

    const eyes = eyePoints();
    let to: Point | null = aimEl?.isConnected ? centre(aimEl) : pointer;

    if (to && eyes.length) {
        const mid = {
            x: eyes.reduce((s, e) => s + e.x, 0) / eyes.length,
            y: eyes.reduce((s, e) => s + e.y, 0) / eyes.length,
        };

        if (Math.hypot(to.x - mid.x, to.y - mid.y) < TOO_CLOSE) {
            to = null;
        }
    }

    beamsOn.value = to !== null && eyes.length > 0;
    // Keep the last spot while the beams fade out.
    beams.value = { eyes, to: to ?? beams.value.to };

    // The secret plate: lit by the beams, and heated while they stay on it.
    const plateEl = plate.value?.el();
    let onPlate = false;

    if (plateEl && !secretFound.value) {
        const r = plateEl.getBoundingClientRect();
        plateLight.value =
            to && beamsOn.value ? { x: to.x - r.left, y: to.y - r.top } : null;
        onPlate = !!to && beamsOn.value && inside(to, r, 4);

        if (onPlate) {
            heat.value = Math.min(1, heat.value + (dt * 1000) / BURN_MS);

            if (!warned && heat.value > 0.08) {
                warned = true;
                say(ANOMALY_HINT);
            }

            if (heat.value >= 1) {
                findSecret();
            }
        } else if (heat.value > 0) {
            heat.value = Math.max(0, heat.value - dt * COOL_PER_S);
        }
    }

    // Nothing moved for a few frames: let the loop sleep (the beams stay
    // drawn) until the pointer, a scroll or a resize wakes it.
    const key = [...eyes, to ?? { x: -1, y: -1 }]
        .map((p) => `${Math.round(p.x)},${Math.round(p.y)}`)
        .join(' ');
    const heating = onPlate || (heat.value > 0 && !secretFound.value);
    stillFrames = key === lastKey && !heating ? stillFrames + 1 : 0;
    lastKey = key;

    if (beamsOn.value && stillFrames > 10) {
        loop = 0;
        last = 0;
    } else if (beamsOn.value || heating) {
        loop = requestAnimationFrame(frameTick);
    } else {
        loop = 0;
        last = 0;
        plateLight.value = null;
    }
}

function wake(): void {
    if (!loop && interactive.value) {
        loop = requestAnimationFrame(frameTick);
    }
}

function onWindowMove(event: PointerEvent): void {
    if (event.pointerType === 'touch') {
        return;
    }

    pointer = { x: event.clientX, y: event.clientY };
    aimEl = null;
    aimedId.value = null;
    wake();
}

function onWindowOut(event: MouseEvent): void {
    if (!event.relatedTarget) {
        pointer = null;
        wake();
    }
}

/** Hold the beams on one element (touch and keyboard: nothing to follow). */
function aimAt(el: HTMLElement, id: string | null): void {
    pointer = null;
    aimEl = el;
    aimedId.value = id;
    wake();
}

/** The pointer came onto a card: with a mouse, the beams are on it. */
function onPoint(id: string, event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        scan(id);
    }
}

function onPress(id: string, event: MouseEvent): void {
    scan(id);

    if (!pointer && event.currentTarget instanceof HTMLElement) {
        aimAt(event.currentTarget, id);
    }
}

function onPlatePress(event: MouseEvent): void {
    if (!interactive.value) {
        findSecret();

        return;
    }

    if (!pointer && event.currentTarget instanceof HTMLElement) {
        aimAt(event.currentTarget, null);
    }
}

/** A tap on empty page (not a card or the plate) rests the beams. */
function onPageClick(event: MouseEvent): void {
    if (pointer || !aimEl) {
        return;
    }

    // The path, not event.target: a scan swaps the card's cover out of the
    // DOM before the click bubbles up here.
    const onAimable = event
        .composedPath()
        .some(
            (node) =>
                node instanceof Element &&
                node.matches('.clyde-card, .soot-spot'),
        );

    if (!onAimable) {
        aimEl = null;
        aimedId.value = null;
        wake();
    }
}

onMounted(() => {
    if (!interactive.value) {
        return;
    }

    if (window.matchMedia('(hover: none)').matches) {
        hint.value = TOUCH_HINT;
    }

    window.addEventListener('pointermove', onWindowMove, { passive: true });
    window.addEventListener('mouseout', onWindowOut);
    window.addEventListener('scroll', wake, { passive: true });
    window.addEventListener('resize', wake, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('pointermove', onWindowMove);
    window.removeEventListener('mouseout', onWindowOut);
    window.removeEventListener('scroll', wake);
    window.removeEventListener('resize', wake);

    if (loop) {
        cancelAnimationFrame(loop);
    }
});
</script>

<template>
    <div
        ref="page"
        class="clyde"
        :class="{ 'beams-on': beamsOn }"
        @click="onPageClick"
    >
        <div class="clyde-wrap">
            <ToyHero
                :name="character.name"
                :tagline="character.tagline"
                :description="character.description"
                :hint="interactive && toys.eyes.length ? hint : undefined"
            >
                <template v-if="toys.secret" #corner>
                    <SootPlate
                        ref="plate"
                        :secret="toys.secret"
                        :heat="heat"
                        :found="secretFound"
                        :light="plateLight"
                        @press="onPlatePress"
                    />
                </template>

                <template v-if="portrait" #portrait>
                    <div ref="frame" class="clyde-frame">
                        <img
                            :src="portrait"
                            :alt="`${character.name}, a towering figure of armour and exposed muscle with a glowing red visor, walking through snow among broken machines`"
                            draggable="false"
                        />
                        <span
                            v-for="(eye, i) in toys.eyes"
                            :key="i"
                            class="clyde-eye"
                            :style="{
                                left: `${eye.left}%`,
                                top: `${eye.top}%`,
                            }"
                            aria-hidden="true"
                        ></span>
                    </div>
                </template>
            </ToyHero>

            <section v-if="total" aria-labelledby="clyde-facts">
                <h2 id="clyde-facts" class="clyde-eyebrow">
                    What he is made of
                </h2>
                <FactBoard
                    class="clyde-facts"
                    :groups="toys.targets"
                    v-slot="{ item, index }"
                >
                    <FactCard
                        :text="item.text"
                        :open="isOpen(item.id)"
                        class="clyde-card"
                        :class="{
                            scanning: scanning[item.id],
                            aimed: aimedId === item.id,
                        }"
                        @point="onPoint(item.id, $event)"
                        @press="onPress(item.id, $event)"
                    >
                        <template #hardware>
                            <span class="clyde-corners"></span>
                            <span class="clyde-tag">{{
                                String(index + 1).padStart(2, '0')
                            }}</span>
                        </template>
                        <template #cover>
                            <span class="clyde-bar"></span>
                            <span class="clyde-bar clyde-short"></span>
                        </template>
                        <template #line>
                            <Readout :text="item.text" :print="interactive" />
                        </template>
                    </FactCard>
                </FactBoard>
            </section>

            <section
                v-if="character.music_tracks.length"
                aria-labelledby="clyde-music"
            >
                <h2 id="clyde-music" class="clyde-eyebrow">His music</h2>
                <AudioPlayer :tracks="character.music_tracks" />
            </section>

            <section
                v-if="character.diary_entries.length"
                aria-labelledby="clyde-diary"
            >
                <h2 id="clyde-diary" class="clyde-eyebrow">His diary</h2>
                <DiaryPageFlip :entries="character.diary_entries" />
            </section>
        </div>

        <TeleportDisc />

        <EyeBeams
            v-if="interactive && toys.eyes.length"
            :eyes="beams.eyes"
            :to="beams.to"
            :on="beamsOn"
        />
    </div>
</template>

<style scoped>
.clyde {
    --toy-accent: #ef4444;
    --toy-name-from: #fca5a5;
    --toy-name-to: #dc2626;
    --toy-hint: #f87171;
    --fact-traits: #f87171;
    --fact-abilities: #ef4444;
    --fact-cons: #fb923c;
    --fact-min: 200px;
    --fact-gap: 16px;

    position: relative;
    overflow: hidden;
    background: #060607;
    color: #e8e8f0;
}

/* A low red haze from the top, like the light off his visor. */
.clyde::before {
    content: '';
    position: absolute;
    inset: 0 0 auto;
    height: 900px;
    background: radial-gradient(
        ellipse 70% 55% at 30% 0%,
        #7f1d1d,
        transparent 70%
    );
    opacity: 0.32;
    pointer-events: none;
}

/* His scanning grid, faint on the floor of the page. */
.clyde::after {
    content: '';
    position: absolute;
    inset: auto 0 0;
    height: 420px;
    background:
        linear-gradient(#ff3b2f12 1px, transparent 1px) 0 0 / 38px 38px,
        linear-gradient(90deg, #ff3b2f12 1px, transparent 1px) 0 0 / 38px 38px;
    -webkit-mask-image: linear-gradient(transparent, #000);
    mask-image: linear-gradient(transparent, #000);
    pointer-events: none;
}

.clyde-wrap {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 28px;
    max-width: 1080px;
    margin: 0 auto;
    padding: 0 max(16px, env(safe-area-inset-right, 0px)) 96px
        max(16px, env(safe-area-inset-left, 0px));
}

/* On a phone the plate sits above the portrait: give the back-link row
   room for it, so it never covers the painting. */
@media (max-width: 479px) {
    .clyde-wrap :deep(.hero > .top) {
        min-height: 66px;
        align-items: flex-start;
    }
}

.clyde-eyebrow {
    margin: 0 0 14px;
    color: #ef4444;
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

.clyde-frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 1px solid #3a1414;
    border-radius: 12px;
    background: #000;
}

.clyde-frame img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}

/* A soft glow over each eye on the painting; brighter while the beams fire. */
.clyde-eye {
    position: absolute;
    width: 9%;
    aspect-ratio: 1;
    translate: -50% -50%;
    border-radius: 50%;
    background: radial-gradient(circle, #ff5a4a66, transparent 65%);
    mix-blend-mode: screen;
    pointer-events: none;
}

.beams-on .clyde-eye {
    background: radial-gradient(
        circle,
        #ffd6cc,
        #ff3b2f99 30%,
        transparent 68%
    );
}

/* Fact cards: dark readout panels with sighting brackets in the corners. */
.clyde-card {
    align-items: stretch;
    gap: 10px;
    min-height: 104px;
    padding: 30px 16px 16px;
    overflow: hidden;
    border: 1px solid #22181a;
    border-radius: 8px;
    background: linear-gradient(180deg, #121014, #0b0a0c);
    box-shadow:
        0 6px 14px #0008,
        inset 0 1px 0 #ffffff0a;
    cursor: crosshair;
}

.clyde-corners {
    position: absolute;
    inset: 8px;
    pointer-events: none;
    background:
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 0 0 / 10px
            1px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 0 0 / 1px
            10px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 100% 0 /
            10px 1px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 100% 0 / 1px
            10px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 0 100% /
            10px 1px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 0 100% / 1px
            10px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 100% 100% /
            10px 1px no-repeat,
        linear-gradient(var(--clyde-bracket), var(--clyde-bracket)) 100% 100% /
            1px 10px no-repeat;
}

.clyde-card {
    --clyde-bracket: #4a2a2c;
}

.clyde-tag {
    position: absolute;
    top: 10px;
    right: 22px;
    color: #5b3a3c;
    font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace;
    font-size: 0.66rem;
    letter-spacing: 0.12em;
}

.clyde-card :deep(.cover) {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.clyde-bar {
    display: block;
    width: 86%;
    height: 8px;
    border-radius: 2px;
    background: repeating-linear-gradient(
        90deg,
        #1e1a1d 0 10px,
        #19161a 10px 12px
    );
}

.clyde-short {
    width: 52%;
}

.clyde-card :deep(.line) {
    color: #ffe4de;
    font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace;
    font-size: 0.86rem;
    line-height: 1.5;
    text-shadow: 0 0 8px #ff3b2f55;
}

/* Under the beams: the brackets and the edge go red. */
.clyde-card:hover,
.clyde-card.aimed {
    --clyde-bracket: #ff4d3d;
    border-color: #7f1d1d;
}

.clyde-card.open {
    --clyde-bracket: #9b2c2c;
    border-color: #4a1d1d;
    background: linear-gradient(180deg, #1c0f10, #120a0b);
}

.clyde-card.open .clyde-tag {
    color: #f87171;
}

@media (max-width: 560px) {
    .clyde {
        --fact-min: 150px;
        --fact-gap: 12px;
    }

    .clyde-card {
        min-height: 96px;
        padding: 28px 12px 14px;
    }

    .clyde-card :deep(.line) {
        font-size: 0.8rem;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .clyde-card {
        transition:
            border-color 0.3s,
            background 0.6s,
            box-shadow 0.3s;
    }

    .clyde-eye {
        animation: clyde-visor-breathe 4s ease-in-out infinite;
    }

    /* The scan: a red line sweeps down the card with a fading trail and the
       grid flashes up behind it. */
    .clyde-card.scanning::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 34px;
        background: linear-gradient(
            180deg,
            transparent,
            #ff3b2f22 60%,
            #ff3b2f66 94%,
            #ffd0c8 97%,
            #ff3b2f 100%
        );
        box-shadow: 0 2px 12px #ff3b2f88;
        pointer-events: none;
        animation: clyde-sweep 0.85s cubic-bezier(0.4, 0, 0.3, 1) both;
    }

    .clyde-card.scanning::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            linear-gradient(#ff3b2f22 1px, transparent 1px) 0 0 / 100% 7px,
            radial-gradient(ellipse at 50% 50%, #ff3b2f18, transparent 70%);
        pointer-events: none;
        animation: clyde-grid 1.2s ease-out both;
    }

    .clyde-card.scanning {
        box-shadow:
            0 6px 14px #0008,
            0 0 22px #ff3b2f40;
    }
}

@keyframes clyde-sweep {
    from {
        top: -34px;
    }
    to {
        top: 100%;
    }
}

@keyframes clyde-grid {
    from {
        opacity: 1;
    }
    to {
        opacity: 0;
    }
}

@keyframes clyde-visor-breathe {
    50% {
        opacity: 0.6;
    }
}
</style>
