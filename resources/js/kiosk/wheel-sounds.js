const C5 = 523.25;
const E5 = 659.25;
const G5 = 783.99;
const C6 = 1046.5;
const E6 = 1318.51;
const G6 = 1567.98;

/** Each note is [frequency, start, length, volume], with the times in seconds. */
const WIN_NOTES = [
    [C5, 0, 0.2, 0.45],
    [E5, 0.13, 0.2, 0.45],
    [G5, 0.26, 0.2, 0.45],
    [C6, 0.39, 0.3, 0.5],
    [G5, 0.62, 0.18, 0.45],
    [C5, 0.78, 1.6, 0.24],
    [E5, 0.78, 1.6, 0.24],
    [G5, 0.78, 1.6, 0.24],
    [C6, 0.78, 1.6, 0.32],
    [E6, 1.05, 0.5, 0.12],
    [G6, 1.2, 0.5, 0.12],
    [C6 * 2, 1.35, 0.8, 0.12],
];
const NO_PRIZE_NOTES = [
    [392, 0, 0.35, 0.4],
    [349.23, 0.28, 0.35, 0.4],
    [293.66, 0.56, 0.9, 0.4],
];

/**
 * The prize wheel's sounds, made by the browser so there are no files to load.
 * The wheel plays on silently if the browser cannot make them.
 */
export function createWheelSounds() {
    let audio = null;
    let output = null;
    let click = null;
    let lastTickAt = null;

    const play = (notes) => {
        if (audio) {
            notes.forEach((note) => playNote(audio, output, note));
        }
    };

    return {
        /** Browsers only allow sound after a touch, so call this when the guest taps. */
        start() {
            try {
                if (!audio) {
                    const context = new AudioContext();
                    output = new DynamicsCompressorNode(context, { threshold: -12 });
                    output.connect(context.destination);
                    click = buildClick(context);
                    audio = context;
                }

                audio.resume().catch(() => {});
            } catch {
                audio = null;
            }
        },

        /**
         * A peg knocking the pointer. Each one sounds slightly different, as on a real wheel.
         *
         * The audio clock stands still while the speaker wakes up. Clicks started
         * then would all play at once as one loud bang, so only the first is kept.
         */
        tick() {
            if (audio?.state === 'running' && audio.currentTime !== lastTickAt) {
                lastTickAt = audio.currentTime;
                const source = new AudioBufferSourceNode(audio, { buffer: click, playbackRate: 0.94 + Math.random() * 0.12 });
                source.connect(output);
                source.start();
            }
        },

        win: () => play(WIN_NOTES),
        noPrize: () => play(NO_PRIZE_NOTES),
    };
}

/** A short wooden knock: a burst of noise over a tone, both dying away quickly. */
function buildClick(audio) {
    const buffer = audio.createBuffer(1, Math.ceil(audio.sampleRate * 0.06), audio.sampleRate);
    const samples = buffer.getChannelData(0);

    for (let index = 0; index < samples.length; index++) {
        const time = index / audio.sampleRate;
        const noise = (Math.random() * 2 - 1) * Math.exp(-time * 700);
        const knock = Math.sin(2 * Math.PI * 1150 * time) * Math.exp(-time * 110);

        samples[index] = 0.35 * noise + 0.5 * knock;
    }

    return buffer;
}

function playNote(audio, output, [frequency, start, length, volume]) {
    const startsAt = audio.currentTime + 0.02 + start;
    const oscillator = new OscillatorNode(audio, { type: 'triangle', frequency });
    const gain = new GainNode(audio, { gain: 0 });

    gain.gain.setValueAtTime(0, startsAt);
    gain.gain.linearRampToValueAtTime(volume, startsAt + 0.015);
    gain.gain.exponentialRampToValueAtTime(0.001, startsAt + length);

    oscillator.connect(gain).connect(output);
    oscillator.start(startsAt);
    oscillator.stop(startsAt + length);
}
