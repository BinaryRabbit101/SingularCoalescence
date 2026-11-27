import { onBeforeUnmount, onMounted, ref } from 'vue';

// An object the visitor picks up off the page and carries (Liam's wrench; the
// same pattern suits Barnabas's staff). The page renders the object's rest
// place as a <button> wired to `rest` and draws the carried object with
// HeldTool at `at`.
//
// Mouse and pen: a press (or a press and drag) on the rest place picks it up
// and it follows the pointer until it is put back (a press on the rest place
// again, or Escape). Touch: drag it off the rest place; it follows the finger
// and goes back when the finger lifts (a touch screen has nothing to follow
// between touches). Only the rest place has touch-action none, so the page
// still scrolls everywhere else. Keyboard: Enter or Space picks it up and puts
// it back; Escape puts it back.
//
// `onMove(x, y)` gets every carried position (screen px) for the page's own
// hit tests. `onTap` is a touch tap that did not drag, so the page can say
// how to use it.

interface Options {
    onMove?: (x: number, y: number) => void;
    onPick?: () => void;
    onPutBack?: () => void;
    onTap?: () => void;
}

const DRAG_START = 5;

export function useHeldTool(options: Options = {}) {
    const held = ref(false);
    const at = ref<{ x: number; y: number } | null>(null);
    // A touch drag is in progress (the object returns when it ends).
    const dragging = ref(false);

    let press: {
        id: number;
        type: string;
        x: number;
        y: number;
        moved: boolean;
    } | null = null;
    let eatClick = false;

    function moveTo(x: number, y: number): void {
        at.value = { x, y };
        options.onMove?.(x, y);
    }

    function pick(): void {
        if (!held.value) {
            held.value = true;
            options.onPick?.();
        }
    }

    function putBack(): void {
        if (!held.value) {
            return;
        }

        held.value = false;
        dragging.value = false;
        at.value = null;
        options.onPutBack?.();
    }

    // Following a mouse or pen while held (no button needed).
    function onWindowMove(event: PointerEvent): void {
        if (press && event.pointerId === press.id) {
            return;
        }

        if (held.value && event.pointerType !== 'touch') {
            moveTo(event.clientX, event.clientY);
        }
    }

    function onWindowKey(event: KeyboardEvent): void {
        if (event.key === 'Escape' && held.value) {
            putBack();
        }
    }

    function stopPress(): void {
        window.removeEventListener('pointermove', onPressMove);
        window.removeEventListener('pointerup', onPressUp);
        window.removeEventListener('pointercancel', onPressUp);
        press = null;
    }

    function onPressMove(event: PointerEvent): void {
        if (!press || event.pointerId !== press.id) {
            return;
        }

        if (!press.moved) {
            if (
                Math.hypot(event.clientX - press.x, event.clientY - press.y) <
                DRAG_START
            ) {
                return;
            }

            press.moved = true;
            pick();
            dragging.value = press.type === 'touch';
        }

        moveTo(event.clientX, event.clientY);
    }

    function onPressUp(event: PointerEvent): void {
        if (!press || event.pointerId !== press.id) {
            return;
        }

        const { moved, type } = press;
        stopPress();

        if (!moved) {
            // A plain press: the click that follows decides.
            return;
        }

        eatClick = true;
        setTimeout(() => (eatClick = false), 0);

        if (type === 'touch' || event.type === 'pointercancel') {
            putBack();
        }
    }

    function onPointerdown(event: PointerEvent): void {
        if (press || !event.isPrimary || event.button !== 0) {
            return;
        }

        try {
            (event.currentTarget as Element | null)?.setPointerCapture(
                event.pointerId,
            );
        } catch {
            // Capture refused: the window listeners still work.
        }

        press = {
            id: event.pointerId,
            type: event.pointerType,
            x: event.clientX,
            y: event.clientY,
            moved: false,
        };
        window.addEventListener('pointermove', onPressMove);
        window.addEventListener('pointerup', onPressUp);
        window.addEventListener('pointercancel', onPressUp);
    }

    let lastType = '';

    function onPointerup(event: PointerEvent): void {
        lastType = event.pointerType;
    }

    function onClick(event: MouseEvent): void {
        if (eatClick) {
            eatClick = false;

            return;
        }

        // detail 0: Enter or Space. Otherwise a plain press of a pointer.
        const type = event.detail === 0 ? 'keyboard' : lastType;

        if (type === 'touch') {
            options.onTap?.();

            return;
        }

        if (held.value) {
            putBack();

            return;
        }

        pick();

        if (type !== 'keyboard') {
            moveTo(event.clientX, event.clientY);
        }
    }

    function onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape' && held.value) {
            event.preventDefault();
            putBack();
        }
    }

    onMounted(() => {
        window.addEventListener('pointermove', onWindowMove, { passive: true });
        window.addEventListener('keydown', onWindowKey);
    });

    onBeforeUnmount(() => {
        stopPress();
        window.removeEventListener('pointermove', onWindowMove);
        window.removeEventListener('keydown', onWindowKey);
    });

    return {
        held,
        at,
        dragging,
        putBack,
        rest: {
            onPointerdown,
            onPointerup,
            onClick,
            onKeydown,
        },
    };
}
