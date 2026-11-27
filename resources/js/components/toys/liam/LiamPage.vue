<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AudioPlayer from '@/components/AudioPlayer.vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import FactBoard from '@/components/toys/FactBoard.vue';
import FactCard from '@/components/toys/FactCard.vue';
import HeldTool from '@/components/toys/HeldTool.vue';
import BulbString from '@/components/toys/liam/BulbString.vue';
import LooseBolt from '@/components/toys/liam/LooseBolt.vue';
import LoosePanel from '@/components/toys/liam/LoosePanel.vue';
import TeleportDisc from '@/components/toys/TeleportDisc.vue';
import ToyHero from '@/components/toys/ToyHero.vue';
import { useHeldTool } from '@/components/toys/useHeldTool';
import { useReveals } from '@/components/toys/useReveals';
import type { Track } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';
import type { CharacterToys } from '@/types/toys';

// Liam's page: the oversized wrench and his optimism (toys switch on). The
// page starts a little dim and in need of repair: his traits, abilities and
// cons are cards hanging crooked on loose bolts. His father's wrench (real art
// from the prop sheet) hangs on a rack; pick it up and it follows the pointer.
// Passing its jaw over a card's bolt gives the bolt a turn: the card swings
// straight, warms up and shows its line, and one more bulb lights on the
// string across the top. With every card fixed the page is bright and warm.
// The hidden secret is a loose panel up in the corner that the wrench opens.
//
// Touch: drag the wrench off the rack and over the bolts (it goes back when
// the finger lifts), or tap a card. Keyboard: every card is a button named by
// its line; Enter fixes it. Before scripts run and with reduced motion every
// card is already fixed and the page is bright. Fixes reset on every visit.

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

const START_HINT =
    'Things are a bit loose around here. His wrench is on the rack.';
const CALM_HINT = 'His wrench is on the rack.';
const HELD_HINT = 'Pass the wrench over a loose bolt.';
const TAP_HINT = 'Drag the wrench off the rack and over a loose bolt.';
const BACK_HINT = 'The wrench is back on the rack.';
const LOOSE_HINT = 'That one is loose. His wrench would sort it.';
const SECRET_HINT =
    'That panel was loose too. Someone tucked a sketch behind it.';

// How close (px) the wrench's jaw has to pass to a bolt to turn it.
const REACH = 30;
// The cards' crooked angles, varied so no two neighbours hang alike.
const TILTS = [-7, 5, -3.5, 8, -5.5, 3, -8, 6, -4, 7, -2.5, 5.5];

const { find } = useCollection();
const { interactive, isOpen, reveal, count } = useReveals();

const hint = ref(CALM_HINT);
const secretOpen = ref(false);
const justFixed = ref<Record<string, boolean>>({});
const rattling = ref<Record<string, boolean>>({});
// Transitions only once the page has settled, so the first paint does not
// animate from the no-script (all fixed) state to the dim one.
const live = ref(false);

const page = ref<HTMLElement | null>(null);
const wrench = ref<InstanceType<typeof HeldTool> | null>(null);
const panel = ref<InstanceType<typeof LoosePanel> | null>(null);

const total = computed(() =>
    props.toys.targets.reduce((n, group) => n + group.items.length, 0),
);
const fixed = computed(() => (interactive.value ? count.value : total.value));
const level = computed(() => (total.value ? fixed.value / total.value : 1));
const done = computed(() => fixed.value >= total.value);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

const tool = useHeldTool({
    onMove: (x, y) => tryBolts(x, y),
    onPick: () => say(HELD_HINT),
    onPutBack: () => say(BACK_HINT),
    onTap: () => say(TAP_HINT),
});

function say(text: string): void {
    hint.value = text;
}

function fixedLine(n: number): string {
    if (n >= total.value) {
        return 'All fixed. He is as surprised as anyone that it worked.';
    }

    if (n === 1) {
        return 'One fixed. That is a start.';
    }

    return n < total.value / 2
        ? `${n} fixed. It is looking better already.`
        : `${n} of ${total.value} fixed. Nearly there.`;
}

function flag(store: typeof justFixed, id: string, ms: number): void {
    store.value = { ...store.value, [id]: true };
    setTimeout(() => {
        const next = { ...store.value };
        delete next[id];
        store.value = next;
    }, ms);
}

