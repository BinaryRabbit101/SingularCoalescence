<?php

use App\Models\Character;
use App\Models\MusicTrack;
use App\Models\Product;
use App\Models\UniverseEntry;
use Database\Seeders\StorySeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    // Keep the repo's real art out of the tests; each test points at its own fixture.
    config(['story.art_path' => sys_get_temp_dir().'/sc-art-none']);
    $this->seed(StorySeeder::class);
});

/** Re-read config/story.php with STORY_TOYS set to $value (null = unset). */
function storyConfigWith(?string $value): array
{
    $saved = [getenv('STORY_TOYS'), $_ENV['STORY_TOYS'] ?? null, $_SERVER['STORY_TOYS'] ?? null];

    try {
        if ($value === null) {
            putenv('STORY_TOYS');
            unset($_ENV['STORY_TOYS'], $_SERVER['STORY_TOYS']);
        } else {
            putenv("STORY_TOYS={$value}");
            $_ENV['STORY_TOYS'] = $_SERVER['STORY_TOYS'] = $value;
        }

        return require config_path('story.php');
    } finally {
        $saved[0] === false ? putenv('STORY_TOYS') : putenv("STORY_TOYS={$saved[0]}");
        foreach (['_ENV' => 1, '_SERVER' => 2] as $global => $i) {
            if ($saved[$i] === null) {
                unset($GLOBALS[$global]['STORY_TOYS']);
            } else {
                $GLOBALS[$global]['STORY_TOYS'] = $saved[$i];
            }
        }
    }
}

test('the toys switch is off unless STORY_TOYS turns it on', function () {
    expect(storyConfigWith(null)['toys'])->toBeFalse()
        ->and(storyConfigWith('false')['toys'])->toBeFalse()
        ->and(storyConfigWith('true')['toys'])->toBeTrue();
});

test('with the switch off the home and Nyxara pages carry no toy props', function () {
    config(['story.toys' => false]);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Home/Index')
        ->where('storyToys', false)
        ->missing('toys')
        ->missing('collection'));

    $this->get('/characters/nyxara')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Characters/Show')
        ->where('storyToys', false)
        ->missing('toys')
        ->missing('collection'));
});

test('with the switch on the home page gets its card effects', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('characters/porrima.webp', 'x');

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->where('storyToys', true)
        ->where('toys.cards.charlotte.effect', 'merge')
        ->where('toys.cards.charlotte.merged_image', fn ($src) => str_starts_with($src, 'characters/porrima.webp?v='))
        ->where('toys.cards.liam.effect', 'stars')
        ->where('toys.cards.nyxara.effect', 'aura')
        ->where('toys.cards.nyxara.eyes.0.left', 51.5)
        ->where('toys.cards.nyxara.eyes.1.left', 60)
        ->where('toys.cards.clyde.effect', 'scan')
        ->where('toys.cards.barnabas.effect', 'glare')
        ->has('collection.cases'));

    // Porrima is only the end state of Charlotte's card, never a character.
    expect(Character::where('slug', 'porrima')->exists())->toBeFalse();
});

test('the characters page is the plain grid with the switch off', function () {
    config(['story.toys' => false]);

    $this->get('/characters')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Characters/Index')
        ->where('storyToys', false)
        ->has('characters', 5)
        ->missing('toys'));
});

