import type { Component } from 'vue';
import BarnabasPage from '@/components/toys/barnabas/BarnabasPage.vue';
import CharlottePage from '@/components/toys/charlotte/CharlottePage.vue';
import ClydePage from '@/components/toys/clyde/ClydePage.vue';
import LiamPage from '@/components/toys/liam/LiamPage.vue';
import NyxaraPage from '@/components/toys/nyxara/NyxaraPage.vue';

// The character toy pages, keyed by config('story.character_toys.<slug>.page').
// Characters/Show swaps the matching one in for the plain page; a key with no
// entry here keeps the plain page. Each page takes the same two props:
// `character` (what the plain page gets) and `toys` (CharacterToys).
export const toyPages: Record<string, Component> = {
    barnabas: BarnabasPage,
    charlotte: CharlottePage,
    clyde: ClydePage,
    liam: LiamPage,
    nyxara: NyxaraPage,
};
