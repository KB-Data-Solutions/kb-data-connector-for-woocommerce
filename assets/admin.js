document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-minox-open]');

    if (opener && !opener.disabled) {
        document.getElementById(opener.dataset.minoxOpen)?.showModal();
    }

    const closer = event.target.closest('[data-minox-close]');

    if (closer) {
        closer.closest('dialog')?.close();
    }
});

document.addEventListener('input', (event) => {
    const input = event.target.closest('[data-minox-confirm]');
    const submit = input?.form?.querySelector('[data-minox-confirm-submit]');

    if (submit) {
        submit.disabled = input.value.trim() !== input.dataset.minoxConfirm;
    }
});