test('with the switch on the characters page gets its select screen slices from config', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('characters/porrima.webp', 'x');

    $this->get('/characters')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Characters/Index')
        ->has('characters', 5)
        ->has('toys.slices', 5)
        // Each slice plays the same effect as the character's home card.
        ->where('toys.slices.charlotte.card.effect', 'merge')
        ->where('toys.slices.charlotte.card.merged_image', fn ($src) => str_starts_with($src, 'characters/porrima.webp?v='))
        ->where('toys.slices.nyxara.card.effect', 'aura')
        ->where('toys.slices.nyxara.card.eyes.0.left', 51.5)
        ->where('toys.slices.clyde.card.effect', 'scan')
        ->where('toys.slices.liam.card.effect', 'stars')
        ->where('toys.slices.barnabas.card.effect', 'glare')
        // Focus points and accents are read from config/story.php.
        ->where('toys.slices.charlotte.focus.x', config('story.character_toys.charlotte.focus.0'))
        ->where('toys.slices.charlotte.focus.y', config('story.character_toys.charlotte.focus.1'))
        ->where('toys.slices.clyde.focus.x', config('story.character_toys.clyde.focus.0'))
        ->where('toys.slices.nyxara.focus.y', config('story.character_toys.nyxara.focus.1'))
        ->where('toys.slices.charlotte.accent', ['#8b5cf6', '#f97316'])
        ->where('toys.slices.clyde.accent', ['#ef4444']));

    // A changed focus point in config reaches the page.
    config(['story.character_toys.liam.focus' => [12.5, 34]]);

    $this->get('/characters')->assertInertia(fn ($page) => $page
        ->where('toys.slices.liam.focus.x', 12.5)
        ->where('toys.slices.liam.focus.y', 34));

    // Without a focus point the slice just leaves it out (the page centres it).
    config(['story.character_toys.liam.focus' => null]);

    $this->get('/characters')->assertInertia(fn ($page) => $page
        ->missing('toys.slices.liam.focus')
        ->where('toys.slices.liam.card.effect', 'stars'));
});

test('the novel page is the plain page with the switch off', function () {
    config(['story.toys' => false]);

    $this->get('/novel')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Novel/Index')
        ->where('storyToys', false)
        ->where('novel.title', 'Singular Coalescence')
        ->missing('toys'));
});

test('with the switch on the novel page gets a bookmark for each published character', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('characters/liam.webp', 'x');
    Character::where('slug', 'liam')->update(['profile_image' => 'characters/liam.webp']);

    $slugs = Character::where('published', true)->orderBy('sort_order')->pluck('slug')->all();

    $this->get('/novel')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Novel/Index')
        ->where('novel.title', 'Singular Coalescence')
        ->has('toys.bookmarks', 5)
        ->where('toys.bookmarks', fn ($marks) => collect($marks)->pluck('slug')->all() === $slugs)
        ->where('toys.bookmarks', fn ($marks) => collect($marks)->every(
            fn ($mark) => array_keys($mark) === ['slug', 'name', 'accent', 'portrait', 'focus']
        ))
        // Accents and focus points are read from config/story.php.
        ->where('toys.bookmarks.'.array_search('charlotte', $slugs).'.name', 'Charlotte')
        ->where('toys.bookmarks.'.array_search('charlotte', $slugs).'.accent', ['#8b5cf6', '#f97316'])
        ->where('toys.bookmarks.'.array_search('clyde', $slugs).'.accent', ['#ef4444'])
        ->where('toys.bookmarks.'.array_search('nyxara', $slugs).'.focus.x', config('story.character_toys.nyxara.focus.0'))
        ->where('toys.bookmarks.'.array_search('nyxara', $slugs).'.focus.y', config('story.character_toys.nyxara.focus.1'))
        // A published portrait is cache-busted.
        ->where('toys.bookmarks.'.array_search('liam', $slugs).'.portrait', fn ($src) => str_starts_with($src, 'characters/liam.webp?v=')));

    // An unpublished character gets no bookmark.
    Character::where('slug', 'clyde')->update(['published' => false]);

    $this->get('/novel')->assertInertia(fn ($page) => $page
        ->has('toys.bookmarks', 4)
        ->where('toys.bookmarks', fn ($marks) => ! collect($marks)->contains('slug', 'clyde')));
});

