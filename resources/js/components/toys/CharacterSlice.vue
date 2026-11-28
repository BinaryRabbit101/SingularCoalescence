<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ToyPortrait from '@/components/toys/ToyPortrait.vue';
import { usePlayOnView } from '@/components/toys/usePlayOnView';
import type { CharacterSlice } from '@/types/toys';

// One slice of the /characters select screen: a link to the character's page.
// The portrait sits in a 3:4 frame sized like object-fit: cover and shifted to
// the face (config/story.php `focus`), so the effect layers from the home
// cards line up with the art at any slice width.

interface Character {
    id: number;
    slug: string;
    name: string;
    tagline?: string;
    profile_image?: string;
}

const props = defineProps<{
    character: Character;
    slice?: CharacterSlice;
}>();

const link = ref<{ $el: HTMLElement } | null>(null);
const effect = computed(() => props.slice?.card?.effect);
const playing = usePlayOnView(
    () => link.value?.$el,
    () => effect.value,
);

const portrait = computed(() =>
    props.character.profile_image
        ? `/storage/${props.character.profile_image}`
        : null,
);

const tagId = computed(() => `cs-tag-${props.character.slug}`);

const vars = computed(() => {
    const focus = props.slice?.focus ?? { x: 50, y: 0 };
    const accent = props.slice?.accent?.length
        ? props.slice.accent
        : ['#8b5cf6'];

    return {
        '--cs-fx': String(focus.x / 100),
        '--cs-fy': String(focus.y / 100),
        '--cs-accent': accent[0],
        '--cs-accent-line':
            accent.length > 1
                ? `linear-gradient(90deg, ${accent.join(', ')})`
                : accent[0],
    };
});
</script>

<template>
    <Link
        ref="link"
        :href="`/characters/${character.slug}`"
        class="cs-slice toy-trigger"
        :class="{ 'is-playing': playing }"
        :style="vars"
        :aria-label="character.name"
        :aria-describedby="character.tagline ? tagId : undefined"
    >
        <span class="cs-card">
            <span class="cs-art">
                <span class="cs-frame">
                    <ToyPortrait
                        :portrait="portrait"
                        alt=""
                        :toy="slice?.card"
                    />
                </span>
            </span>
            <span class="cs-shade" aria-hidden="true"></span>
            <span class="cs-accent" aria-hidden="true"></span>
            <span class="cs-label">
                <span class="cs-name">{{ character.name }}</span>
                <span v-if="character.tagline" :id="tagId" class="cs-tag">
                    {{ character.tagline }}
                </span>
            </span>
        </span>
    </Link>
</template>

<style scoped>
/* Phone first: a band with the face on the right and the words on the left. */
.cs-slice {
    display: block;
    outline: none;
    -webkit-tap-highlight-color: transparent;
}

.cs-card {
    position: relative;
    display: block;
    height: 7.5rem;
    overflow: hidden;
    isolation: isolate;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 0.75rem;
    background: linear-gradient(
        160deg,
        color-mix(in srgb, var(--cs-accent) 18%, transparent) 0%,
        #0a0a0f 80%
    );
}

.cs-slice:focus-visible .cs-card {
    outline: 2px solid var(--cs-accent);
    outline-offset: 2px;
}

.cs-art {
    position: absolute;
    inset: 0 0 0 44%;
    /* Its own stacking layer: the effect layers (Charlotte's merged picture
       sits at z-index 2) stay under the shade and the words. */
    z-index: 0;
    overflow: hidden;
    container-type: size;
    mask-image: linear-gradient(to right, transparent, #000 45%);
    -webkit-mask-image: linear-gradient(to right, transparent, #000 45%);
}

/* The portrait's own 3:4 box, scaled to cover the slice (like object-fit:
   cover) and slid so the face stays in view (like object-position). */
.cs-frame {
    --cs-fw: calc(max(100cqw, 75cqh) * var(--cs-zoom, 1.15));
    position: absolute;
    width: var(--cs-fw);
    height: calc(var(--cs-fw) * 4 / 3);
    left: calc((100cqw - var(--cs-fw)) * var(--cs-fx));
    top: calc((100cqh - var(--cs-fw) * 4 / 3) * var(--cs-fy));
}

.cs-shade {
    display: none;
}

.cs-accent {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 3px;
    background: var(--cs-accent-line);
}

.cs-label {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 60%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 0.3rem;
    padding: 0 0.5rem 0 1.1rem;
}

.cs-name {
    color: #e8e8f0;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
}

.cs-tag {
    color: #9ca3af;
    font-size: 0.8rem;
    line-height: 1.35;
}

/* Desktop: tall slices in one row. */
@media (min-width: 768px) {
    .cs-slice {
        position: relative;
        flex: 1 1 0;
        min-width: 0;
        padding: 0 4px;
    }

    .cs-card {
        height: 100%;
    }

    .cs-art {
        inset: 0;
        mask-image: none;
        -webkit-mask-image: none;
    }

    .cs-frame {
        --cs-zoom: 1;
    }

    .cs-shade {
        display: block;
        position: absolute;
        inset: 0;
        background: linear-gradient(
            to top,
            rgba(10, 10, 15, 0.95) 0%,
            rgba(10, 10, 15, 0.6) 22%,
            transparent 48%
        );
        pointer-events: none;
    }

    .cs-accent {
        top: auto;
        right: 0;
        width: auto;
        height: 3px;
        opacity: 0.75;
    }

    .cs-label {
        top: auto;
        right: 0;
        width: auto;
        display: block;
        padding: 0 1rem 1.25rem;
    }

    .cs-name {
        display: block;
        overflow: hidden;
        font-size: 0.8rem;
        letter-spacing: 0.22em;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .cs-tag {
        display: block;
        margin-top: 0.4rem;
        font-size: 0.875rem;
    }
}

/* The select-screen motion, only for people who have not asked for less. */
@media (min-width: 768px) and (prefers-reduced-motion: no-preference) {
    .cs-slice {
        transition:
            flex-grow 0.55s cubic-bezier(0.3, 0, 0.2, 1),
            filter 0.4s;
    }

    /* The tagline keeps one width (so it never reflows while the slice
       grows) and its room under the name, so the name never moves. */
    .cs-tag {
        width: 19rem;
        min-height: 3.6em;
        opacity: 0;
        transition: opacity 0.25s;
    }

    .cs-accent {
        transition:
            opacity 0.4s,
            box-shadow 0.4s;
    }

    .cs-slice:is(:hover, :focus-visible) {
        flex-grow: 2.6;
    }

    .cs-slice:is(:hover, :focus-visible) .cs-tag {
        opacity: 1;
        transition: opacity 0.35s 0.25s;
    }

    .cs-slice:is(:hover, :focus-visible) .cs-accent {
        opacity: 1;
        box-shadow: 0 0 12px 1px var(--cs-accent);
    }
}
</style>
