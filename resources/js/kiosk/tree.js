const TAU = Math.PI * 2;
const FRAME_MS = 1000 / 30;
const WARM = '255, 206, 120';
const CREAM = '255, 244, 214';
const BERRY = '255, 84, 84';
const PINE = '96, 190, 130';

/**
 * Draw a slowly turning Christmas tree made of lights.
 *
 * Glows are drawn once and stamped, so it stays smooth on modest kiosk hardware.
 */
export function createTree(canvas) {
    const context = canvas.getContext('2d');
    const sprites = Object.fromEntries([WARM, CREAM, BERRY, PINE].map((color) => [color, glow(color)]));
    const lights = [...needles(), ...garland()];
    const isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let sparks = [];
    let lastFrame = 0;

    const resize = () => {
        canvas.width = canvas.clientWidth;
        canvas.height = canvas.clientHeight;
        render(performance.now());
    };

    const render = (time) => {
        const { width, height } = canvas;
        const treeHeight = height * 0.8;
        const top = height * 0.12;
        const radius = Math.min(width * 0.36, treeHeight * 0.42);
        const turn = isStill ? 0 : time / 5000;

        const stamp = (color, x, y, size, alpha) => {
            context.globalAlpha = Math.max(0, Math.min(1, alpha));
            context.drawImage(sprites[color], x - size / 2, y - size / 2, size, size);
        };

        context.clearRect(0, 0, width, height);
        context.globalCompositeOperation = 'lighter';

        for (const light of lights) {
            const angle = light.angle + turn;
            const depth = (Math.sin(angle) + 1) / 2;
            const twinkle = isStill ? 1 : 0.75 + 0.25 * Math.sin(time / 400 + light.phase);

            stamp(
                light.color,
                width / 2 + Math.cos(angle) * light.radius * radius,
                top + light.height * treeHeight + Math.sin(angle) * light.radius * radius * 0.16,
                light.size * radius * (0.6 + depth * 0.4),
                light.alpha * (0.25 + depth * 0.75) * twinkle,
            );
        }

        stamp(WARM, width / 2, top, radius * 0.66, 0.9);
        drawStar(context, width / 2, top, radius * 0.13);

        sparks = sparks.filter((spark) => time - spark.start < spark.life);
        for (const spark of sparks) {
            const age = (time - spark.start) / 1000;
            stamp(
                spark.color,
                width / 2 + spark.x * age * radius,
                top + (spark.y * age + 0.9 * age * age) * radius,
                radius * 0.1,
                1 - (time - spark.start) / spark.life,
            );
        }

        context.globalAlpha = 1;
        context.globalCompositeOperation = 'source-over';
    };

    const loop = (time) => {
        if (time - lastFrame >= FRAME_MS) {
            lastFrame = time;
            render(time);
        }
        requestAnimationFrame(loop);
    };

    new ResizeObserver(resize).observe(canvas);

    if (!isStill) {
        requestAnimationFrame(loop);
    }

    return {
        celebrate() {
            if (isStill) {
                return;
            }

            const start = performance.now();
            sparks = Array.from({ length: 90 }, (_, index) => {
                const angle = Math.random() * TAU;
                const speed = 0.5 + Math.random() * 1.6;

                return {
                    start,
                    life: 1400 + Math.random() * 1400,
                    x: Math.cos(angle) * speed,
                    y: Math.sin(angle) * speed - 0.6,
                    color: [WARM, CREAM, BERRY][index % 3],
                };
            });
        },
    };
}

function needles() {
    return Array.from({ length: 700 }, () => {
        const height = Math.sqrt(Math.random());

        return {
            height,
            radius: height * (0.55 + Math.random() * 0.45),
            angle: Math.random() * TAU,
            phase: Math.random() * TAU,
            size: 0.1 + Math.random() * 0.06,
            alpha: 0.7,
            color: PINE,
        };
    });
}

function garland() {
    return Array.from({ length: 300 }, (_, index) => {
        const height = Math.sqrt((index + 6) / 306);
        const isOrnament = index % 9 === 0;

        return {
            height,
            radius: height * 1.02,
            angle: height * TAU * 6.5,
            phase: Math.random() * TAU,
            size: isOrnament ? 0.24 : 0.12,
            alpha: 1,
            color: isOrnament ? (index % 2 ? BERRY : CREAM) : WARM,
        };
    });
}

function glow(color) {
    const size = 64;
    const sprite = document.createElement('canvas');
    sprite.width = sprite.height = size;

    const context = sprite.getContext('2d');
    const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
    gradient.addColorStop(0, `rgba(${color}, 1)`);
    gradient.addColorStop(0.18, `rgba(${color}, 0.85)`);
    gradient.addColorStop(0.4, `rgba(${color}, 0.18)`);
    gradient.addColorStop(1, `rgba(${color}, 0)`);
    context.fillStyle = gradient;
    context.fillRect(0, 0, size, size);

    return sprite;
}

function drawStar(context, x, y, radius) {
    context.globalAlpha = 1;
    context.fillStyle = `rgb(${CREAM})`;
    context.beginPath();

    for (let point = 0; point < 10; point++) {
        const angle = (point / 10) * TAU - Math.PI / 2;
        const distance = point % 2 ? radius * 0.42 : radius;
        context.lineTo(x + Math.cos(angle) * distance, y + Math.sin(angle) * distance);
    }

    context.fill();
}