test('with the switch on Nyxara gets her toy page with every line of her content', function () {
    config(['story.toys' => true]);
    $nyxara = Character::where('slug', 'nyxara')->firstOrFail();

    $this->get('/characters/nyxara')->assertOk()->assertInertia(fn ($page) => $page
        ->where('storyToys', true)
        ->where('toys.page', 'nyxara')
        ->has('toys.eyes', 2)
        ->has('toys.targets', 3)
        ->where('toys.targets.0.heading', 'Personality Markers')
        ->where('toys.targets.0.items', fn ($items) => collect($items)->pluck('text')->all() === $nyxara->traits)
        ->where('toys.targets.1.heading', 'Field Capabilities')
        ->where('toys.targets.1.items', fn ($items) => collect($items)->pluck('text')->all() === $nyxara->abilities)
        ->where('toys.targets.2.heading', 'Known Vulnerabilities')
        ->where('toys.targets.2.items', fn ($items) => collect($items)->pluck('text')->all() === $nyxara->cons)
        ->has('toys.fetch', 3)
        ->where('toys.fetch.0.name', 'Her bow')
        ->where('toys.fetch.1.titles', ['High Timber', 'Stone and Silence', 'Iron Leash', "Night's Edge", 'Unbound'])
        // No art published in this test, so the art-backed toys switch themselves off.
        ->where('toys.fetch.0.image', null)
        ->where('toys.fetch.2.model', null)
        ->where('toys.hole_disc', null)
        ->where('toys.tail', null)
        // The plain page's content is all still sent.
        ->where('character.description', $nyxara->description)
        ->has('character.diary_entries', 5));
});

test('the toy art turns on once it is published, cache-busted', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/nyxara/behind.webp', 'x');
    Storage::disk('public')->put('toys/nyxara/bow.webp', 'x');
    Storage::disk('public')->put('toys/nyxara/figure.glb', 'x');
    Storage::disk('public')->put('toys/nyxara/tail.webp', 'x');

    $this->get('/characters/nyxara')->assertInertia(fn ($page) => $page
        ->where('toys.tail', fn ($src) => str_starts_with($src, 'toys/nyxara/tail.webp?v='))
        ->where('toys.hole_disc.image', fn ($src) => str_starts_with($src, 'toys/nyxara/behind.webp?v='))
        ->where('toys.hole_disc.id', 'nyxara:secret:hole-disc')
        ->where('toys.fetch.0.image', fn ($src) => str_starts_with($src, 'toys/nyxara/bow.webp?v='))
        ->where('toys.fetch.2.model', fn ($src) => str_starts_with($src, 'toys/nyxara/figure.glb?v=')));
});

test('barnabas collects only the hidden secrets, not the targets or fetched items', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/nyxara/bow.webp', 'x');
    Storage::disk('public')->put('toys/nyxara/figure.glb', 'x');

    // No secret art published yet: nothing to find.
    $this->get('/')->assertInertia(fn ($page) => $page->has('collection.cases', 0));

    Storage::disk('public')->put('toys/nyxara/behind.webp', 'x');

    $this->get('/products')->assertInertia(fn ($page) => $page
        ->has('collection.cases', 1)
        ->where('collection.cases.0.id', 'nyxara:secret:hole-disc')
        ->where('collection.cases.0.name', 'The drawing behind the painting'));

    // The targets and fetched items are still on her page, just not collected.
    $this->get('/characters/nyxara')->assertInertia(fn ($page) => $page
        ->has('toys.targets', 3)
        ->has('toys.fetch', 3)
        ->where('collection.cases', fn ($cases) => collect($cases)->pluck('id')->all() === ['nyxara:secret:hole-disc']));
});

test('with the switch on Liam gets his toy page with every line of his content', function () {
    config(['story.toys' => true]);
    $liam = Character::where('slug', 'liam')->firstOrFail();

    $this->get('/characters/liam')->assertOk()->assertInertia(fn ($page) => $page
        ->where('toys.page', 'liam')
        ->has('toys.targets', 3)
        ->where('toys.targets.0.items', fn ($items) => collect($items)->pluck('text')->all() === $liam->traits)
        ->where('toys.targets.1.items', fn ($items) => collect($items)->pluck('text')->all() === $liam->abilities)
        ->where('toys.targets.2.items', fn ($items) => collect($items)->pluck('text')->all() === $liam->cons)
        // No art published in this test: no wrench, no secret to find and
        // no cut-out (the plain portrait, no stars).
        ->where('toys.tool', null)
        ->where('toys.figure', null)
        ->where('toys.secret', null)
        ->where('character.description', $liam->description)
        ->where('character.tagline', $liam->tagline));
});

