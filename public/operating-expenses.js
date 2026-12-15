$(document).on('input', '[data-rupiah-input]', function () {
    const digitsBeforeCursor = this.value.slice(0, this.selectionStart).replace(/[^0-9]/g, '').length;
    const digits = this.value.replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
    this.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    let cursor = 0;
    let seenDigits = 0;
    while (cursor < this.value.length && seenDigits < digitsBeforeCursor) {
        if (/[0-9]/.test(this.value[cursor])) {
            seenDigits++;
        }
        cursor++;
    }
    this.setSelectionRange(cursor, cursor);
});

document.addEventListener('formdata', (event) => {
    event.target.querySelectorAll('[data-rupiah-input][name]').forEach((input) => {
        event.formData.set(input.name, input.value.replace(/[^0-9]/g, ''));
    });
}, true);
