<?php

namespace App\Services;

use App\Models\Character;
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
            if (empty($toys['card'])) {
                continue;
            }

            $card = ['effect' => (string) $toys['card']];

            if (isset($toys['merged_image'])) {
                $card['merged_image'] = self::url($toys['merged_image']);
            }

            if (! empty($toys['eyes'])) {
                $card['eyes'] = $toys['eyes'];
            }

            $cards[$slug] = $card;
        }

        return ['cards' => $cards];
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
     * Every findable thing on the site, for Barnabas's collection: each target,
     * each fetched item and each secret on every character's toy page. A new
     * character page becomes findable by giving it a 'page' in
     * config('story.character_toys') and building its entries here.
     *
     * @return list<array{id: string, name: string}>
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

            foreach ($page['targets'] ?? [] as $group) {
                foreach ($group['items'] as $item) {
                    $all[] = ['id' => $item['id'], 'name' => $item['text']];
                }
            }

            foreach ($page['fetch'] ?? [] as $item) {
                $all[] = ['id' => $item['id'], 'name' => $item['name']];
            }

            if ($page['hole_disc'] ?? null) {
                $all[] = ['id' => $page['hole_disc']['id'], 'name' => $page['hole_disc']['found']];
            }
        }

        return $all;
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
