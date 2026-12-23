// Live results, adding and removing items, copy, print and the privacy notice.
// Without JavaScript the form still works by loading a new page.
document.documentElement.classList.add('js');

const form = document.querySelector('main form');
const status = document.querySelector('#status');
const announcer = document.querySelector('#announcer');
const NOT_UPDATED = 'The page could not be updated, so check your connection. What you typed is still here.';
let latest = 0;
let timer;

function replace(selector, page) {
    const fresh = page.querySelector(selector);
    fresh.querySelectorAll('[autofocus]').forEach((element) => element.removeAttribute('autofocus'));
    document.querySelector(selector).replaceWith(fresh);
}

// Keeps the last result on screen, but marks it as no longer matching the form.
function markOutOfDate(outOfDate) {
    for (const element of document.querySelectorAll('.result, .result-bar')) {
        element.classList.toggle('out-of-date', outOfDate);
    }
    status.textContent = outOfDate ? NOT_UPDATED : '';
}

// Sends the form and shows the new result, unless a newer request has replaced this one.
// The button is Add item or Remove, when one was pressed. Returns true if the page was updated.
async function update(button) {
    clearTimeout(timer);
    const id = ++latest;
    try {
        const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form, button) });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (id !== latest) return false;
        if (!page.querySelector('.result')) throw new Error('Unexpected response');
        if (button) replace('.items', page);
        for (const selector of ['.result', '.result-bar']) replace(selector, page);
        document.dispatchEvent(new Event('resultchange'));
        markOutOfDate(false);
        const { summary } = document.querySelector('.result').dataset;
        announcer.textContent = summary ? summary.split('\n')[0] : '';
        return true;
    } catch {
        if (id === latest) markOutOfDate(true);
        return false;
    }
}

form.addEventListener('input', (event) => {
    // Clear the error on a field once it is being corrected.
    const field = event.target.closest('.field');
    field?.classList.remove('invalid');
    field?.querySelectorAll('.error').forEach((error) => error.remove());
    field?.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));

    clearTimeout(timer);
    timer = setTimeout(update, 300);
});

// Loading a new page loses the invoice if the server cannot be reached, so check that first.
form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (await update()) form.submit();
});
window.addEventListener('online', () => {
    if (document.querySelector('.out-of-date')) update();
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    if (button.name === 'change') {
        event.preventDefault();
        if (!(await update(button))) return;
        const names = document.querySelectorAll('.item input[name$="[description]"]');
        (button.value === 'add' ? names[names.length - 1] : document.querySelector('[value="add"]'))?.focus();
    } else if (button.matches('[data-copy]')) {
        try {
            await navigator.clipboard.writeText(document.querySelector('.result').dataset.summary);
            status.textContent = 'Result copied.';
        } catch {
            status.textContent = 'Your browser blocked copying. Select the result and copy it instead.';
        }
    } else if (button.matches('[data-print]')) {
        window.print();
    } else if (button.matches('[data-open-privacy]')) {
        document.querySelector('#privacy').showModal();
    }
});

// Escape hides the help text until the pointer or the focus moves to something else.
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') document.documentElement.classList.add('tips-off');
});
for (const type of ['pointerover', 'focusin']) {
    document.addEventListener(type, () => document.documentElement.classList.remove('tips-off'));
}
