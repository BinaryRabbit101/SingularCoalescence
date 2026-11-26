import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Findable } from '@/types/toys';

// Barnabas's collection: what this visitor has found on the site. Progress lives
// in localStorage only (no accounts, no server writes) and the site works
// without it: a private window or blocked storage just forgets on reload.
//
// The catalogue of findable things comes from the server (shared prop
// `collection`, built by App\Services\StoryToys::findables()). A character page
// registers a find by calling find(id) with one of those ids.

const STORAGE_KEY = 'sc-collection-v1';

function load(): string[] {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const parsed: unknown = JSON.parse(
            window.localStorage.getItem(STORAGE_KEY) ?? '[]',
        );

        return Array.isArray(parsed)
            ? parsed.filter((id): id is string => typeof id === 'string')
            : [];
    } catch {
        return [];
    }
}

function save(ids: string[]): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
    } catch {
        // Storage blocked or full: keep the finds for this visit only.
    }
}

// Module-level so every component (the button, the page toys) shares one list.
const found = ref<string[]>(load());
// Goes up on every new find, so the button can give a little bump.
const finds = ref(0);

export function useCollection() {
    const page = usePage();

    const cases = computed<Findable[]>(
        () => page.props.collection?.cases ?? [],
    );

    const foundCount = computed(
        () => cases.value.filter((c) => found.value.includes(c.id)).length,
    );

    function has(id: string): boolean {
        return found.value.includes(id);
    }

    function find(id: string): void {
        if (has(id)) {
            return;
        }

        found.value = [...found.value, id];
        finds.value++;
        save(found.value);
    }

    return { cases, foundCount, finds, has, find };
}
