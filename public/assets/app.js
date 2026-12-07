(function () {
    document.querySelectorAll('[data-share]').forEach(function (button) {
        button.addEventListener('click', async function () {
            var url = button.dataset.url;
            var title = button.dataset.title || document.title;

            try {
                if (navigator.share) {
                    await navigator.share({ title: title, url: url });
                    return;
                }
                await navigator.clipboard.writeText(url);
                var original = button.textContent;
                button.textContent = '✓';
                setTimeout(function () { button.textContent = original; }, 1600);
            } catch (error) {
                window.prompt(title, url);
            }
        });
    });
})();
