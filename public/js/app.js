document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('downloadForm');
    const loading = document.getElementById('loading');
    const message = document.getElementById('message');
    const gallery = document.getElementById('imageGallery');
    const submitBtn = document.getElementById('submitBtn');

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const url = document.getElementById('url').value;
        const minWidth = document.getElementById('minWidth').value;
        const minHeight = document.getElementById('minHeight').value;
        const text = document.getElementById('text').value;

        submitBtn.disabled = true;
        loading.style.display = 'block';
        message.textContent = '';
        message.className = 'message';

        try {
            const response = await fetch('/download-images', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    url: url,
                    minWidth: parseInt(minWidth),
                    minHeight: parseInt(minHeight),
                    text: text
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                message.textContent = data.message;
                message.className = 'message success';

                if (data.images && data.images.length > 0) {
                    data.images.forEach(imagePath => {
                        addImageToGallery(imagePath);
                    });
                }
            } else {
                message.textContent = data.error || 'An error occurred';
                message.className = 'message error';
            }
        } catch (error) {
            message.textContent = 'Network error: ' + error.message;
            message.className = 'message error';
        } finally {
            loading.style.display = 'none';
            submitBtn.disabled = false;
        }
    });

    function addImageToGallery(imagePath) {
        const imageItem = document.createElement('div');
        imageItem.className = 'image-item';

        const img = document.createElement('img');
        img.src = imagePath;
        img.alt = 'Processed image';

        imageItem.appendChild(img);
        gallery.insertBefore(imageItem, gallery.firstChild);
    }
});
