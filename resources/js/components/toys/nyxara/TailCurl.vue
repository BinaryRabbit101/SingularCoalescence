<script setup lang="ts">
import {
    computed,
    defineAsyncComponent,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    useId,
} from 'vue';
import type { ComponentPublicInstance } from 'vue';
import { useAudioPlayer } from '@/composables/useAudioPlayer';
import type { Track } from '@/composables/useAudioPlayer';
import type { FetchItem } from '@/types/toys';

// "What the Garage holds of hers": every item sits out as a plain card, all of
// it readable and playable straight away. Point at a card (mouse over, keyboard
// focus or a tap) and her black tail reaches in from the dark corner, curls
// round that card and lifts it a little; move away and it lets go. Nothing
// moves on its own, and with reduced motion they are just cards.
//
// The tail is the painting the owner picked (tail.webp), bent along a centre
// line worked out in pixels from the card's box (so it fits any card size).
// One canvas over the whole section draws it as a textured strip with WebGL:
// the line is sampled every couple of pixels and each sample gets a slice of
// the picture, turned to the line's direction. The painted tip always rides
// the front of the strip, so it grows base to tip and pulls back the same way.

const FigureViewer = defineAsyncComponent(
    () => import('@/components/toys/FigureViewer.vue'),
);

const props = defineProps<{
    items: FetchItem[];
    tracks: Track[];
    // Public-disk path of the painted tail; no tail without it.
    tail?: string | null;
}>();

const audio = useAudioPlayer();
const uid = useId().replace(/[^a-zA-Z0-9_-]/g, '');

// Layout numbers shared with the CSS below (.holds padding, .grid gap).
const PAD_SIDE = 20;
const GAP = 26;
// How far the tail's centre line runs outside the card's border, how far the
// sides bow out, how far it cuts across each corner (in front of the card, so
// it reads as wrapped round, not as a frame), and how far the card lifts.
const HUG = 3;
const BOW = 9;
const CUT = 12;
const LIFT = 5;

// tail.webp, in its own pixels: the straightened painting on the top row
// (bushy base on the left, rounded tip on the right) and, on the row under
// it, a stretch of its plain middle whose ends were cross-faded so it repeats
// without a seam. Long paths repeat that tile; the base and tip never repeat.
const ART = {
    length: 1480, // the painting's length
    height: 116, // each row's height; the fur's centre line is the middle
    body: 85, // how thick the fur is across the middle
    baseEnd: 226, // where the bushy base settles into the middle
    tipStart: 1166, // where the tip's taper and rounded end begin
    fade: 60, // the tip piece blends in over this much, in front of the body
    loopFrom: 626, // where the tile slots into the middle
    loop: 440, // the tile's length
};
// On screen: the fur's thickness at the middle (CSS px), how far the middle
// may stretch or squeeze before a tile is added, the sampling step, the
// canvas's spill room past the section and the reach/let-go timing.
const BODY = 28;
const STRETCH = 1.5;
const SQUEEZE = 0.5;
const STEP = 2;
// How far either side of a slice its direction is judged; wider rounds the
// outside of tight bends instead of creasing them.
const TURN = 10;
const SPILL_X = 14; // fits inside the page gutter at phone width
const SPILL_Y = 30;
const DURATION = 650;

const holds = ref<HTMLElement | null>(null);
const spine = ref<SVGPathElement | null>(null);
const canvas = ref<HTMLCanvasElement | null>(null);
const cards = new Map<string, HTMLElement>();

const active = ref<string | null>(null);
const shape = ref<{ d: string; w: number; h: number } | null>(null);
const figureWanted = ref(false);
let token = 0;

function setCard(id: string, el: Element | ComponentPublicInstance | null) {
    if (el instanceof HTMLElement) {
        cards.set(id, el);
    } else {
        cards.delete(id);
    }
}

// Her album plays when the site holds her tracks; otherwise it is a list.
const isSameTrackSet = computed(
    () =>
        audio.tracks.length === props.tracks.length &&
        props.tracks.every((t, i) => audio.tracks[i]?.id === t.id),
);