test('liam\'s wrench and loose panel turn on with their art, and the panel is collectable', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/liam/wrench.webp', 'x');

    // The wrench alone: the secret still waits for its sketch.
    $this->get('/characters/liam')->assertInertia(fn ($page) => $page
        ->where('toys.tool.image', fn ($src) => str_starts_with($src, 'toys/liam/wrench.webp?v='))
        ->where('toys.tool.alt', "His father's wrench")
        ->where('toys.secret', null)
        ->has('collection.cases', 0));

    Storage::disk('public')->put('toys/liam/sketch.webp', 'x');
    Storage::disk('public')->put('toys/nyxara/behind.webp', 'x');

    $this->get('/characters/liam')->assertInertia(fn ($page) => $page
        ->where('toys.secret.id', 'liam:secret:loose-panel')
        ->where('toys.secret.found', 'The sketch behind the loose panel')
        ->where('toys.secret.image', fn ($src) => str_starts_with($src, 'toys/liam/sketch.webp?v='))
        ->where('collection.cases', fn ($cases) => collect($cases)->pluck('id')->all() === [
            'liam:secret:loose-panel',
            'nyxara:secret:hole-disc',
        ]));
});

test('liam\'s dusk sky turns on with the cut-out of his figure', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/liam/figure.webp', 'x');

    $this->get('/characters/liam')->assertInertia(fn ($page) => $page
        ->where('toys.figure', fn ($src) => str_starts_with($src, 'toys/liam/figure.webp?v='))
        // It is decoration, not a secret: nothing new to collect.
        ->has('collection.cases', 0));
});

test('with the switch on Clyde gets his toy page with every line of his content', function () {
    config(['story.toys' => true]);
    $clyde = Character::where('slug', 'clyde')->firstOrFail();

    $this->get('/characters/clyde')->assertOk()->assertInertia(fn ($page) => $page
        ->where('toys.page', 'clyde')
        ->has('toys.eyes', 2)
        ->where('toys.eyes.0.left', 54.3)
        ->where('toys.eyes.1.left', 57.9)
        ->has('toys.targets', 3)
        ->where('toys.targets.0.items', fn ($items) => collect($items)->pluck('text')->all() === $clyde->traits)
        ->where('toys.targets.1.items', fn ($items) => collect($items)->pluck('text')->all() === $clyde->abilities)
        ->where('toys.targets.2.items', fn ($items) => collect($items)->pluck('text')->all() === $clyde->cons)
        // No art published in this test: no secret to find.
        ->where('toys.secret', null)
        ->where('character.description', $clyde->description)
        ->where('character.tagline', $clyde->tagline));
});

test('clyde\'s soot plate turns on with its drawing and is collectable', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/clyde/schematic.webp', 'x');

    $this->get('/characters/clyde')->assertInertia(fn ($page) => $page
        ->where('toys.secret.id', 'clyde:secret:soot-plate')
        ->where('toys.secret.found', 'The drawing under the soot')
        ->where('toys.secret.image', fn ($src) => str_starts_with($src, 'toys/clyde/schematic.webp?v='))
        ->where('collection.cases', fn ($cases) => collect($cases)->pluck('id')->all() === ['clyde:secret:soot-plate']));
});