function fix(id: string): void {
    if (!reveal(id)) {
        return;
    }

    flag(justFixed, id, 900);
    wrench.value?.turn();
    say(fixedLine(count.value));
}

function openSecret(): void {
    if (secretOpen.value || !props.toys.secret) {
        return;
    }

    secretOpen.value = true;
    wrench.value?.turn(70);
    find(props.toys.secret.id);
    say(SECRET_HINT);
}

function near(el: Element | null | undefined, x: number, y: number): boolean {
    if (!el) {
        return false;
    }

    const r = el.getBoundingClientRect();

    return (
        Math.hypot(x - (r.left + r.width / 2), y - (r.top + r.height / 2)) <
        REACH
    );
}

/** The wrench's jaw is at (x, y): turn any loose bolt it passes over. */
function tryBolts(x: number, y: number): void {
    const root = page.value;

    if (!root) {
        return;
    }

    for (const el of root.querySelectorAll<HTMLElement>('[data-bolt]')) {
        const id = el.dataset.bolt ?? '';

        if (!isOpen(id) && near(el, x, y)) {
            fix(id);
        }
    }

    if (!secretOpen.value && near(panel.value?.boltEl(), x, y)) {
        openSecret();
    }
}

/** The pointer came onto a card without the wrench: it rattles. */
function onPoint(id: string, event: PointerEvent): void {
    if (event.pointerType === 'touch' || tool.held.value || isOpen(id)) {
        return;
    }

    if (!rattling.value[id]) {
        flag(rattling, id, 450);
    }

    say(LOOSE_HINT);
}

function tilt(index: number): string {
    return `${TILTS[index % TILTS.length]}deg`;
}

onMounted(() => {
    if (interactive.value) {
        hint.value = START_HINT;
    }

    requestAnimationFrame(() =>
        requestAnimationFrame(() => (live.value = true)),
    );
});
</script>

<template>
    <div
        ref="page"
        class="liam"
        :class="{
            live,
            done,
            holding: tool.held.value && tool.at.value,
        }"
        :style="{ '--fix': level }"
    >
        <div class="wrap">
            <BulbString
                v-if="total"
                class="bulbs"
                :total="total"
                :lit="fixed"
            />

            <ToyHero
                :name="character.name"
                :tagline="character.tagline"
                :description="character.description"
                :hint="toys.tool ? hint : undefined"
            >
                <template v-if="toys.secret" #corner>
                    <LoosePanel
                        ref="panel"
                        :secret="toys.secret"
                        :open="secretOpen"
                        @open="openSecret"
                    />
                </template>

                <template v-if="portrait" #portrait>
                    <div class="frame">
                        <img
                            :src="portrait"
                            :alt="`${character.name}, a young man with a giant wrench on his shoulder, looking up at the stars over a snowy village`"
                            draggable="false"
                        />
                    </div>
                </template>

                <template v-if="toys.tool" #tools>
                    <button
                        type="button"
                        class="rack"
                        :class="{ empty: tool.held.value }"
                        :aria-pressed="tool.held.value"
                        :aria-label="
                            tool.held.value
                                ? `Put ${toys.tool.alt.toLowerCase()} back on the rack`
                                : `${toys.tool.alt}: pick it up`
                        "
                        :title="
                            tool.held.value
                                ? 'Put the wrench back'
                                : 'Pick up the wrench'
                        "
                        @pointerdown="tool.rest.onPointerdown"
                        @pointerup="tool.rest.onPointerup"
                        @click="tool.rest.onClick"
                        @keydown="tool.rest.onKeydown"
                    >
                        <span class="pegboard" aria-hidden="true">
                            <img
                                class="outline"
                                :src="`/storage/${toys.tool.image}`"
                                alt=""
                                draggable="false"
                            />
                            <img
                                class="tool"
                                :src="`/storage/${toys.tool.image}`"
                                alt=""
                                draggable="false"
                            />
                            <i class="peg left"></i>
                            <i class="peg right"></i>
                        </span>
                    </button>
                </template>
            </ToyHero>

            <section v-if="total" aria-labelledby="liam-facts">
                <h2 id="liam-facts" class="eyebrow">What makes him tick</h2>
                <FactBoard
                    class="facts"
                    :groups="toys.targets"
                    v-slot="{ item, index }"
                >
                    <FactCard
                        :text="item.text"
                        :open="isOpen(item.id)"
                        class="card"
                        :class="{
                            fixed: justFixed[item.id],
                            rattle: rattling[item.id],
                        }"
                        :style="{ '--tilt': tilt(index) }"
                        @point="onPoint(item.id, $event)"
                        @press="fix(item.id)"
                    >
                        <template #hardware>
                            <span class="bolt" :data-bolt="item.id">
                                <LooseBolt :tight="isOpen(item.id)" />
                            </span>
                        </template>
                        <template #cover>
                            <span class="bar"></span>
                            <span class="bar short"></span>
                        </template>
                    </FactCard>
                </FactBoard>
            </section>

            <section
                v-if="character.music_tracks.length"
                aria-labelledby="liam-music"
            >
                <h2 id="liam-music" class="eyebrow">His music</h2>
                <AudioPlayer :tracks="character.music_tracks" />
            </section>

            <section
                v-if="character.diary_entries.length"
                aria-labelledby="liam-diary"
            >
                <h2 id="liam-diary" class="eyebrow">His diary</h2>
                <DiaryPageFlip :entries="character.diary_entries" />
            </section>
        </div>

        <TeleportDisc />

        <HeldTool
            v-if="toys.tool"
            ref="wrench"
            :image="`/storage/${toys.tool.image}`"
            :at="tool.at.value"
            :grip="{ x: 0.5, y: 0.1 }"
            :angle="-32"
            :height="210"
        />
    </div>
