// Trang quản trị: tải nhiều chương từ một thư mục ảnh
(() => {
    const box = document.getElementById('uploader');
    const folder = document.getElementById('folder');
    const note = document.getElementById('note');
    const review = document.getElementById('review');
    const rows = document.getElementById('rows');
    const progress = document.getElementById('progress');
    const button = document.getElementById('upload');
    const existing = new Set(JSON.parse(box.dataset.existing));
    const MAX_SIZE = 20 * 1024 * 1024;
    const PARALLEL = 3;
    let chapters = [];
    let running = false;

    const compare = new Intl.Collator('vi', { numeric: true, sensitivity: 'base' }).compare;
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    // "Chương 12 - Khởi đầu" => số 12, tiêu đề "Khởi đầu"
    const parseFolder = (name) => {
        const text = name.normalize('NFC');
        const match = text.match(/(?:chapter|chương|chuong|chap|ch)[\s._#-]*(\d+)([.,]\d+)?/i) || text.match(/^[\s._#-]*(\d+)([.,]\d+)?/);
        if (match) {
            // Chương lẻ như 10.5 không lưu được, để trống cho người dùng tự đặt số
            return match[2] ? { number: '', title: '' } : {
                number: Number(match[1]) || '',
                title: text.slice(match.index + match[0].length).replace(/^[\s._:–-]+/, '').trim(),
            };
        }
        const any = text.match(/\d+/);
        return { number: any ? Number(any[0]) || '' : '', title: '' };
    };

    const cell = (row, content) => {
        const td = row.insertCell();
        td.append(content);
        return td;
    };
    const input = (type, value, label) => {
        const element = document.createElement('input');
        element.type = type;
        element.value = value;
        element.setAttribute('aria-label', label);
        return element;
    };

    const check = () => {
        if (running) return;
        const count = {};
        const pending = chapters.filter((chapter) => !chapter.done);
        chapters.forEach((chapter) => { count[chapter.number.value] = (count[chapter.number.value] || 0) + 1; });
        let ready = 0;
        pending.forEach((chapter) => {
            const number = Number(chapter.number.value);
            const exists = existing.has(number) && !chapter.id;
            chapter.replaceLabel.style.display = exists ? '' : 'none';
            chapter.ready = false;
            if (!Number.isInteger(number) || number < 1) chapter.status.textContent = 'Hãy nhập số chương';
            else if (count[chapter.number.value] > 1) chapter.status.textContent = 'Trùng số chương';
            else if (exists && !chapter.replace.checked) chapter.status.textContent = 'Đã có, sẽ bỏ qua';
            else {
                chapter.ready = true;
                ready++;
                chapter.status.textContent = chapter.error || 'Sẵn sàng';
            }
        });
        button.disabled = !ready;
        button.textContent = pending.some((chapter) => chapter.error) ? 'Tải lại phần bị lỗi' : `Tải lên ${ready} chương`;
        button.hidden = !pending.length;
    };

    folder.addEventListener('change', () => {
        const groups = new Map();
        let skipped = 0;
        [...folder.files].forEach((file) => {
            const parts = file.webkitRelativePath.split('/');
            if (!/\.(jpe?g|png|webp|gif)$/i.test(file.name) || file.name.startsWith('.') || file.size > MAX_SIZE) {
                skipped++;
                return;
            }
            const path = parts.slice(0, -1).join('/');
            groups.set(path, [...(groups.get(path) || []), file]);
        });

        rows.replaceChildren();
        chapters = [...groups].sort((a, b) => compare(a[0], b[0])).map(([path, files]) => {
            const name = path.split('/').pop();
            const guess = parseFolder(name);
            const row = rows.insertRow();
            const chapter = {
                files: files.sort((a, b) => compare(a.name, b.name)),
                sent: new Set(),
                number: input('number', guess.number, `Số chương của thư mục ${name}`),
                title: input('text', guess.title, `Tiêu đề của thư mục ${name}`),
                status: document.createElement('span'),
                replace: document.createElement('input'),
                replaceLabel: document.createElement('label'),
            };
            chapter.number.min = 1;
            chapter.title.maxLength = 255;
            chapter.replace.type = 'checkbox';
            chapter.replaceLabel.className = 'block text-sm';
            chapter.replaceLabel.append(chapter.replace, ' Thay ảnh cũ');
            chapter.number.addEventListener('input', check);
            chapter.replace.addEventListener('change', check);
            cell(row, name);
            cell(row, chapter.number);
            cell(row, chapter.title);
            cell(row, String(files.length));
            cell(row, chapter.status).append(chapter.replaceLabel);
            return chapter;
        });
        review.hidden = !chapters.length;
        progress.hidden = true;
        note.textContent = !chapters.length ? 'Thư mục này không có ảnh nào (jpg, png, webp, gif).'
            : skipped ? `Bỏ qua ${skipped} file không phải ảnh hoặc nặng hơn 20 MB.` : '';
        check();
    });

    const send = async (url, data) => {
        const body = new FormData();
        Object.entries(data).forEach(([key, value]) => body.append(key, value));
        for (let attempt = 1; ; attempt++) {
            let message = 'Mất kết nối tới máy chủ';
            let retry = true;
            try {
                const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': box.dataset.token } });
                const json = await response.json().catch(() => ({}));
                if (response.ok) return json;
                message = response.status === 419 || response.status === 401 ? 'Phiên đăng nhập đã hết, hãy tải lại trang' : json.message || `Lỗi ${response.status}`;
                retry = response.status >= 500 || response.status === 429;
            } catch { /* mất mạng: thử lại */ }
            if (!retry || attempt === 3) throw new Error(message);
            await wait(1500 * attempt);
        }
    };

    const uploadChapter = async (chapter, onSent) => {
        const total = chapter.files.length;
        const show = () => { chapter.status.textContent = `Đang tải ${chapter.sent.size}/${total}`; };
        chapter.error = '';
        show();
        if (!chapter.id) {
            const started = await send(box.dataset.startUrl, { number: chapter.number.value, title: chapter.title.value, replace: chapter.replace.checked ? 1 : 0 });
            chapter.id = started.id;
        }
        const url = `${box.dataset.startUrl}/${chapter.id}`;
        const queue = chapter.files.map((file, index) => ({ file, index })).filter(({ index }) => !chapter.sent.has(index));
        let failure = null;
        await Promise.all(Array.from({ length: PARALLEL }, async () => {
            while (queue.length && !failure) {
                const { file, index } = queue.shift();
                try {
                    await send(`${url}/pages`, { page_number: index + 1, image: file });
                    chapter.sent.add(index);
                    onSent();
                    show();
                } catch (error) {
                    failure = new Error(`${file.name}: ${error.message}`);
                }
            }
        }));
        if (failure) throw failure;
        await send(`${url}/finish`, { total });
        chapter.done = true;
        existing.add(Number(chapter.number.value));
        chapter.status.textContent = `Xong, ${total} ảnh`;
    };

    button.addEventListener('click', async () => {
        const list = chapters.filter((chapter) => chapter.ready && !chapter.done);
        running = true;
        button.disabled = folder.disabled = true;
        button.textContent = 'Đang tải lên…';
        list.forEach((chapter) => { chapter.number.disabled = chapter.title.disabled = chapter.replace.disabled = true; });
        progress.hidden = false;
        progress.max = list.reduce((sum, chapter) => sum + chapter.files.length, 0);
        progress.value = list.reduce((sum, chapter) => sum + chapter.sent.size, 0);
        for (const chapter of list) {
            try {
                await uploadChapter(chapter, () => { progress.value++; });
            } catch (error) {
                chapter.error = `Lỗi: ${error.message}`;
                // Chương chưa tạo được thì cho sửa lại số
                if (!chapter.id) chapter.number.disabled = chapter.title.disabled = chapter.replace.disabled = false;
            }
        }
        running = false;
        folder.disabled = false;
        const failed = list.filter((chapter) => !chapter.done).length;
        note.textContent = failed ? `Còn ${failed} chương chưa tải xong. Xem lỗi trong bảng rồi bấm tải lại.` : `Đã tải xong ${list.length} chương.`;
        check();
    });

    addEventListener('beforeunload', (event) => { if (running) event.preventDefault(); });
})();
