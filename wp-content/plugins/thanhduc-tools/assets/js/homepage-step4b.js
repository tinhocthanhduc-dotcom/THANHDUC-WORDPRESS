(function () {
    'use strict';

    function loadStep4CStyle() {
        if (document.getElementById('tdt-homepage-step4c-fullhero')) return;

        var current = document.currentScript;
        if (!current) {
            var scripts = document.querySelectorAll('script[src*="homepage-step4b.js"]');
            current = scripts.length ? scripts[scripts.length - 1] : null;
        }
        if (!current || !current.src) return;

        var href = current.src.split('?')[0].replace(
            '/assets/js/homepage-step4b.js',
            '/assets/css/homepage-step4c-fullhero.css'
        );
        var link = document.createElement('link');
        link.id = 'tdt-homepage-step4c-fullhero';
        link.rel = 'stylesheet';
        /* Step 5B.3 cache-bust: this stylesheet now controls HERO only. */
        link.href = href + '?v=20260914-step5b3';
        document.head.appendChild(link);
    }

    function createBenefit(icon, title, desc) {
        var item = document.createElement('div');
        item.className = 'tdt-benefit';

        var iconEl = document.createElement('span');
        iconEl.className = 'tdt-benefit__icon';
        iconEl.setAttribute('aria-hidden', 'true');
        iconEl.textContent = icon;

        var textWrap = document.createElement('span');
        textWrap.className = 'tdt-benefit__text';

        var titleEl = document.createElement('span');
        titleEl.className = 'tdt-benefit__title';
        titleEl.textContent = title;

        var descEl = document.createElement('span');
        descEl.className = 'tdt-benefit__desc';
        descEl.textContent = desc;

        textWrap.appendChild(titleEl);
        textWrap.appendChild(descEl);
        item.appendChild(iconEl);
        item.appendChild(textWrap);
        return item;
    }

    function getFooterAnchor() {
        return document.querySelector('footer#footer, #footer.footer-wrapper, .footer-wrapper');
    }

    function normalizeBenefitsLayout(strip) {
        if (!strip) return;

        /* Protect the footer benefits from legacy Step 4C breakout rules.
         * Inline !important wins even if an old cached dynamic stylesheet loads late. */
        strip.style.setProperty('position', 'static', 'important');
        strip.style.setProperty('left', 'auto', 'important');
        strip.style.setProperty('right', 'auto', 'important');
        strip.style.setProperty('transform', 'none', 'important');
        strip.style.setProperty('margin-left', 'auto', 'important');
        strip.style.setProperty('margin-right', 'auto', 'important');
    }

    function insertBenefits() {
        var footer = getFooterAnchor();
        if (!footer) return;

        var strip = document.querySelector('.tdt-benefits-strip');
        if (!strip) {
            strip = document.createElement('section');
            strip.className = 'tdt-benefits-strip';
            strip.setAttribute('aria-label', 'Lợi ích mua hàng tại Thành Đức');

            var inner = document.createElement('div');
            inner.className = 'tdt-benefits-strip__inner';

            var items = [
                ['↗', 'GIAO HÀNG NHANH', 'Nội thành TP.HCM hỗ trợ nhanh'],
                ['✓', 'BẢO HÀNH RÕ RÀNG', 'Chính sách minh bạch, dễ kiểm tra'],
                ['⚙', 'KỸ THUẬT CHUYÊN NGHIỆP', 'Tư vấn đúng model, đúng nhu cầu'],
                ['₫', 'GIÁ TỐT, ỔN ĐỊNH', 'Phù hợp văn phòng và doanh nghiệp']
            ];

            items.forEach(function (item) {
                inner.appendChild(createBenefit(item[0], item[1], item[2]));
            });

            strip.appendChild(inner);
        }

        normalizeBenefitsLayout(strip);

        if (strip.nextElementSibling !== footer) {
            footer.insertAdjacentElement('beforebegin', strip);
        }
    }

    function run() {
        if (!document.body.classList.contains('home')) return;
        loadStep4CStyle();
        insertBenefits();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    window.setTimeout(run, 400);
    window.setTimeout(run, 1000);
    window.setTimeout(run, 1800);
}());