</template>

<style scoped>
@property --fix {
    syntax: '<number>';
    inherits: true;
    initial-value: 1;
}

.liam {
    --toy-accent: #f59e0b;
    --toy-name-from: #fde68a;
    --toy-name-to: #f97316;
    --toy-hint: #fbbf24;
    --fact-traits: #fbbf24;
    --fact-abilities: #f97316;
    --fact-cons: #f87171;
    --fact-min: 200px;
    --fact-gap: 22px;
    --tilt-k: 1;

    position: relative;
    overflow: hidden;
    /* Cold and dim at 0, warm at 1. */
    background: color-mix(in oklab, #07080b, #251a0c calc(var(--fix) * 100%));
    color: #e8e8f0;
}

/* The warm light the bulbs throw down the page. */
.liam::before {
    content: '';
    position: absolute;
    inset: 0 0 auto;
    height: 1100px;
    background: radial-gradient(
        ellipse 75% 60% at 50% 0%,
        #ffb35c,
        transparent 70%
    );
    opacity: calc(0.03 + var(--fix) * 0.24);
    pointer-events: none;
}

.liam.holding,
.liam.holding * {
    cursor: none;
}

.wrap {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 28px;
    max-width: 1080px;
    margin: 0 auto;
    padding: 0 max(16px, env(safe-area-inset-right, 0px)) 96px
        max(16px, env(safe-area-inset-left, 0px));
}

.bulbs {
    margin: 0 0 -30px;
}

.eyebrow {
    margin: 0 0 14px;
    color: #f59e0b;
    font-size: 0.72rem;
    font-weight: 400;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}

.frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 1px solid
        color-mix(in oklab, #2a2838, #6b4a1f calc(var(--fix) * 100%));
    border-radius: 12px;
    background: #000;
}

.frame img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    filter: brightness(calc(0.62 + var(--fix) * 0.38))
        saturate(calc(0.6 + var(--fix) * 0.4));
}

/* The rack: a scrap of pegboard with the wrench across two pegs and its
   outline painted behind it, the way a workshop marks where a tool goes. */
.rack {
    display: block;
    padding: 0;
    border: 0;
    border-radius: 10px;
    background: transparent;
    touch-action: none;
    cursor: grab;
    user-select: none;
    -webkit-user-select: none;
}

