<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import ProductCube from '@/components/toys/products/ProductCube.vue';
import ProductPanel from '@/components/toys/products/ProductPanel.vue';
import SealedCube from '@/components/toys/products/SealedCube.vue';
import StallLanterns from '@/components/toys/products/StallLanterns.vue';
import { useReveals } from '@/components/toys/useReveals';
import type { ProductsToys, StallProduct } from '@/types/toys';

// /products with the toys switch on: a market stall in the Scrap Yard. The
// Scrap Yard painting sits dimmed and softly blurred behind a stall of worn
// metal shelves under a string of small lanterns.
//
// Sealed Storage Cubes, one for each hint in config/story.php products_stall,
// stand for the things that are not ready yet. Pointing at one makes it rattle
// and leak a line of light, and its tag swings; it never opens.
//
// Every published product gets a cube on the top shelf (with none, that shelf
// is not there). Pointing at it unfolds it and its picture, name, tagline and
// link form out of the box; focusing or pressing it shows its full panel
// under the stall. The panels are all in the DOM from the start (one shown at
// a time), so screen readers have every product.
//
// Before scripts run and under reduced motion nothing moves: the cubes on the
// top shelf are already open and every product's panel is shown as a plain
// card under the stall.

const props = defineProps<{
    products: StallProduct[];
    toys: ProductsToys;
}>();

const SEALED_SEAM = '#5eead4';
const PRODUCT_SEAM = '#fb923c';

const { interactive, isOpen, reveal } = useReveals();

const opening = ref<Record<number, boolean>>({});
const active = ref<number | null>(null);
const panels = ref<HTMLElement | null>(null);

// The sealed cubes, two to a shelf (an odd one out sits on the counter).
const sealedRows = computed(() => {
    const rows: string[][] = [];

    props.toys.hints.forEach((hint, i) => {
        if (i % 2 === 0) {
            rows.push([hint]);
        } else {
            rows[rows.length - 1].push(hint);
        }
    });

    return rows;
});

const key = (product: StallProduct) => `product-${product.id}`;

function open(product: StallProduct): void {
    if (!reveal(key(product))) {
        return;
    }

    opening.value = { ...opening.value, [product.id]: true };
    setTimeout(() => {
        const next = { ...opening.value };
        delete next[product.id];
        opening.value = next;
    }, 1500);
}

function onPoint(product: StallProduct, event: PointerEvent): void {
    if (event.pointerType !== 'touch') {
        open(product);
    }
}

async function select(product: StallProduct): Promise<void> {
    open(product);

    if (active.value === product.id) {
        return;
    }

    active.value = product.id;
    await nextTick();
    panels.value?.scrollIntoView({
        block: 'nearest',
        behavior: interactive.value ? 'smooth' : 'auto',
    });
}
</script>

<template>
    <div class="stall-page">
        <header class="stall-header">
            <p class="stall-label">Real World</p>
            <h1 class="stall-title">Products &amp; Apps</h1>
            <p class="stall-lede">
                Extensions of the universe into the real world: apps, tools, and
                products inspired by the story.
            </p>
        </header>

        <section
            class="stall-scene"
            aria-label="A market stall in the Scrap Yard"
        >
            <div class="stall-backdrop" aria-hidden="true">
                <img
                    v-if="toys.backdrop"
                    :src="`/storage/${toys.backdrop}`"
                    alt=""
                    decoding="async"
                />
            </div>

            <div class="stall">
                <div class="stall-awning" aria-hidden="true">
                    <div class="stall-roof"></div>
                    <div class="stall-valance"></div>
                </div>
                <i class="stall-post stall-post-l" aria-hidden="true"></i>
                <i class="stall-post stall-post-r" aria-hidden="true"></i>

                <div class="stall-body">
                    <StallLanterns class="stall-string-lights" />

                    <div
                        v-if="products.length"
                        class="stall-row stall-row-products"
                    >
                        <div class="stall-row-items">
                            <ProductCube
                                v-for="product in products"
                                :key="product.id"
                                :product="product"
                                :open="isOpen(key(product))"
                                :opening="!!opening[product.id]"
                                :active="active === product.id"
                                :panel-id="`stall-panel-${product.id}`"
                                :seam="PRODUCT_SEAM"
                                @point="onPoint(product, $event)"
                                @select="select(product)"
                            />
                        </div>
                        <div class="stall-plank" aria-hidden="true">
                            <i class="stall-bracket stall-bracket-l"></i>
                            <i class="stall-bracket stall-bracket-r"></i>
                        </div>
                    </div>

                    <div
                        v-for="(row, r) in sealedRows"
                        :key="r"
                        class="stall-row"
                        :class="{
                            'stall-row-counter': r === sealedRows.length - 1,
                        }"
                    >
                        <div class="stall-row-items">
                            <SealedCube
                                v-for="hint in row"
                                :key="hint"
                                :hint="hint"
                                :seam="SEALED_SEAM"
                            />
                        </div>
                        <div class="stall-plank" aria-hidden="true">
                            <i class="stall-bracket stall-bracket-l"></i>
                            <i class="stall-bracket stall-bracket-r"></i>
                        </div>
                    </div>
                </div>

                <div class="stall-skirt" aria-hidden="true"></div>
            </div>
            <div class="stall-ground" aria-hidden="true"></div>
        </section>

        <div
            v-if="products.length"
            ref="panels"
            class="stall-panels"
            :class="{ 'stall-panels-all': !interactive }"
        >
            <ProductPanel
                v-for="product in products"
                :id="`stall-panel-${product.id}`"
                :key="product.id"
                :product="product"
                :shown="!interactive || active === product.id"
            />
        </div>
    </div>
