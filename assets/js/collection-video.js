(() => {
    const dialog = document.querySelector('#collectionVideo');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const stage = dialog.querySelector('[data-video-stage]');
    const heading = dialog.querySelector('#collectionVideoTitle');
    const source = dialog.querySelector('[data-video-source]');
    const fullscreen = dialog.querySelector('[data-video-fullscreen]');
    let opener;

    document.querySelector('.gal-grid').addEventListener('click', (event) => {
        const link = event.target.closest('[data-video-id]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();

        opener = link;
        heading.textContent = link.querySelector('.gal-video-title').textContent;
        source.href = link.href;

        const player = document.createElement('iframe');
        player.title = heading.textContent;
        player.referrerPolicy = 'strict-origin-when-cross-origin';
        player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        player.allowFullscreen = true;
        player.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(link.dataset.videoId) + '?autoplay=1&playsinline=1';
        stage.replaceChildren(player);
        dialog.showModal();
    });

    if (document.fullscreenEnabled && typeof stage.requestFullscreen === 'function') {
        fullscreen.hidden = false;
        fullscreen.addEventListener('click', () => {
            stage.requestFullscreen().catch(() => {
                stage.querySelector('iframe')?.focus();
            });
        });
    }

    dialog.querySelector('[data-video-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        stage.replaceChildren();
        opener?.focus();
    });
})();
