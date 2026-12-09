import { BrowserMultiFormatReader } from '@zxing/browser';

document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('sirkulasi-camera-dialog');
    const video = document.getElementById('sirkulasi-camera-video');
    const status = document.getElementById('sirkulasi-camera-status');
    const buttons = document.querySelectorAll('[data-camera-scan]');

    if (!dialog || !video || !status || !buttons.length) return;

    const reader = new BrowserMultiFormatReader();
    let activeControls = null;
    let activeInput = null;
    let runId = 0;

    if (navigator.mediaDevices?.getUserMedia) {
        buttons.forEach((button) => { button.style.display = ''; });
    }

    function stopCamera() {
        runId += 1;
        activeControls?.stop();
        activeControls = null;
        video.srcObject = null;
    }

    document.getElementById('sirkulasi-camera-close')?.addEventListener('click', () => {
        dialog.close();
    });
    dialog.addEventListener('close', stopCamera);

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia) {
                status.textContent = 'Browser tidak menyediakan akses kamera. Gunakan scanner USB.';
                return;
            }

            activeInput = document.getElementById(button.dataset.cameraScan);
            if (!activeInput) return;

            dialog.showModal();
            status.textContent = 'Meminta akses kamera…';
            const currentRun = ++runId;

            try {
                const controls = await reader.decodeFromVideoDevice(undefined, video, (result, _error, scanControls) => {
                    if (!result || currentRun !== runId || !dialog.open) return;

                    activeInput.value = result.getText().trim();
                    status.textContent = 'Kode terbaca. Memuat hasil…';
                    scanControls?.stop();
                    activeControls = null;

                    const form = activeInput.form;
                    dialog.close();
                    form?.requestSubmit();
                });

                if (currentRun !== runId || !dialog.open) {
                    controls.stop();
                    return;
                }

                activeControls = controls;
                status.textContent = 'Arahkan kamera ke QR atau barcode sampai kode terbaca.';
            } catch (error) {
                if (dialog.open) {
                    const message = error?.name === 'NotAllowedError'
                        ? 'Akses kamera ditolak. Izinkan kamera untuk situs ini, lalu coba lagi.'
                        : error?.name === 'NotFoundError'
                            ? 'Kamera tidak ditemukan. Periksa perangkat atau gunakan scanner USB.'
                            : (error?.message || 'Kamera tidak dapat dibuka. Gunakan scanner USB.');
                    status.textContent = message;
                }
                stopCamera();
            }
        });
    });
});
