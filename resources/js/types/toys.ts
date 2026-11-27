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

export interface CharacterToys {
    page: string;
    eyes: EyePoint[];
    targets: ToyTargetGroup[];
    hole_disc: HoleDisc | null;
    tool: ToyTool | null;
    secret: ToySecret | null;
    /** Nyxara's painted tail strip (public-disk path), null when unpublished. */
    tail: string | null;
    /** Charlotte's merged picture (public-disk path), null when unpublished. */
    merged_image: string | null;
    fetch: FetchItem[];
}

export interface Findable {
    id: string;
    name: string;
    /** The secret's picture (public-disk path), shown in its case once found. */
    image?: string | null;
    alt?: string;
}
