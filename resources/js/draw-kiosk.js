import { createFullscreenButton } from './kiosk/fullscreen';
import { post } from './kiosk/post';
import { throwConfetti } from './kiosk/prize-wheel';
import { createWheelSounds } from './kiosk/wheel-sounds';

/** The shuffling bill numbers start fast and slow down, like a wheel coming to a stop. */
const ROLL_STEPS = 34;
const FIRST_STEP_MS = 55;
const LAST_STEP_MS = 330;

/** How long "Tap again" waits before a new draw needs two taps again. */
const CONFIRM_MS = 5000;

const kiosk = document.getElementById('draw-kiosk');
const video = document.getElementById('welcome-video');
const startButton = document.getElementById('start');
const allButton = document.getElementById('show-all');
const nextButton = document.getElementById('reveal-next');
const stage = document.getElementById('stage');
const heroBauble = document.getElementById('hero-bauble');
const placeLabel = document.getElementById('reveal-place');
const prizeLabel = document.getElementById('reveal-prize');
const ticket = document.getElementById('ticket');
const nameLabel = document.getElementById('reveal-name');
const numberLabel = document.getElementById('reveal-number');
const billLabel = document.getElementById('reveal-bill');
const isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;
const sounds = createWheelSounds();

const startLabel = startButton.textContent;
const isNewDraw = 'newDraw' in startButton.dataset;

/** Winners still to be revealed, last place first. Null until the draw has run. */
let waiting = null;

/** Real bill numbers from the draw, shuffled on screen before each winner. */
let shuffleBills = [];

/** Whether starting would replace winners, which needs a second tap to confirm. */
let hasWinners = 'alreadyDrawn' in kiosk.dataset;
let confirmTimer = null;

const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));
const rowFor = (place) => kiosk.querySelector(`.winner-row[data-place="${place}"]`);
const progressFor = (place) => kiosk.querySelector(`.progress-bauble[data-place="${place}"]`);

function show(screen) {
    kiosk.dataset.current = screen;
    kiosk.querySelectorAll('[data-screen]').forEach((section) => {
        section.hidden = section.dataset.screen !== screen;
    });

    if (screen === 'start' && !isStill) {
        video.play().catch(() => {});
    } else {
        video.pause();
    }
}

/** Get ready to reveal a draw, starting from an empty board. */
function useDraw({ winners, bills }) {
    waiting = winners.toSorted((first, second) => second.place - first.place);
    shuffleBills = bills.length > 0 ? bills : winners.map((winner) => winner.bill_number);

    kiosk.querySelectorAll('.winner-row').forEach((row) => {
        delete row.dataset.revealed;
        row.querySelector('[data-name]').textContent = 'No winner drawn';
        row.querySelector('[data-whatsapp]').textContent = '';
        row.querySelector('[data-bill]').textContent = '';
    });
    kiosk.querySelectorAll('.progress-bauble').forEach((bauble) => {
        bauble.dataset.state = 'waiting';
    });
}

/** The winners already drawn, or a first draw if there are none yet. */
async function loadWinners() {
    if (waiting === null) {
        useDraw(await post(kiosk.dataset.drawUrl));
    }
}

async function newDraw() {
    useDraw(await post(kiosk.dataset.newDrawUrl, new URLSearchParams({ _method: 'PUT' })));
    hasWinners = true;
}

function cancelConfirm() {
    clearTimeout(confirmTimer);
    confirmTimer = null;
    startButton.textContent = hasWinners ? 'Start a new draw' : startLabel;
}

function addToBoard(winner) {
    const row = rowFor(winner.place);
    row.dataset.revealed = '';
    row.querySelector('[data-name]').textContent = winner.name;
    row.querySelector('[data-whatsapp]').textContent = winner.whatsapp;
    row.querySelector('[data-bill]').textContent = `Bill ${winner.bill_number}`;
    progressFor(winner.place).dataset.state = 'done';
}

