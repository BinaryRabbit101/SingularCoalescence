<?php

namespace App\Http\Controllers;

use App\Models\UniverseEntry;
use App\Services\StoryToys;
use Inertia\Inertia;
use Inertia\Response;

class UniverseController extends Controller
{
    public function index(): Response
    {
        $entries = UniverseEntry::inGalleryOrder()
            ->get(['id', 'slug', 'name', 'category', 'description', 'image'])
            ->each->withImageVersion();

        $props = [
            'entries' => $entries,
        ];

        if (StoryToys::enabled()) {
            $props['toys'] = StoryToys::universe();
        }

        return Inertia::render('Universe/Index', $props);
    }

    public function show(string $slug): Response
    {
        $entry = UniverseEntry::where('slug', $slug)
            ->where('published', true)
            ->firstOrFail()
            ->withImageVersion();

        $props = [
            'entry' => $entry,
        ];

        if (StoryToys::enabled()) {
            $props['toys'] = StoryToys::universeEntry($entry);
        }

        return Inertia::render('Universe/Show', $props);
    }
}
