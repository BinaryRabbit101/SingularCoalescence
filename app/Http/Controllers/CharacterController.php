<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Services\StoryToys;
use Inertia\Inertia;
use Inertia\Response;

class CharacterController extends Controller
{
    public function index(): Response
    {
        $characters = Character::where('published', true)
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'tagline', 'profile_image', 'action_image'])
            ->each->withImageVersions();

        $props = [
            'characters' => $characters,
        ];

        if (StoryToys::enabled()) {
            $props['toys'] = StoryToys::characters();
        }

        return Inertia::render('Characters/Index', $props);
    }

    public function show(string $slug): Response
    {
        $character = Character::where('slug', $slug)
            ->where('published', true)
            ->with([
                'diaryEntries' => fn ($q) => $q->where('published', true),
                'musicTracks',
            ])
            ->firstOrFail();

        $props = [
            'character' => $character->withImageVersions(),
        ];

        if (StoryToys::enabled() && ($toys = StoryToys::character($character))) {
            $props['toys'] = $toys;
        }

        return Inertia::render('Characters/Show', $props);
    }
}