function play(index: number): void {
    if (isSameTrackSet.value && audio.currentIndex === index) {
        audio.togglePlay();

        return;
    }

    if (!isSameTrackSet.value) {
        audio.forceTracks(props.tracks);
    }

    audio.playIndex(index);
}

function isPlaying(index: number): boolean {
    return (
        isSameTrackSet.value && audio.currentIndex === index && audio.playing
    );
}

type Point = [number, number];

// A polyline with its corners rounded off, as an SVG path.
function rounded(raw: Point[], radius: number): string {
    const points = raw.filter((p, i) => {
        const prev = raw[i - 1];

        return !prev || Math.hypot(p[0] - prev[0], p[1] - prev[1]) > 0.5;
    });
    let d = `M${points[0][0]} ${points[0][1]}`;

    for (let i = 1; i < points.length - 1; i++) {
        const [ax, ay] = points[i - 1];
        const [px, py] = points[i];
        const [bx, by] = points[i + 1];
        const l1 = Math.hypot(px - ax, py - ay);
        const l2 = Math.hypot(bx - px, by - py);
        const r = Math.min(radius, l1 / 2, l2 / 2);
        const sx = px - ((px - ax) / l1) * r;
        const sy = py - ((py - ay) / l1) * r;
        const ex = px + ((bx - px) / l2) * r;
        const ey = py + ((by - py) / l2) * r;
        d += ` L${sx} ${sy} Q${px} ${py} ${ex} ${ey}`;
    }

    const last = points[points.length - 1];

    return `${d} L${last[0]} ${last[1]}`;
}

// A smooth curve through the points (Catmull-Rom as cubic Béziers), without
// the leading M. `before` steers the direction it sets off in.
function smooth(before: Point, points: Point[]): string {
    const all = [before, ...points, points[points.length - 1]];
    let d = '';

    for (let i = 1; i < all.length - 2; i++) {
        const [ax, ay] = all[i - 1];
        const [px, py] = all[i];
        const [qx, qy] = all[i + 1];
        const [bx, by] = all[i + 2];
        d += ` C${px + (qx - ax) / 6} ${py + (qy - ay) / 6} ${qx - (bx - px) / 6} ${qy - (by - py) / 6} ${qx} ${qy}`;
    }

    return d;
}

// From the section's bottom-left corner, along the gaps between cards, to the
// card. Then a loose loop: up the left side, across the front of the top-left
// corner, over the top, across the top-right corner, down the right side,
// across the bottom-right corner and back along the bottom, the tip curling
// up over the card's foot.
function tailPath(card: HTMLElement, h: number): string {
    // offset* ignore the lift transform, so the box is the card at rest.
    const x = card.offsetLeft;
    const y = card.offsetTop;
    const cw = card.offsetWidth;
    const ch = card.offsetHeight;

    const x0 = x - HUG;
    const x1 = x + cw + HUG;
    const y0 = y - HUG - LIFT;
    const y1 = y + ch + HUG - LIFT;
    const lane = PAD_SIDE - HUG;
    const floor = h - GAP / 2;
    const under = y + ch + GAP / 2;
    const travel = Math.abs(under - floor) > 2 ? under : floor;
    const midX = (x0 + x1) / 2;
    const midY = (y0 + y1) / 2;
    const cut = Math.min(CUT, cw * 0.08, ch * 0.08);
    const tipX = x0 + Math.min(cw * 0.3, 110);

    const route: Point[] = [
        [0, h],
        [lane, floor],
        [lane, travel],
        [x0, travel],
    ];
    const kept = route.filter((p, i) => {
        const prev = route[i - 1];

        return !prev || Math.hypot(p[0] - prev[0], p[1] - prev[1]) > 0.5;
    });
    // A point a short way back along the route, so the curve sets off from
    // the route's heading without swinging wide into the card.
    const [ex, ey] = kept[kept.length - 1];
    const [px, py] = kept.length > 1 ? kept[kept.length - 2] : [0, h + 40];
    const back = Math.hypot(px - ex, py - ey) || 1;
    const before: Point = [
        ex + ((px - ex) / back) * 30,
        ey + ((py - ey) / back) * 30,
    ];

    return (
        rounded(kept, 22) +
        smooth(before, [
            kept[kept.length - 1],
            [x0 - BOW * 0.6, y1 - ch * 0.22],
            [x0 - BOW, midY],
            [x0 + cut, y0 + cut],
            [midX, y0 - BOW],
            [x1 - cut, y0 + cut],
            [x1 + BOW, midY],
            [x1 - cut, y1 - cut],
            [midX, y1 + BOW * 0.4],
            [tipX, y1 - 2],
            [tipX - 12, y1 - 15],
        ])
    );
}

