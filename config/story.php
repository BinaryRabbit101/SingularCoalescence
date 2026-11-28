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
    | The /universe pages, used only when 'toys' is on. Every picture lights up
    | and drifts with the pointer; the entries listed here also play an effect
    | of their own over the painting, on the gallery card and on the entry
    | page's hero (the effects are drawn in UniverseEffect.vue):
    |
    | 'swirl'  : light and dark blue stirred like food dye in a mixing bowl.
    | 'core'   : a white-gold glow that swells, a sun crammed into a can.
    | 'stasis' : a lime-green glow closes in from the edges and holds the
    |            picture perfectly still (no drift while it is held).
    | 'glare'  : one streak of glass glare, like light on a display case.
    | 'snow'   : a few specks of snow drifting down that never reach the ground.
    |
    | Entries left out play no effect of their own.
    */
    'universe_effects' => [
        'portal-discs' => 'swirl',
        'hyperdrive-core' => 'core',
        'stasis' => 'stasis',
        'the-menagerie' => 'glare',
        'the-forbidden-plains' => 'snow',
    ],

    /*
    | The /products page, used only when 'toys' is on: a market stall in the
    | Scrap Yard. 'backdrop' is the painting behind the stall (public disk;
    | StorySeeder publishes the Scrap Yard's universe painting there; a missing
    | file falls back to a dark rust and teal wash). 'hints' are the tags on
    | the sealed cubes, one cube per hint, for things that are not ready yet.
    | Every published Product gets an opening cube on the top shelf.
    */
    'products_stall' => [
        'backdrop' => 'universe/the-scrap-yard.webp',
        'hints' => [
            'Something to play',
            'Something to listen to',
            'Something for your shelf',
        ],
    ],

    /*
    | Per-character toy settings, used only when 'toys' is on. Every file path is
    | relative to the public disk; StorySeeder publishes characters/porrima.webp
    | and everything under art_path/toys/ there. A missing file just turns its
    | toy off (the page still works).
    |
    | 'card' : the home page cast card effect (merge, stars, aura, scan, glare).
    | 'page' : the toy page Characters/Show swaps in, if any (the page keys are
    |          listed in resources/js/components/toys/pages.ts).
    | 'tool' : the object the page hands the visitor ({image, alt}).
    | 'tail' : Nyxara's painted tail strip for her fetched cards.
    | 'figure' : the character cut out of their portrait, same size (Liam's
    |          stars go behind it).
    | 'teleport' : Charlotte's teleport toy ({room, bodies: {solaris, eclipse,
    |          merged: {image, box, feet}}}).
    | 'secret' : the page's one hidden secret ({key, found, image?, alt?}),
    |          collected as "<slug>:secret:<key>".
    | 'focus' : where the face is on the portrait for the /characters select
    |          screen's narrow slices and phone bands ([x, y], CSS
    |          object-position percentages).
    | 'accent' : the slice's accent line colour(s) on /characters (one colour,
    |          or two for a gradient).
    | Only the hidden secrets (Nyxara's hole_disc and each 'secret') feed
    | Barnabas's collection; see App\Services\StoryToys::findables().
    */
    'character_toys' => [
        'charlotte' => [
            'card' => 'merge',
            'focus' => [50, 6],
            'accent' => ['#8b5cf6', '#f97316'],
            // The end state of her card and her page portrait: the merged form.
            'merged_image' => 'characters/porrima.webp',
            // Her page: Storage Cubes, and her two Teleportation Discs to drop on
            // her portrait (each body jumps to its disc; both discs together and
            // she arrives as one).
            'page' => 'charlotte',
            // The teleport toy's art, all cut from her two portraits (the room is
            // the portrait with both of her painted out). Each body's `box` is
            // where its trimmed cut-out sits in the 3:4 frame and `feet` the point
            // it stands on, both in percent of the frame's width and height. If
            // any file is missing the portrait is just the painting.
            'teleport' => [
                'room' => 'toys/charlotte/room.webp',
                'bodies' => [
                    'solaris' => [
                        'image' => 'toys/charlotte/solaris.webp',
                        'box' => [8.68, 8.16, 50.23, 91.84],
                        'feet' => [44.1, 99.6],
                    ],
                    'eclipse' => [
                        'image' => 'toys/charlotte/eclipse.webp',
                        'box' => [45.72, 5.9, 45.6, 93.4],
                        'feet' => [67.01, 99.13],
                    ],
                    'merged' => [
                        'image' => 'toys/charlotte/merged.webp',
                        'box' => [22.11, 6.42, 59.03, 93.58],
                        'feet' => [51.85, 99.6],
                    ],
                ],
            ],
            // The one cube not on the shelves, on the desk in her portrait.
            'secret' => [
                'key' => 'stray-cube',
                'image' => 'toys/charlotte/sketch.webp',
                'alt' => 'Solaris and Eclipse drawn side by side in their anime style, on sketch paper',
                'found' => 'The sketch in the stray cube',
            ],
        ],
        'liam' => [
            'card' => 'stars',
            'focus' => [58, 8],
            'accent' => ['#f59e0b'],
            'page' => 'liam',
            // His father's wrench, cut from the anime prop sheet.
            'tool' => [
                'image' => 'toys/liam/wrench.webp',
                'alt' => "His father's wrench",
            ],
            // Liam and his wrench cut out of his portrait (BiRefNet matte, same
            // size): the stars swept into his dusk sky sit under it.
            'figure' => 'toys/liam/figure.webp',
            'secret' => [
                'key' => 'loose-panel',
                'image' => 'toys/liam/sketch.webp',
                'alt' => 'Liam drawn in his anime style, wide-eyed, on sketch paper',
                'found' => 'The sketch behind the loose panel',
            ],
        ],
        'nyxara' => [
            'card' => 'aura',
            'focus' => [56, 10],
            'accent' => ['#a78bfa'],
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
            // Her painted tail, straightened: the strip on top, a seamless
            // middle tile under it (see TailCurl.vue for the layout numbers).
            'tail' => 'toys/nyxara/tail.webp',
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
        'clyde' => [
            'card' => 'scan',
            'focus' => [56, 4],
            'accent' => ['#ef4444'],
            'page' => 'clyde',
            // Where his beams start: two points on the red visor of the 3:4
            // portrait, in percent of its width and height.
            'eyes' => [
                ['left' => 54.3, 'top' => 11.2],
                ['left' => 57.9, 'top' => 11.4],
            ],
            'secret' => [
                'key' => 'soot-plate',
                'image' => 'toys/clyde/schematic.webp',
                'alt' => 'Clyde drawn in his anime style, the red eye of his helmet glowing',
                'found' => 'The drawing under the soot',
            ],
        ],
        'barnabas' => [
            'card' => 'glare',
            'focus' => [55, 16],
            'accent' => ['#e9c46a'],
            'page' => 'barnabas',
            // His emerald scepter, cut from an existing Studio painting of him
            // (he has no prop sheet yet; see the report for how it was cut).
            'tool' => [
                'image' => 'toys/barnabas/staff.webp',
                'alt' => 'His emerald scepter',
            ],
            // Only visible while his scepter has stopped time.
            'secret' => [
                'key' => 'stopped-time',
                'image' => 'toys/barnabas/sketch.webp',
                'alt' => 'Barnabas drawn in his anime style, beaming, on sketch paper',
                'found' => 'The sketch caught in stopped time',
            ],
        ],
    ],

];
