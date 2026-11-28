// Lays the novel's blurb out as book pages. The book's type scales with the
// book (see NovelBook.vue), so a page always holds about the same number of
// characters at any size; this packs whole paragraphs into pages by that
// count. A paragraph too long for one page is split between sentences.

/** About what one page holds at the book's type size, with room to spare. */
const PAGE_BUDGET = 500;

/** A paragraph's last line is rarely full: count it as about one line. */
const PARAGRAPH_COST = 35;

export function blurbParagraphs(text: string | null | undefined): string[] {
    return (text ?? '')
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.replace(/\s+/g, ' ').trim())
        .filter(Boolean);
}

function splitLong(paragraph: string, budget: number): string[] {
    if (paragraph.length <= budget) {
        return [paragraph];
    }

    const sentences = paragraph.match(/[^.!?]+[.!?]+["')\]]*\s*|[^.!?]+$/g) ?? [
        paragraph,
    ];
    const pieces: string[] = [];
    let current = '';

    for (const sentence of sentences) {
        if (current && (current + sentence).length > budget) {
            pieces.push(current.trim());
            current = '';
        }

        current += sentence;
    }

    if (current.trim()) {
        pieces.push(current.trim());
    }

    return pieces;
}

/** The blurb as pages, each a list of paragraphs. */
export function paginate(
    text: string | null | undefined,
    budget = PAGE_BUDGET,
): string[][] {
    const pieces = blurbParagraphs(text).flatMap((paragraph) =>
        splitLong(paragraph, budget - PARAGRAPH_COST),
    );
    const pages: string[][] = [];
    let page: string[] = [];
    let used = 0;

    for (const piece of pieces) {
        const cost = piece.length + PARAGRAPH_COST;

        if (page.length && used + cost > budget) {
            pages.push(page);
            page = [];
            used = 0;
        }

        page.push(piece);
        used += cost;
    }

    if (page.length) {
        pages.push(page);
    }

    return pages;
}
