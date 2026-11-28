import type { UniverseCategory } from '@/types/toys';

// The three universe categories as the pages show them: the word on a card's
// mark (the plain page's own words), the filter label and the tint.
export const UNI_CATEGORIES: Record<
    UniverseCategory,
    { mark: string; filter: string; color: string }
> = {
    faction: { mark: 'Faction', filter: 'Factions', color: '#8b5cf6' },
    location: { mark: 'Location', filter: 'Locations', color: '#f97316' },
    tech: { mark: 'Tech', filter: 'Technology', color: '#22c55e' },
};

/**
 * Pointer drift for a picture: sets --uni-px / --uni-py (-1 to 1, from the
 * centre) on the element under a mouse or pen, and clears them on leave. The
 * CSS only reads them inside prefers-reduced-motion: no-preference, so touch
 * and reduced motion never drift.
 */
export function useDrift() {
    function move(event: PointerEvent): void {
        if (event.pointerType === 'touch') {
            return;
        }

        const el = event.currentTarget as HTMLElement;
        const box = el.getBoundingClientRect();

        if (!box.width || !box.height) {
            return;
        }

        const x = ((event.clientX - box.left) / box.width) * 2 - 1;
        const y = ((event.clientY - box.top) / box.height) * 2 - 1;
        el.style.setProperty('--uni-px', x.toFixed(3));
        el.style.setProperty('--uni-py', y.toFixed(3));
    }

    function leave(event: PointerEvent): void {
        const el = event.currentTarget as HTMLElement;
        el.style.removeProperty('--uni-px');
        el.style.removeProperty('--uni-py');
    }

    return { move, leave };
}
