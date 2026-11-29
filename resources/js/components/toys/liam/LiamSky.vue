<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Liam's portrait at dusk: sweep the pointer across the sky behind him and
// the stars come out wherever it passes, and stay out for the visit. The
// stars sit on one canvas between the painting and a cut-out of Liam (and his
// wrench), so they only ever show behind him. Sweeping fast can send a rare
// shooting star across. Enter or Space on the portrait lights the whole sky.
//
// The page's --fix (cards fixed, 0 to 1) warms Liam himself, like lamp light
// on him, while the sky stays a starry night. The wrench carried over the
// picture lights stars too (any pointer counts, held tool or not).
//
// Touch: the frame has touch-action none, so a finger dragged across lights
// stars and never scrolls (the page scrolls from the gutters beside the
// portrait, see ToyHero); a tap lights the stars round it. Before scripts run, with reduced motion, or
// without the cut-out, it is the plain portrait.

const props = defineProps<{
    image: string;
    figure: string | null;
    alt: string;
}>();

const emit = defineEmits<{ full: [] }>();

interface Star {
    x: number; // 0..1 of the frame's width
    y: number; // 0..1 of the frame's height
    r: number; // core radius, CSS px
    b: number; // brightness 0..1
    color: [number, number, number];
    glint: boolean;
    twinkle: number; // phase, or -1 for a steady star
    lit: number; // when it lit (ms), 0 while dark
    settled: boolean;
}

interface Shooter {
    x: number;
    y: number;
    dx: number;
    dy: number;
    born: number;
    life: number;
}

const COUNT = 420;
const BRUSH = 38; // radius, CSS px (a brush about 76 px wide)
const TAP_BRUSH = 54;
const BLOOM_MS = 650;
const SHOOT_EVERY = 1100; // px of sweeping per chance of a shooting star
const SHOOT_GAP = 4000;
const WARM: [number, number, number] = [255, 241, 214];
const COOL: [number, number, number] = [207, 224, 255];

const active = ref(false);
const frame = ref<HTMLElement | null>(null);
const canvas = ref<HTMLCanvasElement | null>(null);

const figureMask = computed(() =>
    props.figure ? `url("${props.figure}")` : 'none',
);

let stars: Star[] = [];
let shooters: Shooter[] = [];
let cache: HTMLCanvasElement | null = null;
let width = 0;
let height = 0;
let dpr = 1;
let visible = true;
let raf = 0;
let timer = 0;
let last: { x: number; y: number; t: number } | null = null;
let swept = 0;
let lastShoot = 0;
let litCount = 0;
let fullSaid = false;
let sweepAll: { start: number; order: Star[] } | null = null;
let resizeObs: ResizeObserver | null = null;
let seeObs: IntersectionObserver | null = null;

