// Splits a long invoice into A4 pages, so the preview and the printout break in the same
// places. Without JavaScript the browser splits it when printing (see main.css).
// Sizes are in the invoice's own units: a page is 1031 wide and 1458 high.
const PAGE_WIDTH = 1031;
// The bottom margin is 84.5. The rest is slack for rounding differences in print.
const PAGE_END = 1458 - 84.5 - 4;

function splitPages() {
    const [first, ...others] = document.querySelectorAll('.paper');
    if (!first) return;

    // Put everything back on the first page before measuring again.
    for (const paper of others) {
        first.querySelector('tbody').append(...paper.querySelectorAll('tbody tr'));
        first.append(...paper.querySelectorAll('.inv-lower, .inv-terms'));
        paper.remove();
    }

    let paper = first;
    while (paper) {
        const { top, width } = paper.getBoundingClientRect();
        const end = top + PAGE_END * width / PAGE_WIDTH;
        const blocks = [...paper.querySelectorAll('tbody tr, .inv-lower, .inv-terms')];
        // The first block always stays, so a very tall one cannot start endless pages.
        let cut = blocks.findIndex((block, i) => i > 0 && block.getBoundingClientRect().bottom > end);
        if (cut < 0) return;
        // Keep the last item with the totals.
        if (cut > 1 && blocks[cut].matches('.inv-lower')) cut--;

        const moved = blocks.slice(cut);
        const rows = moved.filter((block) => block.matches('tr'));
        const next = document.createElement('div');
        next.className = 'paper';
        if (rows.length) {
            const items = first.querySelector('.inv-items').cloneNode(true);
            items.querySelector('tbody').replaceChildren(...rows);
            next.append(items);
        }
        next.append(...moved.filter((block) => !block.matches('tr')));
        paper.after(next);
        paper = next;
    }
}

// logo.js puts the logo back after every new result, then sends this event.
document.addEventListener('logochange', splitPages);
document.fonts.addEventListener('loadingdone', splitPages);
window.addEventListener('resize', splitPages);
splitPages();