// The measured centre line: a point every pixel along it, in section px.
type Line = { total: number; points: Float32Array; w: number; h: number };
// One run of the picture laid along the line: path px d0..d1 show picture px
// u0..u1 of a row.
type Piece = { d0: number; d1: number; u0: number; u1: number; row: number };
type Layout = { pieces: Piece[]; scale: number; front: number };

let line: Line | null = null;
let layout: Layout | null = null;
// How far along the line the tail reaches (px), and where it is heading.
let reached = 0;
let goal = 0;
let animation = 0;

function pointAt(d: number): Point {
    const pts = line!.points;
    const last = pts.length / 2 - 1;
    const at = Math.min(Math.max(d, 0), last);
    const i = Math.min(Math.floor(at), last - 1);
    const t = at - i;

    return [
        pts[i * 2] + (pts[i * 2 + 2] - pts[i * 2]) * t,
        pts[i * 2 + 1] + (pts[i * 2 + 3] - pts[i * 2 + 1]) * t,
    ];
}

// The picture's pieces for a line this long: base and tip at their natural
// size, the middle stretched (up to STRETCH) with as few tiles as fit.
function lay(total: number): Layout {
    let scale = BODY / ART.body;
    const frontSrc = ART.length - (ART.tipStart - ART.fade);
    const fixed = ART.baseEnd + frontSrc;
    const middle = ART.tipStart - ART.fade - ART.baseEnd;
    const wanted = total / scale - fixed;
    let tiles = 0;
    let stretch = SQUEEZE;

    if (wanted < middle * SQUEEZE) {
        scale = total / (fixed + middle * SQUEEZE);
    } else {
        tiles = Math.max(0, Math.ceil((wanted / STRETCH - middle) / ART.loop));
        stretch = wanted / (middle + tiles * ART.loop);
    }

    const pieces: Piece[] = [];
    let d = 0;
    const add = (u0: number, u1: number, row: number, k: number) => {
        pieces.push({ d0: d, d1: d + (u1 - u0) * k, u0, u1, row });
        d += (u1 - u0) * k;
    };

    add(0, ART.baseEnd, 0, scale);
    add(ART.baseEnd, ART.loopFrom, 0, scale * stretch);

    for (let i = 0; i < tiles; i++) {
        add(0, ART.loop, 1, scale * stretch);
    }

    add(ART.loopFrom, ART.tipStart - ART.fade, 0, scale * stretch);
    add(ART.tipStart - ART.fade, ART.length, 0, scale);

    return { pieces, scale, front: frontSrc * scale };
}

// --- WebGL: one textured triangle list, drawn fresh each frame ------------

let gl: WebGLRenderingContext | null = null;
let program: WebGLProgram | null = null;
let buffer: WebGLBuffer | null = null;
let texture: WebGLTexture | null = null;
let ready = false;

const VERTEX = `
attribute vec2 a_pos;
attribute vec2 a_uv;
attribute float a_alpha;
uniform vec2 u_size;
varying vec2 v_uv;
varying float v_alpha;
varying vec2 v_pos;
void main() {
    v_uv = a_uv;
    v_alpha = a_alpha;
    v_pos = a_pos;
    vec2 clip = a_pos / u_size * 2.0 - 1.0;
    gl_Position = vec4(clip.x, -clip.y, 0.0, 1.0);
}`;

