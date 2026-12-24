const SVG = 'http://www.w3.org/2000/svg';
const RADIUS = 500;
const FULL_SPEED = 720;
const SPEED_UP_MS = 900;
const SHOW_SPINNING_MS = 3500;
const STOPPING_TURNS = 3;
const LINE_LENGTHS = [16, 12, 8];

const PRIZE_COLORS = [
    { fill: '#b01e2e', ink: '#fdf6e3' },
    { fill: '#fdf6e3', ink: '#0a1030' },
    { fill: '#1d5c3f', ink: '#fdf6e3' },
    { fill: '#e9c77b', ink: '#0a1030' },
];
const NO_PRIZE_COLOR = { fill: '#18225a', ink: '#fdf6e3' };

/**
 * Draw the prize wheel and turn it. Slice 0 starts under the pointer at the top.
 *
 * Only the disc turns, as a picture the browser can rotate cheaply, so it stays
 * smooth on modest kiosk hardware.
 *
 * @param {HTMLElement} container
 * @param {() => void} onPeg called each time a peg passes the pointer
 */
export function createPrizeWheel(container, onPeg) {
    const disc = container.querySelector('[data-disc]');
    const pointer = container.querySelector('[data-pointer]');
    const isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let sliceDegrees = 360;
    let degrees = 0;

    /** Degrees per second. Stopping at a slice takes over from the steady turning. */
    let speed = 0;
    let targetSpeed = 0;
    let lastFrame = 0;
    let stopping = null;

    const pegsPassed = () => Math.floor(degrees / sliceDegrees + 0.5);

    const turnTo = (newDegrees) => {
        const pegsBefore = pegsPassed();
        degrees = newDegrees;
        disc.style.transform = `rotate(${degrees}deg)`;

        // Each peg pushes the pointer aside, then lets it fall back.
        const sincePeg = (((degrees + sliceDegrees / 2) % sliceDegrees) + sliceDegrees) % sliceDegrees / sliceDegrees;
        pointer.style.transform = `rotate(${sliceDegrees < 360 ? -18 * Math.max(0, 1 - sincePeg * 5) : 0}deg)`;

        if (!isStill && sliceDegrees < 360 && pegsPassed() !== pegsBefore) {
            onPeg();
        }
    };

    const loop = (time) => {
        const milliseconds = Math.min(Math.max(0, time - lastFrame), 100);
        lastFrame = time;

        if (stopping) {
            stopping.elapsed += milliseconds;
            const progress = Math.min(1, stopping.elapsed / stopping.duration);
            turnTo(stopping.start + stopping.distance * (1 - (1 - progress) ** 3));

            if (progress === 1) {
                stopping.resolve();
                stopping = null;
            }
        } else if (targetSpeed) {
            speed = Math.min(targetSpeed, speed + (FULL_SPEED * milliseconds) / SPEED_UP_MS);
            turnTo(degrees + (speed * milliseconds) / 1000);
        }

        requestAnimationFrame(loop);
    };

    if (!isStill) {
        requestAnimationFrame(loop);
    }

    return {
        draw(slices) {
            sliceDegrees = 360 / slices.length;
            const colors = colorsFor(slices);
            disc.replaceChildren(...slices.map(({ label }, index) => buildSlice(label, colors[index], index, sliceDegrees)), ...buildPegs(slices.length));
        },

        rest() {
            stopping = null;
            speed = targetSpeed = 0;
        },

        /** Spin at full speed until told where to stop. Resolves once the guest has seen it spinning. */
        spin() {
            targetSpeed = FULL_SPEED;

            return new Promise((resolve) => setTimeout(resolve, isStill ? 0 : SHOW_SPINNING_MS));
        },

        /** Slow down from full speed and stop with the given slice under the pointer. */
        stopAt(index) {
            const offCentre = (Math.random() - 0.5) * 0.44 * sliceDegrees;
            const remainder = (((-index * sliceDegrees - degrees) % 360) + 360) % 360;
            const distance = STOPPING_TURNS * 360 + remainder + offCentre;

            speed = targetSpeed = 0;

            if (isStill) {
                turnTo(degrees + distance);
                return Promise.resolve();
            }

            return new Promise((resolve) => {
                // This duration makes the slowing down begin at exactly full speed.
                stopping = { start: degrees, distance, duration: ((distance * 3) / FULL_SPEED) * 1000, elapsed: 0, resolve };
            });
        },

        celebrate() {
            if (!isStill) {
                throwConfetti(container);
            }
        },
    };
}

