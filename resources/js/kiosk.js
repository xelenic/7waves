import { createDetailsForm } from './kiosk/details';
import { framePhoto } from './kiosk/frame';
import { post } from './kiosk/post';
import { createScreens } from './kiosk/screens';
import { createTree } from './kiosk/tree';

const kiosk = document.getElementById('kiosk');
const camera = document.getElementById('camera');
const countdown = document.getElementById('countdown');
const cameraError = document.getElementById('camera-error');
const takePhotoButton = document.getElementById('take-photo');
const photoCapture = document.getElementById('photo-capture');
const photoResult = document.getElementById('photo-result');
const photoPreview = document.getElementById('photo-preview');
const photoQr = document.getElementById('photo-qr');
const photoStatus = document.getElementById('photo-status');

const tree = createTree(document.getElementById('tree'));

let photoUploadUrl = null;
let cameraStream = null;

const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

/** Scanning QR codes takes longer, so those screens wait longer. */
const screens = createScreens(kiosk, { details: 60, photo: 90, follow: 120, done: 20 }, (screen) => {
    stopCamera();

    if (screen === 'welcome') {
        forgetGuest();
    } else if (screen === 'details') {
        details.focus();
    } else if (screen === 'photo') {
        startCamera();
    } else if (screen === 'done') {
        document.getElementById('guest-name').textContent = details.guestName();
        tree.celebrate();
    }
});

const details = createDetailsForm(screens, kiosk.dataset.entriesUrl, (entry) => {
    photoUploadUrl = entry.photo_upload_url;
    screens.go('photo');
});

function forgetGuest() {
    details.clear();
    photoUploadUrl = null;
    URL.revokeObjectURL(photoPreview.src);
    photoPreview.removeAttribute('src');
    photoQr.replaceChildren();
    document.getElementById('guest-name').textContent = '';
}

/* Photo */

async function startCamera() {
    const currentVisit = screens.visit;
    photoCapture.hidden = false;
    photoResult.hidden = true;
    countdown.hidden = true;
    cameraError.hidden = true;
    takePhotoButton.disabled = true;

    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 1920 }, height: { ideal: 1080 } },
        });

        if (currentVisit !== screens.visit) {
            stream.getTracks().forEach((track) => track.stop());
            return;
        }

        cameraStream = stream;
        camera.srcObject = stream;
        await camera.play();
        takePhotoButton.disabled = false;
    } catch (error) {
        if (currentVisit === screens.visit) {
            console.error('Camera unavailable', error);
            cameraError.hidden = false;
        }
    }
}

function stopCamera() {
    cameraStream?.getTracks().forEach((track) => track.stop());
    cameraStream = null;
    camera.srcObject = null;
}

takePhotoButton.addEventListener('click', async () => {
    const currentVisit = screens.visit;
    takePhotoButton.disabled = true;
    countdown.hidden = false;

    for (const number of [3, 2, 1]) {
        countdown.textContent = number;
        await wait(1000);

        if (currentVisit !== screens.visit) {
            return;
        }
    }

    countdown.hidden = true;

    try {
        const photo = await framePhoto(camera);

        if (currentVisit !== screens.visit) {
            return;
        }

        stopCamera();
        photoPreview.src = URL.createObjectURL(photo);
        photoQr.replaceChildren();
        photoQr.hidden = true;
        photoStatus.textContent = 'Saving your photo';
        photoCapture.hidden = true;
        photoResult.hidden = false;
        screens.stayAwake();

        await uploadPhoto(photo, currentVisit);
    } catch (error) {
        if (currentVisit === screens.visit) {
            console.error('Photo failed', error);
            cameraError.hidden = false;
        }
    }
});

async function uploadPhoto(photo, currentVisit) {
    const body = new FormData();
    body.append('photo', photo, 'photo.jpg');

    try {
        const { qr } = await post(photoUploadUrl, body);

        if (currentVisit === screens.visit) {
            photoQr.innerHTML = qr;
            photoQr.hidden = false;
            photoStatus.textContent = 'Scan to save your photo';
        }
    } catch (error) {
        if (currentVisit === screens.visit) {
            console.error('Photo upload failed', error);
            photoStatus.textContent = 'We could not save this photo. Tap Retake to try again.';
        }
    }
}

document.getElementById('retake-photo').addEventListener('click', () => screens.go('photo'));
