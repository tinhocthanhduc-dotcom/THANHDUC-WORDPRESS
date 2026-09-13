(function () {
    'use strict';

    function text(el, value) {
        if (el) el.textContent = value;
    }

    function enhanceQuickActions() {
        var hero = document.querySelector('body.home .tdt-home-hero-row');
        if (!hero) return;

        var cards = hero.querySelectorAll('.tdt-home-quick-card');
        if (!cards.length) return;

        cards.forEach(function (card) {
            var href = (card.getAttribute('href') || '').toLowerCase();
            var title = card.querySelector('strong');
            var desc = card.querySelector('span');

            if (href.indexOf('/muc-in/') !== -1) {
                text(title, 'TÌM MỰC THEO MÃ');
                text(desc, 'HP, Canon, Brother, Epson');
            } else if (href.indexOf('/may-in-cu/') !== -1) {
                text(title, 'MÁY IN CŨ BẢO HÀNH');
                text(desc, 'Đã kiểm tra, giao lắp rõ ràng');
            } else if (href.indexOf('/may-in/') !== -1) {
                text(title, 'MÁY IN VĂN PHÒNG');
                text(desc, 'Laser, Wi-Fi, in 2 mặt');
            } else if (href.indexOf('tel:') === 0) {
                card.setAttribute('href', '/dich-vu-nap-muc-may-in/');
                text(title, 'NẠP MỰC – SỬA CHỮA');
                text(desc, 'Hỗ trợ nhanh tại TP.HCM');
            }
        });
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

    function insertBenefits() {
        if (document.querySelector('.tdt-benefits-strip')) return;

        var hero = document.querySelector('body.home .tdt-home-hero-row');
        if (!hero) return;

        var strip = document.createElement('section');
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
        hero.insertAdjacentElement('afterend', strip);
    }

    function run() {
        if (!document.body.classList.contains('home')) return;
        enhanceQuickActions();
        insertBenefits();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }

    window.setTimeout(run, 400);
    window.setTimeout(run, 1000);
}());
