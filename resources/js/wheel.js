import { createDetailsForm } from './kiosk/details';
import { createFullscreenButton } from './kiosk/fullscreen';
import { createPrizeWheel } from './kiosk/prize-wheel';
import { createScreens } from './kiosk/screens';
import { createWheelSounds } from './kiosk/wheel-sounds';

const kiosk = document.getElementById('kiosk');
const container = document.getElementById('wheel');
const video = document.getElementById('welcome-video');
const hasFollowScreen = kiosk.querySelector('[data-screen="follow"]') !== null;
const SHOW_RESULT_MS = 8000;
const isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;

const sounds = createWheelSounds();

/** The closed wheel only waits for the next refresh. */
const wheel = container && createPrizeWheel(container, () => {
    // The wheel is out of sight while the guest types, so keep it quiet too.
    if (kiosk.dataset.current !== 'details') {
        sounds.tick();
    }
});

/** Whether someone has played since the wheel was last loaded. */
let hasPlayed = false;

const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

/** Scanning QR codes takes longer, so that screen waits longer. */
const screens = createScreens(kiosk, { spin: 60, details: 60, stop: 60, done: 60, follow: 120 }, (screen) => {
    playVideo(screen === 'welcome');

    if (screen === 'welcome') {
        details.clear();
        wheel.rest();

        // A prize may have just run out, so load the wheel again for the next guest.
        if (hasPlayed) {
            screens.refresh();
        }
    } else if (screen === 'details') {
        details.focus();
    } else if (screen === 'done' && hasFollowScreen) {
        // Move on by itself, so guests see what they need to do even if they do not tap.
        goAfter(wait(SHOW_RESULT_MS), 'follow');
    }
});

/*
 * The server only picks a result once it has the guest's bill. If the wheel
 * stopped before that, guests could walk away from a slice they did not like
 * and spin again until they won.
 */
const details = createDetailsForm(screens, kiosk.dataset.spinsUrl, async (turn) => {
    hasPlayed = true;
    wheel.draw(turn.slices);
    screens.go('stop');

    await goAfter(wheel.stopAt(turn.landed), 'done', () => showResult(turn));
});

/** Only play the video while it is on screen, so the wheel has the machine to itself. */
function playVideo(isPlaying) {
    if (isPlaying && !isStill) {
        video.play().catch(() => {});
    } else {
        video.pause();
    }
}

async function spin() {
    if (kiosk.dataset.current === 'welcome') {
        sounds.start();
        screens.go('spin');
        await goAfter(wheel.spin(), 'details');
    }
}

/** Move on once the current screen is ready, unless the kiosk has already left it. */
async function goAfter(isReady, screen, prepare = () => {}) {
    const currentVisit = screens.visit;
    await isReady;

    if (currentVisit === screens.visit) {
        prepare();
        screens.go(screen);
    }
}

function showResult({ slices, landed, bill_number: billNumber }) {
    const { label, wins } = slices[landed];

    document.getElementById('result-title').textContent = wins ? 'You won!' : 'Not this time';
    document.getElementById('result-prize').textContent = wins ? label : 'Thank you for playing';
    document.getElementById('result-claim').hidden = !wins;
    document.getElementById('result-bill').textContent = billNumber;

    if (hasFollowScreen) {
        document.getElementById('follow-claim').hidden = !wins;
        document.getElementById('follow-prize').textContent = label;
        document.getElementById('follow-bill').textContent = billNumber;
    }

    if (wins) {
        wheel.celebrate();
        sounds.win();
    } else {
        sounds.noPrize();
    }
}

createFullscreenButton(document.getElementById('fullscreen'));
playVideo(true);

if (wheel) {
    wheel.draw(JSON.parse(container.dataset.slices));
    document.getElementById('spin').addEventListener('click', spin);
}