/** A small seeded random source, so the sky is the same on every visit. */
function seeded(seed: number): () => number {
    let a = seed >>> 0;

    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** Where the sky ends (fraction of the height) at a point across: the bare
 *  trees on the left and the hill on the right sit lower in the frame. */
function horizon(x: number): number {
    if (x < 0.24) {
        return 0.4;
    }

    return x > 0.78 ? 0.46 : 0.5;
}

function pixels(
    img: HTMLImageElement,
    w: number,
    h: number,
): Uint8ClampedArray {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    const ctx = c.getContext('2d', { willReadFrequently: true });

    if (!ctx) {
        return new Uint8ClampedArray(w * h * 4);
    }

    ctx.drawImage(img, 0, 0, w, h);

    return ctx.getImageData(0, 0, w, h).data;
}

function load(src: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}

/** Scatter the stars over open sky only: not on Liam or his wrench (the
 *  cut-out's alpha), not on the ground, trees or the painted stars. */
function scatter(
    sky: Uint8ClampedArray,
    fig: Uint8ClampedArray,
    w: number,
    h: number,
): Star[] {
    const rand = seeded(1729);
    const out: Star[] = [];

    for (let tries = 0; out.length < COUNT && tries < 6000; tries++) {
        const x = rand();
        // Denser toward the top.
        const y = horizon(x) * Math.pow(rand(), 1.35);
        const size = rand();
        const tone = rand();
        const glow = rand();
        const px = Math.min(w - 1, Math.floor(x * w));
        const py = Math.min(h - 1, Math.floor(y * h));
        const i = (py * w + px) * 4;
        const [r, g, b] = [sky[i], sky[i + 1], sky[i + 2]];
        const lum = 0.3 * r + 0.59 * g + 0.11 * b;

        if (fig[i + 3] > 40 || lum > 75 || b < r + 4) {
            continue;
        }

        const big = Math.pow(size, 3.2);
        const t = Math.pow(tone, 1.4);
        out.push({
            x,
            y,
            r: 0.4 + big * 1.4,
            b: Math.min(1, 0.25 + glow * 0.45 + big * 0.45),
            color: [
                Math.round(WARM[0] + (COOL[0] - WARM[0]) * t),
                Math.round(WARM[1] + (COOL[1] - WARM[1]) * t),
                Math.round(WARM[2] + (COOL[2] - WARM[2]) * t),
            ],
            glint: big > 0.88,
            twinkle: -1,
            lit: 0,
            settled: false,
        });
    }

    // A gentle twinkle on a handful of the middling stars.
    out.filter((s) => !s.glint && s.r > 0.8)
        .slice(0, 9)
        .forEach((s, n) => (s.twinkle = n * 1.7));

    return out;
}

function rgba(c: [number, number, number], a: number): string {
    return `rgba(${c[0]},${c[1]},${c[2]},${a.toFixed(3)})`;
}

/** One star. `bloom` 1..0 is the pop as it lights; `alpha` its fade in. */
function drawStar(
    ctx: CanvasRenderingContext2D,
    s: Star,
    bloom: number,
    alpha: number,
): void {
    const x = s.x * width;
    const y = s.y * height;
    const a = s.b * alpha;
    const halo = s.r * (2.6 + bloom * 7);
    const g = ctx.createRadialGradient(x, y, 0, x, y, halo);
    g.addColorStop(0, rgba(s.color, a * (0.55 + bloom * 0.45)));
    g.addColorStop(0.25, rgba(s.color, a * (0.16 + bloom * 0.3)));
    g.addColorStop(1, rgba(s.color, 0));
    ctx.fillStyle = g;
    ctx.beginPath();
    ctx.arc(x, y, halo, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = rgba([255, 252, 245], Math.min(1, a * 1.1));
    ctx.beginPath();
    ctx.arc(x, y, s.r * (0.85 + bloom * 0.5), 0, Math.PI * 2);
    ctx.fill();

    if (s.glint) {
        const len = s.r * (4.5 + bloom * 4);

        for (const [dx, dy] of [
            [1, 0],
            [0, 1],
        ]) {
            const lg = ctx.createLinearGradient(
                x - dx * len,
                y - dy * len,
                x + dx * len,
                y + dy * len,
            );
            lg.addColorStop(0, rgba(s.color, 0));
            lg.addColorStop(0.5, rgba(s.color, a * 0.5));
            lg.addColorStop(1, rgba(s.color, 0));
            ctx.fillStyle = lg;
            ctx.fillRect(
                x - dx * len - dy * 0.5,
                y - dy * len - dx * 0.5,
                dx * len * 2 + dy,
                dy * len * 2 + dx,
            );
        }
    }
}

function drawShooter(
    ctx: CanvasRenderingContext2D,
    s: Shooter,
    now: number,
): boolean {
    const t = (now - s.born) / s.life;

    if (t >= 1) {
        return false;
    }

    const ease = 1 - Math.pow(1 - t, 2);
    const hx = s.x + s.dx * ease;
    const hy = s.y + s.dy * ease;
    const tail = 0.38;
    const tx = s.x + s.dx * Math.max(0, ease - tail);
    const ty = s.y + s.dy * Math.max(0, ease - tail);
    const fade = Math.min(1, t * 6) * (1 - Math.pow(t, 3));
    const g = ctx.createLinearGradient(tx, ty, hx, hy);
    g.addColorStop(0, 'rgba(207,224,255,0)');
    g.addColorStop(1, `rgba(255,250,240,${(0.85 * fade).toFixed(3)})`);
    ctx.strokeStyle = g;
    ctx.lineWidth = 1.4;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(tx, ty);
    ctx.lineTo(hx, hy);
    ctx.stroke();

    const head = ctx.createRadialGradient(hx, hy, 0, hx, hy, 6);
    head.addColorStop(0, `rgba(255,252,245,${(0.9 * fade).toFixed(3)})`);
    head.addColorStop(1, 'rgba(255,252,245,0)');
    ctx.fillStyle = head;
    ctx.beginPath();
    ctx.arc(hx, hy, 6, 0, Math.PI * 2);
    ctx.fill();

    return true;
}

function context(c: HTMLCanvasElement | null): CanvasRenderingContext2D | null {
    const ctx = c?.getContext('2d') ?? null;

    if (ctx) {
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.globalCompositeOperation = 'lighter';
    }

    return ctx;
}

/** Settled, steady stars live on the cache, drawn once each. */
function settle(s: Star): void {
    s.settled = true;

    if (s.twinkle < 0) {
        const ctx = context(cache);

        if (ctx) {
            drawStar(ctx, s, 0, 1);
        }
    }
}

function rebuildCache(): void {
    if (!cache) {
        cache = document.createElement('canvas');
    }

    cache.width = Math.round(width * dpr);
    cache.height = Math.round(height * dpr);
    const ctx = context(cache);

    if (!ctx) {
        return;
    }

    for (const s of stars) {
        if (s.settled && s.twinkle < 0) {
            drawStar(ctx, s, 0, 1);
        }
    }
}

function draw(now: number): void {
    raf = 0;
    const c = canvas.value;
    const ctx = c?.getContext('2d');

    if (!c || !ctx || !cache) {
        return;
    }

    if (sweepAll) {
        const n = Math.ceil(
            sweepAll.order.length * Math.min(1, (now - sweepAll.start) / 2400),
        );

        for (let i = 0; i < n; i++) {
            light(sweepAll.order[i], now);
        }

        if (n >= sweepAll.order.length) {
            sweepAll = null;
            shoot(now, 1);
        }
    }

    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.globalCompositeOperation = 'source-over';
    ctx.clearRect(0, 0, c.width, c.height);
    ctx.drawImage(cache, 0, 0);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.globalCompositeOperation = 'lighter';

    let busy = !!sweepAll;
    let twinkling = false;

    for (const s of stars) {
        if (!s.lit) {
            continue;
        }

        if (!s.settled) {
            const t = (now - s.lit) / BLOOM_MS;

            if (t >= 1) {
                settle(s);
            } else {
                drawStar(ctx, s, Math.pow(1 - t, 2), Math.min(1, t * 4));
                busy = true;

                continue;
            }
        }

        if (s.twinkle >= 0) {
            twinkling = true;
            const k = 0.62 + 0.38 * Math.sin(now / 900 + s.twinkle);
            drawStar(ctx, s, 0, k);
        }
    }

    shooters = shooters.filter((s) => drawShooter(ctx, s, now));
    busy = busy || shooters.length > 0;

    if (busy) {
        schedule();
    } else if (twinkling) {
        // Only the twinkle left: a slow redraw is plenty.
        schedule(70);
    }
}

/** Draw on the next frame (or after `wait` ms, for the slow twinkle). Off
 *  screen nothing is drawn; coming back on screen draws again. */
function schedule(wait = 0): void {
    if (raf || !visible || !active.value) {
        return;
    }

    if (wait) {
        timer ||= window.setTimeout(() => {
            timer = 0;
            schedule();
        }, wait);

        return;
    }

    // Something new to show: no waiting for the twinkle's slow tick.
    clearTimeout(timer);
    timer = 0;
    raf = requestAnimationFrame(draw);
}

function light(s: Star, now: number): void {
    if (s.lit) {
        return;
    }

    s.lit = now;
    litCount++;

    if (litCount >= stars.length && !fullSaid) {
        fullSaid = true;
        emit('full');
    }
}

/** Light every dark star within `radius` of a point on the frame. */
function brush(x: number, y: number, radius: number, now: number): boolean {
    let any = false;

    for (const s of stars) {
        if (!s.lit && Math.hypot(s.x * width - x, s.y * height - y) < radius) {
            light(s, now);
            any = true;
        }
    }

    return any;
}

function shoot(now: number, dir: number): void {
    lastShoot = now;
    const fromLeft = dir >= 0;
    shooters.push({
        x:
            width *
            (fromLeft
                ? 0.08 + Math.random() * 0.2
                : 0.72 + Math.random() * 0.2),
        y: height * (0.04 + Math.random() * 0.12),
        dx: (fromLeft ? 1 : -1) * width * (0.42 + Math.random() * 0.18),
        dy: height * (0.12 + Math.random() * 0.08),
        born: now,
        life: 800,
    });
}

function onWindowMove(event: PointerEvent): void {
    const el = frame.value;

    if (!el || !active.value || !stars.length) {
        return;
    }

    const r = el.getBoundingClientRect();
    const x = event.clientX - r.left;
    const y = event.clientY - r.top;
    const now = performance.now();

    if (
        x < -BRUSH ||
        y < -BRUSH ||
        x > r.width + BRUSH ||
        y > r.height + BRUSH
    ) {
        last = null;

        return;
    }

    let any = false;

    // Fill in between the last point and this one so a fast sweep leaves no gaps.
    if (last && now - last.t < 200) {
        const d = Math.hypot(x - last.x, y - last.y);
        const steps = Math.ceil(d / (BRUSH * 0.6));

        for (let i = 1; i <= steps; i++) {
            const k = i / steps;
            any =
                brush(
                    last.x + (x - last.x) * k,
                    last.y + (y - last.y) * k,
                    BRUSH,
                    now,
                ) || any;
        }

        // A rare shooting star, only ever from the visitor's sweeping.
        swept += d;

        if (swept > SHOOT_EVERY) {
            swept = 0;

            if (now - lastShoot > SHOOT_GAP && Math.random() < 0.45) {
                shoot(now, x - last.x);
                any = true;
            }
        }
    } else {
        any = brush(x, y, BRUSH, now);
    }

    last = { x, y, t: now };

    if (any) {
        schedule();
    }
}

function onDown(event: PointerEvent): void {
    const el = frame.value;

    if (!el || !active.value) {
        return;
    }

    const r = el.getBoundingClientRect();

    if (
        brush(
            event.clientX - r.left,
            event.clientY - r.top,
            TAP_BRUSH,
            performance.now(),
        )
    ) {
        schedule();
    }
}

/** Enter or Space: the whole sky comes out, sweeping across. */
function lightAll(): void {
    const order = stars
        .filter((s) => !s.lit)
        .map((s) => ({ s, k: s.x + s.y * 0.35 + Math.sin(s.y * 40) * 0.04 }))
        .sort((a, b) => a.k - b.k)
        .map((o) => o.s);

    if (!order.length || sweepAll) {
        return;
    }

    sweepAll = { start: performance.now(), order };
    schedule();
}

function onKey(event: KeyboardEvent): void {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        lightAll();
    }
}

function resize(): void {
    const el = frame.value;
    const c = canvas.value;

    if (!el || !c) {
        return;
    }

    width = el.clientWidth;
    height = el.clientHeight;
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    c.width = Math.round(width * dpr);
    c.height = Math.round(height * dpr);
    rebuildCache();
    schedule();
}

async function start(): Promise<void> {
    if (!props.figure) {
        return;
    }

    try {
        const [sky, fig] = await Promise.all([
            load(props.image),
            load(props.figure),
        ]);
        const w = 108;
        const h = 144;
        stars = scatter(pixels(sky, w, h), pixels(fig, w, h), w, h);
    } catch {
        return;
    }

    active.value = true;
    // Wait for the canvas to be in the page.
    requestAnimationFrame(() => {
        resize();
        resizeObs = new ResizeObserver(resize);

        if (frame.value) {
            resizeObs.observe(frame.value);
            seeObs = new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;

                if (visible) {
                    schedule();
                }
            });
            seeObs.observe(frame.value);
        }
    });
}