function element(name, attributes, children = []) {
    const node = document.createElementNS(SVG, name);
    Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
    node.append(...children);

    return node;
}

/** Take turns through the prize colours, without the last slice matching the first one beside it. */
function colorsFor(slices) {
    let prizeCount = 0;
    const colors = slices.map(({ wins }) => (wins ? PRIZE_COLORS[prizeCount++ % PRIZE_COLORS.length] : NO_PRIZE_COLOR));

    if (colors.length > 2 && colors.at(-1) === colors[0] && colors[0] !== NO_PRIZE_COLOR) {
        colors[colors.length - 1] = PRIZE_COLORS[2];
    }

    return colors;
}

function buildSlice(label, { fill, ink }, index, sliceDegrees) {
    const half = (sliceDegrees / 2) * (Math.PI / 180);
    const x = RADIUS * Math.sin(half);
    const y = -RADIUS * Math.cos(half);
    const style = { fill, stroke: '#e9c77b', 'stroke-width': 5 };
    const shape =
        sliceDegrees === 360
            ? element('circle', { r: RADIUS, ...style })
            : element('path', { d: `M0 0 L${-x} ${y} A${RADIUS} ${RADIUS} 0 0 1 ${x} ${y} Z`, ...style });

    return element('g', { transform: `rotate(${index * sliceDegrees})` }, [shape, buildLabel(label, ink, half)]);
}

function buildPegs(count) {
    return count < 2
        ? []
        : Array.from({ length: count }, (_, index) =>
              element('circle', { cy: 14 - RADIUS, r: 11, fill: '#fdf6e3', transform: `rotate(${((index + 0.5) * 360) / count})` }),
          );
}

/** Write the label across the wide end of the slice, split into lines so it is as large as possible. */
function buildLabel(label, ink, half) {
    const { lines, size } = LINE_LENGTHS.map((length) => fitLines(wrap(label, length), half)).reduce((best, next) => (next.size > best.size ? next : best));

    return element(
        'text',
        { fill: ink, 'text-anchor': 'middle', 'font-size': size, 'font-weight': 700 },
        lines.map((text, line) => element('tspan', { x: 0, y: baseline(line, size) }, [text])),
    );
}

const baseline = (line, size) => 62 - RADIUS + size * (0.8 + line * 1.08);

function fitLines(lines, half) {
    let size = 60;

    const sliceWidth = (line) => (half < 1.5 ? -baseline(line, size) * 2 * Math.tan(half) - 34 : 620);
    const fits = (text, line) => text.length * size * 0.56 < Math.min(620, sliceWidth(line));

    while (size > 24 && !lines.every(fits)) {
        size--;
    }

    return { lines, size };
}

function wrap(label, length) {
    return label.split(/\s+/).reduce((lines, word) => {
        const extended = `${lines.at(-1) ?? ''} ${word}`.trim();

        return lines.length && extended.length <= length ? [...lines.slice(0, -1), extended] : [...lines, word];
    }, []);
}

/** Burst confetti out of the middle of the container. */
export function throwConfetti(container) {
    for (let index = 0; index < 90; index++) {
        const piece = document.createElement('i');
        const angle = Math.random() * Math.PI * 2;
        const distance = 18 + Math.random() * 26;
        const x = Math.cos(angle) * distance;
        const y = Math.sin(angle) * distance;

        piece.className = 'confetti';
        piece.style.background = PRIZE_COLORS[index % PRIZE_COLORS.length].fill;
        container.append(piece);

        piece.animate(
            [
                { transform: 'translate(0, 0) rotate(0)', opacity: 1 },
                { transform: `translate(${x}rem, ${y - 8}rem) rotate(${angle * 200}deg)`, opacity: 1, offset: 0.4, easing: 'ease-in' },
                { transform: `translate(${x * 1.2}rem, ${y + 40}rem) rotate(${angle * 500}deg)`, opacity: 0 },
            ],
            { duration: 2200 + Math.random() * 1600, easing: 'ease-out', fill: 'forwards' },
        ).finished.then(() => piece.remove());
    }
}
