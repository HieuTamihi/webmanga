// Trang quản trị: gửi form ngầm, nhập thiếu thì báo lỗi ngay tại ô đó và giữ nguyên mọi thứ đã nhập, kể cả file đã chọn
document.querySelectorAll('form[data-keep]').forEach((form) => {
    const button = form.querySelector('[type="submit"]');
    const label = button.textContent;
    const ready = () => { button.disabled = false; button.textContent = label; };

    const showError = (key, message) => {
        const name = key.split('.')[0];
        const field = form.querySelector(`[name="${name}"], [name="${name}[]"]`);
        const error = document.createElement('p');
        error.className = 'form-error text-red-600 text-sm';
        error.setAttribute('role', 'alert');
        error.textContent = message;
        const box = field?.closest('div');
        if (!box) button.before(error);
        else if (box.classList.contains('grid')) box.after(error);
        else box.append(error);
        return field;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        form.querySelectorAll('.text-red-600').forEach((error) => error.remove());
        const body = new FormData(form);
        button.disabled = true;
        button.textContent = 'Đang lưu…';
        let message = 'Mất kết nối tới máy chủ. Những gì bạn nhập vẫn còn, hãy bấm lưu lại.';
        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json', 'X-Keep-Form': '1' } });
            const json = await response.json().catch(() => ({}));
            if (response.ok && json.redirect) {
                location.assign(json.redirect);
                return;
            }
            if (response.status === 422 && json.errors) {
                const fields = Object.entries(json.errors).map(([key, messages]) => showError(key, messages[0]));
                const first = fields.find(Boolean);
                first?.focus({ preventScroll: true });
                (first?.closest('div') || button).scrollIntoView({ block: 'center', behavior: 'smooth' });
                return ready();
            }
            message = response.status === 401 || response.status === 419
                ? 'Phiên đăng nhập đã hết. Hãy mở trang quản trị ở thẻ khác, đăng nhập lại, rồi chép nội dung sang.'
                : response.status === 413 ? 'File quá nặng so với giới hạn của máy chủ.' : `Máy chủ báo lỗi ${response.status}, chưa lưu được.`;
        } catch { /* mất mạng */ }
        showError('', message);
        ready();
    });
    addEventListener('pageshow', ready);
});
