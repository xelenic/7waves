const photo = document.getElementById('photo');
const shareButton = document.getElementById('share');

// Phones only open the share sheet straight after a tap, so fetch the file beforehand.
const response = await fetch(photo.src).catch(() => null);

if (response?.ok) {
    const file = new File([await response.blob()], photo.dataset.filename, { type: 'image/jpeg' });
    const shareData = { files: [file], text: '#sevenwaves' };

    if (navigator.canShare?.(shareData)) {
        shareButton.hidden = false;
        shareButton.addEventListener('click', () => navigator.share(shareData).catch(() => {}));
    }
}
