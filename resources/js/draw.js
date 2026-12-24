import { createFullscreenButton } from './kiosk/fullscreen';
import { post } from './kiosk/post';
import { createTree } from './kiosk/tree';

const ROLL_MS = 2600;

const draw = document.getElementById('draw');
const nextButton = document.getElementById('reveal-next');
const allButton = document.getElementById('reveal-all');
const errorMessage = document.getElementById('draw-error');
const place = document.getElementById('reveal-place');
const name = document.getElementById('reveal-name');
const whatsapp = document.getElementById('reveal-whatsapp');
const bill = document.getElementById('reveal-bill');
const prize = document.getElementById('reveal-prize');
const tree = createTree(document.getElementById('tree'));

/** Winners still to be revealed, last place first. Null until the draw has run. */
let waiting = null;

const rowFor = (winner) => draw.querySelector(`[data-place="${winner.place}"]`);

async function loadWinners() {
    if (waiting === null) {
        const { winners } = await post(draw.dataset.drawUrl);
        waiting = winners.toSorted((first, second) => second.place - first.place);
    }
}

function addToBoard(winner) {
    const row = rowFor(winner);
    row.dataset.revealed = '';
    row.querySelector('[data-name]').textContent = winner.name;
    row.querySelector('[data-whatsapp]').textContent = winner.whatsapp;
    row.querySelector('[data-bill]').textContent = `Bill ${winner.bill_number}`;
}

/** Roll random digits, not guests' real names, to build suspense. */
async function roll() {
    const timer = setInterval(() => {
        const digits = String(Math.floor(Math.random() * 1e6)).padStart(6, '0');
        name.textContent = `${digits.slice(0, 3)} ${digits.slice(3)}`;
    }, 70);

    await new Promise((resolve) => setTimeout(resolve, ROLL_MS));
    clearInterval(timer);
}

async function revealNext() {
    await loadWinners();
    const winner = waiting[0];

    if (!winner) {
        name.textContent = 'No entries to draw from';
        nextButton.hidden = true;
        return;
    }

    const row = rowFor(winner);
    place.textContent = `${row.dataset.label} place`;
    whatsapp.textContent = bill.textContent = '';
    prize.textContent = row.dataset.prize;

    await roll();

    waiting.shift();
    name.textContent = winner.name;
    whatsapp.textContent = winner.whatsapp;
    bill.textContent = `Bill ${winner.bill_number}`;
    addToBoard(winner);
    tree.celebrate();
    updateButtons();
}

async function revealAll() {
    await loadWinners();
    waiting.forEach(addToBoard);
    waiting = [];
    place.textContent = whatsapp.textContent = bill.textContent = prize.textContent = '';
    name.textContent = 'Congratulations to all our winners!';
    updateButtons();
}

function updateButtons() {
    const next = waiting[0];
    nextButton.hidden = !next;
    allButton.hidden = !next || !('alreadyDrawn' in draw.dataset);

    if (next) {
        nextButton.textContent = `Reveal ${rowFor(next).dataset.label} place`;
    }
}

async function run(action) {
    nextButton.disabled = allButton.disabled = true;
    errorMessage.hidden = true;

    try {
        await action();
    } catch (error) {
        console.error(error);
        errorMessage.textContent =
            error.status === 401 || error.status === 419
                ? 'You have been signed out. Reload this page and sign in again.'
                : 'The draw could not be loaded. Check the connection and try again.';
        errorMessage.hidden = false;
    } finally {
        nextButton.disabled = allButton.disabled = false;
    }
}

nextButton.addEventListener('click', () => run(revealNext));
allButton.addEventListener('click', () => run(revealAll));

createFullscreenButton(document.getElementById('fullscreen'));

if ('alreadyDrawn' in draw.dataset) {
    nextButton.textContent = 'Reveal one by one';
}
