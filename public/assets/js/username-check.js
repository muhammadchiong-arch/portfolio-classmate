// Tells people whether a username is free while they type.
for (const input of document.querySelectorAll('[data-username-check]')) {
    const status = document.getElementById(`${input.id}-status`);
    const token = input.form.querySelector('[name="_csrf"]').value;
    const start = input.value;
    let timer;
    let request;

    const say = (message, kind = '') => {
        status.textContent = message;
        status.classList.toggle('is-good', kind === 'good');
        status.classList.toggle('is-bad', kind === 'bad');
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        request?.abort();
        const username = input.value.trim().toLowerCase();
        if (username === '' || username === start) return say('');
        say('Checking');

        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const response = await fetch(input.dataset.usernameCheck, {
                    method: 'POST',
                    body: new URLSearchParams({ username, _csrf: token }),
                    signal: request.signal,
                });
                const answer = await response.json();
                if (answer.ok === null) say('');
                else say(answer.message, answer.ok ? 'good' : 'bad');
            } catch (error) {
                // The server checks again when the form is sent, so a failed check is not a problem.
                if (error.name !== 'AbortError') say('');
            }
        }, 400);
    });
}
