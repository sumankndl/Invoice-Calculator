// Live results, adding and removing items, copy, print and the privacy notice.
// Without JavaScript the form still works by loading a new page.
document.documentElement.classList.add('js');

const form = document.querySelector('main form');
const status = document.querySelector('#status');
const announcer = document.querySelector('#announcer');
const NOT_UPDATED = "The page couldn't be updated, so check your connection. What you typed is still here.";
// Fields the person has been in and left. Only these are marked when something is wrong.
const visited = new WeakSet();
let answer = null;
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

function clearError(input) {
    if (!input.hasAttribute('aria-invalid')) return;
    document.getElementById(input.getAttribute('aria-describedby'))?.remove();
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-describedby');
    input.closest('.field').classList.remove('invalid');
}

// Shows the server's messages beside the fields they belong to.
function showErrors() {
    for (const input of form.querySelectorAll('input[id][name]')) {
        // The field in use keeps what it shows until it is changed or left.
        if (input === document.activeElement) continue;
        clearError(input);
        const checked = answer?.getElementById(input.id);
        if (!checked?.hasAttribute('aria-invalid') || !visited.has(input)) continue;
        const id = checked.getAttribute('aria-describedby');
        (input.closest('.item') ?? input.closest('.field')).append(answer.getElementById(id).cloneNode(true));
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', id);
        input.closest('.field').classList.add('invalid');
    }
}

// Shows the new invoice. If nothing is finished, the last one stays as a draft,
// unless an item was just removed, because it could still be on that one.
function showResult(page, removed) {
    const note = document.querySelector('.draft-note');
    if (note && !removed && !page.querySelector('.total')) {
        const result = document.querySelector('.result');
        result.dataset.summary = result.dataset.summary.replace(/^Invoice total/, 'Draft total');
        const label = document.querySelector('.result-bar span').firstChild;
        label.textContent = label.textContent.replace('Invoice', 'Draft');
        note.textContent = 'This is a draft, showing your last finished version.';
        note.hidden = false;
        return;
    }
    replace('.result', page);
    replace('.result-bar', page);
    document.dispatchEvent(new Event('resultchange'));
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
        answer = page;
        showResult(page, button?.value.startsWith('remove'));
        showErrors();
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
    if (event.target.matches('input')) clearError(event.target);

    clearTimeout(timer);
    timer = setTimeout(update, 300);
});

form.addEventListener('focusout', (event) => {
    visited.add(event.target);
    // Wait until the focus has moved, because the field in use is never marked.
    setTimeout(showErrors);
});

// Loading a new page loses the invoice if the server cannot be reached or a field is
// wrong, so check that first.
form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!(await update())) return;
    if (!answer.querySelector('[aria-invalid]')) return form.submit();
    document.activeElement.blur();
    form.querySelectorAll('input').forEach((input) => visited.add(input));
    showErrors();
    form.querySelector('[aria-invalid]')?.focus();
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
            status.textContent = 'Your browser blocked copying. Select the result and copy it yourself.';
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
