(() => {
    const root = document.documentElement;
    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

    /* ---------- Sáng / tối ---------- */
    $('#theme-toggle')?.addEventListener('click', () => {
        const dark = root.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    });

    /* ---------- Menu trái trên điện thoại ---------- */
    const sidebar = $('#sidebar');
    const backdrop = $('#sidebar-backdrop');
    const menuButton = $('#sidebar-open');
    const setSidebar = (open) => {
        sidebar.classList.toggle('open', open);
        backdrop.hidden = !open;
        menuButton?.setAttribute('aria-expanded', open);
    };
    menuButton?.addEventListener('click', () => {
        setSidebar(true);
        $('#sidebar-close').focus();
    });
    $('#sidebar-close').addEventListener('click', () => {
        setSidebar(false);
        menuButton?.focus();
    });
    backdrop.addEventListener('click', () => setSidebar(false));

    /* ---------- Menu thể loại ---------- */
    const genreButton = $('#genre-toggle');
    const genrePanel = $('#genre-panel');
    const setGenres = (open) => {
        if (!genreButton) return;
        genrePanel.hidden = !open;
        genreButton.setAttribute('aria-expanded', open);
    };
    genreButton?.addEventListener('click', () => setGenres(genrePanel.hidden));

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
        setSidebar(false);
    });

    /* ---------- Slide truyện mới nhất ---------- */
    const slider = $('#newest-slider');
    if (slider && window.Swiper) {
        // Đủ truyện thì chạy vòng tròn với truyện mới nhất ở giữa, ít truyện thì xếp hàng bình thường
        // (Swiper cần số truyện đang thấy cộng thêm một nửa để nối vòng; mỗi slide rộng 170 + 16px)
        const visible = Math.ceil(Math.min(Math.max(screen.width, screen.height), 1110) / 186) + 1;
        const carousel = $$('.swiper-slide', slider).length >= visible + Math.ceil(visible / 2) + 1;
        slider.classList.toggle('is-carousel', carousel);
        // Firefox: không kéo link/ảnh ra ngoài khi đang lướt
        slider.addEventListener('dragstart', (event) => event.preventDefault());
        const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
        new Swiper(slider, {
            slidesPerView: 'auto',
            spaceBetween: 16,
            loop: carousel,
            centeredSlides: carousel,
            centerInsufficientSlides: true,
            speed: calm ? 0 : 500,
            // Tự lướt mỗi 5 giây; rê chuột vào thì tạm dừng, người xem tự lướt xong thì đếm lại từ đầu
            autoplay: calm ? false : { delay: 5000, disableOnInteraction: false, pauseOnMouseEnter: true },
            mousewheel: { forceToAxis: true },
            keyboard: { enabled: true },
            navigation: { prevEl: '#slider-prev', nextEl: '#slider-next' },
            pagination: { el: '#slider-dots', clickable: true },
            a11y: {
                prevSlideMessage: 'Truyện trước',
                nextSlideMessage: 'Truyện sau',
                firstSlideMessage: 'Đang ở truyện đầu tiên',
                lastSlideMessage: 'Đang ở truyện cuối cùng',
                paginationBulletMessage: 'Tới truyện {{index}}',
                slideLabelMessage: '{{index}} / {{slidesLength}}',
            },
        });
    }

    /* ---------- Hiệu ứng nền ---------- */
    const canvas = $('#site-effect');
    if (canvas) {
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
            $$('.effect-btn').forEach((button) => button.setAttribute('aria-pressed', button.dataset.effect === current));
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
        $$('.effect-btn').forEach((button) => button.addEventListener('click', () => {
            localStorage.setItem('effect', button.dataset.effect);
            setEffect(button.dataset.effect);
        }));
        const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
        setEffect(localStorage.getItem('effect') ?? (reducedMotion ? 'off' : 'petals'));
    }

    /* ---------- Trang đọc ---------- */
    const reader = $('#reader');
    if (!reader) return;

    const markPressed = (theme) => $$('[data-reader-theme]').forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset.readerTheme === theme);
    });
    markPressed(root.dataset.reader);
    $$('[data-reader-theme]').forEach((button) => button.addEventListener('click', () => {
        root.dataset.reader = button.dataset.readerTheme;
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

    const drawer = $('#toc');
    $$('[data-toc-open]').forEach((button) => button.addEventListener('click', () => {
        drawer.showModal();
        $('.active', drawer)?.scrollIntoView({ block: 'center' });
    }));
    $('#toc-close').addEventListener('click', () => drawer.close());
    drawer.addEventListener('click', (event) => {
        if (event.target === drawer) drawer.close();
    });

    const progress = $('#read-progress');
    const updateProgress = () => {
        const total = root.scrollHeight - innerHeight;
        progress.style.transform = `scaleX(${total > 0 ? Math.min(scrollY / total, 1) : 1})`;
    };
    updateProgress();
    addEventListener('scroll', updateProgress, { passive: true });
    addEventListener('resize', updateProgress);
    // Ảnh tải xong làm trang dài ra nên phải tính lại
    new ResizeObserver(updateProgress).observe(reader);

    $('#scroll-top').addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));
    $('#scroll-bottom').addEventListener('click', () => scrollTo({ top: root.scrollHeight, behavior: 'smooth' }));
})();
