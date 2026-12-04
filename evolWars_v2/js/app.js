document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.api) return;
    event.preventDefault();

    let status = form.querySelector('[role="status"]');
    if (!status) {
        status = document.createElement('p');
        status.setAttribute('role', 'status');
        form.prepend(status);
    }
    const submit = event.submitter;
    if (submit) submit.disabled = true;
    status.textContent = 'Saving…';
    try {
        const response = await fetch(form.dataset.api, {
            method: 'POST',
            body: new URLSearchParams(new FormData(form)),
            headers: { Accept: 'text/plain' }
        });
        const result = (await response.text()).trim();
        if (response.ok && (result === '1' || result === 'true')) {
            window.location.assign(form.dataset.next || '/home');
            return;
        }
        status.textContent = form.dataset.api === '/api/auth/login' ? 'Unable to sign in.' :
            result === '2' ? 'That name already exists.' : 'Unable to save. Check the form and try again.';
    } catch {
        status.textContent = 'Connection failed. Try again.';
    } finally {
        if (submit) submit.disabled = false;
    }
});

const changelog = document.querySelector('#changelog');
changelog?.addEventListener('click', async (event) => {
    event.preventDefault();
    const dialog = document.querySelector('#changelog-dialog');
    const content = dialog.querySelector('[data-changelog]');
    content.textContent = 'Loading…';
    if (!dialog.open) dialog.showModal();
    try {
        const response = await fetch(changelog.href);
        if (!response.ok) throw new Error('Changelog unavailable');
        content.textContent = await response.text();
    } catch {
        content.textContent = 'Changelog unavailable.';
    }
});

for (const picker of document.querySelectorAll('[data-location-picker]')) {
    const selects = [...picker.querySelectorAll('select[data-master]')];
    const value = picker.querySelector('[data-location-value]');
    const status = picker.querySelector('[data-location-status]');
    let pending;

    async function populate(start, initial = false) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        status.textContent = '';
        for (const select of selects.slice(start)) {
            select.disabled = true;
            select.replaceChildren(new Option('Seleccionar', ''));
        }
        try {
            for (let index = start; index < selects.length; index++) {
                const select = selects[index];
                const parent = selects[index - 1]?.value;
                if (index && !parent) break;
                const params = new URLSearchParams({type: select.dataset.master});
                if (parent) params.set('parent', parent);
                const result = await fetch('/api/masters/children?' + params, {signal: controller.signal});
                if (!result.ok) throw new Error('Unable to load locations');
                const options = await result.json();
                if (controller.signal.aborted) return;
                for (const item of options) select.add(new Option(item.label, item.id));
                select.disabled = options.length === 0;
                if (!initial) break;
                select.value = select.dataset.selected || (index === 0
                    ? String(options.find(item => item.code === 'ES')?.id ?? '') : '');
            }
            if (!initial || (!picker.dataset.existing && !picker.querySelector('legend + p'))) {
                value.value = selects.map(select => select.value).filter(Boolean).at(-1) || (initial ? '' : '0');
            }
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'No se pudo cargar el catálogo de ubicaciones.';
        }
    }

    selects.forEach((select, index) => {
        select.addEventListener('change', () => {
            value.value = selects.slice(0, index + 1).map(item => item.value).filter(Boolean).at(-1) || '0';
            populate(index + 1);
        });
    });
    populate(0, true);
}

document.addEventListener('submit', event => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    const root = document.documentElement;
    root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('ew-theme', root.dataset.bsTheme); } catch {}
});

document.addEventListener('click', event => {
    const row = event.target.closest('tr[data-row-url]');
    if (row && !event.target.closest('a,button,input,select,textarea,form,label')) {
        window.location.assign(row.dataset.rowUrl);
    }
});