test('with the switch on Barnabas gets his toy page with every line of his content', function () {
    config(['story.toys' => true]);
    $barnabas = Character::where('slug', 'barnabas')->firstOrFail();

    $this->get('/characters/barnabas')->assertOk()->assertInertia(fn ($page) => $page
        ->where('toys.page', 'barnabas')
        ->has('toys.targets', 3)
        ->where('toys.targets.0.items', fn ($items) => collect($items)->pluck('text')->all() === $barnabas->traits)
        ->where('toys.targets.1.items', fn ($items) => collect($items)->pluck('text')->all() === $barnabas->abilities)
        ->where('toys.targets.2.items', fn ($items) => collect($items)->pluck('text')->all() === $barnabas->cons)
        // No art published in this test: no scepter and no secret to find.
        ->where('toys.tool', null)
        ->where('toys.secret', null)
        ->where('character.description', $barnabas->description)
        ->where('character.tagline', $barnabas->tagline));
});

test('barnabas\'s scepter and stopped-time secret turn on with their art, and his collection shows each secret\'s picture', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/barnabas/staff.webp', 'x');

    $this->get('/characters/barnabas')->assertInertia(fn ($page) => $page
        ->where('toys.tool.image', fn ($src) => str_starts_with($src, 'toys/barnabas/staff.webp?v='))
        ->where('toys.tool.alt', 'His emerald scepter')
        ->where('toys.secret', null)
        ->has('collection.cases', 0));

    Storage::disk('public')->put('toys/barnabas/sketch.webp', 'x');
    Storage::disk('public')->put('toys/clyde/schematic.webp', 'x');

    $this->get('/characters/barnabas')->assertInertia(fn ($page) => $page
        ->where('toys.secret.id', 'barnabas:secret:stopped-time')
        ->where('toys.secret.found', 'The sketch caught in stopped time')
        ->where('collection.cases', fn ($cases) => collect($cases)->pluck('id')->all() === [
            'clyde:secret:soot-plate',
            'barnabas:secret:stopped-time',
        ])
        ->where('collection.cases.1.name', 'The sketch caught in stopped time')
        ->where('collection.cases.1.image', fn ($src) => str_starts_with($src, 'toys/barnabas/sketch.webp?v='))
        ->where('collection.cases.0.image', fn ($src) => str_starts_with($src, 'toys/clyde/schematic.webp?v=')));
});

test('with the switch on Charlotte gets her toy page with every line of her content', function () {
    config(['story.toys' => true]);
    $charlotte = Character::where('slug', 'charlotte')->firstOrFail();

    $this->get('/characters/charlotte')->assertOk()->assertInertia(fn ($page) => $page
        ->where('toys.page', 'charlotte')
        ->has('toys.targets', 3)
        ->where('toys.targets.0.items', fn ($items) => collect($items)->pluck('text')->all() === $charlotte->traits)
        ->where('toys.targets.1.items', fn ($items) => collect($items)->pluck('text')->all() === $charlotte->abilities)
        ->where('toys.targets.2.items', fn ($items) => collect($items)->pluck('text')->all() === $charlotte->cons)
        // No art published in this test: no secret to find and no teleport toy.
        ->where('toys.secret', null)
        ->where('toys.teleport', null)
        // The page no longer blends into her merged picture on its own.
        ->missing('toys.merged_image')
        ->where('character.description', $charlotte->description)
        ->where('character.tagline', $charlotte->tagline));

    expect(Character::where('slug', 'porrima')->exists())->toBeFalse();

    // Her home card keeps its merge effect.
    Storage::disk('public')->put('characters/porrima.webp', 'x');
    $this->get('/')->assertInertia(fn ($page) => $page
        ->where('toys.cards.charlotte.effect', 'merge')
        ->where('toys.cards.charlotte.merged_image', fn ($src) => str_starts_with($src, 'characters/porrima.webp?v=')));
});

