const WIDTH = 1080;
const HEIGHT = 1350;
const PHOTO = { x: 60, y: 275, width: 960, height: 850 };
const BULBS = ['#ffd27a', '#ff6b61', '#fff1cf', '#7fd39b'];

/**
 * Put the current camera picture inside the Seven Waves Christmas frame.
 *
 * @returns {Promise<Blob>} a 1080 x 1350 JPEG, the tallest size Instagram shows in its feed
 */
export async function framePhoto(video) {
    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const context = canvas.getContext('2d');

    // Copy the picture first, so it matches the moment the countdown ended.
    drawBackground(context);
    context.save();
    context.beginPath();
    context.roundRect(PHOTO.x, PHOTO.y, PHOTO.width, PHOTO.height, 36);
    context.clip();
    drawCover(context, video);
    context.restore();

    context.lineWidth = 8;
    context.strokeStyle = '#e9c77b';
    context.beginPath();
    context.roundRect(PHOTO.x, PHOTO.y, PHOTO.width, PHOTO.height, 36);
    context.stroke();

    const [logo] = await Promise.all([loadImage('/images/logo.png'), document.fonts.load('110px "Great Vibes"'), document.fonts.load('600 38px Figtree')]);

    const logoHeight = 225;
    const logoWidth = (logo.naturalWidth / logo.naturalHeight) * logoHeight;
    context.drawImage(logo, (WIDTH - logoWidth) / 2, 14, logoWidth, logoHeight);

    drawStringLights(context);

    context.textAlign = 'center';
    context.fillStyle = '#e9c77b';
    context.font = '110px "Great Vibes"';
    context.fillText('Merry Christmas', WIDTH / 2, 1240);
    context.fillStyle = '#fdf6e3';
    context.font = '600 38px Figtree';
    context.fillText('#sevenwaves', WIDTH / 2, 1322);

    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('Could not create the photo.'))), 'image/jpeg', 0.9);
    });
}

function drawBackground(context) {
    const gradient = context.createRadialGradient(WIDTH / 2, HEIGHT / 2, 200, WIDTH / 2, HEIGHT / 2, 950);
    gradient.addColorStop(0, '#1d2968');
    gradient.addColorStop(1, '#0a1030');
    context.fillStyle = gradient;
    context.fillRect(0, 0, WIDTH, HEIGHT);
}

function drawCover(context, video) {
    const scale = Math.max(PHOTO.width / video.videoWidth, PHOTO.height / video.videoHeight);
    const width = video.videoWidth * scale;
    const height = video.videoHeight * scale;

    context.drawImage(video, PHOTO.x + (PHOTO.width - width) / 2, PHOTO.y + (PHOTO.height - height) / 2, width, height);
}

function drawStringLights(context) {
    const swags = 4;
    const swagWidth = WIDTH / swags;
    const sag = 46;
    const top = PHOTO.y - 18;

    context.strokeStyle = '#24452f';
    context.lineWidth = 6;
    context.beginPath();
    context.moveTo(0, top);
    for (let swag = 0; swag < swags; swag++) {
        context.quadraticCurveTo((swag + 0.5) * swagWidth, top + sag * 2, (swag + 1) * swagWidth, top);
    }
    context.stroke();

    for (let index = 0; index < swags * 5; index++) {
        const position = (index + 0.5) / 5;
        const along = position % 1;
        const x = position * swagWidth;
        const y = top + sag * 4 * along * (1 - along) + 12;

        context.save();
        context.shadowColor = context.fillStyle = BULBS[index % BULBS.length];
        context.shadowBlur = 30;
        context.beginPath();
        context.ellipse(x, y, 10, 14, 0, 0, Math.PI * 2);
        context.fill();
        context.fill();
        context.restore();
    }
}

function loadImage(source) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(`Could not load ${source}`));
        image.src = source;
    });
}
