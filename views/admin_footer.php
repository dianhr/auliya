    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Konfirmasi sebelum menghapus data
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Lazy loading untuk gambar
        if ('loading' in HTMLImageElement.prototype) {
            const images = document.querySelectorAll('img[loading="lazy"]');
            images.forEach(img => {
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                }
            });
        } else {
            // Fallback untuk browser yang tidak support lazy loading
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js';
            document.body.appendChild(script);
        }

        const installButton = document.getElementById('installPwaButton');
        let installPromptEvent;

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('admin-service-worker.js', { scope: './admin2021.php' })
                .catch(error => console.error('Service worker admin gagal didaftarkan:', error));
        }

        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            installPromptEvent = event;
            installButton.hidden = false;
        });

        installButton.addEventListener('click', async () => {
            if (!installPromptEvent) return;

            const promptEvent = installPromptEvent;
            installPromptEvent = null;
            await promptEvent.prompt();
            await promptEvent.userChoice;
            installButton.hidden = true;
        });

        window.addEventListener('appinstalled', () => {
            installButton.hidden = true;
            installPromptEvent = null;
        });
    </script>
</body>
</html>