test('charlotte\'s teleport toy turns on only once the room and all three cut-outs are published', function () {
    config(['story.toys' => true]);
    $disk = Storage::disk('public');
    $disk->put('toys/charlotte/room.webp', 'x');
    $disk->put('toys/charlotte/solaris.webp', 'x');
    $disk->put('toys/charlotte/eclipse.webp', 'x');

    // The merged body is still missing: the portrait stays the plain painting.
    $this->get('/characters/charlotte')->assertInertia(fn ($page) => $page
        ->where('toys.teleport', null));

    $disk->put('toys/charlotte/merged.webp', 'x');

    $this->get('/characters/charlotte')->assertInertia(fn ($page) => $page
        ->where('toys.teleport.room', fn ($src) => str_starts_with($src, 'toys/charlotte/room.webp?v='))
        ->where('toys.teleport.solaris.image', fn ($src) => str_starts_with($src, 'toys/charlotte/solaris.webp?v='))
        ->where('toys.teleport.eclipse.image', fn ($src) => str_starts_with($src, 'toys/charlotte/eclipse.webp?v='))
        ->where('toys.teleport.merged.image', fn ($src) => str_starts_with($src, 'toys/charlotte/merged.webp?v='))
        ->where('toys.teleport.solaris.box.left', 8.68)
        ->where('toys.teleport.solaris.feet.x', 44.1)
        ->where('toys.teleport.eclipse.box.width', 45.6)
        ->where('toys.teleport.merged.feet.y', 99.6)
        // The teleport art is not a secret: nothing new to collect.
        ->has('collection.cases', 0));
});

test('charlotte\'s stray cube turns on with its sketch and is collectable', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('toys/charlotte/sketch.webp', 'x');

    $this->get('/characters/charlotte')->assertInertia(fn ($page) => $page
        ->where('toys.secret.id', 'charlotte:secret:stray-cube')
        ->where('toys.secret.found', 'The sketch in the stray cube')
        ->where('toys.secret.image', fn ($src) => str_starts_with($src, 'toys/charlotte/sketch.webp?v='))
        ->where('collection.cases', fn ($cases) => collect($cases)->pluck('id')->all() === ['charlotte:secret:stray-cube']));
});

test('with the switch on a character without a toy page keeps the plain page', function () {
    config(['story.toys' => true]);
    config(['story.character_toys.charlotte.page' => null]);

    $this->get('/characters/charlotte')->assertOk()->assertInertia(fn ($page) => $page
        ->where('storyToys', true)
        ->missing('toys'));
});

test('her album lists the site tracks when it holds her songs', function () {
    config(['story.toys' => true]);
    $nyxara = Character::where('slug', 'nyxara')->firstOrFail();
    MusicTrack::create(['character_id' => $nyxara->id, 'title' => 'Unbound', 'file_path' => 'music/unbound.mp3', 'sort_order' => 1]);

    $this->get('/characters/nyxara')->assertInertia(fn ($page) => $page
        ->has('character.music_tracks', 1)
        ->where('character.music_tracks.0.title', 'Unbound'));
});