/** Shuffle through bill numbers in the draw, then stop on the winner's. */
async function roll(winner) {
    for (let step = 1; step <= ROLL_STEPS; step++) {
        const bill = step === ROLL_STEPS ? winner.bill_number : shuffleBills[Math.floor(Math.random() * shuffleBills.length)];

        billLabel.textContent = `Bill ${bill}`;
        sounds.tick();
        await wait(isStill ? 0 : FIRST_STEP_MS + (LAST_STEP_MS - FIRST_STEP_MS) * (step / ROLL_STEPS) ** 3);
    }
}

async function start() {
    sounds.start();

    if (!isNewDraw) {
        await loadWinners();
    } else if (hasWinners && confirmTimer === null) {
        // Replacing winners cannot be undone, so it takes a second tap.
        startButton.textContent = 'Tap again to replace the current winners';
        confirmTimer = setTimeout(cancelConfirm, CONFIRM_MS);
        return;
    } else {
        await newDraw();
        cancelConfirm();
    }

    if (waiting.length === 0 && !kiosk.querySelector('.winner-row[data-revealed]')) {
        throw Object.assign(new Error('No entries'), { status: 'empty' });
    }

    await revealNext();
}

async function showAll() {
    sounds.start();
    await loadWinners();
    waiting.forEach(addToBoard);
    waiting = [];
    show('board');
}

async function revealNext() {
    const winner = waiting[0];

    if (!winner) {
        show('board');
        return;
    }

    const row = rowFor(winner.place);
    heroBauble.dataset.place = winner.place;
    heroBauble.textContent = winner.place;
    placeLabel.textContent = `${row.dataset.label} place`;
    prizeLabel.textContent = row.dataset.prize;
    nameLabel.textContent = 'Who will it be?';
    numberLabel.hidden = true;
    ticket.dataset.state = 'rolling';
    progressFor(winner.place).dataset.state = 'current';
    // Invisible rather than hidden, so the places below the name do not jump.
    nextButton.classList.add('invisible');
    show('reveal');

    // Restart the bauble's entrance for every place.
    heroBauble.classList.remove('bauble-enter');
    void heroBauble.offsetWidth;
    heroBauble.classList.add('bauble-enter');

    await roll(winner);

    waiting.shift();
    nameLabel.textContent = winner.name;
    numberLabel.textContent = winner.whatsapp;
    numberLabel.hidden = false;
    ticket.dataset.state = 'won';
    addToBoard(winner);
    sounds.win();

    if (!isStill) {
        throwConfetti(stage);
    }

    nextButton.textContent = waiting[0] ? `Reveal ${rowFor(waiting[0].place).dataset.label} place` : 'See all our winners';
    nextButton.classList.remove('invisible');
}

/** Run a step of the draw, with its screen's buttons locked until it is done. */
async function run(action) {
    const screen = kiosk.querySelector(`[data-screen="${kiosk.dataset.current}"]`);
    const buttons = screen.querySelectorAll('button');
    const errorMessage = screen.querySelector('[data-error]');

    buttons.forEach((button) => (button.disabled = true));
    errorMessage.hidden = true;

    try {
        await action();
    } catch (error) {
        console.error(error);
        errorMessage.textContent = messageFor(error);
        errorMessage.hidden = false;
    } finally {
        buttons.forEach((button) => (button.disabled = false));
    }
}

function messageFor(error) {
    if (error.status === 'empty') {
        return 'There are no entries to draw from.';
    }

    if (error.status === 409) {
        return 'Staff have started contacting the winners, so the draw is locked. Reload this page to reveal them.';
    }

    if (error.status === 401 || error.status === 419) {
        return 'You have been signed out. Reload this page and sign in again.';
    }

    return 'The draw could not be loaded. Check the connection and try again.';
}

startButton.addEventListener('click', () => run(start));
allButton?.addEventListener('click', () => run(showAll));
nextButton.addEventListener('click', () => run(revealNext));
kiosk.querySelector('[data-go="start"]').addEventListener('click', () => {
    cancelConfirm();
    show('start');
});
document.addEventListener('contextmenu', (event) => event.preventDefault());

createFullscreenButton(document.getElementById('fullscreen'));
createFullscreenButton(document.getElementById('fullscreen-start'));
show('start');
