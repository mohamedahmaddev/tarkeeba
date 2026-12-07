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

// Repeatable component rows on the publish form.
(function () {
    document.addEventListener('click', function (event) {
        const add = event.target.closest('[data-add-component]');
        if (!add) return;
        const table = document.querySelector('#components-table tbody');
        if (!table) return;
        const index = table.querySelectorAll('tr').length;
        const first = table.querySelector('tr');
        if (!first) return;
        const clone = first.cloneNode(true);
        clone.querySelectorAll('[name]').forEach(function (input) {
            input.name = input.name.replace(/components\[\d+\]/, 'components[' + index + ']');
            if (input.tagName !== 'SELECT') input.value = '';
        });
        table.appendChild(clone);
    });

    // Warn when a new oil name looks like one that already exists.
    const input = document.querySelector('[data-lookup-oils]');
    const box = document.getElementById('oil-lookup');
    if (input && box) {
        let timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            const value = input.value.trim();
            if (value.length < 3) { box.textContent = ''; return; }
            timer = setTimeout(function () {
                fetch('/lookup/oils?q=' + encodeURIComponent(value), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.results || !data.results.length) { box.textContent = ''; return; }
                        box.innerHTML = data.results.map(function (row) {
                            return '<a href="' + row.url + '">' + row.name + '</a>';
                        }).join(' · ');
                    })
                    .catch(function () {});
            }, 350);
        });
    }
})();

// Votes: submit in place so the page does not jump.
(function () {
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('[data-vote-form]');
        if (!form || !window.fetch) return;

        event.preventDefault();
        const box = form.closest('[data-vote-box]');
        const button = event.submitter;
        const value = button ? button.value : '1';

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ value: Number(value) }),
            credentials: 'same-origin',
        })
            .then(function (response) {
                if (!response.ok) throw new Error('vote failed');
                return response.json();
            })
            .then(function (data) {
                if (!box) return;
                const count = box.querySelector('[data-vote-count]');
                if (count) count.textContent = data.count;
                box.querySelectorAll('.vote-btn').forEach(function (btn) {
                    btn.classList.toggle('is-on', Number(btn.value) === Number(data.value));
                });
            })
            .catch(function () {
                form.submit();
            });
    });
})();

// Theme toggle: the choice is remembered in localStorage and in a cookie, so
// the server renders the right theme on the next visit and nothing flashes.
(function () {
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var root = document.documentElement;
            var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('tarkeeba-theme', next); } catch (error) {}
            document.cookie = 'theme=' + next + ';path=/;max-age=31536000;samesite=lax';
        });
    });
})();
