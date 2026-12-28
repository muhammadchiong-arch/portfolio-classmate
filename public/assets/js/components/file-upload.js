// Shows the chosen file and catches wrong types and sizes early.
// The server checks everything again, because these checks are easy to skip.
const megabytes = (bytes) => `${(bytes / 1048576).toFixed(1)} MB`;

for (const input of document.querySelectorAll('.upload__input')) {
    const box = input.closest('.upload');
    const name = box.querySelector('[data-upload-name]');
    const detail = box.querySelector('[data-upload-detail]');
    const preview = box.querySelector('.upload__preview');
    const error = document.getElementById(`${input.id}-error`);
    const start = { name: name.textContent, detail: detail.textContent, preview: [...preview.childNodes] };
    let address = null;

    const reset = () => {
        if (address) URL.revokeObjectURL(address);
        address = null;
        name.textContent = start.name;
        detail.textContent = start.detail;
        preview.replaceChildren(...start.preview);
    };
    const fail = (message) => {
        error.querySelector('span').textContent = message;
        error.hidden = !message;
        input.toggleAttribute('aria-invalid', Boolean(message));
        if (message) input.setAttribute('aria-invalid', 'true');
        input.closest('.field').classList.toggle('has-error', Boolean(message));
    };

    input.addEventListener('change', () => {
        reset();
        fail('');
        const files = [...input.files];
        if (!files.length) return;

        const allowed = input.accept.split(',').map((type) => type.trim().toLowerCase());
        const max = Number(input.dataset.maxMb);
        const wrong = files.find((file) => !allowed.some((type) => file.type === type || (type.startsWith('.') && file.name.toLowerCase().endsWith(type))));
        const large = files.find((file) => file.size > max * 1048576);
        if (wrong || large) {
            input.value = '';
            fail(wrong
                ? `${wrong.name} is not a type we accept. Choose a different file.`
                : `${large.name} is ${megabytes(large.size)}. Choose a file under ${max} MB.`);
            return;
        }

        name.textContent = files.length === 1 ? files[0].name : `${files.length} files chosen`;
        detail.textContent = megabytes(files.reduce((sum, file) => sum + file.size, 0));
        if (files.length === 1 && files[0].type.startsWith('image/')) {
            address = URL.createObjectURL(files[0]);
            const image = new Image(64, 64);
            image.alt = '';
            image.src = address;
            preview.replaceChildren(image);
        }
    });

    box.addEventListener('dragenter', () => box.classList.add('is-dragging'));
    for (const type of ['dragleave', 'drop']) box.addEventListener(type, () => box.classList.remove('is-dragging'));
}
