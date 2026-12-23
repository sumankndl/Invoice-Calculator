// The logo on the invoice. It is handled in the browser only and never sent to the server.
// It is kept in this tab, so it survives a new page but not closing the tab.
const logoInput = document.querySelector('#logo');
const logoClear = document.querySelector('#logo_clear');
const logoRemove = document.querySelector('#logo_remove');
const logoPreview = document.querySelector('.logo-preview');
const logoNote = document.querySelector('#logo_note');
const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'];
const LOGO_MAX_BYTES = 5 * 1024 * 1024;
let logo = null;
let logoRequest = 0;

function readFile(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = reject;
        image.src = url;
    });
}

// Draws the image at a size that stays sharp in print without being needlessly large.
function drawImage(image) {
    const width = image.naturalWidth || 300;
    const height = image.naturalHeight || 150;
    const scale = Math.min(1, 900 / width, 450 / height);
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    canvas.getContext('2d', { willReadFrequently: true }).drawImage(image, 0, 0, canvas.width, canvas.height);
    return canvas;
}

function distance(data, i, colour) {
    return Math.hypot(data[i] - colour[0], data[i + 1] - colour[1], data[i + 2] - colour[2]);
}

// Makes a plain background see-through. Returns 'done', 'already' when the image
// has a see-through background, or 'failed' when the background is not one colour.
function clearBackground(canvas) {
    const context = canvas.getContext('2d');
    const { width, height } = canvas;
    const pixels = context.getImageData(0, 0, width, height);
    const data = pixels.data;
    const corners = [0, width - 1, (height - 1) * width, height * width - 1].map((pixel) => pixel * 4);
    if (corners.some((i) => data[i + 3] < 250)) return 'already';
    const colour = [0, 1, 2].map((part) => corners.reduce((sum, i) => sum + data[i + part], 0) / 4);
    if (corners.some((i) => distance(data, i, colour) > 24)) return 'failed';

    // Clear every pixel close to the background colour, including inside letters.
    const far = new Float32Array(width * height);
    for (let pixel = 0; pixel < far.length; pixel++) far[pixel] = distance(data, pixel * 4, colour);
    if (!far.some((value) => value > 80)) return 'failed';
    const original = data.slice();
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const pixel = y * width + x;
            if (far[pixel] <= 20) {
                data[pixel * 4 + 3] = 0;
                continue;
            }
            // Edge pixels are a mix of the logo and the background. Give them the nearby
            // logo colour and make them partly see-through, so no old background is left.
            let edge = false;
            let logoPixel = pixel;
            for (let v = Math.max(0, y - 2); v <= Math.min(height - 1, y + 2); v++) {
                for (let u = Math.max(0, x - 2); u <= Math.min(width - 1, x + 2); u++) {
                    const near = v * width + u;
                    if (far[near] <= 20) edge = true;
                    if (far[near] > far[logoPixel]) logoPixel = near;
                }
            }
            if (!edge) continue;
            let mix = 0;
            for (let part = 0; part < 3; part++) {
                const own = original[pixel * 4 + part] - colour[part];
                mix += own * (original[logoPixel * 4 + part] - colour[part]);
                data[pixel * 4 + part] = original[logoPixel * 4 + part];
            }
            data[pixel * 4 + 3] = 255 * Math.min(1, Math.max(0, mix / far[logoPixel] ** 2));
        }
    }
    context.putImageData(pixels, 0, 0);
    return 'done';
}

// Cuts away empty edges, so the logo lines up with the text below it, and measures
// how bright the logo is from 0 (black) to 1 (white).
function trim(canvas) {
    const { width, height } = canvas;
    const { data } = canvas.getContext('2d').getImageData(0, 0, width, height);
    let [x1, y1, x2, y2, light, weight] = [width, height, -1, -1, 0, 0];
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const i = (y * width + x) * 4;
            if (data[i + 3] < 16) continue;
            x1 = Math.min(x1, x);
            y1 = Math.min(y1, y);
            x2 = Math.max(x2, x);
            y2 = Math.max(y2, y);
            light += data[i + 3] * (0.2126 * data[i] + 0.7152 * data[i + 1] + 0.0722 * data[i + 2]) / 255;
            weight += data[i + 3];
        }
    }
    if (x2 < 0) return null;
    const cut = document.createElement('canvas');
    cut.width = x2 - x1 + 1;
    cut.height = y2 - y1 + 1;
    cut.getContext('2d').drawImage(canvas, -x1, -y1);
    return { url: cut.toDataURL('image/png'), brightness: light / weight };
}

// Puts the logo in the preview and on the invoice.
function showLogo() {
    for (const place of document.querySelectorAll('.logo-preview, .logo-slot')) {
        place.replaceChildren();
        if (!logo) continue;
        const image = new Image();
        image.src = logo.shown;
        image.alt = 'Logo';
        place.append(image);
        // Only on the dark screen: a dark logo needs something light behind it to be seen.
        place.classList.toggle('dark-logo', logo.brightness < 0.15);
    }
    logoPreview.hidden = logoRemove.hidden = !logo;
}

function saveLogo() {
    try {
        if (logo) {
            sessionStorage.setItem('logo', JSON.stringify({ source: logo.source, clear: logoClear.checked }));
        } else {
            sessionStorage.removeItem('logo');
        }
    } catch {
        // Storage is full or blocked. The logo still works until the page is left.
    }
}

// Works out the logo to show from the chosen image. Throws if it is not a usable image.
async function setLogo(source) {
    const request = ++logoRequest;
    const canvas = drawImage(await loadImage(source));
    const small = canvas.toDataURL('image/png');
    const cleared = logoClear.checked ? clearBackground(canvas) : 'already';
    const result = trim(canvas);
    if (!result) throw new Error('Empty image');
    if (request !== logoRequest) return;

    logo = { source: small, shown: result.url, brightness: result.brightness };
    const notes = [];
    if (cleared === 'failed') notes.push('The background was kept because it is not one plain colour. A PNG with no background works best.');
    if (result.brightness > 0.85) notes.push('This logo is very light, so it may not show on white paper.');
    logoNote.textContent = notes.join(' ');
    showLogo();
    saveLogo();
}

// Explains why a file cannot be used. A logo chosen earlier stays.
function refuse(reason) {
    logoInput.value = '';
    logoNote.textContent = reason;
}

logoInput.addEventListener('change', async () => {
    const [file] = logoInput.files;
    if (!file) return;
    if (!LOGO_TYPES.includes(file.type)) return refuse('Choose a PNG, JPG, WebP or SVG image.');
    if (file.size > LOGO_MAX_BYTES) return refuse('Choose an image smaller than 5 MB.');
    try {
        await setLogo(await readFile(file));
    } catch {
        refuse('This file could not be opened as an image.');
    }
});

logoClear.addEventListener('change', () => {
    if (logo) setLogo(logo.source);
});

logoRemove.addEventListener('click', () => {
    logoRequest++;
    logo = null;
    logoInput.value = '';
    logoNote.textContent = 'Logo removed.';
    showLogo();
    saveLogo();
    logoInput.focus();
});

// app.js replaces the result after every change, so the logo has to be put back.
document.addEventListener('resultchange', showLogo);

try {
    const saved = JSON.parse(sessionStorage.getItem('logo'));
    if (saved) {
        logoClear.checked = saved.clear;
        setLogo(saved.source).catch(() => {});
    }
} catch {
    // Nothing usable was saved.
}
