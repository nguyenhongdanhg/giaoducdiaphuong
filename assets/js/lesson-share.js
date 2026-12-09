(() => {
    const trigger = document.querySelector('[data-lesson-share]');
    const dialog = document.getElementById('lessonShareDialog');
    if (!trigger || !dialog) return;

    const url = new URL(dialog.dataset.url, location.origin).href;
    const title = dialog.dataset.title;
    const destinations = {
        facebook: ['https://www.facebook.com/sharer/sharer.php', {u: url}],
        zalo: ['https://zalo.me/share', {url}],
        threads: ['https://www.threads.com/intent/post', {text: title, url}],
        x: ['https://x.com/intent/tweet', {text: title, url}],
    };
    for (const link of dialog.querySelectorAll('[data-share-network]')) {
        const [endpoint, params] = destinations[link.dataset.shareNetwork];
        link.href = endpoint + '?' + new URLSearchParams(params);
    }

    const field = dialog.querySelector('[data-share-url]');
    const status = dialog.querySelector('[data-share-status]');
    const native = dialog.querySelector('[data-share-native]');
    field.value = url;
    native.hidden = typeof navigator.share !== 'function';

    trigger.addEventListener('click', () => {
        field.hidden = true;
        status.textContent = '';
        dialog.showModal();
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });

    function showLink() {
        field.hidden = false;
        field.focus();
        field.select();
        status.textContent = 'Bạn có thể sao chép liên kết trong ô trên.';
    }

    dialog.querySelector('[data-share-copy]').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(url);
            status.textContent = 'Đã sao chép liên kết bài học.';
        } catch {
            showLink();
        }
    });
    native.addEventListener('click', async () => {
        try {
            await navigator.share({title, url});
        } catch (error) {
            if (error.name !== 'AbortError') showLink();
        }
    });
})();
