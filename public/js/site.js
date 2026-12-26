(() => {
    const root = document.documentElement;
    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

    /* ---------- Sáng / tối ---------- */
    $('#theme-toggle')?.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('theme', root.dataset.theme);
    });

    /* ---------- Menu thể loại ---------- */
    const genreButton = $('#genre-toggle');
    const genrePanel = $('#genre-panel');
    const setGenres = (open) => {
        if (!genreButton) return;
        genrePanel.hidden = !open;
        genreButton.setAttribute('aria-expanded', open);
    };
    genreButton?.addEventListener('click', () => setGenres(genrePanel.hidden));

    /* ---------- Theo dõi truyện và thông báo ---------- */
    // Người đọc không cần tài khoản nên danh sách theo dõi nằm trong trình duyệt:
    // { mã truyện: thời điểm bắt đầu theo dõi (giây), 0 là đã bấm bỏ theo dõi }
    const noticeButton = $('#notice-toggle');
    // Giờ của máy chủ lúc mở trang, vì đồng hồ máy người đọc có thể sai
    const now = Number(noticeButton.dataset.now);
    const readFollows = () => {
        try { return JSON.parse(localStorage.getItem('follows')) || {}; } catch { return {}; }
    };
    const setFollow = (manga, since) => localStorage.setItem('follows', JSON.stringify({ ...readFollows(), [manga]: since }));

    const followButton = $('#follow');
    if (followButton) {
        const { manga } = followButton.dataset;
        const show = () => {
            const following = Boolean(readFollows()[manga]);
            followButton.setAttribute('aria-pressed', following);
            $('span', followButton).textContent = following ? 'Đang theo dõi' : 'Theo dõi';
        };
        followButton.addEventListener('click', () => {
            setFollow(manga, readFollows()[manga] ? 0 : now);
            show();
        });
        show();
    }
    // Đọc chương nào thì tự theo dõi truyện đó, trừ khi người đọc đã bỏ theo dõi
    const readingManga = $('#reader')?.dataset.manga;
    if (readingManga && readFollows()[readingManga] === undefined) setFollow(readingManga, now);

    // Mã các bình luận gửi từ trình duyệt này, để chuông báo khi có người trả lời
    const readComments = () => {
        try { return JSON.parse(localStorage.getItem('myComments')) || []; } catch { return []; }
    };
    const commented = Number($('[data-commented]')?.dataset.commented);
    if (commented && !readComments().includes(commented)) {
        localStorage.setItem('myComments', JSON.stringify([commented, ...readComments()].slice(0, 100)));
    }

    const noticePanel = $('#notice-panel');
    const noticeCount = $('#notice-count');
    let notices = [];

    const noticeItem = (notice, seen) => {
        const item = document.createElement(notice.url ? 'a' : 'div');
        item.className = `notice-item${notice.at > seen ? ' unread' : ''}`;
        if (notice.url) item.href = notice.url;
        const image = document.createElement('img');
        image.alt = '';
        image.loading = 'lazy';
        image.src = notice.cover || notice.icon || noticeButton.dataset.duck;
        if (!notice.cover) image.className = 'notice-duck';
        const text = document.createElement('div');
        const line = document.createElement('p');
        if (notice.title) {
            const title = document.createElement('b');
            title.textContent = notice.title;
            line.append(title, ' ');
        }
        line.append(notice.text);
        const when = document.createElement('small');
        when.textContent = notice.when;
        text.append(line, when);
        item.append(image, text);
        return item;
    };
    const setNotices = (open) => {
        noticePanel.hidden = !open;
        noticeButton.setAttribute('aria-expanded', open);
        if (!open || !notices.length) return;
        // Mở chuông là đã xem; những tin mới vẫn được tô đậm trong lần mở này
        const seen = Number(localStorage.getItem('noticesSeen'));
        $('#notice-list').replaceChildren(...notices.map((notice) => noticeItem(notice, seen)));
        localStorage.setItem('noticesSeen', Math.max(...notices.map((notice) => notice.at), seen));
        noticeCount.hidden = true;
    };
    noticeButton.addEventListener('click', () => {
        setGenres(false);
        setNotices(noticePanel.hidden);
    });
    document.addEventListener('click', (event) => { if (!event.target.closest('#notice-panel, #notice-toggle')) setNotices(false); });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || noticePanel.hidden) return;
        setNotices(false);
        noticeButton.focus();
    });

    (async () => {
        const follows = Object.entries(readFollows()).filter(([, since]) => since).sort((a, b) => b[1] - a[1]).slice(0, 100);
        try {
            const response = await fetch(`${noticeButton.dataset.url}?theo-doi=${follows.map((pair) => pair.join(':')).join(',')}&binh-luan=${readComments().join(',')}`);
            if (!response.ok) return;
            notices = await response.json();
        } catch { return; /* không có mạng thì chuông để trống */ }
        const seen = Number(localStorage.getItem('noticesSeen'));
        const unread = notices.filter((notice) => notice.at > seen).length;
        $('#notice-empty').hidden = notices.length > 0;
        noticeCount.textContent = unread > 9 ? '9+' : unread;
        noticeCount.hidden = !unread;
        noticeButton.setAttribute('aria-label', unread ? `Thông báo, ${unread} tin mới` : 'Thông báo');
        if (!noticePanel.hidden) setNotices(true);
    })();

    /* ---------- Tìm kiếm ---------- */
    const searchInput = $('#search-input');
    const searchResults = $('#search-results');
    let searchTimer;
    let searchRequest = 0;

    const renderResults = (items) => {
        searchResults.replaceChildren();
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'search-empty';
            empty.textContent = 'Không tìm thấy truyện nào';
            searchResults.append(empty);
        }
        items.forEach((item) => {
            const link = document.createElement('a');
            link.className = 'search-item';
            link.href = searchInput.dataset.mangaUrl.replace('__ID__', item.id);
            const cover = document.createElement(item.cover ? 'img' : 'span');
            if (item.cover) {
                cover.src = item.cover;
                cover.alt = '';
            } else {
                cover.className = 'cover-empty';
            }
            const title = document.createElement('span');
            title.textContent = item.title;
            if (item.author) {
                const author = document.createElement('small');
                author.textContent = item.author;
                title.append(author);
            }
            link.append(cover, title);
            searchResults.append(link);
        });
        searchResults.hidden = false;
    };

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const request = ++searchRequest;
        const query = searchInput.value.trim();
        if (query.length < 2) {
            searchResults.hidden = true;
            return;
        }
        searchTimer = setTimeout(async () => {
            try {
                const response = await fetch(`${searchInput.dataset.searchUrl}?q=${encodeURIComponent(query)}`);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const items = await response.json();
                // Bỏ qua kết quả về trễ của từ khoá cũ
                if (request === searchRequest) renderResults(items);
            } catch (error) {
                console.error(error);
            }
        }, 300);
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.search-box')) searchResults.hidden = true;
        if (!event.target.closest('.dropdown')) setGenres(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        searchResults.hidden = true;
        setGenres(false);
    });

    /* ---------- Slide truyện mới nhất ---------- */
    const slider = $('#newest-slider');
    if (slider && window.Swiper) {
        // Từ 6 truyện trở lên thì quay vòng với truyện mới nhất ở giữa, ít hơn thì xếp hàng bình thường.
        // Không dùng loop của Swiper: nó chuyển thẻ qua lại trong trang giữa lúc đang chạy nên bị khựng và bỏ qua
        // cú bấm. Ở đây nhân sẵn danh sách thành nhiều lượt giống nhau, rồi dịch nguyên một lượt khi ra gần mép.
        const slides = $$('.swiper-slide', slider);
        const total = slides.length;
        const carousel = total >= 6;
        // Mỗi bên dư ít nhất 12 truyện: đủ cho một lần kéo dài cộng thêm đà trôi
        const sides = carousel ? Math.ceil(12 / total) : 0;
        const first = sides * total;
        slider.classList.toggle('is-carousel', carousel);
        const wrapper = $('.swiper-wrapper', slider);
        const copyAll = () => slides.map((slide) => {
            const copy = slide.cloneNode(true);
            copy.setAttribute('aria-hidden', 'true');
            $('a', copy).tabIndex = -1;
            return copy;
        });
        for (let side = 0; side < sides; side++) {
            wrapper.prepend(...copyAll());
            wrapper.append(...copyAll());
        }

        const dots = slides.map((slide, index) => {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', `Tới truyện ${index + 1}`);
            dot.addEventListener('click', () => {
                recenter();
                swiper.slideTo(first + index);
            });
            return dot;
        });
        $('#slider-dots').append(...dots);

        // Nền mờ phía sau đổi theo bìa của truyện đang ở giữa
        const backdrop = $('#newest-backdrop');
        let shown = -1;
        let backdropTimer;
        const showActive = (current) => {
            const index = current.activeIndex % total;
            if (index === shown) return;
            shown = index;
            dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
            // Đang lướt thì chưa đổi nền, đợi dừng hẳn mới đổi để không làm nặng máy
            clearTimeout(backdropTimer);
            backdropTimer = setTimeout(showBackdrop, 350, index);
        };
        const showBackdrop = (index) => {
            const cover = $('img', slides[index]);
            const layer = cover ? cover.cloneNode() : document.createElement('span');
            layer.alt = '';
            [...backdrop.children].slice(0, -1).forEach((old) => old.remove());
            backdrop.lastElementChild?.classList.remove('active');
            backdrop.append(layer);
            requestAnimationFrame(() => requestAnimationFrame(() => layer.classList.add('active')));
        };

        // Phóng to truyện ở giữa. Đang kéo hoặc đang trôi thì để yên, dừng lại mới đổi, nhờ vậy khi kéo nhanh
        // trình duyệt chỉ phải dịch đúng một lớp. Mọi bản sao đổi cùng lúc nên dịch lượt không bị chớp.
        let dragged = false;
        const enlarge = () => {
            if (!carousel || dragged) return;
            const index = swiper.activeIndex % total;
            swiper.slides.forEach((slide, i) => slide.classList.toggle('is-center', i % total === index));
        };
        // Đưa về lượt ở giữa mà mắt không thấy: các lượt giống hệt nhau nên chỉ cần dịch đúng một lượt
        const recenter = () => {
            if (!carousel) return;
            const turns = Math.floor(swiper.activeIndex / total) - sides;
            if (!turns) return;
            const position = swiper.getTranslate() + swiper.slidesGrid[turns > 0 ? turns * total : 0] - swiper.slidesGrid[turns < 0 ? -turns * total : 0];
            swiper.setTransition(0);
            swiper.setTranslate(position);
            swiper.updateActiveIndex(swiper.activeIndex - turns * total);
            swiper.updateSlidesClasses();
            void wrapper.offsetWidth; // chốt vị trí mới trước khi chạy tiếp
        };
        // Khi quay vòng thì tự xử lý nút bấm thay Swiper, để bấm dồn bao nhiêu lần là đi đủ bấy nhiêu truyện
        if (carousel) [['#slider-prev', -1], ['#slider-next', 1]].forEach(([id, step]) => {
            $(id).addEventListener('click', (event) => {
                event.stopImmediatePropagation();
                recenter();
                swiper.slideTo(swiper.activeIndex + step);
            });
        });
        // Firefox: không kéo link/ảnh ra ngoài khi đang lướt
        slider.addEventListener('dragstart', (event) => event.preventDefault());
        const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
        const swiper = new Swiper(slider, {
            init: false,
            initialSlide: first,
            slidesPerView: 'auto',
            spaceBetween: 16,
            centeredSlides: carousel,
            speed: calm ? 0 : 450,
            // Tự lướt mỗi 5 giây; rê chuột vào thì tạm dừng, người xem tự lướt xong thì đếm lại từ đầu
            autoplay: calm ? false : { delay: 5000, disableOnInteraction: false, pauseOnMouseEnter: true },
            // Buông tay thì trôi tiếp theo đà rồi mới dừng đúng vào một truyện
            freeMode: { enabled: true, sticky: true, momentumRatio: .5, momentumVelocityRatio: .6, momentumBounce: false },
            mousewheel: { forceToAxis: true },
            keyboard: { enabled: true },
            navigation: { prevEl: '#slider-prev', nextEl: '#slider-next' },
            a11y: {
                prevSlideMessage: 'Truyện trước',
                nextSlideMessage: 'Truyện sau',
                firstSlideMessage: 'Đang ở truyện đầu tiên',
                lastSlideMessage: 'Đang ở truyện cuối cùng',
                slideLabelMessage: '',
            },
            on: {
                activeIndexChange: showActive,
                slideChangeTransitionStart: () => enlarge(),
                sliderMove: () => { dragged = true; },
                transitionEnd: () => { dragged = false; recenter(); enlarge(); },
                touchStart: () => recenter(),
                afterInit: (current) => { showActive(current); enlarge(); },
            },
        });
        swiper.init();
    }

    /* ---------- Bảng xếp hạng ---------- */
    const rankTabs = $$('#xep-hang [role="tab"]');
    rankTabs.forEach((tab) => tab.addEventListener('click', () => rankTabs.forEach((other) => {
        other.setAttribute('aria-selected', other === tab);
        $(`#${other.getAttribute('aria-controls')}`).hidden = other !== tab;
    })));

    /* ---------- Bình luận ---------- */
    const commentForm = $('#comment-form');
    if (commentForm) {
        // Mỗi lúc hiện một bộ nhãn dán, lần sau mở lại đúng bộ vừa dùng
        const stickerTabs = $$('.sticker-tabs button', commentForm);
        const showPack = (index) => {
            stickerTabs.forEach((tab, i) => tab.setAttribute('aria-selected', i === index));
            $$('.sticker-pack', commentForm).forEach((pack, i) => { pack.hidden = i !== index; });
            // Màn hình hẹp: đưa thẻ đang chọn vào giữa hàng thẻ
            const strip = stickerTabs[index].parentElement;
            const [tab, box] = [stickerTabs[index], strip].map((element) => element.getBoundingClientRect());
            strip.scrollLeft += tab.left + tab.width / 2 - box.left - box.width / 2;
        };
        stickerTabs.forEach((tab, index) => tab.addEventListener('click', () => {
            showPack(index);
            localStorage.setItem('stickerPack', index);
        }));
        const chosenPack = $$('.sticker-pack', commentForm).findIndex((pack) => $(':checked', pack));
        const lastPack = Number(localStorage.getItem('stickerPack'));
        $('.sticker-tabs', commentForm).hidden = false;
        showPack(chosenPack >= 0 ? chosenPack : stickerTabs[lastPack] ? lastPack : 0);

        // Bấm lại nhãn dán đang chọn thì bỏ chọn
        let picked = $('input[name="sticker"]:checked', commentForm);
        $$('input[name="sticker"]', commentForm).forEach((radio) => radio.addEventListener('click', () => {
            if (picked === radio) radio.checked = false;
            picked = radio.checked ? radio : null;
        }));
        // Nhãn dán trong khung chọn đứng yên, chỉ chuyển động khi rê chuột vào hoặc được chọn
        const stickerPicker = $('.sticker-picker', commentForm);
        const playStickers = () => $$('label', stickerPicker).forEach((label) => {
            const image = $('img', label);
            const file = image.getAttribute('src').split('?')[0];
            const src = label.matches(':hover') || $('input', label).checked ? file : `${file}?tinh#tinh`;
            if (image.getAttribute('src') !== src) image.src = src;
        });
        ['pointerover', 'pointerleave', 'click', 'change'].forEach((type) => stickerPicker.addEventListener(type, playStickers));
        playStickers();

        // Trả lời: đưa khung nhập xuống ngay dưới bình luận được chọn, huỷ thì trả về chỗ cũ
        const replyInput = $('[name="reply_to"]', commentForm);
        const replying = $('#replying');
        const formHome = document.createComment('');
        commentForm.before(formHome);
        const body = $('textarea', commentForm);
        const submit = $('[type="submit"]', commentForm);
        const [bodyHint, submitText] = [body.placeholder, submit.textContent];
        const setReply = (button) => {
            body.placeholder = button ? 'Viết câu trả lời…' : bodyHint;
            submit.textContent = button ? 'Gửi trả lời' : submitText;
            $('.form-ok', commentForm)?.remove();
            replyInput.value = button?.dataset.reply || '';
            replying.hidden = !button;
            $('b', replying).textContent = button?.dataset.name || '';
            if (button) button.closest('.comment-tools').after(commentForm);
            else formHome.after(commentForm);
            commentForm.classList.toggle('is-reply', Boolean(button));
        };
        $$('[data-reply]').forEach((button) => {
            button.hidden = false;
            button.addEventListener('click', () => {
                setReply(button);
                body.focus({ preventScroll: true });
                commentForm.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
        });
        $('#reply-cancel').addEventListener('click', () => {
            const button = $(`[data-reply="${replyInput.value}"]`);
            setReply(null);
            button?.focus();
        });
        // Mở từ thông báo: câu trả lời có thể đang nằm trong phần thu gọn
        const openReply = () => {
            const target = location.hash.startsWith('#binh-luan-') && document.getElementById(location.hash.slice(1));
            const folded = target && target.closest('details');
            if (folded) folded.open = true;
            if (target) target.scrollIntoView({ block: 'center' });
        };
        openReply();
        addEventListener('hashchange', openReply);
        // Gửi bị lỗi thì mở lại đúng chỗ đang trả lời
        if (replyInput.value) {
            const button = $(`[data-reply="${replyInput.value}"]`);
            setReply(button);
            if (button) {
                const folded = button.closest('details');
                if (folded) folded.open = true;
                commentForm.scrollIntoView({ block: 'center' });
            }
        }

        commentForm.addEventListener('submit', () => { $('[type="submit"]', commentForm).disabled = true; });
        // Bấm quay lại từ trang khác thì mở lại nút gửi
        addEventListener('pageshow', () => { $('[type="submit"]', commentForm).disabled = false; });
    }

    /* ---------- Hiệu ứng nền ---------- */
    const canvas = $('#site-effect');
    if (canvas) {
        const effectSelect = $('#effect-select');
        const context = canvas.getContext('2d');
        const effects = {
            leaves: { count: 16, colors: ['#E9C46A', '#F3D98B', '#DDA94B'], size: [6, 10], speed: [.5, 1.1] },
            petals: { count: 18, colors: ['#F7C6D6', '#F3AFC6', '#FBDDE6'], size: [4, 8], speed: [.4, .9] },
            bubbles: { count: 16, colors: ['#EFC94C', '#F6DD8C'], size: [4, 13], speed: [-.8, -.3] },
            snow: { count: 40, colors: ['#FFFFFF', '#EBDDB0'], size: [1.5, 3.5], speed: [.4, 1] },
        };
        const random = (min, max) => min + Math.random() * (max - min);
        let current = 'off';
        let items = [];
        let frame = null;
        let last = 0;

        const resize = () => {
            const ratio = Math.min(devicePixelRatio || 1, 2);
            canvas.width = innerWidth * ratio;
            canvas.height = innerHeight * ratio;
            context.setTransform(ratio, 0, 0, ratio, 0, 0);
        };

        const drawShape = ({ size, color }) => {
            context.beginPath();
            if (current === 'bubbles') {
                context.arc(0, 0, size, 0, Math.PI * 2);
                context.strokeStyle = color;
                context.lineWidth = 1.2;
                context.stroke();
                return;
            }
            if (current === 'snow') {
                context.arc(0, 0, size, 0, Math.PI * 2);
            } else {
                const width = current === 'leaves' ? size * .55 : size * .8;
                context.moveTo(0, -size);
                context.quadraticCurveTo(width * 1.6, 0, 0, size);
                context.quadraticCurveTo(-width * 1.6, 0, 0, -size);
            }
            context.fillStyle = color;
            context.fill();
        };

        const tick = (time) => {
            const step = Math.min((time - last) / 16.7, 3);
            last = time;
            context.clearRect(0, 0, innerWidth, innerHeight);
            items.forEach((item) => {
                item.phase += .015 * step;
                item.angle += item.spin * step;
                item.y += item.speed * step;
                item.x += Math.sin(item.phase) * .4 * step;
                if (item.y > innerHeight + 20) { item.y = -20; item.x = random(0, innerWidth); }
                if (item.y < -20) { item.y = innerHeight + 20; item.x = random(0, innerWidth); }
                context.save();
                context.globalAlpha = item.alpha;
                context.translate(item.x, item.y);
                context.rotate(item.angle);
                drawShape(item);
                context.restore();
            });
            frame = requestAnimationFrame(tick);
        };

        const setEffect = (name) => {
            current = effects[name] ? name : 'off';
            cancelAnimationFrame(frame);
            context.clearRect(0, 0, innerWidth, innerHeight);
            effectSelect.value = current;
            if (current === 'off') return;
            const { count, colors, size, speed } = effects[current];
            items = Array.from({ length: innerWidth < 640 ? Math.ceil(count / 2) : count }, () => ({
                x: random(0, innerWidth),
                y: random(0, innerHeight),
                size: random(...size),
                speed: random(...speed),
                color: colors[Math.floor(random(0, colors.length))],
                alpha: random(.45, .85),
                angle: random(0, Math.PI * 2),
                spin: random(-.02, .02),
                phase: random(0, Math.PI * 2),
            }));
            last = performance.now();
            frame = requestAnimationFrame(tick);
        };

        resize();
        addEventListener('resize', resize);
        effectSelect.addEventListener('change', () => {
            localStorage.setItem('siteEffect', effectSelect.value);
            setEffect(effectSelect.value);
        });
        setEffect(localStorage.getItem('siteEffect'));
    }

    /* ---------- Trang đọc ---------- */
    const reader = $('#reader');
    if (!reader) return;

    const markPressed = (theme) => $$('[data-reader-theme]').forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset.readerTheme === theme);
    });
    markPressed(root.dataset.theme);
    $$('[data-reader-theme]').forEach((button) => button.addEventListener('click', () => {
        root.dataset.theme = button.dataset.readerTheme;
        localStorage.setItem('readerTheme', button.dataset.readerTheme);
        markPressed(button.dataset.readerTheme);
    }));

    const sizeLabel = $('#reader-size');
    if (sizeLabel) {
        let size = Number(localStorage.getItem('readerSize')) || 18;
        const setSize = (value) => {
            size = Math.min(30, Math.max(14, value));
            reader.style.setProperty('--reader-size', `${size}px`);
            sizeLabel.textContent = `${size}px`;
        };
        setSize(size);
        $$('[data-size-step]').forEach((button) => button.addEventListener('click', () => {
            setSize(size + Number(button.dataset.sizeStep));
            localStorage.setItem('readerSize', size);
        }));
        sizeLabel.addEventListener('click', () => {
            setSize(18);
            localStorage.removeItem('readerSize');
        });

        const fontSelect = $('#reader-font');
        const applyFont = () => reader.style.setProperty('--reader-font', fontSelect.value);
        const savedFont = localStorage.getItem('readerFont');
        if ([...fontSelect.options].some((option) => option.value === savedFont)) fontSelect.value = savedFont;
        applyFont();
        fontSelect.addEventListener('change', () => {
            applyFont();
            localStorage.setItem('readerFont', fontSelect.value);
        });
    }

    const settings = $('#reader-settings');
    document.addEventListener('click', (event) => {
        if (!settings.contains(event.target)) settings.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') settings.open = false;
    });

    const drawer = $('#toc');
    $('#toc-open').addEventListener('click', () => {
        drawer.showModal();
        $('.active', drawer)?.scrollIntoView({ block: 'center' });
    });
    $('#toc-close').addEventListener('click', () => drawer.close());
    drawer.addEventListener('click', (event) => {
        if (event.target === drawer) drawer.close();
    });

    const progress = $('#read-progress');
    const toTop = $('#to-top');
    const updateProgress = () => {
        // Tính tới cuối chương, không tính phần bình luận bên dưới
        const total = reader.getBoundingClientRect().bottom + scrollY - innerHeight;
        progress.style.transform = `scaleX(${total > 0 ? Math.min(scrollY / total, 1) : 1})`;
        toTop.hidden = scrollY < innerHeight;
    };
    updateProgress();
    addEventListener('scroll', updateProgress, { passive: true });
    addEventListener('resize', updateProgress);
    // Ảnh tải xong làm trang dài ra nên phải tính lại
    new ResizeObserver(updateProgress).observe(reader);

    toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));
})();