// The tail comes out of the dark: it fades in round the section's corner.
const FRAGMENT = `
precision mediump float;
uniform sampler2D u_art;
uniform vec2 u_corner;
varying vec2 v_uv;
varying float v_alpha;
varying vec2 v_pos;
void main() {
    float fade = clamp((distance(v_pos, u_corner) / 64.0 - 0.3) / 0.7, 0.0, 1.0);
    gl_FragColor = texture2D(u_art, v_uv) * v_alpha * fade;
}`;

function compile(
    g: WebGLRenderingContext,
    type: number,
    source: string,
): WebGLShader | null {
    const shader = g.createShader(type);

    if (!shader) {
        return null;
    }

    g.shaderSource(shader, source);
    g.compileShader(shader);

    return g.getShaderParameter(shader, g.COMPILE_STATUS) ? shader : null;
}

function setUp(): void {
    const el = canvas.value;

    if (!el || !props.tail || gl) {
        return;
    }

    const options: WebGLContextAttributes = {
        premultipliedAlpha: true,
        antialias: true,
    };
    const g: WebGLRenderingContext | null =
        el.getContext('webgl2', options) ?? el.getContext('webgl', options);

    if (!g) {
        return;
    }

    const vs = compile(g, g.VERTEX_SHADER, VERTEX);
    const fs = compile(g, g.FRAGMENT_SHADER, FRAGMENT);
    const p = g.createProgram();

    if (!vs || !fs || !p) {
        return;
    }

    g.attachShader(p, vs);
    g.attachShader(p, fs);
    g.linkProgram(p);

    if (!g.getProgramParameter(p, g.LINK_STATUS)) {
        return;
    }

    gl = g;
    program = p;
    buffer = g.createBuffer();
    texture = g.createTexture();

    const img = new Image();
    img.decoding = 'async';
    img.onload = () => {
        if (gl !== g) {
            return;
        }

        const two =
            typeof WebGL2RenderingContext !== 'undefined' &&
            g instanceof WebGL2RenderingContext;
        g.bindTexture(g.TEXTURE_2D, texture);
        g.pixelStorei(g.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
        g.texImage2D(g.TEXTURE_2D, 0, g.RGBA, g.RGBA, g.UNSIGNED_BYTE, img);
        g.texParameteri(g.TEXTURE_2D, g.TEXTURE_WRAP_S, g.CLAMP_TO_EDGE);
        g.texParameteri(g.TEXTURE_2D, g.TEXTURE_WRAP_T, g.CLAMP_TO_EDGE);
        g.texParameteri(g.TEXTURE_2D, g.TEXTURE_MAG_FILTER, g.LINEAR);

        // WebGL 1 cannot mipmap a picture this shape; plain smoothing then.
        if (two) {
            g.generateMipmap(g.TEXTURE_2D);
            g.texParameteri(
                g.TEXTURE_2D,
                g.TEXTURE_MIN_FILTER,
                g.LINEAR_MIPMAP_LINEAR,
            );
        } else {
            g.texParameteri(g.TEXTURE_2D, g.TEXTURE_MIN_FILTER, g.LINEAR);
        }

        ready = true;
        draw();
    };
    img.src = `/storage/${props.tail}`;
}

// Picture px u of a row, as texture coordinates (top or bottom edge).
function texU(u: number): number {
    return u / ART.length;
}

// Appends one piece's slices between path px a and b. `alpha` gives each
// slice's strength from its picture px (the tip's blend-in).
function slices(
    out: number[],
    piece: Piece,
    a: number,
    b: number,
    alpha: (u: number) => number,
): void {
    if (b - a < 0.01) {
        return;
    }

    const half = (ART.height * layout!.scale) / 2;
    const top = piece.row / 2;
    const bottom = (piece.row + 1) / 2;
    const per = (piece.u1 - piece.u0) / (piece.d1 - piece.d0);
    let prev: number[] | null = null;

    for (let d = a; ; d = Math.min(d + STEP, b)) {
        const [x, y] = pointAt(d);
        const [x0, y0] = pointAt(d - TURN);
        const [x1, y1] = pointAt(d + TURN);
        const len = Math.hypot(x1 - x0, y1 - y0) || 1;
        const nx = (-(y1 - y0) / len) * half;
        const ny = ((x1 - x0) / len) * half;
        const u = piece.u0 + (d - piece.d0) * per;
        const s = texU(u);
        const k = alpha(u);
        const ox = x + SPILL_X;
        const oy = y + SPILL_Y;
        const next = [
            ox - nx,
            oy - ny,
            s,
            top,
            k,
            ox + nx,
            oy + ny,
            s,
            bottom,
            k,
        ];

        if (prev) {
            const l0 = prev.slice(0, 5);
            const r0 = prev.slice(5);
            const l1 = next.slice(0, 5);
            const r1 = next.slice(5);
            out.push(...l0, ...r0, ...l1, ...r0, ...r1, ...l1);
        }

        prev = next;

        if (d >= b) {
            break;
        }
    }
}

// Draws the tail reaching `reached` px along the line: the body behind, and
// the painted tip (with a short blend-in) always at the front.
function draw(): void {
    const g = gl;
    const el = canvas.value;

    if (!g || !program || !el) {
        return;
    }

    g.viewport(0, 0, el.width, el.height);
    g.clearColor(0, 0, 0, 0);
    g.clear(g.COLOR_BUFFER_BIT);

    if (!ready || !line || !layout || reached < 0.5) {
        return;
    }

    const verts: number[] = [];
    const { pieces, scale, front } = layout;
    const tipFrom = ART.tipStart - ART.fade;
    const bodyEnd = reached - front + ART.fade * scale;

    for (const piece of pieces) {
        slices(verts, piece, piece.d0, Math.min(piece.d1, bodyEnd), () => 1);
    }

    const lead = reached - front;
    slices(
        verts,
        {
            d0: lead,
            d1: reached,
            u0: tipFrom,
            u1: ART.length,
            row: 0,
        },
        Math.max(lead, 0),
        reached,
        (u) => Math.min(Math.max((u - tipFrom) / ART.fade, 0), 1),
    );

    if (!verts.length) {
        return;
    }

    g.useProgram(program);
    g.bindBuffer(g.ARRAY_BUFFER, buffer);
    g.bufferData(g.ARRAY_BUFFER, new Float32Array(verts), g.STREAM_DRAW);

    const stride = 5 * 4;
    const attrs: [string, number, number][] = [
        ['a_pos', 2, 0],
        ['a_uv', 2, 8],
        ['a_alpha', 1, 16],
    ];

    for (const [name, size, offset] of attrs) {
        const loc = g.getAttribLocation(program, name);
        g.enableVertexAttribArray(loc);
        g.vertexAttribPointer(loc, size, g.FLOAT, false, stride, offset);
    }

    const cssW = line.w + SPILL_X * 2;
    const cssH = line.h + SPILL_Y * 2;
    g.uniform2f(g.getUniformLocation(program, 'u_size'), cssW, cssH);
    g.uniform2f(
        g.getUniformLocation(program, 'u_corner'),
        SPILL_X,
        SPILL_Y + line.h,
    );
    g.activeTexture(g.TEXTURE0);
    g.bindTexture(g.TEXTURE_2D, texture);
    g.uniform1i(g.getUniformLocation(program, 'u_art'), 0);
    g.enable(g.BLEND);
    g.blendFunc(g.ONE, g.ONE_MINUS_SRC_ALPHA);
    g.drawArrays(g.TRIANGLES, 0, verts.length / 5);
}

// The same easing the old CSS transition used: cubic-bezier(.25,.8,.25,1).
function ease(x: number): number {
    const bez = (t: number, p1: number, p2: number) =>
        3 * (1 - t) * (1 - t) * t * p1 + 3 * (1 - t) * t * t * p2 + t * t * t;
    let lo = 0;
    let hi = 1;

    for (let i = 0; i < 24; i++) {
        const mid = (lo + hi) / 2;

        if (bez(mid, 0.25, 0.25) < x) {
            lo = mid;
        } else {
            hi = mid;
        }
    }

    return bez((lo + hi) / 2, 0.8, 1);
}

function moveTo(target: number): void {
    cancelAnimationFrame(animation);
    goal = target;
    const from = reached;
    const start = performance.now();

    const step = (now: number) => {
        const t = Math.min((now - start) / DURATION, 1);
        reached = from + (goal - from) * ease(t);
        draw();

        if (t < 1) {
            animation = requestAnimationFrame(step);
        }
    };

    animation = requestAnimationFrame(step);
}

function stillWanted(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

// Lays the tail's path out round the held card and measures it. False when
// the card changed while waiting.
async function measure(): Promise<boolean> {
    const id = active.value;
    const box = holds.value;
    const card = id ? cards.get(id) : undefined;

    if (!box || !card || !props.tail || stillWanted()) {
        return false;
    }

    const w = box.clientWidth;
    const h = box.clientHeight;
    shape.value = { d: tailPath(card, h), w, h };
    await nextTick();

    const path = spine.value;

    if (active.value !== id || !path) {
        return false;
    }

    const total = path.getTotalLength();
    const count = Math.ceil(total) + 1;
    const points = new Float32Array(count * 2);

    for (let i = 0; i < count; i++) {
        const p = path.getPointAtLength(Math.min(i, total));
        points[i * 2] = p.x;
        points[i * 2 + 1] = p.y;
    }

    const old = line?.total ?? 0;
    line = { total, points, w, h };
    layout = lay(total);

    setUp();
    const el = canvas.value;

    if (el) {
        const dpr = Math.min(window.devicePixelRatio || 1, 3);
        el.width = Math.round((w + SPILL_X * 2) * dpr);
        el.height = Math.round((h + SPILL_Y * 2) * dpr);
    }

    // A resize while held keeps the same share of the way along.
    if (old > 0) {
        reached = (reached / old) * total;
        goal = (goal / old) * total;
    }

    draw();

    return true;
}

async function reach(): Promise<void> {
    const mine = ++token;
    cancelAnimationFrame(animation);
    reached = 0;
    goal = 0;
    draw();

    if (!(await measure()) || mine !== token || !line) {
        return;
    }

    reached = 0;
    moveTo(line.total);
}

function curl(item: FetchItem): void {
    if (item.key === 'figure') {
        figureWanted.value = true;
    }

    if (active.value === item.id) {
        return;
    }

    active.value = item.id;
    void reach();
}

function letGo(id?: string): void {
    if (!active.value || (id && active.value !== id)) {
        return;
    }

    token++;
    active.value = null;
    moveTo(0);
}

function onPointerEnter(event: PointerEvent, item: FetchItem): void {
    // Touch has no hover: a tap (focus or click) does the same job.
    if (event.pointerType !== 'touch') {
        curl(item);
    }
}

function onPointerLeave(event: PointerEvent, item: FetchItem): void {
    if (event.pointerType !== 'touch') {
        letGo(item.id);
    }
}

function onFocusOut(event: FocusEvent, item: FetchItem): void {
    const to = event.relatedTarget;
    const card = cards.get(item.id);

    if (!(to instanceof Node) || !card?.contains(to)) {
        letGo(item.id);
    }
}

// A tap anywhere outside the cards lets go (touch and pen; the mouse lets go
// by leaving). Passive, so it never gets in the way of scrolling.
function onDocumentPointerDown(event: PointerEvent): void {
    if (event.pointerType === 'mouse' || !active.value) {
        return;
    }

    const target = event.target;
    const inside =
        target instanceof Node &&
        Array.from(cards.values()).some((card) => card.contains(target));

    if (!inside) {
        letGo();
    }
}

let resizer: ResizeObserver | null = null;
let watcher: IntersectionObserver | null = null;

onMounted(() => {
    document.addEventListener('pointerdown', onDocumentPointerDown, {
        passive: true,
    });

    if (holds.value && typeof ResizeObserver !== 'undefined') {
        resizer = new ResizeObserver(() => {
            if (active.value) {
                void measure();
            }
        });
        resizer.observe(holds.value);
    }

    // The 3D figure is a heavy download: fetch it once its card comes near
    // the screen (or is pointed at), with a light stand-in until then.
    const figure = props.items.find((i) => i.key === 'figure');
    const figureCard = figure ? cards.get(figure.id) : undefined;

    if (!figureCard) {
        return;
    }

    if (typeof IntersectionObserver === 'undefined') {
        figureWanted.value = true;

        return;
    }

    watcher = new IntersectionObserver(
        (entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                figureWanted.value = true;
                watcher?.disconnect();
                watcher = null;
            }
        },
        { rootMargin: '200px 0px' },
    );
    watcher.observe(figureCard);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    resizer?.disconnect();
    watcher?.disconnect();
    token++;
    cancelAnimationFrame(animation);
    gl?.getExtension('WEBGL_lose_context')?.loseContext();
    gl = null;
});
</script>

<template>
    <div v-if="items.length" ref="holds" class="holds">
        <div class="grid">
            <article
                v-for="item in items"
                :key="item.id"
                :ref="(el) => setCard(item.id, el)"
                class="card"
                :class="{ held: active === item.id }"
                tabindex="0"
                :aria-labelledby="`${uid}-${item.id}`"
                @pointerenter="onPointerEnter($event, item)"
                @pointerleave="onPointerLeave($event, item)"
                @click="curl(item)"
                @focusin="curl(item)"
                @focusout="onFocusOut($event, item)"
            >
                <div class="art" :class="{ wide: item.key === 'figure' }">
                    <img
                        v-if="item.image"
                        :src="`/storage/${item.image}`"
                        :alt="item.image_alt ?? ''"
                        class="bow"
                        draggable="false"
                    />
                    <svg
                        v-else-if="item.key === 'album'"
                        viewBox="0 0 60 60"
                        aria-hidden="true"
                    >
                        <circle cx="26" cy="32" r="20" />
                        <circle cx="26" cy="32" r="5" />
                        <path
                            d="M40 18a20 20 0 0 1 12 26M46 14a26 26 0 0 1 10 22"
                        />
                    </svg>
                    <template v-else-if="item.key === 'figure'">
                        <FigureViewer
                            v-if="item.model && figureWanted"
                            :src="`/storage/${item.model}`"
                            :label="item.name"
                        />
                        <div v-else class="stand-in" aria-hidden="true">
                            <svg viewBox="0 0 60 60">
                                <path d="M14 54h32M20 54v-6h20v6" />
                                <path d="M30 48V30" />
                                <circle cx="30" cy="20" r="7" />
                                <path d="M24 15l-3-7 7 3M36 15l3-7-7 3" />
                                <path
                                    d="M30 34l-9 6M30 34l9 6M32 46c10 2 16-4 14-14"
                                />
                            </svg>
                        </div>
                    </template>
                    <svg v-else viewBox="0 0 60 60" aria-hidden="true">
                        <path d="M16 6c28 6 28 42 0 48" />
                        <path d="M16 6v48" />
                        <path d="M8 30h40m-7-6 7 6-7 6" />
                    </svg>
                </div>

                <div class="words">
                    <small>{{ item.kind }}</small>
                    <h3 :id="`${uid}-${item.id}`">{{ item.name }}</h3>
                    <p
                        v-if="
                            item.text && (item.key !== 'figure' || item.model)
                        "
                    >
                        {{ item.text }}
                    </p>
                    <p v-if="item.key === 'figure' && !item.model" class="note">
                        The figure is not on display yet.
                    </p>

                    <template v-if="item.key === 'album'">
                        <ol v-if="tracks.length" class="tracks">
                            <li v-for="(track, i) in tracks" :key="track.id">
                                <button
                                    type="button"
                                    class="track"
                                    :aria-pressed="isPlaying(i)"
                                    @click="play(i)"
                                >
                                    <svg
                                        class="icon"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            v-if="isPlaying(i)"
                                            d="M6 4h4v16H6zM14 4h4v16h-4z"
                                        />
                                        <path v-else d="M8 5v14l11-7z" />
                                    </svg>
                                    <span>{{ track.title }}</span>
                                    <span class="sr-only">{{
                                        isPlaying(i)
                                            ? '(playing, pause)'
                                            : '(play)'
                                    }}</span>
                                </button>
                            </li>
                        </ol>
                        <template v-else-if="item.titles?.length">
                            <ol class="titles">
                                <li v-for="title in item.titles" :key="title">
                                    {{ title }}
                                </li>
                            </ol>
                            <p class="note">Not on the site to play yet.</p>
                        </template>
                    </template>
                </div>
            </article>
        </div>

        <!-- Only measures the centre line; nothing of it is drawn. -->
        <svg
            v-if="shape"
            class="spine-host"
            :viewBox="`0 0 ${shape.w} ${shape.h}`"
            aria-hidden="true"
        >
            <path ref="spine" :d="shape.d" />
        </svg>
        <canvas v-if="tail" ref="canvas" class="tail" aria-hidden="true" />
    </div>
</template>

<style scoped>
/* The padding gives the tail room to run round the outer cards; keep it in
   step with PAD_SIDE and GAP above. */
.holds {
    position: relative;
    padding: 30px 20px 26px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
    gap: 26px;
}

.card {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
    padding: 18px 16px;
    border: 1px solid #2a2838;
    border-radius: 12px;
    background: #14131d;
}

.card:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

.art {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 120px;
}

.art.wide {
    display: block;
}

.art svg {
    width: 84px;
    height: 84px;
    fill: none;
    stroke: #f97316;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    filter: drop-shadow(0 0 10px #f97316);
}

.bow {
    width: auto;
    max-width: 100%;
    height: 160px;
    transform: rotate(12deg);
    filter: drop-shadow(0 0 10px rgba(249, 115, 22, 0.6));
}

/* Same footprint as FigureViewer's stage, so nothing jumps when it loads. */
.stand-in {
    display: grid;
    place-items: center;
    width: 100%;
    height: min(340px, 70vw);
    border-radius: 10px;
    background: radial-gradient(
        ellipse at 50% 40%,
        rgba(139, 92, 246, 0.18),
        transparent 70%
    );
}

.stand-in svg {
    opacity: 0.55;
}

.words small {
    color: #f97316;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.words h3 {
    margin: 0 0 4px;
    color: #e8e8f0;
    font-size: 1.2rem;
    font-weight: 800;
}

.words p,
.titles {
    margin: 0;
    color: #9590a8;
    font-size: 0.88rem;
}

.titles {
    padding-left: 1.3em;
    list-style: decimal;
}

.words .note {
    margin: 6px 0 0;
    font-size: 0.8rem;
}

.tracks {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 6px 0 0;
    padding: 0;
    list-style: none;
}

.track {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    padding: 6px 10px;
    border: 1px solid #2a2838;
    border-radius: 8px;
    color: #e8e8f0;
    font-size: 0.88rem;
    text-align: left;
    cursor: pointer;
}

.track[aria-pressed='true'] {
    border-color: #f97316;
}

.track .icon {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
    fill: #f97316;
}

.track:focus-visible {
    outline: 2px solid #e8e8f0;
    outline-offset: 3px;
}

/* The tail only exists for people who are fine with motion. */
.tail {
    display: none;
}

.spine-host {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
    visibility: hidden;
}

.spine-host path {
    fill: none;
}

@media (prefers-reduced-motion: no-preference) {
    /* SPILL_X and SPILL_Y px of room, so the fur can run past the section. The
       violet glow keeps her black fur's outline clear on the dark page. */
    .tail {
        position: absolute;
        inset: -30px -14px;
        z-index: 2;
        display: block;
        width: calc(100% + 28px);
        height: calc(100% + 60px);
        pointer-events: none;
        filter: drop-shadow(0 0 1px rgba(167, 139, 250, 0.55))
            drop-shadow(0 0 7px rgba(139, 92, 246, 0.45));
    }

    .card {
        transition:
            transform 280ms cubic-bezier(0.25, 0.8, 0.25, 1),
            box-shadow 280ms ease;
    }

    .card.held {
        transform: translateY(-5px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.45);
    }
}
</style>
