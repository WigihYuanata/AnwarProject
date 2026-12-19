// ANWAR shared interactions: image preview, integer order quantities and dynamic order rows.
document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-image-input]');
    if (!input) return;

    const uploader = input.closest('[data-image-uploader]');
    const preview = uploader?.querySelector('[data-image-preview]');
    if (!uploader || !preview) return;

    const file = input.files?.[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        input.value = '';
        return;
    }

    const oldUrl = preview.dataset.objectUrl;
    if (oldUrl) URL.revokeObjectURL(oldUrl);
    const objectUrl = URL.createObjectURL(file);
    preview.src = objectUrl;
    preview.dataset.objectUrl = objectUrl;
    uploader.classList.add('has-image');
});

function normaliseIntegerQuantity(input) {
    const parsed = Number.parseInt(input.value, 10);
    const min = Number.parseInt(input.min || '1', 10);
    input.value = Number.isFinite(parsed) ? String(Math.max(min, parsed)) : String(min);
}

document.addEventListener('click', (event) => {
    const stepButton = event.target.closest('[data-qty-step]');
    if (stepButton) {
        const stepper = stepButton.closest('.qty-stepper');
        const input = stepper?.querySelector('.qty-input');
        if (input) {
            const current = Number.parseInt(input.value || input.min || '1', 10) || 1;
            const delta = Number.parseInt(stepButton.dataset.qtyStep, 10) || 0;
            const min = Number.parseInt(input.min || '1', 10);
            input.value = String(Math.max(min, current + delta));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        return;
    }

    const removeButton = event.target.closest('.remove-order-item');
    if (removeButton) {
        const rows = document.querySelectorAll('#order-items .order-item');
        if (rows.length > 1) removeButton.closest('.order-item')?.remove();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('.qty-input')) normaliseIntegerQuantity(event.target);
});

document.addEventListener('click', (event) => {
    const addButton = event.target.closest('#add-order-item');
    if (!addButton) return;

    const wrap = document.getElementById('order-items');
    const first = wrap?.querySelector('.order-item');
    if (!wrap || !first) return;

    const clone = first.cloneNode(true);
    const nextIndex = Number.parseInt(wrap.dataset.nextIndex || '1', 10);
    clone.querySelectorAll('select, input').forEach((element) => {
        element.name = element.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
        if (element.matches('select')) element.selectedIndex = 0;
        if (element.matches('.qty-input')) element.value = '1';
    });
    clone.querySelectorAll('.remove-order-item').forEach((button) => button.disabled = false);
    wrap.appendChild(clone);
    wrap.dataset.nextIndex = String(nextIndex + 1);
});
