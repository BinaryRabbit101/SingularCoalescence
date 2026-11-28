<?php

namespace App\Services;

use App\Models\Character;
use App\Models\UniverseEntry;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The "toys" packet: everything behind config('story.toys'). Controllers ask this
 * class for the extra props and only add them when the switch is on, so with it
 * off the responses are exactly what they were before the toys existed.
 */
class StoryToys
{
    /** The three groups a character page already shows, in the order it shows them. */
    private const TARGET_GROUPS = [
        'traits' => 'Personality Markers',
        'abilities' => 'Field Capabilities',
        'cons' => 'Known Vulnerabilities',
    ];

    public static function enabled(): bool
    {
        return (bool) config('story.toys');
    }

    /**
     * Home page extras: which effect each cast card plays, plus the merged-form art
     * for Charlotte's card.
     *
     * @return array{cards: array<string, array<string, mixed>>}
     */
    public static function home(): array
    {
        $cards = [];

        foreach (config('story.character_toys', []) as $slug => $toys) {
            if ($card = self::card($toys)) {
                $cards[$slug] = $card;
            }
        }

        return ['cards' => $cards];
    }

    /**
     * The /characters select screen: each character's slice carries the same
     * effect as their home card, plus where the face sits on the portrait (so a
     * narrow slice or a phone band still shows it) and the slice's accent line.
     *
     * @return array{slices: array<string, array<string, mixed>>}
     */
    public static function characters(): array
    {
        $slices = [];

        foreach (config('story.character_toys', []) as $slug => $toys) {
            $focus = array_map('floatval', array_values($toys['focus'] ?? []));

            $slices[$slug] = array_filter([
                'card' => self::card($toys),
                'focus' => count($focus) === 2 ? ['x' => $focus[0], 'y' => $focus[1]] : null,
                'accent' => array_values(array_map('strval', (array) ($toys['accent'] ?? []))) ?: null,
            ], fn ($value) => $value !== null);
        }

        return ['slices' => $slices];
    }

