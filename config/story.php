<?php

return [

    /*
    | Where StorySeeder looks for painted character portraits
    | (characters/<slug>.webp) and the home page banners (banner/<file>).
    */
    'art_path' => env('STORY_ART_PATH', resource_path('art')),

    /*
    | The home page banner carousel, in slide order. StorySeeder publishes each
    | file from art_path/banner/ to the public disk; the home page shows the ones
    | that exist. Every banner is painted or cropped to 21:9. With one banner
    | there are no dots and no auto-advance.
    |
    | Also painted and ready in resources/art/banner/, left out for now (owner,
    | 2026-10-05): movienight.webp, alt "Charlotte, Liam and Nyxara watching a
    | film late at night in their pajamas".
    */
    'banners' => [
        [
            'file' => 'storytime.webp',
            'alt' => 'The cast gathered around Liam as he reads them a story',
        ],
    ],

    /*
    | The "toys" switch: card effects and banner embers on the home page, the
    | ability-driven character pages and Barnabas's collection. Off by default;
    | with it off the site renders exactly as it did before the toys existed.
    | Turned on per server in .env (STORY_TOYS=true), private copy first.
    */
    'toys' => (bool) env('STORY_TOYS', false),

    /*
    | Per-character toy settings, used only when 'toys' is on. Every file path is
    | relative to the public disk; StorySeeder publishes characters/porrima.webp
    | and everything under art_path/toys/ there. A missing file just turns its
    | toy off (the page still works).
    |
    | 'card' : the home page cast card effect (merge, stars, aura, scan, glare).
    | 'page' : the toy page Characters/Show swaps in, if any.
    | Findable things (targets, fetched items, secrets) feed Barnabas's
    | collection; see App\Support\StoryToys::findables().
    */
    'character_toys' => [
        'charlotte' => [
            'card' => 'merge',
            // The end state of her card: the merged form. Not a character row.
            'merged_image' => 'characters/porrima.webp',
        ],
        'liam' => ['card' => 'stars'],
        'nyxara' => [
            'card' => 'aura',
            'page' => 'nyxara',
            // Eye centres on the 3:4 portrait, in percent of its width and height.
            'eyes' => [
                ['left' => 51.5, 'top' => 18.5],
                ['left' => 60, 'top' => 18.5],
            ],
            'hole_disc' => [
                'image' => 'toys/nyxara/behind.webp',
                'alt' => 'Nyxara drawn in her anime style, standing on sketch paper',
                'found' => 'The drawing behind the painting',
            ],
            'fetch' => [
                [
                    'id' => 'bow',
                    'kind' => 'Keepsake',
                    'name' => 'Her bow',
                    'text' => 'Taller than most people. The string still hums.',
                    'image' => 'toys/nyxara/bow.webp',
                    'image_alt' => 'Her longbow, wrapped at the grip',
                ],
                [
                    'id' => 'album',
                    'kind' => 'Music',
                    'name' => 'Her album',
                    // Listed as text when she has no music tracks on the site.
                    'titles' => ['High Timber', 'Stone and Silence', 'Iron Leash', "Night's Edge", 'Unbound'],
                ],
                [
                    'id' => 'figure',
                    'kind' => '3D model',
                    'name' => 'Her figure',
                    'text' => 'Drag to spin it. Pinch or scroll to zoom.',
                    'model' => 'toys/nyxara/figure.glb',
                ],
            ],
        ],
        'clyde' => ['card' => 'scan'],
        'barnabas' => ['card' => 'glare'],
    ],

];
