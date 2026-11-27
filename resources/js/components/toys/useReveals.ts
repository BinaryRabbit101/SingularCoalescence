import { computed, onMounted, ref } from 'vue';

// Which fact cards on a toy page have been revealed this visit. Shared by every
// character page that hides its facts behind a toy (Liam's bolts, and the
// pages after it).
//
// Rules from the owner: reveals reset on every visit (kept in memory only,
// never saved, never part of Barnabas's collection). Before scripts run and
// under reduced motion everything is simply shown, so `isOpen` is true for
// every id until the page is known to be interactive.

export function useReveals() {
    const interactive = ref(false);
    const revealed = ref<Record<string, boolean>>({});

    onMounted(() => {
        interactive.value = !window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
    });

    function isOpen(id: string): boolean {
        return !interactive.value || revealed.value[id] === true;
    }

    /** Reveal one card. True when it was hidden until now. */
    function reveal(id: string): boolean {
        if (isOpen(id)) {
            return false;
        }

        revealed.value = { ...revealed.value, [id]: true };

        return true;
    }

    const count = computed(() => Object.keys(revealed.value).length);

    return { interactive, isOpen, reveal, count };
}
