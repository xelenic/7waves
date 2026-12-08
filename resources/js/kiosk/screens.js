const IDLE_WARNING_SECONDS = 15;
const REFRESH_MINUTES = 10;

/**
 * Move a kiosk between its screens, from "welcome" to "done", and start again
 * when a guest walks away.
 *
 * @param {HTMLElement} kiosk
 * @param {Record<string, number>} idleSeconds seconds without a touch before each screen starts again
 * @param {(screen: string) => void} onShow
 */
export function createScreens(kiosk, idleSeconds, onShow) {
    const idleDialog = document.getElementById('idle');
    let lastTouch = Date.now();
    let visit = 0;

    const stayAwake = () => {
        lastTouch = Date.now();
    };

    const go = (screen) => {
        visit++;
        stayAwake();
        idleDialog.hidden = true;
        kiosk.dataset.current = screen;
        kiosk.querySelectorAll('[data-screen]').forEach((section) => {
            section.hidden = section.dataset.screen !== screen;
        });
        onShow(screen);
    };

    /*
     * Reload between guests so the kiosk notices new settings. Check the connection
     * first: a failed reload would leave a browser error on screen.
     */
    const refresh = async () => {
        if (kiosk.dataset.current !== 'welcome') {
            return;
        }

        const response = await fetch(location.href, { cache: 'no-store' }).catch(() => null);

        if (response?.ok && kiosk.dataset.current === 'welcome') {
            location.reload();
        }
    };

    kiosk.addEventListener('click', (event) => {
        const button = event.target.closest('[data-go]');

        if (button) {
            go(button.dataset.go);
        }
    });

    ['pointerdown', 'keydown'].forEach((type) => document.addEventListener(type, stayAwake));

    idleDialog.querySelector('button').addEventListener('click', () => {
        idleDialog.hidden = true;
    });

    setInterval(() => {
        const limit = idleSeconds[kiosk.dataset.current];

        if (!limit) {
            return;
        }

        const secondsLeft = limit - Math.floor((Date.now() - lastTouch) / 1000);

        if (secondsLeft <= 0) {
            go('welcome');
        } else if (kiosk.dataset.current !== 'done') {
            idleDialog.hidden = secondsLeft > IDLE_WARNING_SECONDS;
            document.getElementById('idle-seconds').textContent = secondsLeft;
        }
    }, 500);

    setInterval(refresh, REFRESH_MINUTES * 60 * 1000);

    document.addEventListener('contextmenu', (event) => event.preventDefault());

    return {
        go,
        refresh,
        stayAwake,

        /** Changes on every screen change, so slow work for an earlier guest can be ignored. */
        get visit() {
            return visit;
        },
    };
}
