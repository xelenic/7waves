/**
 * Let staff fill the whole screen with the kiosk, and leave it again.
 *
 * Browsers only allow full screen after a tap, so it cannot start by itself.
 */
export function createFullscreenButton(button) {
    if (!button || !document.fullscreenEnabled) {
        return;
    }

    const update = () => {
        const isFullscreen = document.fullscreenElement !== null;

        button.setAttribute('aria-pressed', String(isFullscreen));
        button.setAttribute('aria-label', isFullscreen ? 'Exit full screen' : 'Full screen');
    };

    button.addEventListener('click', () => {
        const request = document.fullscreenElement
            ? document.exitFullscreen()
            : document.documentElement.requestFullscreen({ navigationUI: 'hide' });

        request.catch(() => {});
    });

    document.addEventListener('fullscreenchange', update);
    update();
    button.hidden = false;
}