    /**
     * The /novel book: one bookmark ribbon per published character, in the
     * cast's order, each in the character's accent colour(s) with their
     * portrait (cache-busted, or null) and where its face sits for the small
     * round picture at the ribbon's end.
     *
     * @return array{bookmarks: list<array<string, mixed>>}
     */
    public static function novel(): array
    {
        $characters = Character::where('published', true)
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'profile_image'])
            ->each->withImageVersions();

        $bookmarks = $characters->map(function (Character $character) {
            $toys = config("story.character_toys.{$character->slug}", []);
            $focus = array_map('floatval', array_values($toys['focus'] ?? []));

            return [
                'slug' => $character->slug,
                'name' => $character->name,
                'accent' => array_values(array_map('strval', (array) ($toys['accent'] ?? []))) ?: ['#8b5cf6'],
                'portrait' => $character->profile_image ?: null,
                'focus' => count($focus) === 2 ? ['x' => $focus[0], 'y' => $focus[1]] : null,
            ];
        })->values()->all();

        return ['bookmarks' => $bookmarks];
    }

    /**
     * The /products market stall: the Scrap Yard painting behind it
     * (cache-busted, or null for the plain wash) and the hint on each sealed
     * cube's tag (config/story.php products_stall).
     *
     * @return array{backdrop: string|null, hints: list<string>}
     */
    public static function products(): array
    {
        $stall = config('story.products_stall', []);

        return [
            'backdrop' => self::url($stall['backdrop'] ?? null),
            'hints' => collect($stall['hints'] ?? [])
                ->map(fn ($hint) => trim((string) $hint))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /** The effects a universe picture can play when pointed at. */
    private const UNIVERSE_EFFECTS = ['swirl', 'core', 'stasis', 'glare', 'snow'];

    /**
     * The /universe gallery: which entries play an effect of their own when
     * pointed at (config/story.php universe_effects). Entries not listed play
     * none, only the shared light-up.
     *
     * @return array{effects: array<string, string>}
     */
    public static function universe(): array
    {
        return ['effects' => self::universeEffects()];
    }

    /**
     * One /universe/{slug} entry page: its effect (or null) and the entries
     * either side of it in gallery order, wrapping round, as small picture
     * tiles (cache-busted picture, or null).
     *
     * @return array{effect: string|null, prev: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function universeEntry(UniverseEntry $entry): array
    {
        $all = UniverseEntry::inGalleryOrder()
            ->get(['id', 'slug', 'name', 'category', 'image'])
            ->values();

        $at = $all->search(fn (UniverseEntry $other) => $other->id === $entry->id);
        $count = $all->count();

        $tile = function (int $offset) use ($all, $at, $count): ?array {
            if ($at === false || $count < 2) {
                return null;
            }

            $other = $all[($at + $offset + $count) % $count]->withImageVersion();

            return [
                'slug' => $other->slug,
                'name' => $other->name,
                'category' => $other->category,
                'image' => $other->image,
            ];
        };

        return [
            'effect' => self::universeEffects()[$entry->slug] ?? null,
            'prev' => $tile(-1),
            // With only two entries the one before is also the one after.
            'next' => $count > 2 ? $tile(1) : null,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function universeEffects(): array
    {
        return collect(config('story.universe_effects', []))
            ->map(fn ($effect) => (string) $effect)
            ->filter(fn (string $effect) => in_array($effect, self::UNIVERSE_EFFECTS, true))
            ->all();
    }

    /**
     * One character's cast card effect (shared by the home cards and the
     * /characters slices), or null when it has none.
     *
     * @param  array<string, mixed>  $toys
     * @return array<string, mixed>|null
     */
    private static function card(array $toys): ?array
    {
        if (empty($toys['card'])) {
            return null;
        }

        $card = ['effect' => (string) $toys['card']];

        if (isset($toys['merged_image'])) {
            $card['merged_image'] = self::url($toys['merged_image']);
        }

        if (! empty($toys['eyes'])) {
            $card['eyes'] = $toys['eyes'];
        }

        return $card;
    }

    /**
     * The toy page settings for one character, or null when it has no toy page.
     *
     * @return array<string, mixed>|null
     */
    public static function character(Character $character): ?array
    {
        $toys = config("story.character_toys.{$character->slug}");

        if (empty($toys['page'])) {
            return null;
        }

        $hole = $toys['hole_disc'] ?? null;
        $holeImage = $hole ? self::url($hole['image'] ?? null) : null;

        return [
            'page' => (string) $toys['page'],
            'eyes' => $toys['eyes'] ?? [],
            'targets' => self::targets($character),
            'hole_disc' => $holeImage ? [
                'id' => "{$character->slug}:secret:hole-disc",
                'image' => $holeImage,
                'alt' => (string) ($hole['alt'] ?? ''),
                'found' => (string) ($hole['found'] ?? 'A secret'),
            ] : null,
            'tool' => self::tool($toys['tool'] ?? null),
            // The painted tail that wraps a fetched card (Nyxara); null hides it.
            'tail' => self::url($toys['tail'] ?? null),
            // The figure cut out of the portrait (Liam's stars sit behind it);
            // null keeps the plain portrait.
            'figure' => self::url($toys['figure'] ?? null),
            // Charlotte's teleport toy: the empty room and her three cut-outs.
            'teleport' => self::teleport($toys['teleport'] ?? null),
            'secret' => self::secret($character->slug, $toys['secret'] ?? null),
            'fetch' => collect($toys['fetch'] ?? [])->map(fn (array $item) => [
                'id' => "{$character->slug}:item:{$item['id']}",
                'key' => (string) $item['id'],
                'kind' => (string) ($item['kind'] ?? ''),
                'name' => (string) $item['name'],
                'text' => $item['text'] ?? null,
                'image' => self::url($item['image'] ?? null),
                'image_alt' => $item['image_alt'] ?? null,
                'titles' => $item['titles'] ?? null,
                'model' => self::url($item['model'] ?? null),
            ])->values()->all(),
        ];
    }

    /**
     * Every findable thing on the site, for Barnabas's collection: only the
     * hidden secrets on the character toy pages (Nyxara's Hole Disc find, and
     * each page's `secret` in config/story.php character_toys). The ordinary
     * content cards (arrow targets, fetched items, fact cards) are not part of
     * it. A new page's secret becomes findable by giving it a `secret` entry.
     *
     * Each case carries the secret's picture (or null) so Barnabas's own page
     * can show it in its case once found.
     *
     * @return list<array{id: string, name: string, image: string|null, alt: string}>
     */
    public static function findables(): array
    {
        $slugs = collect(config('story.character_toys', []))
            ->filter(fn (array $toys) => ! empty($toys['page']))
            ->keys();

        if ($slugs->isEmpty()) {
            return [];
        }

        $characters = Character::where('published', true)
            ->whereIn('slug', $slugs)
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'traits', 'abilities', 'cons']);

        $all = [];

        foreach ($characters as $character) {
            $page = self::character($character);

            foreach (['hole_disc', 'secret'] as $key) {
                if ($page[$key] ?? null) {
                    $all[] = [
                        'id' => $page[$key]['id'],
                        'name' => $page[$key]['found'],
                        'image' => $page[$key]['image'] ?? null,
                        'alt' => $page[$key]['alt'] ?? '',
                    ];
                }
            }
        }

        return $all;
    }

    /**
     * The object a toy page hands the visitor (Liam's wrench, Barnabas's staff):
     * real art from the prop sheets. Null when its image is not published.
     *
     * @param  array<string, mixed>|null  $tool
     * @return array{image: string, alt: string}|null
     */
    private static function tool(?array $tool): ?array
    {
        $image = self::url($tool['image'] ?? null);

        return $image ? ['image' => $image, 'alt' => (string) ($tool['alt'] ?? '')] : null;
    }

    /**
     * Charlotte's teleport toy: the empty room and the cut-outs of Solaris,
     * Eclipse and her merged body, each with where it sits in the frame. Null
     * unless every picture is published (the page then shows the plain portrait).
     *
     * @param  array<string, mixed>|null  $teleport
     * @return array<string, mixed>|null
     */
    private static function teleport(?array $teleport): ?array
    {
        $room = self::url($teleport['room'] ?? null);

        if (! $room) {
            return null;
        }

        $out = ['room' => $room];

        foreach (['solaris', 'eclipse', 'merged'] as $key) {
            $body = $teleport['bodies'][$key] ?? null;
            $image = self::url($body['image'] ?? null);

            if (! $image || count($body['box'] ?? []) !== 4 || count($body['feet'] ?? []) !== 2) {
                return null;
            }

            [$left, $top, $width, $height] = array_map('floatval', $body['box']);
            [$x, $y] = array_map('floatval', $body['feet']);

            $out[$key] = [
                'image' => $image,
                'box' => ['left' => $left, 'top' => $top, 'width' => $width, 'height' => $height],
                'feet' => ['x' => $x, 'y' => $y],
            ];
        }

        return $out;
    }

    /**
     * A page's one hidden secret, findable for Barnabas's collection as
     * "<slug>:secret:<key>". Its image is optional; when one is named but not
     * published the secret is off (and so not collectable) until it is.
     *
     * @param  array<string, mixed>|null  $secret
     * @return array{id: string, found: string, image: string|null, alt: string}|null
     */
    private static function secret(string $slug, ?array $secret): ?array
    {
        if (empty($secret['key'])) {
            return null;
        }

        $image = self::url($secret['image'] ?? null);

        if (isset($secret['image']) && ! $image) {
            return null;
        }

        return [
            'id' => "{$slug}:secret:{$secret['key']}",
            'found' => (string) ($secret['found'] ?? 'A secret'),
            'image' => $image,
            'alt' => (string) ($secret['alt'] ?? ''),
        ];
    }

    /**
     * @return list<array{group: string, heading: string, items: list<array{id: string, text: string}>}>
     */
    private static function targets(Character $character): array
    {
        $groups = [];

        foreach (self::TARGET_GROUPS as $field => $heading) {
            $seen = [];
            $items = [];

            foreach ($character->{$field} ?? [] as $text) {
                $key = Str::slug((string) $text) ?: 'item';
                $id = "{$character->slug}:{$field}:{$key}";

                // Two identical lines would share an id; number the repeat.
                for ($n = 2; isset($seen[$id]); $n++) {
                    $id = "{$character->slug}:{$field}:{$key}-{$n}";
                }

                $seen[$id] = true;
                $items[] = ['id' => $id, 'text' => (string) $text];
            }

            if ($items) {
                $groups[] = ['group' => $field, 'heading' => $heading, 'items' => $items];
            }
        }

        return $groups;
    }

    /** A public-disk path with its modified time (cache-bust), or null when the file is missing. */
    private static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? "{$path}?v=".$disk->lastModified($path) : null;
    }
}
