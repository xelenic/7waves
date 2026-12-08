import { createDetailsForm } from './kiosk/details';
import { createPrizeWheel } from './kiosk/prize-wheel';
import { createScreens } from './kiosk/screens';

const kiosk = document.getElementById('kiosk');
const container = document.getElementById('wheel');
const video = document.getElementById('welcome-video');
const isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;

/** The closed wheel only waits for the next refresh. */
const wheel = container && createPrizeWheel(container);

/** Whether someone has played since the wheel was last loaded. */
let hasPlayed = false;

const screens = createScreens(kiosk, { spin: 60, details: 60, stop: 60, done: 60 }, (screen) => {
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
        screens.go('spin');
        await goAfter(wheel.spin(), 'details');
    }
}

/** Move on once the wheel is ready, unless the kiosk has started again by then. */
async function goAfter(wheelIsReady, screen, prepare = () => {}) {
    const currentVisit = screens.visit;
    await wheelIsReady;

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

    if (wins) {
        wheel.celebrate();
    }
}

playVideo(true);

if (wheel) {
    wheel.draw(JSON.parse(container.dataset.slices));
    document.getElementById('spin').addEventListener('click', spin);
}
