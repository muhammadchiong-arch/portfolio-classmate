// The project editor: fills in the address, remembers the open tab, and saves
// gallery changes without reloading, so unsaved text on the page is not lost.
const form = document.getElementById('project-form');
const title = form.elements.title;
const slug = form.elements.slug;

// These forms have a field called "action", which hides form.action. The attribute still works.
const address = (element) => element.getAttribute('action').split('#')[0];

// Suggest an address from the title until the owner types their own.
if (slug.dataset.slug === 'auto' && slug.value === '') {
    let own = false;
    slug.addEventListener('input', () => { own = slug.value !== ''; });
    title.addEventListener('input', () => {
        if (own) return;
        slug.value = title.value.normalize('NFKD').replace(/[\u0300-\u036f'’]/g, '').toLowerCase()
            .replace(/[^a-z0-9]+/g, '-').slice(0, 70).replace(/^-+|-+$/g, '');
    });
}

// Come back to the same tab after saving.
form.addEventListener('submit', () => {
    const open = form.querySelector('[role="tab"][aria-selected="true"]');
    form.setAttribute('action', `${address(form)}#${open?.getAttribute('aria-controls') ?? ''}`);
});

// A line in the error summary can point to a field on another tab.
document.querySelector('[data-error-summary]')?.addEventListener('click', (event) => {
    const field = document.getElementById(event.target.closest('a')?.hash.slice(1));
    const panel = field?.closest('[role="tabpanel"]');
    if (!panel) return;
    event.preventDefault();
    document.getElementById(panel.getAttribute('aria-labelledby')).click();
    field.focus();
});

const galleryForm = document.getElementById('gallery-form');
if (galleryForm) {
    const gallery = document.querySelector('[data-gallery]');
    const input = document.getElementById('images');
    const upload = document.querySelector('button[form="gallery-form"][value="upload"]');
    const error = document.getElementById('images-error');
    const toast = (detail) => document.dispatchEvent(new CustomEvent('toast', { detail }));
    let busy = false;

    const show = (problem) => {
        error.querySelector('span').textContent = problem ?? '';
        error.hidden = !problem;
        error.closest('.field').classList.toggle('has-error', Boolean(problem));
        input.toggleAttribute('aria-invalid', Boolean(problem));
        if (problem) input.setAttribute('aria-invalid', 'true');
    };

    const send = async (action, file) => {
        const data = new FormData(galleryForm);
        data.delete('images[]');
        data.set('do', action);
        if (file) data.set('images[]', file);
        const response = await fetch(address(galleryForm), { method: 'POST', body: data, headers: { 'X-Partial': '1' } });
        if (response.status === 413) return { problem: `${file?.name ?? 'This file'} is larger than the server accepts.` };
        if (response.redirected || !response.headers.get('Content-Type')?.includes('json')) {
            return { problem: 'This did not work. Copy any unsaved text, reload the page, and try again.' };
        }
        return response.json();
    };

    const run = async (action) => {
        if (busy) return;
        const files = action === 'upload' ? [...input.files] : [null];
        if (!files.length) return show('Choose at least one image first.');
        busy = true;
        const icon = document.querySelector('template[data-spinner]').content.firstElementChild.cloneNode(true);
        upload.setAttribute('aria-busy', 'true');
        upload.setAttribute('aria-disabled', 'true');
        upload.prepend(icon);
        show('');
        const label = upload.querySelector('span');
        const text = label.textContent;

        let added = 0;
        let last = {};
        try {
            // One image per request keeps each one under the server's limit.
            for (const [i, file] of files.entries()) {
                if (files.length > 1) label.textContent = `Uploading ${i + 1} of ${files.length}`;
                last = await send(action, file);
                if (last.html !== undefined) gallery.innerHTML = last.html;
                if (last.problem) break;
                added += 1;
            }
        } catch {
            last = { problem: 'The connection was lost. Check it and try again.' };
        }
        label.textContent = text;
        icon.remove();
        upload.removeAttribute('aria-busy');
        upload.removeAttribute('aria-disabled');
        busy = false;

        if (action === 'upload') {
            input.value = '';
            input.dispatchEvent(new Event('change')); // Clears the chosen file name.
            if (added) toast({ text: added === 1 ? 'Image added' : `${added} images added` });
        } else if (last.message) {
            toast({ text: last.message, undo: last.undo ? () => run(`order:${last.undo}`) : undefined });
        }
        if (last.problem) show(files.length > 1 && files[added] ? `${files[added].name}: ${last.problem}` : last.problem);
        return last;
    };

    galleryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const action = event.submitter?.value ?? 'alt';
        await run(action);
        // The pressed button was replaced, so put the focus back where the person was.
        if (action !== 'upload') {
            const same = gallery.querySelector(`button[value="${CSS.escape(action)}"]:not([disabled])`);
            const id = action.split(':')[1];
            (same ?? document.getElementById(`alt-${id}`) ?? document.getElementById('gallery-title')).focus();
        }
    });
}
