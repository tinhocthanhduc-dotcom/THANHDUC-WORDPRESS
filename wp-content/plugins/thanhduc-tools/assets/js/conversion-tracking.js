/*
 * Đo khách liên hệ từ web: bấm gọi, bấm Zalo, gửi báo giá, đặt hàng.
 * Gửi sự kiện GA4 qua gtag nếu có, nếu không thì đẩy vào dataLayer (Google Tag Manager).
 * Không đọc hay gửi số điện thoại / thông tin cá nhân của khách.
 *
 * Link theo dõi chiến dịch (app Dịch vụ SEO, ?utm_source=...): ghi 5 tham số utm vào cookie tdt_utm 30 ngày
 * (lần bấm sau cùng thắng) để đơn web / yêu cầu báo giá lưu lại nguồn. Chạy bằng JS vì trang có thể lấy từ cache.
 */
(function () {
    'use strict';

    function classify(href) {
        var h = String(href || '').trim().toLowerCase();
        if (/^tel:/.test(h)) return 'bam_goi';
        if (/^zalo:/.test(h) || /^https?:\/\/(?:[a-z0-9-]+\.)*zalo\.me(?:[\/?#:]|$)/.test(h)) return 'bam_zalo';
        return null;
    }

    var UTM_KEYS = ['source', 'medium', 'campaign', 'content', 'term'];

    function pickUtm(search) {
        var out = {}, found = false;
        String(search || '').replace(/^\?/, '').split('&').forEach(function (pair) {
            var i = pair.indexOf('='), k = (i < 0 ? pair : pair.slice(0, i)).toLowerCase(), v = i < 0 ? '' : pair.slice(i + 1);
            if (k.indexOf('utm_') !== 0) return;
            k = k.slice(4);
            if (UTM_KEYS.indexOf(k) < 0) return;
            try { v = decodeURIComponent(v.replace(/\+/g, ' ')); } catch (e) { return; }
            v = v.trim().toLowerCase();
            if (!/^[a-z0-9._-]{1,60}$/.test(v)) return;
            out[k] = v; found = true;
        });
        return found && out.source ? out : null;
    }

    function saveUtm() {
        var utm = pickUtm(window.location.search);
        if (!utm) return;
        utm.at = Math.floor(Date.now() / 1000);
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        try {
            document.cookie = 'tdt_utm=' + encodeURIComponent(JSON.stringify(utm)) + '; Max-Age=2592000; Path=/; SameSite=Lax' + secure;
        } catch (e) {}
    }

    function send(name, params) {
        var data = {link_place: '', page_path: ''};
        try { data.page_path = window.location.pathname; } catch (e) {}
        params = params || {};
        Object.keys(params).forEach(function (k) { data[k] = params[k]; });
        try {
            if (typeof window.gtag === 'function') {
                window.gtag('event', name, data);
            } else {
                var row = {event: name};
                Object.keys(data).forEach(function (k) { row[k] = data[k]; });
                (window.dataLayer = window.dataLayer || []).push(row);
            }
        } catch (e) {}
    }

    function place(link) {
        if (!link.closest) return 'khac';
        if (link.closest('header, #header, .header-wrapper')) return 'dau_trang';
        if (link.closest('footer, #footer, .footer-wrapper')) return 'chan_trang';
        if (link.closest('.product, .single-product, .tdt-quote-dialog')) return 'san_pham';
        if (link.closest('article, .entry-content')) return 'bai_viet';
        if (link.closest('[class*="float"], [class*="sticky"], [class*="fixed"], [id*="float"]')) return 'nut_noi';
        return 'than_trang';
    }

    function onClick(event) {
        var target = event.target;
        var link = target && target.closest ? target.closest('a[href]') : null;
        if (!link) return;
        var name = classify(link.getAttribute('href'));
        if (name) send(name, {link_place: place(link)});
    }

    function onOrderReceived() {
        var body = document.body;
        if (!body || !/\bwoocommerce-order-received\b/.test(body.className)) return;
        var key = 'tdt_dat_hang:' + window.location.pathname;
        try { if (window.sessionStorage.getItem(key)) return; window.sessionStorage.setItem(key, '1'); } catch (e) {}
        send('dat_hang_web', {link_place: 'cam_on'});
    }

    if (typeof document !== 'undefined') {
        saveUtm();
        document.addEventListener('click', onClick, true);
        document.addEventListener('tdt:quote-sent', function () { send('gui_bao_gia', {link_place: 'san_pham'}); });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', onOrderReceived, {once: true});
        else onOrderReceived();
    }

    if (typeof module !== 'undefined' && module.exports) module.exports = {classify: classify, pickUtm: pickUtm};
})();