test('the seeder publishes porrima and the toy art without a porrima character', function () {
    $dir = sys_get_temp_dir().'/sc-art-'.uniqid();
    mkdir("{$dir}/characters", 0777, true);
    mkdir("{$dir}/toys/nyxara", 0777, true);
    file_put_contents("{$dir}/characters/porrima.webp", 'porrima-art');
    file_put_contents("{$dir}/toys/nyxara/bow.webp", 'bow-art');
    file_put_contents("{$dir}/toys/nyxara/figure.glb", 'figure');
    file_put_contents("{$dir}/toys/nyxara/tail.webp", 'tail-art');
    file_put_contents("{$dir}/toys/nyxara/.gitkeep", '');
    mkdir("{$dir}/toys/liam", 0777, true);
    file_put_contents("{$dir}/toys/liam/wrench.webp", 'wrench-art');
    file_put_contents("{$dir}/toys/liam/sketch.webp", 'sketch-art');
    file_put_contents("{$dir}/toys/liam/figure.webp", 'liam-figure-art');
    mkdir("{$dir}/toys/clyde", 0777, true);
    file_put_contents("{$dir}/toys/clyde/schematic.webp", 'schematic-art');
    mkdir("{$dir}/toys/barnabas", 0777, true);
    file_put_contents("{$dir}/toys/barnabas/staff.webp", 'staff-art');
    file_put_contents("{$dir}/toys/barnabas/sketch.webp", 'barnabas-sketch-art');
    mkdir("{$dir}/toys/charlotte", 0777, true);
    file_put_contents("{$dir}/toys/charlotte/sketch.webp", 'charlotte-sketch-art');
    foreach (['room', 'solaris', 'eclipse', 'merged'] as $piece) {
        file_put_contents("{$dir}/toys/charlotte/{$piece}.webp", "charlotte-{$piece}-art");
    }
    config(['story.art_path' => $dir]);

    $this->seed(StorySeeder::class);
    $this->seed(StorySeeder::class);

    $disk = Storage::disk('public');
    expect($disk->get('characters/porrima.webp'))->toBe('porrima-art')
        ->and($disk->get('toys/nyxara/bow.webp'))->toBe('bow-art')
        ->and($disk->get('toys/nyxara/figure.glb'))->toBe('figure')
        ->and($disk->get('toys/nyxara/tail.webp'))->toBe('tail-art')
        ->and($disk->get('toys/liam/wrench.webp'))->toBe('wrench-art')
        ->and($disk->get('toys/liam/sketch.webp'))->toBe('sketch-art')
        ->and($disk->get('toys/liam/figure.webp'))->toBe('liam-figure-art')
        ->and($disk->get('toys/clyde/schematic.webp'))->toBe('schematic-art')
        ->and($disk->get('toys/barnabas/staff.webp'))->toBe('staff-art')
        ->and($disk->get('toys/barnabas/sketch.webp'))->toBe('barnabas-sketch-art')
        ->and($disk->get('toys/charlotte/sketch.webp'))->toBe('charlotte-sketch-art')
        ->and($disk->get('toys/charlotte/room.webp'))->toBe('charlotte-room-art')
        ->and($disk->get('toys/charlotte/solaris.webp'))->toBe('charlotte-solaris-art')
        ->and($disk->get('toys/charlotte/eclipse.webp'))->toBe('charlotte-eclipse-art')
        ->and($disk->get('toys/charlotte/merged.webp'))->toBe('charlotte-merged-art')
        ->and(Character::where('slug', 'porrima')->exists())->toBeFalse();
    $disk->assertMissing('toys/nyxara/.gitkeep');
});

test('the universe pages are the plain pages with the switch off', function () {
    config(['story.toys' => false]);

    $this->get('/universe')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Universe/Index')
        ->has('entries', 9)
        ->missing('toys'));

    $this->get('/universe/stasis')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Universe/Show')
        ->where('entry.slug', 'stasis')
        ->missing('toys'));
});

test('with the switch on the universe gallery gets each entry\'s effect from config', function () {
    config(['story.toys' => true]);

    $this->get('/universe')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Universe/Index')
        ->has('entries', 9)
        // No painting yet: every entry keeps a null picture (the empty frame).
        ->where('entries', fn ($entries) => collect($entries)->every(fn ($e) => $e['image'] === null))
        ->where('toys.effects', config('story.universe_effects'))
        ->where('toys.effects.portal-discs', 'swirl')
        ->where('toys.effects.hyperdrive-core', 'core')
        ->where('toys.effects.stasis', 'stasis'));

    // A changed config reaches the page; an unknown effect is dropped.
    config(['story.universe_effects' => ['the-snare' => 'glare', 'stasis' => 'fireworks']]);

    $this->get('/universe')->assertInertia(fn ($page) => $page
        ->where('toys.effects', ['the-snare' => 'glare']));
});

