(function () {
    'use strict';

    var configs = {
        'MỰC IN CHÍNH HÃNG': {
            eyebrow: 'SẢN PHẨM CHẤT LƯỢNG',
            subtitle: 'Đa dạng thương hiệu – Bản in sắc nét – Luôn sẵn hàng',
            icon: 'ink'
        },
        'MỰC IN TƯƠNG THÍCH GIÁ RẺ': {
            eyebrow: 'GIẢI PHÁP TIẾT KIỆM',
            subtitle: 'Chi phí hợp lý – Dễ thay thế – Phù hợp văn phòng',
            icon: 'ink'
        },
        'MỰC IN TƯƠNG THÍCH': {
            eyebrow: 'GIẢI PHÁP TIẾT KIỆM',
            subtitle: 'Chi phí hợp lý – Dễ thay thế – Phù hợp văn phòng',
            icon: 'ink'
        },
        'MÁY IN': {
            eyebrow: 'THIẾT BỊ VĂN PHÒNG',
            subtitle: 'Máy in mới – Đầy đủ tính năng – Bảo hành rõ ràng',
            icon: 'printer'
        },
        'MÁY IN CŨ': {
            eyebrow: 'GIẢI PHÁP KINH TẾ',
            subtitle: 'Đã kiểm tra kỹ – Giá tốt – Có bảo hành',
            icon: 'used'
        },
        'VẬT TƯ PHOTOCOPY': {
            eyebrow: 'VẬT TƯ CHUYÊN DỤNG',
            subtitle: 'Linh kiện – Drum – Gạt – Vật tư thay thế',
            icon: 'parts'
        },
        'THIẾT BỊ TIN HỌC': {
            eyebrow: 'THIẾT BỊ CÔNG NGHỆ',
            subtitle: 'Phụ kiện – Kết nối – Thiết bị văn phòng',
            icon: 'tech'
        },
        'MÁY SCAN': {
            eyebrow: 'SỐ HÓA TÀI LIỆU',
            subtitle: 'Scan hồ sơ – Hai mặt – Tốc độ cao',
            icon: 'scan'
        },
        'TIN TỨC - SỰ KIỆN': {
            eyebrow: 'CẬP NHẬT MỖI NGÀY',
            subtitle: 'Thông tin mới nhất về sản phẩm, khuyến mãi và công nghệ in ấn',
            icon: 'news'
        }
    };

    function normalize(value) {
        return (value || '')
            .replace(/[–—]/g, '-')
            .replace(/\s+/g, ' ')
            .trim()
            .toUpperCase();
    }

    function svg(type) {
        var icons = {
            ink: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10l2 4v12H5V7l2-4Z"/><path d="M7 8h10M9 12h6M9 16h6"/></svg>',
            printer: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5"/><path d="M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/></svg>',
            used: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5"/><path d="M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/><path d="m16 5 2 2 3-3"/></svg>',
            scan: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3"/><path d="M7 8h10v8H7z"/><path d="M9 11h6M9 13h6"/></svg>',
            parts: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/><circle cx="12" cy="12" r="4"/><path d="m5.6 5.6 2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/></svg>',
            tech: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
            news: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12a2 2 0 0 1 2 2v16H7a2 2 0 0 1-2-2V3Z"/><path d="M19 7h2v12a2 2 0 0 1-2 2"/><path d="M8 7h7M8 11h7M8 15h5"/></svg>'
        };
        return icons[type] || icons.printer;
    }

    function ensureIcon(shell, type) {
        var icon = shell.querySelector(':scope > .tdt-heading-icon');
        if (!icon) {
            icon = document.createElement('span');
            icon.className = 'tdt-heading-icon';
            icon.setAttribute('aria-hidden', 'true');
            shell.insertBefore(icon, shell.firstChild);
        }
        icon.innerHTML = svg(type);
    }

    function decorateButton(shell) {
        var links = shell.querySelectorAll('a');
        for (var i = 0; i < links.length; i += 1) {
            var text = normalize(links[i].textContent);
            if (text.indexOf('XEM THÊM') !== -1) {
                links[i].classList.add('tdt-rich-heading__more');
            }
        }
    }

    function decorateProductHeadings() {
        var decorated = 0;
        var headings = document.querySelectorAll('.tdt-product-heading');
        headings.forEach(function (heading) {
            var key = normalize(heading.textContent);
            var config = configs[key];
            if (!config) return;

            var shell = heading.closest('.tdt-product-titlebar');
            if (!shell) return;

            shell.classList.add('tdt-rich-heading');
            heading.setAttribute('data-eyebrow', config.eyebrow);
            heading.setAttribute('data-subtitle', config.subtitle);
            ensureIcon(shell, config.icon);
            decorateButton(shell);
            decorated += 1;
        });
        return decorated;
    }

    function decorateNewsHeading() {
        var shell = document.querySelector('.tdt-news-title-wrap');
        if (!shell) return 0;

        var heading = shell.querySelector('.tdt-news-heading') || shell.querySelector('.section-title-main');
        if (!heading) return 0;

        var key = normalize(heading.textContent);
        var config = configs[key] || configs['TIN TỨC - SỰ KIỆN'];

        heading.classList.add('tdt-news-heading');
        heading.textContent = 'Tin tức - Sự kiện';
        heading.setAttribute('data-eyebrow', config.eyebrow);
        heading.setAttribute('data-subtitle', config.subtitle);
        shell.classList.add('tdt-rich-heading', 'tdt-rich-heading--news');

        ensureIcon(shell, config.icon);
        decorateButton(shell);
        return 1;
    }

    function run() {
        if (!document.body.classList.contains('home')) return;
        var count = decorateProductHeadings() + decorateNewsHeading();
        if (count) {
            document.dispatchEvent(new CustomEvent('tdt:rich-headings-ready'));
        }
    }

    document.addEventListener('tdt:commerce-ready', run);
    document.addEventListener('tdt:news-heading-ready', run);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
}());