defineExpose({ lightAll });

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    window.addEventListener('pointermove', onWindowMove, { passive: true });
    void start();
});

onBeforeUnmount(() => {
    window.removeEventListener('pointermove', onWindowMove);
    resizeObs?.disconnect();
    seeObs?.disconnect();
    cancelAnimationFrame(raf);
    clearTimeout(timer);
});
</script>

<template>
    <div
        v-if="active && figure"
        ref="frame"
        class="liam-frame liam-dusk"
        role="button"
        tabindex="0"
        :aria-label="`${alt}. Light up the stars.`"
        :style="{ '--liam-figure': figureMask }"
        @pointerdown="onDown"
        @keydown="onKey"
    >
        <img class="liam-sky" :src="image" alt="" draggable="false" />
        <span class="liam-night" aria-hidden="true"></span>
        <canvas ref="canvas" class="liam-stars" aria-hidden="true"></canvas>
        <img class="liam-figure" :src="figure" alt="" draggable="false" />
        <span class="liam-cool" aria-hidden="true"></span>
        <span class="liam-lamp" aria-hidden="true"></span>
    </div>
    <div v-else ref="frame" class="liam-frame">
        <img class="liam-plain" :src="image" :alt="alt" draggable="false" />
    </div>
</template>

<style scoped>
.liam-frame {
    position: relative;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    width: 100%;
    border: 1px solid
        color-mix(in oklab, #2a2838, #6b4a1f calc(var(--fix) * 100%));
    border-radius: 12px;
    background: #000;
}

.liam-frame > * {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.liam-frame > img {
    object-fit: cover;
    object-position: top;
}

/* No scripts, reduced motion or no cut-out: the painting as it always was,
   brightening with the fixes. */
.liam-plain {
    filter: brightness(calc(0.62 + var(--fix) * 0.38))
        saturate(calc(0.6 + var(--fix) * 0.4));
}

.liam-dusk {
    touch-action: none;
    cursor: default;
    user-select: none;
    -webkit-user-select: none;
}

.liam-dusk:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

/* The sky stays night whatever the cards do. */
.liam-sky {
    filter: brightness(0.62) saturate(0.75);
}

.liam-night {
    background: linear-gradient(180deg, #4a5a9a, #6c7cb8 55%, #8a96c4);
    mix-blend-mode: multiply;
    opacity: 0.85;
}

/* Liam himself: cool and dim at first, warming as cards are fixed, like a
   lamp coming up on him under the night sky. */
.liam-figure {
    filter: brightness(calc(0.78 + var(--fix) * 0.26))
        saturate(calc(0.78 + var(--fix) * 0.27));
}

.liam-cool,
.liam-lamp {
    -webkit-mask: var(--liam-figure) 0 0 / 100% 100% no-repeat;
    mask: var(--liam-figure) 0 0 / 100% 100% no-repeat;
}

.liam-cool {
    background: #5866a0;
    mix-blend-mode: multiply;
    opacity: calc((1 - var(--fix)) * 0.5);
}

.liam-lamp {
    background: radial-gradient(
        ellipse 90% 70% at 30% 75%,
        #ffb35c,
        #ff9a3c80 55%,
        transparent 90%
    );
    mix-blend-mode: soft-light;
    opacity: calc(var(--fix) * 0.6);
}
</style>