test('with the switch on a universe entry gets its effect and its neighbours as picture tiles', function () {
    config(['story.toys' => true]);
    Storage::disk('public')->put('universe/the-snare.webp', 'x');
    UniverseEntry::where('slug', 'the-snare')->update(['image' => 'universe/the-snare.webp']);

    // Gallery order: factions, then locations, then technology; it wraps round.
    $this->get('/universe/stasis')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Universe/Show')
        ->where('entry.slug', 'stasis')
        ->where('toys.effect', 'stasis')
        ->where('toys.prev.slug', 'hyperdrive-core')
        ->where('toys.prev.image', null)
        ->where('toys.next.slug', 'the-snare')
        ->where('toys.next.name', 'The Snare')
        ->where('toys.next.category', 'faction')
        ->where('toys.next.image', fn ($src) => str_starts_with($src, 'universe/the-snare.webp?v=')));

    $this->get('/universe/the-snare')->assertInertia(fn ($page) => $page
        ->where('entry.image', fn ($src) => str_starts_with($src, 'universe/the-snare.webp?v='))
        ->where('toys.effect', null)
        ->where('toys.prev.slug', 'stasis')
        ->where('toys.next.slug', 'the-sol-vari'));
});

test('the seeder attaches a universe painting only when its file exists', function () {
    $dir = sys_get_temp_dir().'/sc-art-'.uniqid();
    mkdir("{$dir}/universe", 0777, true);
    file_put_contents("{$dir}/universe/portal-discs.webp", 'discs-art');
    config(['story.art_path' => $dir]);

    $this->seed(StorySeeder::class);

    $disk = Storage::disk('public');
    expect($disk->get('universe/portal-discs.webp'))->toBe('discs-art')
        ->and(UniverseEntry::where('slug', 'portal-discs')->value('image'))->toBe('universe/portal-discs.webp')
        ->and(UniverseEntry::where('slug', '!=', 'portal-discs')->whereNotNull('image')->count())->toBe(0);
    $disk->assertMissing('universe/stasis.webp');

    // A re-seed with an unchanged painting leaves the file alone.
    $before = $disk->lastModified('universe/portal-discs.webp');
    $this->seed(StorySeeder::class);
    expect($disk->lastModified('universe/portal-discs.webp'))->toBe($before);

    $this->get('/universe')->assertInertia(fn ($page) => $page
        ->where('entries', fn ($entries) => str_starts_with(
            collect($entries)->firstWhere('slug', 'portal-discs')['image'],
            'universe/portal-discs.webp?v='
        )));
});

test('the products page is the plain page with the switch off, published products and all', function () {
    config(['story.toys' => false]);
    Product::create(['name' => 'Star Map', 'tagline' => 'Every route', 'type' => 'app', 'images' => ['products/map.webp'], 'url' => 'https://example.test', 'sort_order' => 1, 'published' => true]);
    Product::create(['name' => 'Not yet', 'type' => 'product', 'sort_order' => 2, 'published' => false]);

    $this->get('/products')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Products/Index')
        ->has('products', 1)
        ->where('products.0.name', 'Star Map')
        ->missing('toys'));
});

test('with the switch on the products page gets its market stall hints and backdrop from config', function () {
    config(['story.toys' => true]);
    Product::create(['name' => 'Star Map', 'tagline' => 'Every route', 'description' => 'A map.', 'type' => 'app', 'images' => ['products/map.webp'], 'url' => 'https://example.test', 'sort_order' => 1, 'published' => true]);

    // The Scrap Yard painting is not published yet: the plain wash.
    $this->get('/products')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Products/Index')
        ->has('products', 1)
        ->where('products.0.name', 'Star Map')
        ->where('products.0.images', ['products/map.webp'])
        ->where('toys.backdrop', null)
        ->where('toys.hints', ['Something to play', 'Something to listen to', 'Something for your shelf'])
        ->where('toys.hints', config('story.products_stall.hints')));

    Storage::disk('public')->put('universe/the-scrap-yard.webp', 'x');
    config(['story.products_stall.hints' => ['Something new', '  ', 'Another thing']]);

    $this->get('/products')->assertInertia(fn ($page) => $page
        ->where('toys.backdrop', fn ($src) => str_starts_with($src, 'universe/the-scrap-yard.webp?v='))
        // Blank hints are dropped.
        ->where('toys.hints', ['Something new', 'Another thing']));
});