</template>

<style scoped>
.stall-page {
    max-width: 80rem;
    margin: 0 auto;
    padding: 28px 24px 64px;
}

/* The plain page's header, tightened so the stall shows in full on a
   1080p screen. */
.stall-header {
    margin-bottom: 20px;
}

.stall-label {
    margin-bottom: 8px;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #8b5cf6;
}

.stall-title {
    margin-bottom: 8px;
    font-size: 2.25rem;
    font-weight: 700;
    line-height: 1.1;
    color: #e8e8f0;
}

.stall-lede {
    max-width: 42rem;
    color: #6b7280;
}

/* ---- The scene: the Scrap Yard behind, the stall in front ------------- */

.stall-scene {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    padding: 26px 24px 0;
    border: 1px solid rgba(244, 227, 193, 0.08);
    border-radius: 18px;
    background:
        radial-gradient(
            60% 50% at 22% 68%,
            rgba(181, 85, 42, 0.38),
            transparent 70%
        ),
        radial-gradient(
            55% 45% at 80% 22%,
            rgba(47, 107, 104, 0.42),
            transparent 70%
        ),
        radial-gradient(
            30% 25% at 70% 80%,
            rgba(255, 150, 60, 0.12),
            transparent 70%
        ),
        linear-gradient(180deg, #0f1a1c, #160f0d);
}

.stall-backdrop {
    position: absolute;
    inset: 0;
    z-index: -1;
}

.stall-backdrop img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    max-width: none;
    object-fit: cover;
    object-position: 50% 62%;
    filter: blur(3px) brightness(0.58) saturate(0.9);
    transform: scale(1.06);
}

/* Darker towards the edges and the bottom, so the stall reads first. */
.stall-backdrop::after {
    content: '';
    position: absolute;
    inset: 0;
    background:
        radial-gradient(
            70% 65% at 50% 52%,
            transparent 40%,
            rgba(8, 8, 12, 0.6) 100%
        ),
        linear-gradient(
            180deg,
            rgba(8, 8, 12, 0.35),
            transparent 30%,
            transparent 70%,
            rgba(8, 8, 12, 0.7)
        );
}

.stall {
    --cube-s: 54px;
    --surf: 18px;
    --lip: 14px;
    --sink: 6px;
    --tag-w: 118px;

    position: relative;
    z-index: 1;
    width: min(100%, 780px);
    margin: 0 auto;
}

/* ---- The awning: a corrugated, rusted roof and a faded striped canvas
   valance with a scalloped hem ------------------------------------------- */

.stall-awning {
    position: relative;
    z-index: 4;
    filter: drop-shadow(0 10px 10px rgba(0, 0, 0, 0.55));
}

.stall-roof {
    height: 34px;
    margin: 0 -14px;
    clip-path: polygon(3% 0, 97% 0, 100% 100%, 0 100%);
    background:
        linear-gradient(
            180deg,
            rgba(0, 0, 0, 0.45),
            transparent 35%,
            rgba(255, 220, 170, 0.08) 80%,
            rgba(0, 0, 0, 0.35)
        ),
        radial-gradient(
            30% 120% at 18% 70%,
            rgba(150, 64, 22, 0.75),
            transparent 70%
        ),
        radial-gradient(
            22% 100% at 63% 30%,
            rgba(170, 78, 30, 0.6),
            transparent 70%
        ),
        radial-gradient(
            16% 140% at 88% 80%,
            rgba(120, 50, 18, 0.7),
            transparent 70%
        ),
        repeating-linear-gradient(
            90deg,
            #2b3032 0 5px,
            #5f676b 5px 8px,
            #3e4447 8px 10px,
            #23272a 10px 14px
        );
}