.rack:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.pegboard {
    position: relative;
    display: block;
    width: 196px;
    height: 70px;
    border: 1px solid #3a3226;
    border-radius: 10px;
    background:
        radial-gradient(circle, #0b0a08 1.6px, transparent 2.2px) 6px 6px / 14px
            14px,
        linear-gradient(180deg, #3b3328, #2a241c);
    box-shadow:
        0 4px 12px #0009,
        inset 0 1px 0 #ffffff14;
}

.pegboard img {
    position: absolute;
    left: 50%;
    top: 50%;
    height: 168px;
    width: auto;
    max-width: none;
    translate: -50% -50%;
    rotate: -90deg;
    pointer-events: none;
}

.outline {
    filter: brightness(0) invert(0.85);
    opacity: 0.16;
}

.tool {
    filter: drop-shadow(0 3px 2px #000c);
}

.peg {
    position: absolute;
    top: 46px;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #d9d4c8, #6b665c 70%);
    box-shadow: 0 2px 2px #000a;
}

.peg.left {
    left: 58px;
}

.peg.right {
    right: 50px;
}

.rack.empty {
    cursor: pointer;
}

.rack.empty .tool {
    opacity: 0;
}

.rack.empty .outline {
    opacity: 0.3;
}

/* Fact cards: small plates hanging on one bolt each, crooked until fixed. */
.card {
    align-items: stretch;
    gap: 10px;
    min-height: 116px;
    padding: 40px 16px 16px;
    border: 1px solid #262931;
    border-radius: 10px;
    background: linear-gradient(180deg, #16181d, #101115);
    box-shadow:
        0 6px 14px #0008,
        inset 0 1px 0 #ffffff0d;
    transform-origin: 50% 21px;
    transform: translateY(4px) rotate(calc(var(--tilt) * var(--tilt-k)));
    cursor: default;
}

/* The two bolts it has lost: empty holes in the top corners. */
.card::before,
.card::after {
    content: '';
    position: absolute;
    top: 12px;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #050506;
    box-shadow:
        inset 0 1px 2px #000,
        0 1px 0 #ffffff12;
}

.card::before {
    left: 12px;
}

.card::after {
    right: 12px;
}

@media (max-width: 560px) {
    .liam {
        --fact-min: 150px;
        --fact-gap: 16px;
        --tilt-k: 0.7;
    }

    .card {
        min-height: 104px;
        padding: 38px 12px 14px;
    }

    .card :deep(.line) {
        font-size: 0.85rem;
    }
}

.bolt {
    position: absolute;
    left: 50%;
    top: 7px;
    width: 28px;
    height: 28px;
    margin-left: -14px;
}

.card :deep(.cover) {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 4px;
}

.bar {
    display: block;
    width: 88%;
    height: 8px;
    border-radius: 4px;
    background: #22252c;
}

.bar.short {
    width: 54%;
}

.card :deep(.line) {
    color: #fdebd0;
    font-size: 0.92rem;
    font-weight: 600;
    line-height: 1.45;
}

.card.open {
    border-color: #b7791f80;
    background: linear-gradient(180deg, #2b1e0f, #1a1209);
    box-shadow:
        0 6px 18px #0008,
        0 0 26px #f59e0b26,
        inset 0 1px 0 #ffd27a2a;
    transform: none;
}

@media (prefers-reduced-motion: no-preference) {
    .live {
        transition: --fix 0.9s ease-out;
    }

    .live .card {
        transition:
            transform 0.9s cubic-bezier(0.34, 1.5, 0.5, 1),
            background 0.6s,
            border-color 0.6s,
            box-shadow 0.6s;
    }

    .card.rattle {
        animation: card-rattle 0.45s;
    }

    .card.fixed :deep(.line) {
        animation: line-in 0.6s 0.2s both;
    }

    .card.fixed .bolt::after {
        content: '';
        position: absolute;
        inset: -10px;
        border-radius: 50%;
        background: radial-gradient(circle, #ffd27aaa, transparent 65%);
        animation: spark 0.7s ease-out both;
    }

    .rack:not(.empty):hover .tool {
        translate: -50% calc(-50% - 3px);
        filter: drop-shadow(0 6px 4px #000c);
    }

    .pegboard img {
        transition:
            opacity 0.2s,
            translate 0.2s,
            filter 0.2s;
    }
}

@keyframes card-rattle {
    25% {
        transform: translateY(4px)
            rotate(calc(var(--tilt) * var(--tilt-k) + 4deg));
    }
    60% {
        transform: translateY(4px)
            rotate(calc(var(--tilt) * var(--tilt-k) - 2deg));
    }
}

@keyframes line-in {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
}

@keyframes spark {
    from {
        opacity: 1;
        transform: scale(0.4);
    }
    to {
        opacity: 0;
        transform: scale(1.6);
    }
}
</style>
