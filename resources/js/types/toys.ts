// Props for the "toys" packet (config('story.toys')). None of these are sent
// while the switch is off.

export type CardEffect = 'merge' | 'stars' | 'aura' | 'scan' | 'glare';

export interface EyePoint {
    left: number;
    top: number;
}

export interface CardToy {
    effect: CardEffect;
    merged_image?: string | null;
    eyes?: EyePoint[];
}

export interface HomeToys {
    cards: Record<string, CardToy>;
}

/** One slice of the /characters select screen. */
export interface CharacterSlice {
    /** The same effect as the character's home card. */
    card?: CardToy;
    /** Where the face is on the portrait (CSS object-position percentages). */
    focus?: { x: number; y: number };
    /** The accent line colour, or two colours for a gradient. */
    accent?: string[];
}

export interface CharactersToys {
    slices: Record<string, CharacterSlice>;
}

/** One bookmark ribbon in the /novel book: a link to the character's page. */
export interface NovelBookmark {
    slug: string;
    name: string;
    /** The ribbon colour, or two colours for a gradient. */
    accent: string[];
    /** The portrait (public-disk path), null when unpublished. */
    portrait: string | null;
    /** Where the face is on the portrait (CSS position percentages). */
    focus: { x: number; y: number } | null;
}

export interface NovelToys {
    bookmarks: NovelBookmark[];
}

export interface ToyTarget {
    id: string;
    text: string;
}

export interface ToyTargetGroup {
    group: 'traits' | 'abilities' | 'cons';
    heading: string;
    items: ToyTarget[];
}

export interface FetchItem {
    id: string;
    key: string;
    kind: string;
    name: string;
    text: string | null;
    image: string | null;
    image_alt: string | null;
    titles: string[] | null;
    model: string | null;
}

export interface HoleDisc {
    id: string;
    image: string;
    alt: string;
    found: string;
}

/** Where a Hole Disc sits on a portrait: its centre, in percent of the frame. */
export interface HolePoint {
    x: number;
    y: number;
}

/** The object a page hands the visitor (Liam's wrench): real prop art. */
export interface ToyTool {
    image: string;
    alt: string;
}

/** A page's one hidden secret; `id` is what Barnabas's collection stores. */
export interface ToySecret {
    id: string;
    found: string;
    image: string | null;
    alt: string;
}

/** One of Charlotte's cut-outs and where it was painted in the 3:4 frame
 *  (percent of the frame's width and height). */
export interface TeleportBody {
    image: string;
    box: { left: number; top: number; width: number; height: number };
    /** The point it stands on (the middle of the boots' soles). */
    feet: { x: number; y: number };
}

/** Charlotte's teleport toy: the empty room and her three bodies. */
export interface TeleportArt {
    room: string;
    solaris: TeleportBody;
    eclipse: TeleportBody;
    merged: TeleportBody;
}

export interface CharacterToys {
    page: string;
    eyes: EyePoint[];
    targets: ToyTargetGroup[];
    hole_disc: HoleDisc | null;
    tool: ToyTool | null;
    secret: ToySecret | null;
    /** Nyxara's painted tail strip (public-disk path), null when unpublished. */
    tail: string | null;
    /** The figure cut out of the portrait, same size (Liam's stars sit
     *  behind it); null when unpublished. */
    figure: string | null;
    /** Charlotte's teleport toy, null unless all its art is published. */
    teleport: TeleportArt | null;
    fetch: FetchItem[];
}

export interface Findable {
    id: string;
    name: string;
    /** The secret's picture (public-disk path), shown in its case once found. */
    image?: string | null;
    alt?: string;
}

/** The /products market stall in the Scrap Yard. */
export interface ProductsToys {
    /** The Scrap Yard painting behind the stall (public-disk path,
     *  cache-busted); null for the plain rust and teal wash. */
    backdrop: string | null;
    /** The hint on each sealed cube's tag, one cube per hint. */
    hints: string[];
}

/** A published product, as the /products page receives it. */
export interface StallProduct {
    id: number;
    name: string;
    tagline?: string | null;
    description?: string | null;
    type: 'product' | 'app';
    images?: string[] | null;
    url?: string | null;
    sort_order: number;
}

/** The /universe pages. */
export type UniverseCategory = 'faction' | 'location' | 'tech';

/** The effect a universe picture plays when pointed at
 *  (config/story.php universe_effects). */
export type UniverseEffect = 'swirl' | 'core' | 'stasis' | 'glare' | 'snow';

export interface UniverseEntry {
    id: number;
    slug: string;
    name: string;
    category: UniverseCategory;
    description?: string | null;
    /** Public-disk path, cache-busted; null when there is no painting. */
    image?: string | null;
}

export interface UniverseToys {
    effects: Record<string, UniverseEffect>;
}

/** A neighbouring entry, shown as a small picture tile on an entry page. */
export interface UniverseTile {
    slug: string;
    name: string;
    category: UniverseCategory;
    image: string | null;
}

export interface UniverseEntryToys {
    effect: UniverseEffect | null;
    prev: UniverseTile | null;
    next: UniverseTile | null;
}
