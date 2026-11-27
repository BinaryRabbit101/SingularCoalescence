<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AudioPlayer from '@/components/AudioPlayer.vue';
import DiaryPageFlip from '@/components/DiaryPageFlip.vue';
import StorageCube from '@/components/toys/charlotte/StorageCube.vue';
import TwinDisc from '@/components/toys/charlotte/TwinDisc.vue';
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
// Storage Cubes: every fact is packed in a small matte-black cube on a shelf.
// Pointing at a cube (a tap on touch) unfolds it: the lid flips back, the
// walls fall flat, folded-space light bursts out and the fact forms out of
// that light above it. Cubes stay open for the visit; sweeping the pointer
// along a row opens them one after another without stopping.
//
// Teleportation Discs: an orange disc stuck up by her name and its purple
// twin stuck down by her diary. Press one and you go through it: the page
// swirls into that disc and you come out of the other, which lands where the
// first one was on screen. Press the twin to come back.
//
// The portrait: pointed at (focus from the keyboard, a tap on touch) the two
// of her drift apart and blend into her merged form, the same effect as her
// home card. Reduced motion: no effect, the portrait never changes.
//
// Hidden secret: one cube that is not on the shelves. It sits on the desk in
// her portrait, above the blend; opening it brings out a sketch of both of her.
//
// Keyboard and screen readers: each card is a button named by its fact; the
// discs and the desk cube are buttons. Before scripts run and with reduced
// motion every cube is already open and nothing moves; the discs still jump.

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
    'Everything she keeps is folded into Storage Cubes. Point at one.';
const TOUCH_HINT =
    'Everything she keeps is folded into Storage Cubes. Touch one.';
const SECRET_HINT =
    'A cube left on her desk. Inside, a sketch of both of her. Barnabas has it now.';

const { find } = useCollection();
const { interactive, isOpen, reveal, count } = useReveals();

const hint = ref(MOUSE_HINT);
const opening = ref<Record<string, boolean>>({});
const secretOpen = ref(false);
const crossing = ref(false);

const upDisc = ref<InstanceType<typeof TwinDisc> | null>(null);
const downDisc = ref<InstanceType<typeof TwinDisc> | null>(null);

const total = computed(() =>
    props.toys.targets.reduce((n, group) => n + group.items.length, 0),
);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

// Her merged picture, when it is published: the portrait blends into it while
// pointed at. Without it the portrait just sits there.
const mergedPortrait = computed(() =>
    props.toys.merged_image ? `/storage/${props.toys.merged_image}` : null,
);

// A tap on touch toggles the blend (hover and focus do it elsewhere).
const merging = ref(false);

// Where the purple disc is stuck: by her diary, or at the foot of the page.
const downCaption = computed(() =>
    props.character.diary_entries.length ? 'Her diary' : 'The bottom',
);

