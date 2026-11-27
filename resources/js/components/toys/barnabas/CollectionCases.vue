<script setup lang="ts">
import { useCollection } from '@/composables/useCollection';

// Barnabas's collection on his own page: one glass case on a marble plinth
// for every hidden secret on the site (the same catalogue and the same finds
// as the floating collection button). A found case holds its picture (when the
// secret has one) and its label; an empty case shows only a faint, blurred
// silhouette and no name. `fresh` is a case that was just filled, for a glint.

defineProps<{
    fresh?: string | null;
}>();

const { cases, foundCount, has } = useCollection();
</script>

<template>
    <div v-if="cases.length" class="barn-vault">
        <p class="barn-vault-count">
            {{ foundCount }} of {{ cases.length }} found
        </p>
        <ul class="barn-cases">
            <li
                v-for="item in cases"
                :key="item.id"
                class="barn-case"
                :class="{ got: has(item.id), fresh: fresh === item.id }"
            >
                <span class="barn-box">
                    <template v-if="item.image">
                        <img
                            v-if="has(item.id)"
                            class="barn-art"
                            :src="`/storage/${item.image}`"
                            :alt="item.alt ?? ''"
                            draggable="false"
                        />
                        <img
                            v-else
                            class="barn-ghost"
                            :src="`/storage/${item.image}`"
                            alt=""
                            aria-hidden="true"
                            draggable="false"
                        />
                    </template>
                    <span
                        v-else
                        class="barn-ghost barn-ghost-blob"
                        aria-hidden="true"
                    ></span>
                    <span class="barn-sheen" aria-hidden="true"></span>
                </span>
                <span class="barn-plinth">
                    <span class="barn-label">{{
                        has(item.id) ? item.name : 'Empty case'
                    }}</span>
                </span>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.barn-vault {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.barn-vault-count {
    margin: 0;
    color: #e9c46a;
    font-size: 0.85rem;
}

.barn-cases {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 170px), 1fr));
    gap: 22px 18px;
    margin: 0;
    padding: 0;
    list-style: none;
}

@media (max-width: 560px) {
    .barn-cases {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 12px;
    }
}

.barn-case {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

/* The glass box: a dark velvet bed seen through clear glass, lit from above. */
.barn-box {
    position: relative;
    display: grid;
    place-items: center;
    overflow: hidden;
    aspect-ratio: 4 / 3;
    border: 1px solid #ffffff2e;
    border-bottom: 0;
    border-radius: 6px 6px 0 0;
    background:
        radial-gradient(ellipse 80% 55% at 50% 0%, #ffffff12, transparent 70%),
        linear-gradient(180deg, #2c2433, #120e15);
    box-shadow:
        inset 0 0 0 1px #00000080,
        inset 0 18px 30px -18px #fff3,
        inset 0 -14px 24px -14px #0009;
}

.barn-art {
    width: 82%;
    height: 82%;
    object-fit: contain;
    border-radius: 2px;
    filter: drop-shadow(0 6px 8px #000c);
}

/* Empty: only a hint of the shape that belongs here. */
.barn-ghost {
    width: 70%;
    height: 70%;
    object-fit: contain;
    filter: brightness(0) blur(4px);
    opacity: 0.85;
}

.barn-ghost-blob {
    display: block;
    width: 46%;
    height: 56%;
    border-radius: 45% 45% 40% 40%;
    background: #000;
    filter: blur(8px);
    opacity: 0.6;
}

/* The glass: an edge highlight and one diagonal streak of glare. */
.barn-sheen {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(
            115deg,
            transparent 18%,
            #ffffff1f 26%,
            #ffffff08 34%,
            transparent 40%
        ),
        linear-gradient(
            90deg,
            #ffffff14,
            transparent 8%,
            transparent 92%,
            #ffffff10
        );
    pointer-events: none;
}

/* The plinth: a white marble slab with a gold edge and the brass label. */
.barn-plinth {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 8px 10px;
    border-top: 2px solid #e9c46a;
    border-radius: 0 0 6px 6px;
    background:
        linear-gradient(
            100deg,
            transparent 30%,
            #00000010 31%,
            transparent 34%
        ),
        linear-gradient(180deg, #ece7dc, #c9c1b0);
    box-shadow: 0 8px 14px #0009;
}

.barn-label {
    padding: 3px 8px;
    border-radius: 3px;
    background: linear-gradient(180deg, #e6c66e, #b08a2e);
    box-shadow:
        inset 0 1px 0 #fff6,
        0 1px 1px #0006;
    color: #2b1d05;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 0.72rem;
    line-height: 1.3;
    text-align: center;
    overflow-wrap: anywhere;
}

.barn-case:not(.got) .barn-label {
    background: linear-gradient(180deg, #b8b1a3, #8f897c);
    color: #3a372f;
    font-style: italic;
}

@media (prefers-reduced-motion: no-preference) {
    .barn-case.fresh .barn-box::after {
        content: '';
        position: absolute;
        inset: -20% auto -20% 0;
        width: 40%;
        background: linear-gradient(
            90deg,
            transparent,
            #fff3c4aa 50%,
            transparent
        );
        transform: translateX(-160%) skewX(-18deg);
        animation: barn-case-glint 1.1s 0.2s ease-out both;
    }
}

@keyframes barn-case-glint {
    to {
        transform: translateX(330%) skewX(-18deg);
    }
}
</style>
