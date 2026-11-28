<script setup lang="ts">
// One printed page of the novel's blurb: an optional running head, the
// paragraphs set like a book (first line full out, the rest indented, a drop
// cap on the opening page), an ornament after the last line and the folio.
// The paper itself belongs to whatever holds it; the type size comes from the
// holder's --pg-font so the same page works inside the book and on its own.

defineProps<{
    paragraphs: string[] | null;
    head?: string | null;
    folio?: number | null;
    opening?: boolean;
    closing?: boolean;
}>();
</script>

<template>
    <div class="book-pg">
        <p v-if="head" class="book-pg-head">{{ head }}</p>
        <div
            v-if="paragraphs?.length"
            class="book-pg-text"
            :class="{ 'is-opening': opening }"
        >
            <p v-for="(paragraph, i) in paragraphs" :key="i">
                {{ paragraph }}
            </p>
        </div>
        <svg
            v-if="closing || !paragraphs?.length"
            class="book-pg-orn"
            viewBox="0 0 80 12"
            aria-hidden="true"
        >
            <path
                d="M2 6h26M52 6h26"
                stroke="currentColor"
                stroke-width="0.8"
                stroke-linecap="round"
            />
            <path
                d="M40 1.5 44.5 6 40 10.5 35.5 6Z"
                fill="none"
                stroke="currentColor"
                stroke-width="0.9"
            />
            <circle cx="40" cy="6" r="1.3" fill="currentColor" />
            <circle cx="31" cy="6" r="0.9" fill="currentColor" />
            <circle cx="49" cy="6" r="0.9" fill="currentColor" />
        </svg>
        <span v-if="folio" class="book-pg-folio">{{ folio }}</span>
    </div>
</template>

<style scoped>
.book-pg {
    position: relative;
    height: 100%;
    padding: var(--pg-pad-top, 3.1em) var(--pg-pad-x, 2.4em)
        var(--pg-pad-bottom, 2.8em);
    color: #2b231d;
    font-family:
        'Iowan Old Style', 'Palatino Linotype', Palatino, 'Book Antiqua',
        Georgia, serif;
    font-size: var(--pg-font, 1rem);
    line-height: 1.55;
}

.book-pg-head {
    position: absolute;
    top: var(--pg-head-top, 1.5em);
    right: 0;
    left: 0;
    margin: 0;
    color: #6f5f4e;
    font-size: 0.62em;
    letter-spacing: 0.32em;
    text-align: center;
    text-transform: uppercase;
}

.book-pg-text p {
    margin: 0;
    text-align: justify;
    text-indent: 1.4em;
    hyphens: auto;
    -webkit-hyphens: auto;
}

.book-pg-text p:first-child {
    text-indent: 0;
}

.book-pg-text.is-opening p:first-child::first-letter {
    float: left;
    margin: 0.06em 0.04em 0 -0.02em;
    color: #4c2f73;
    font-size: 3.15em;
    line-height: 0.82;
}

.book-pg-orn {
    display: block;
    width: 4.2em;
    margin: 1.1em auto 0;
    color: #8a6f55;
}

.book-pg-folio {
    position: absolute;
    right: 0;
    bottom: var(--pg-folio-bottom, 1.3em);
    left: 0;
    color: #7a6a58;
    font-size: 0.7em;
    text-align: center;
}
</style>