function say(text: string): void {
    hint.value = text;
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

function reduced(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function discEl(
    disc: InstanceType<typeof TwinDisc> | null,
): HTMLElement | null {
    const el = disc?.$el as HTMLElement | undefined;

    return el?.querySelector<HTMLElement>('.char-td-disc') ?? null;
}

function centre(el: HTMLElement): { x: number; y: number } {
    const r = el.getBoundingClientRect();

    return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
}

/** A swirl of light centred on a point, covering the whole screen. */
function vortex(x: number, y: number, color: string): HTMLElement {
    const reach =
        Math.hypot(
            Math.max(x, window.innerWidth - x),
            Math.max(y, window.innerHeight - y),
        ) * 1.1;
    const el = document.createElement('div');
    el.setAttribute('aria-hidden', 'true');
    Object.assign(el.style, {
        position: 'fixed',
        left: `${x - reach}px`,
        top: `${y - reach}px`,
        width: `${reach * 2}px`,
        height: `${reach * 2}px`,
        zIndex: '90',
        borderRadius: '50%',
        pointerEvents: 'none',
        // A white-hot eye, three soft arms of her colour (the turning makes
        // them swirl) fading into the dark of the crossing.
        background: [
            `radial-gradient(circle, #ffffff 0 1%, color-mix(in srgb, ${color} 80%, #fff) 2.5%, transparent 9%)`,
            `radial-gradient(circle, transparent 0 14%, #07060cb0 42%, #07060c 72%)`,
            `conic-gradient(from 0deg, ${color}, transparent 55deg 65deg, ${color} 120deg, transparent 175deg 185deg, ${color} 240deg, transparent 295deg 305deg, ${color} 360deg)`,
            `color-mix(in srgb, ${color} 18%, #07060c)`,
        ].join(', '),
        filter: 'blur(10px)',
        willChange: 'transform, opacity',
    });
    document.body.appendChild(el);

    return el;
}

/** Go through one disc and come out of its twin. */
async function cross(from: 'up' | 'down'): Promise<void> {
    if (crossing.value) {
        return;
    }

    const a = discEl(from === 'up' ? upDisc.value : downDisc.value);
    const b = discEl(from === 'up' ? downDisc.value : upDisc.value);
    const twinButton = (from === 'up' ? downDisc.value : upDisc.value)?.$el as
        | HTMLElement
        | undefined;

    if (!a || !b) {
        return;
    }

    const start = centre(a);
    const jump = () => {
        // The twin lands where this disc was on screen (as near as the page
        // allows at its ends).
        window.scrollBy({
            top: centre(b).y - start.y,
            behavior: 'instant' as ScrollBehavior,
        });
        twinButton?.focus({ preventScroll: true });
    };

    if (reduced() || typeof document.body.animate !== 'function') {
        jump();

        return;
    }

    crossing.value = true;
    const inColor = from === 'up' ? SOLARIS : ECLIPSE;
    const outColor = from === 'up' ? ECLIPSE : SOLARIS;

    const pull = vortex(start.x, start.y, inColor);
    await pull.animate(
        [
            { transform: 'scale(0.02) rotate(0deg)', opacity: 0.4 },
            { transform: 'scale(1) rotate(-220deg)', opacity: 1 },
        ],
        { duration: 420, easing: 'cubic-bezier(0.5, 0, 0.75, 0.4)' },
    ).finished;
    jump();
    pull.remove();

    const end = centre(b);
    const push = vortex(end.x, end.y, outColor);
    await push.animate(
        [
            { transform: 'scale(1) rotate(0deg)', opacity: 1 },
            { transform: 'scale(1.25) rotate(-160deg)', opacity: 0 },
        ],
        { duration: 520, easing: 'cubic-bezier(0.2, 0.6, 0.35, 1)' },
    ).finished;
    push.remove();
    crossing.value = false;
}

onMounted(() => {
    if (window.matchMedia('(hover: none)').matches) {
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
                :hint="interactive && total ? hint : undefined"
            >
                <template v-if="portrait" #portrait>
                    <div class="char-frame" :class="{ 'is-playing': merging }">
                        <!-- The picture itself. Pointed at (a tap on touch, focus
                             from the keyboard) the two of her drift apart, then
                             blend into one, exactly like her home card. The cube
                             and the sketch below are siblings, so they stay on top
                             and reachable. -->
                        <div
                            class="char-pic"
                            tabindex="0"
                            role="img"
                            :aria-label="`${character.name}: Solaris with long orange hair and Eclipse with long purple hair, the same girl twice, in matching black dresses and camouflage boots, aboard her ship`"
                            @click="merging = !merging"
                        >
                            <img
                                class="char-portrait"
                                :src="portrait"
                                alt=""
                                draggable="false"
                            />
                            <template v-if="mergedPortrait">
                                <img
                                    :src="portrait"
                                    class="char-layer char-twin char-twin-a"
                                    alt=""
                                    draggable="false"
                                />
                                <img
                                    :src="portrait"
                                    class="char-layer char-twin char-twin-b"
                                    alt=""
                                    draggable="false"
                                />
                                <span
                                    class="char-layer char-glow"
                                    aria-hidden="true"
                                ></span>
                                <img
                                    :src="mergedPortrait"
                                    class="char-layer char-one"
                                    alt=""
                                    draggable="false"
                                />
                            </template>
                        </div>

                        <!-- The one cube that is not on the shelves. -->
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
                    </div>
                </template>

                <template #tools>
                    <div class="char-tools">
                        <TwinDisc
                            ref="upDisc"
                            :color="SOLARIS"
                            :twin="ECLIPSE"
                            :caption="downCaption"
                            label="Orange Teleportation Disc: go through to its purple twin further down the page"
                            @go="cross('up')"
                        />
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

            <div class="char-dock">
                <TwinDisc
                    ref="downDisc"
                    :color="ECLIPSE"
                    :twin="SOLARIS"
                    caption="Back up"
                    label="Purple Teleportation Disc: go through to its orange twin at the top of the page"
                    @go="cross('down')"
                />
            </div>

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

/* The portrait, framed half in each of her colours. */
.char-frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 2px solid transparent;
    border-radius: 14px;
    background:
        linear-gradient(#000, #000) padding-box,
        linear-gradient(90deg, #f97316, #8b5cf6) border-box;
    box-shadow:
        -8px 0 26px -10px #f9731666,
        8px 0 26px -10px #8b5cf688,
        0 18px 40px #000c;
}

.char-pic {
    position: absolute;
    inset: 0;
    isolation: isolate;
    overflow: hidden;
    border-radius: 12px;
}

.char-pic:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: -4px;
}

.char-portrait {
    display: block;
    width: 100%;
    height: 100%;
    border-radius: 12px;
    object-fit: cover;
    object-position: top;
}

.char-layer {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    pointer-events: none;
    opacity: 0;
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
    margin-top: 4px;
}

/* The purple disc's spot, just above her diary. */
.char-dock {
    display: flex;
    justify-content: flex-end;
    margin: -10px 0 -18px;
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

/* The blend (same distances and timings as the home card). Hover only where
   there is a hover; a tap sets .is-playing. */
@media (prefers-reduced-motion: no-preference) {
    .char-portrait {
        transition: filter 0.7s;
    }
    .char-twin {
        mix-blend-mode: lighten;
        transition:
            transform 1.2s cubic-bezier(0.3, 0, 0.2, 1),
            opacity 0.7s;
    }
    .char-glow {
        background: radial-gradient(
            ellipse 45% 60% at 52% 45%,
            color-mix(in srgb, #8b5cf6 55%, #f97316),
            transparent 75%
        );
        mix-blend-mode: soft-light;
        transition: opacity 1.2s 0.3s;
    }
    .char-one {
        z-index: 2;
        transition: opacity 0.5s;
    }
    .char-frame.is-playing .char-portrait,
    .char-frame:has(.char-pic:focus-visible) .char-portrait {
        filter: brightness(0.12);
    }
    .char-frame.is-playing .char-twin,
    .char-frame:has(.char-pic:focus-visible) .char-twin {
        opacity: 0.92;
    }
    .char-frame.is-playing .char-twin-a,
    .char-frame:has(.char-pic:focus-visible) .char-twin-a {
        transform: translateX(-7.75%);
    }
    .char-frame.is-playing .char-twin-b,
    .char-frame:has(.char-pic:focus-visible) .char-twin-b {
        transform: translateX(7.75%);
    }
    .char-frame.is-playing .char-glow,
    .char-frame:has(.char-pic:focus-visible) .char-glow {
        opacity: 1;
    }
    .char-frame.is-playing .char-one,
    .char-frame:has(.char-pic:focus-visible) .char-one {
        opacity: 1;
        transition: opacity 1s 0.7s;
    }

    @media (hover: hover) {
        .char-frame:hover .char-portrait {
            filter: brightness(0.12);
        }
        .char-frame:hover .char-twin {
            opacity: 0.92;
        }
        .char-frame:hover .char-twin-a {
            transform: translateX(-7.75%);
        }
        .char-frame:hover .char-twin-b {
            transform: translateX(7.75%);
        }
        .char-frame:hover .char-glow {
            opacity: 1;
        }
        .char-frame:hover .char-one {
            opacity: 1;
            transition: opacity 1s 0.7s;
        }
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
