<?php

use App\Models\Character;
use App\Models\DiaryEntry;
use App\Models\MusicTrack;
use Database\Seeders\StorySeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $dir = sys_get_temp_dir().'/sc-art-'.uniqid();
    mkdir("{$dir}/characters", 0777, true);
    file_put_contents("{$dir}/characters/bazile.webp", 'bazile-art');
    config(['story.art_path' => $dir]);
});

function seedLiveBaasil(): Character
{
    $baasil = Character::create([
        'slug' => 'baasil',
        'name' => 'Baasil',
        'profile_image' => 'characters/baasil.webp',
        'sort_order' => 4,
        'published' => true,
    ]);

    $baasil->diaryEntries()->create([
        'entry_number' => 1,
        'title' => 'My Friends',
        'slug' => 'my-friends',
        'content' => 'Another exhibit for the Menagerie.',
    ]);

    $baasil->musicTracks()->create([
        'title' => 'The Curator',
        'file_path' => 'music/curator.mp3',
    ]);

    Storage::disk('public')->put('characters/baasil.webp', 'old-art');

    return $baasil;
}

test('the seeder renames the live baasil row to bazile in place', function () {
    $baasil = seedLiveBaasil();

    $this->seed(StorySeeder::class);
    $this->seed(StorySeeder::class);

    expect(Character::where('slug', 'baasil')->exists())->toBeFalse()
        ->and(Character::where('slug', 'bazile')->count())->toBe(1);

    $bazile = Character::where('slug', 'bazile')->first();
    expect($bazile->id)->toBe($baasil->id)
        ->and($bazile->name)->toBe('Bazile')
        ->and($bazile->description)->toStartWith('Bazile, known as the Curator')
        ->and($bazile->profile_image)->toBe('characters/bazile.webp')
        ->and($bazile->diaryEntries()->pluck('title')->all())->toBe(['My Friends'])
        ->and($bazile->musicTracks()->pluck('title')->all())->toBe(['The Curator'])
        ->and(DiaryEntry::where('slug', 'my-friends')->value('character_id'))->toBe($bazile->id)
        ->and(MusicTrack::where('character_id', '!=', $bazile->id)->exists())->toBeFalse();

    Storage::disk('public')->assertMissing('characters/baasil.webp');
    expect(Storage::disk('public')->get('characters/bazile.webp'))->toBe('bazile-art');

    $this->get('/characters/baasil')->assertNotFound();
    $this->get('/characters/bazile')->assertOk();
});

test('a leftover baasil row next to bazile is merged, not duplicated', function () {
    $baasil = seedLiveBaasil();
    $bazile = Character::create(['slug' => 'bazile', 'name' => 'Bazile']);

    $this->seed(StorySeeder::class);

    expect(Character::where('slug', 'baasil')->exists())->toBeFalse()
        ->and(Character::where('slug', 'bazile')->count())->toBe(1)
        ->and(Character::find($baasil->id))->toBeNull();

    $bazile->refresh();
    expect($bazile->diaryEntries()->count())->toBe(1)
        ->and($bazile->musicTracks()->count())->toBe(1);
});

test('the seeder renames the live barnabas row to bazile in place', function () {
    $barnabas = Character::create([
        'slug' => 'barnabas',
        'name' => 'Barnabas',
        'profile_image' => 'characters/barnabas.webp',
        'sort_order' => 4,
        'published' => true,
    ]);
    $barnabas->diaryEntries()->create([
        'entry_number' => 1,
        'title' => 'My Friends',
        'slug' => 'my-friends',
        'content' => 'Another exhibit for the Menagerie.',
    ]);
    Storage::disk('public')->put('characters/barnabas.webp', 'old-art');

    $this->seed(StorySeeder::class);

    expect(Character::where('slug', 'barnabas')->exists())->toBeFalse();

    $bazile = Character::where('slug', 'bazile')->first();
    expect($bazile->id)->toBe($barnabas->id)
        ->and($bazile->name)->toBe('Bazile')
        ->and($bazile->diaryEntries()->count())->toBe(1);

    Storage::disk('public')->assertMissing('characters/barnabas.webp');
    $this->get('/characters/barnabas')->assertNotFound();
    $this->get('/characters/bazile')->assertOk();
});
