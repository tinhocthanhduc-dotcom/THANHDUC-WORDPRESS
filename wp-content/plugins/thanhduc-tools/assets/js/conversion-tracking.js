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

    // Trang chiến dịch (campaign-landing.php) có <meta name="tdt-campaign" content="c-2611-136x">.
    function pageCampaign() {
        try {
            var m = document.querySelector('meta[name="tdt-campaign"]');
            var v = m ? String(m.getAttribute('content') || '').trim().toLowerCase() : '';
            return /^c-\d{4}-[a-z0-9]{2,12}$/.test(v) ? v : '';
        } catch (e) { return ''; }
    }

    function readCookie() {
        try {
            var hit = ('; ' + document.cookie).split('; tdt_utm=')[1];
            if (!hit) return null;
            var data = JSON.parse(decodeURIComponent(hit.split(';')[0]));
            return data && typeof data === 'object' ? data : null;
        } catch (e) { return null; }
    }

    /*
     * Khách vào thẳng trang chiến dịch (không có utm trên link): ghi nguồn web / landing + mã chiến dịch của trang.
     * Đã có cookie cùng chiến dịch (vd. từ link Facebook) thì giữ nguyên để không mất nguồn thật.
     */
    function landingUtm(existing, campaign) {
        if (!campaign) return null;
        if (existing && existing.campaign === campaign && existing.source) return null;
        return {source: 'web', medium: 'landing', campaign: campaign};
    }

    function saveUtm() {
        var utm = pickUtm(window.location.search) || landingUtm(readCookie(), pageCampaign());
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
        var code = pageCampaign();
        if (!code) { var c = readCookie(); code = c && typeof c.campaign === 'string' && /^[a-z0-9._-]{1,60}$/.test(c.campaign) ? c.campaign : ''; }
        if (code) data.ma_chien_dich = code.toUpperCase();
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
        if (link.closest('.tdt-lp-bar')) return 'landing_thanh_duoi';
        if (link.closest('.tdt-lp')) return 'landing';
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
        document.addEventListener('tdt:quote-sent', function () { send('gui_bao_gia', {link_place: pageCampaign() ? 'landing' : 'san_pham'}); });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', onOrderReceived, {once: true});
        else onOrderReceived();
    }

    if (typeof module !== 'undefined' && module.exports) module.exports = {classify: classify, pickUtm: pickUtm, landingUtm: landingUtm};
})();
