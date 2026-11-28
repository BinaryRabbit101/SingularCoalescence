<?php

namespace Database\Seeders;

use App\Models\Character;
use App\Models\Novel;
use App\Models\UniverseEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The public story content: characters, universe entries and the novel page.
 * Safe to re-run on a live site (`php artisan db:seed --class=StorySeeder --force`);
 * it never touches users.
 */
class StorySeeder extends Seeder
{
    private const CHARACTER_SLUGS = ['charlotte', 'liam', 'nyxara', 'clyde', 'barnabas'];

    public function run(): void
    {
        // Felix was replaced by Liam when the story was rewritten.
        Character::where('slug', 'felix')->delete();

        $this->call([
            CharlotteSeeder::class,
            LiamSeeder::class,
            NyxaraSeeder::class,
            ClydeSeeder::class,
            BarnabasSeeder::class,
            UniverseSeeder::class,
            NovelSeeder::class,
        ]);

        $this->publishArt();
    }

    /**
     * Copy painted art from resources/art to the public disk. Anything that is
     * not in the repo yet is skipped, so existing images stay as they are.
     */
    private function publishArt(): void
    {
        $root = rtrim((string) config('story.art_path'), DIRECTORY_SEPARATOR.'/');
        $disk = Storage::disk('public');

        foreach (self::CHARACTER_SLUGS as $slug) {
            $source = "{$root}/characters/{$slug}.webp";

            if (! is_file($source)) {
                continue;
            }

            $path = "characters/{$slug}.webp";
            $disk->put($path, file_get_contents($source));

            Character::where('slug', $slug)->update([
                'profile_image' => $path,
                'action_image' => null,
            ]);
        }

        foreach (config('story.banners') as $banner) {
            $source = "{$root}/banner/{$banner['file']}";

            if (is_file($source)) {
                $disk->put("banner/{$banner['file']}", file_get_contents($source));
            }
        }

        $this->publishToyArt($root);
        $this->publishUniverseArt($root);

        $cover = "{$root}/novel/cover.webp";

        if (is_file($cover)) {
            $disk->put('novel/cover.webp', file_get_contents($cover));
            Novel::getSingleton()->update(['cover_image' => 'novel/cover.webp']);
        }
    }

    /**
     * The universe entries' paintings: art_path/universe/<slug>.webp is
     * published as universe/<slug>.webp and set as that entry's picture. An
     * entry with no painting keeps its picture as it is (null on a fresh seed).
     * An unchanged file is left alone so its ?v= cache-bust survives a deploy.
     */
    private function publishUniverseArt(string $root): void
    {
        $disk = Storage::disk('public');

        foreach (UniverseEntry::pluck('slug') as $slug) {
            $source = "{$root}/universe/{$slug}.webp";

            if (! is_file($source)) {
                continue;
            }

            $path = "universe/{$slug}.webp";
            $contents = file_get_contents($source);

            if (! $disk->exists($path) || md5($disk->get($path)) !== md5($contents)) {
                $disk->put($path, $contents);
            }

            UniverseEntry::where('slug', $slug)->update(['image' => $path]);
        }
    }

    /**
     * The toys packet's art: Porrima (the end state of Charlotte's home card; she
     * has no character row) and everything under art_path/toys/. Published whether
     * or not config('story.toys') is on, so flipping the switch needs no re-seed.
     * An unchanged file is left alone so its ?v= cache-bust (and the browser's
     * cached copy of the large 3D model) survives a deploy.
     */
    private function publishToyArt(string $root): void
    {
        $disk = Storage::disk('public');
        $files = ["{$root}/characters/porrima.webp" => 'characters/porrima.webp'];

        if (is_dir("{$root}/toys")) {
            $found = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator("{$root}/toys", \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($found as $file) {
                if ($file->isFile() && ! str_starts_with($file->getFilename(), '.')) {
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                    $files[$file->getPathname()] = $relative;
                }
            }
        }

        foreach ($files as $source => $path) {
            if (! is_file($source)) {
                continue;
            }

            $contents = file_get_contents($source);

            if ($disk->exists($path) && md5($disk->get($path)) === md5($contents)) {
                continue;
            }

            $disk->put($path, $contents);
        }
    }
}
