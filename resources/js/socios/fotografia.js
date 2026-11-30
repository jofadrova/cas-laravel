export function iniciarFotografia() {
    const input = document.getElementById('foto');
    const preview = document.getElementById('preview');
    if (!input || !preview) return;
    const placeholder = document.getElementById('fotoVacia');
    const remove = document.getElementById('quitarFoto');
    const selected = document.getElementById('fotoSeleccionada');
    const original = preview.getAttribute('src');
    let objectUrl;
    function update() {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        const file = input.files[0];
        if (file) {
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
        } else if (original) preview.src = original;
        else preview.removeAttribute('src');
        preview.classList.toggle('d-none', !file && !original);
        placeholder?.classList.toggle('d-none', Boolean(file));
        remove?.classList.toggle('d-none', !file);
        if (selected) selected.value = file ? '1' : '0';
    }
    input.addEventListener('change', update);
    remove?.addEventListener('click', () => { input.value = ''; update(); });
    document.addEventListener('livewire:navigating', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
    }, { once: true });
}
