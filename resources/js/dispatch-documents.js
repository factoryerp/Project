import html2canvas from 'html2canvas';

const documentElement = document.getElementById('dispatch-document');

if (documentElement) {
    const printButton = document.querySelector('[data-print-document]');
    const saveButton = document.querySelector('[data-save-document]');
    const downloadLink = document.querySelector('[data-download-link]');
    const status = document.querySelector('[data-document-status]');

    printButton?.addEventListener('click', () => window.print());

    saveButton?.addEventListener('click', async () => {
        saveButton.disabled = true;
        status.textContent = 'Preparing JPEG...';

        try {
            const canvas = await html2canvas(documentElement, {
                backgroundColor: '#ffffff',
                scale: 2,
                useCORS: true,
            });
            const response = await fetch(documentElement.dataset.saveUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ image_data: canvas.toDataURL('image/jpeg', 0.94) }),
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(Object.values(result.errors || {}).flat().join(' ') || 'Could not save the JPEG.');
            }

            downloadLink.href = result.download_url;
            downloadLink.download = result.filename;
            downloadLink.hidden = false;
            status.textContent = `Saved ${result.filename}`;
        } catch (error) {
            status.textContent = error.message || 'Could not save the JPEG.';
        } finally {
            saveButton.disabled = false;
        }
    });
}