.stall-valance {
    --scallop: 14px;

    height: 38px;
    margin: 0 -8px;
    background:
        linear-gradient(
            180deg,
            rgba(0, 0, 0, 0.5),
            transparent 30%,
            transparent 70%,
            rgba(0, 0, 0, 0.25)
        ),
        radial-gradient(
            25% 140% at 30% 40%,
            rgba(90, 50, 20, 0.45),
            transparent 70%
        ),
        radial-gradient(
            18% 120% at 76% 60%,
            rgba(70, 40, 16, 0.5),
            transparent 70%
        ),
        repeating-linear-gradient(
            90deg,
            #2c625f 0 26px,
            #285855 26px 28px,
            #c8b289 28px 54px,
            #b7a17a 54px 56px
        );
    -webkit-mask:
        linear-gradient(#000, #000) top / 100% calc(100% - var(--scallop))
            no-repeat,
        radial-gradient(
                circle at 14px 0,
                #000 calc(var(--scallop) - 0.5px),
                transparent var(--scallop)
            )
            0 100% / 28px var(--scallop) repeat-x;
    mask:
        linear-gradient(#000, #000) top / 100% calc(100% - var(--scallop))
            no-repeat,
        radial-gradient(
                circle at 14px 0,
                #000 calc(var(--scallop) - 0.5px),
                transparent var(--scallop)
            )
            0 100% / 28px var(--scallop) repeat-x;
}

/* ---- Posts: two round pipes from the awning to the ground ------------- */

.stall-post {
    position: absolute;
    top: 40px;
    bottom: -8px;
    z-index: 3;
    width: 12px;
    border-radius: 3px;
    background:
        radial-gradient(
            120% 8% at 50% 38%,
            rgba(150, 64, 22, 0.8),
            transparent 70%
        ),
        radial-gradient(
            120% 10% at 50% 78%,
            rgba(120, 52, 18, 0.7),
            transparent 70%
        ),
        linear-gradient(
            90deg,
            #141617,
            #50575b 32%,
            #6a7277 42%,
            #2a2e30 72%,
            #101213
        );
    box-shadow: 4px 0 8px rgba(0, 0, 0, 0.5);
}

.stall-post-l {
    left: 0;
}

.stall-post-r {
    right: 0;
}

/* ---- The back panel: dark teal sheet metal, lit warm from the lanterns */

.stall-body {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 66px;
    margin: -16px 12px 0;
    padding: 70px 18px 0;
    background:
        radial-gradient(
            90% 45% at 50% 0%,
            rgba(255, 160, 70, 0.2),
            transparent 75%
        ),
        radial-gradient(
            40% 30% at 12% 70%,
            rgba(140, 60, 22, 0.25),
            transparent 70%
        ),
        radial-gradient(
            35% 25% at 88% 40%,
            rgba(140, 60, 22, 0.2),
            transparent 70%
        ),
        repeating-linear-gradient(
            90deg,
            transparent 0 calc(25% - 2px),
            rgba(0, 0, 0, 0.5) calc(25% - 2px) calc(25% - 1px),
            rgba(255, 255, 255, 0.05) calc(25% - 1px) 25%
        ),
        repeating-linear-gradient(
            180deg,
            transparent 0 118px,
            rgba(0, 0, 0, 0.35) 118px 119px,
            rgba(255, 255, 255, 0.04) 119px 120px
        ),
        linear-gradient(180deg, rgba(24, 40, 41, 0.95), rgba(15, 24, 25, 0.96));
    box-shadow:
        inset 0 18px 24px -12px rgba(0, 0, 0, 0.7),
        inset 0 -1px 0 rgba(0, 0, 0, 0.6);
}

.stall-string-lights {
    top: 8px;
    left: 4px;
    right: 4px;
    z-index: 2;
}

/* ---- Shelves ---------------------------------------------------------- */

.stall-row {
    position: relative;
}

.stall-row-items {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: flex-end;
    justify-content: space-evenly;
}

.stall-row-products {
    padding-top: 128px;
    margin-top: -20px;
}

/* No tags hang from the top shelf, so the next one can sit closer. */
.stall-row-products + .stall-row {
    margin-top: -34px;
}

.stall-row-products .stall-row-items {
    z-index: 5;
    flex-wrap: wrap;
    gap: 12px 8px;
}

/* A worn metal plank: the top seen from a little above, the riveted front
   lip, a hard shadow on the panel below and a bracket at each end. */
.stall-plank {
    position: relative;
    z-index: 1;
    height: calc(var(--surf) + var(--lip));
    margin: calc(var(--sink) * -1) -14px 0;
}

.stall-plank::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: var(--surf);
    clip-path: polygon(1.6% 0, 98.4% 0, 100% 100%, 0 100%);
    background:
        radial-gradient(
            18% 160% at 22% 50%,
            rgba(150, 64, 22, 0.45),
            transparent 70%
        ),
        radial-gradient(
            12% 160% at 74% 40%,
            rgba(150, 64, 22, 0.35),
            transparent 70%
        ),
        linear-gradient(180deg, #23282a, #444b4f 65%, #5c6469);
}

.stall-plank::after {
    content: '';
    position: absolute;
    top: var(--surf);
    left: 0;
    right: 0;
    height: var(--lip);
    border-radius: 0 0 2px 2px;
    background:
        radial-gradient(
                circle at 50% 50%,
                #9aa1a6 0 1.4px,
                #1b1d1f 1.9px,
                transparent 2.4px
            )
            18px 50% / 64px 100% repeat-x,
        radial-gradient(
            14% 120% at 30% 100%,
            rgba(160, 70, 24, 0.75),
            transparent 70%
        ),
        radial-gradient(
            9% 140% at 81% 100%,
            rgba(140, 60, 20, 0.7),
            transparent 70%
        ),
        linear-gradient(
            180deg,
            #7b8287 0,
            #474d51 14%,
            #33383b 60%,
            #23272a 100%
        );
    box-shadow:
        0 12px 14px -6px rgba(0, 0, 0, 0.75),
        0 2px 0 rgba(0, 0, 0, 0.45);
}

.stall-bracket {
    position: absolute;
    top: calc(var(--surf) + var(--lip));
    width: 16px;
    height: 24px;
    background: linear-gradient(90deg, #3b4144, #1c1f21);
}

.stall-bracket-l {
    left: 9%;
    clip-path: polygon(0 0, 100% 0, 0 100%);
}

.stall-bracket-r {
    right: 9%;
    clip-path: polygon(0 0, 100% 0, 100% 100%);
}

/* The bottom shelf is the counter: a deeper lip, no brackets (the skirt
   holds it up). */
.stall-row-counter {
    --lip: 20px;
}

.stall-row-counter .stall-bracket {
    display: none;
}

/* ---- The counter's skirt and the ground ------------------------------- */

.stall-skirt {
    position: relative;
    z-index: 0;
    height: 96px;
    margin: -2px 12px 0;
    background:
        linear-gradient(
            180deg,
            rgba(0, 0, 0, 0.7),
            rgba(0, 0, 0, 0.1) 30%,
            rgba(0, 0, 0, 0.35)
        ),
        radial-gradient(
            20% 90% at 28% 70%,
            rgba(47, 107, 104, 0.35),
            transparent 70%
        ),
        radial-gradient(
            14% 80% at 77% 40%,
            rgba(30, 20, 14, 0.6),
            transparent 70%
        ),
        repeating-linear-gradient(
            90deg,
            #4d2412 0 5px,
            #85421f 5px 8px,
            #5f2d15 8px 10px,
            #3b1b0d 10px 14px
        );
}

.stall-ground {
    position: relative;
    height: 34px;
    margin: 0 -24px;
    background:
        radial-gradient(40% 60% at 50% 0%, rgba(0, 0, 0, 0.8), transparent 75%),
        linear-gradient(180deg, rgba(40, 26, 18, 0.65), rgba(10, 9, 10, 0.85));
    box-shadow: inset 0 1px 0 rgba(255, 190, 120, 0.06);
}

/* ---- Product panels under the stall ------------------------------------ */

.stall-panels {
    position: relative;
    margin-top: 24px;
    scroll-margin-bottom: 24px;
}

.stall-panels-all {
    display: grid;
    gap: 24px;
}

/* ---- Phone ------------------------------------------------------------- */

@media (max-width: 639px) {
    .stall-page {
        padding: 20px 16px 48px;
    }

    .stall-title {
        font-size: 1.875rem;
    }

    .stall-scene {
        padding: 18px 10px 0;
    }

    .stall {
        --cube-s: 44px;
        --tag-w: 100px;
    }

    .stall-body {
        gap: 62px;
        margin: -16px 8px 0;
        padding: 60px 6px 0;
    }

    .stall-row-products {
        padding-top: 128px;
    }

    .stall-skirt {
        height: 88px;
        margin: -2px 8px 0;
    }

    .stall-plank {
        margin: calc(var(--sink) * -1) -8px 0;
    }

    .stall-ground {
        margin: 0 -10px;
    }
}
</style>
