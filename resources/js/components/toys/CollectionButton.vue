<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useAudioPlayer } from '@/composables/useAudioPlayer';
import { useCollection } from '@/composables/useCollection';

// Barnabas's collection: the gold button fixed bottom right on public pages
// (toys switch on), and the panel of glass cases it opens.

const { cases, foundCount, finds, has } = useCollection();
const audio = useAudioPlayer();

const open = ref(false);
const bump = ref(false);
const button = ref<HTMLButtonElement | null>(null);
const closer = ref<HTMLButtonElement | null>(null);

watch(finds, () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    bump.value = false;
    requestAnimationFrame(() => (bump.value = true));
});

function show(): void {
    open.value = true;
    nextTick(() => closer.value?.focus());
}

function hide(): void {
    open.value = false;
    nextTick(() => button.value?.focus());
}

function onKey(event: KeyboardEvent): void {
    if (!open.value) {
        return;
    }

    if (event.key === 'Escape') {
        hide();
    } else if (event.key === 'Tab') {
        // The Close button is the only control inside; keep focus there.
        event.preventDefault();
        closer.value?.focus();
    }
}

watch(open, (isOpen) => {
    if (isOpen) {
        window.addEventListener('keydown', onKey);
    } else {
        window.removeEventListener('keydown', onKey);
    }
});

onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <button
        v-if="cases.length"
        ref="button"
        type="button"
        class="keep"
        :class="{ bump, 'above-player': audio.started }"
        aria-haspopup="dialog"
        @click="show"
        @animationend="bump = false"
    >
        Barnabas's collection
        <span class="tabular-nums">{{ foundCount }}/{{ cases.length }}</span>
    </button>

    <Teleport to="body">
        <div v-if="open" class="vault" @click.self="hide">
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="vault-title"
                class="vault-panel"
            >
                <h2 id="vault-title">Barnabas's collection</h2>
                <p>
                    He calls everything he keeps a friend. Everything you find
                    on the site ends up here, under glass.
                </p>
                <p class="vault-count">
                    {{ foundCount }} of {{ cases.length }} found
                </p>
                <ul class="cases">
                    <li
                        v-for="item in cases"
                        :key="item.id"
                        class="case"
                        :class="{ got: has(item.id) }"
                    >
                        {{ has(item.id) ? item.name : 'Empty case' }}
                    </li>
                </ul>
                <button
                    ref="closer"
                    type="button"
                    class="vault-close"
                    @click="hide"
                >
                    Close
                </button>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.keep {
    position: fixed;
    z-index: 40;
    right: max(16px, env(safe-area-inset-right, 0px));
    bottom: calc(14px + env(safe-area-inset-bottom, 0px));
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 16px;
    border: 1px solid #e9c46a;
    border-radius: 999px;
    background: color-mix(in srgb, #0a0a0f 88%, transparent);
    color: #e9c46a;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
}

.keep.above-player {
    bottom: calc(94px + env(safe-area-inset-bottom, 0px));
}

.keep:focus-visible,
.vault-close:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.keep.bump {
    animation: keep-bump 0.3s;
}

@keyframes keep-bump {
    30% {
        transform: translateX(7px) rotate(1deg);
    }
    60% {
        transform: translateX(-3px);
    }
}

.vault {
    position: fixed;
    inset: 0;
    z-index: 70;
    display: grid;
    place-items: center;
    overflow-y: auto;
    padding: 16px max(16px, env(safe-area-inset-right, 0px)) 16px
        max(16px, env(safe-area-inset-left, 0px));
    background: color-mix(in srgb, #0a0a0f 88%, transparent);
}

.vault-panel {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    max-width: 560px;
    padding: 18px;
    border: 1px solid #e9c46a;
    border-radius: 14px;
    background: #14131d;
    color: #e8e8f0;
}

.vault-panel h2 {
    margin: 0;
    color: #e9c46a;
    font-size: 1.4rem;
    font-weight: 800;
}

.vault-panel p {
    margin: 0;
    color: #9590a8;
}

.vault-panel .vault-count {
    color: #e9c46a;
    font-size: 0.85rem;
}

.cases {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.case {
    display: flex;
    align-items: center;
    min-height: 58px;
    padding: 10px;
    border: 1px solid #2a2838;
    border-radius: 8px;
    color: #9590a8;
    font-size: 0.8rem;
}

.case.got {
    border-color: #e9c46a;
    background: linear-gradient(
        135deg,
        color-mix(in srgb, #e9c46a 16%, transparent),
        transparent 55%
    );
    color: #e8e8f0;
}

.vault-close {
    align-self: start;
    min-height: 44px;
    padding: 8px 18px;
    border: 1px solid #2a2838;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
}
</style>
