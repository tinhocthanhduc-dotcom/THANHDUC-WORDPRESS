/* Quote intake: no order submission, inventory changes, analytics or outbound messaging. */
(function () {
    'use strict';
    function init() {
        var config = window.tdtQuoteConfig, panel = document.getElementById('tdt-quote-panel'), dialog = document.getElementById('tdt-quote-dialog');
        if (!config || !panel || !dialog || typeof dialog.showModal !== 'function' || !window.fetch || !window.AbortController) return;
        var trigger = document.getElementById('tdt-quote-open'), form = document.getElementById('tdt-quote-form'), success = document.getElementById('tdt-quote-success');
        var submit = document.getElementById('tdt-quote-submit'), notice = document.getElementById('tdt-quote-notice'), noticeText = document.getElementById('tdt-quote-notice-text'), retry = document.getElementById('tdt-quote-retry');
        var fields = {}, token = '', expiresAt = 0, tokenPromise = null, submitting = false, received = false, opened = false, previousOverflow = '';
        ['model', 'quantity', 'area', 'phone'].forEach(function (key) { fields[key] = document.getElementById('tdt-quote-' + key); });
        var minus = document.getElementById('tdt-quote-minus'), plus = document.getElementById('tdt-quote-plus');
        function status(text) { document.getElementById('tdt-quote-status').textContent = text; }
        function showNotice(text, reconnect) { noticeText.textContent = text; retry.hidden = !reconnect; notice.hidden = !text; }
        function stepper() { var n = Number(fields.quantity.value); minus.disabled = submitting || (Number.isFinite(n) && n <= 1); plus.disabled = submitting || (Number.isFinite(n) && n >= 9999); }
        function busy() { submit.disabled = submitting || !!tokenPromise; submit.textContent = submitting ? 'Đang gửi yêu cầu…' : (tokenPromise ? 'Đang kết nối…' : 'Gửi yêu cầu báo giá'); form.setAttribute('aria-busy', submitting ? 'true' : 'false'); Object.keys(fields).forEach(function (key) { fields[key].disabled = submitting; }); stepper(); }
        function fieldError(key, text) { fields[key].setAttribute('aria-invalid', text ? 'true' : 'false'); document.getElementById('tdt-quote-' + key + '-error').textContent = text; }
        async function fetchJSON(url, options) {
            var controller = new AbortController(), timer = setTimeout(function () { controller.abort(); }, 20000);
            try {
                var response = await fetch(url, Object.assign({credentials: 'same-origin', cache: 'no-store', signal: controller.signal}, options || {}));
                var data;
                try { data = await response.json(); } catch (_) { throw new Error('Chưa nhận được phản hồi. Vui lòng thử lại hoặc gọi 0888 304 668.'); }
                if (!response.ok) { var error = new Error(data.message || 'Chưa gửi được yêu cầu. Vui lòng thử lại.'); error.code = data.code; throw error; }
                return data;
            } finally { clearTimeout(timer); }
        }
        function ensureToken(force) {
            if (!force && token && Date.now() < expiresAt) return Promise.resolve(token);
            if (tokenPromise) return tokenPromise;
            tokenPromise = fetchJSON(config.tokenUrl + (config.landingId ? '?landing_id=' + encodeURIComponent(config.landingId) : '?product_id=' + encodeURIComponent(config.productId))).then(function (data) {
                if (typeof data.token !== 'string' || !data.token) throw new Error('Chưa mở được biểu mẫu. Vui lòng thử lại.');
                token = data.token; expiresAt = Date.now() + (Number(data.expires_in) || 1800) * 1000 - 10000;
                return token;
            }).finally(function () { tokenPromise = null; busy(); });
            busy(); return tokenPromise;
        }
        var opener = trigger;
        function openDialog(event) {
            if (event && event.currentTarget) opener = event.currentTarget;
            if (dialog.open) return;
            if (!opened) { var cartQty = document.querySelector('form.cart input.qty'); if (cartQty && Number.isInteger(Number(cartQty.value)) && Number(cartQty.value) >= 1 && Number(cartQty.value) <= 9999) fields.quantity.value = cartQty.value; opened = true; }
            previousOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; dialog.showModal();
            if (received) { document.getElementById('tdt-quote-success-title').focus(); return; }
            stepper(); fields.model.focus();
            ensureToken(false).then(function () { showNotice('', false); }).catch(function () { showNotice('Chưa kết nối được biểu mẫu. Bạn có thể thử lại hoặc gọi 0888 304 668.', true); });
        }
        // Trang chiến dịch có nhiều nút data-tdt-quote-open; trang sản phẩm có nút #tdt-quote-open.
        if (trigger) trigger.addEventListener('click', openDialog);
        Array.prototype.forEach.call(document.querySelectorAll('[data-tdt-quote-open]'), function (el) { el.addEventListener('click', openDialog); });
        retry.addEventListener('click', function () { showNotice('', false); ensureToken(true).catch(function () { showNotice('Chưa kết nối được biểu mẫu. Vui lòng thử lại sau hoặc gọi 0888 304 668.', true); }); });
        function close() { if (!dialog.open) return; dialog.close(); document.body.style.overflow = previousOverflow; if (opener) opener.focus(); }
        document.getElementById('tdt-quote-close').addEventListener('click', close); document.getElementById('tdt-quote-done').addEventListener('click', close);
        dialog.addEventListener('cancel', function (event) { event.preventDefault(); close(); });
        dialog.addEventListener('close', function () { if (!dialog.open) { document.body.style.overflow = previousOverflow; if (opener) opener.focus(); } });
        dialog.addEventListener('click', function (event) { if (event.target === dialog) { var r = dialog.getBoundingClientRect(); if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) close(); } });
        dialog.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab') return;
            var controls = Array.from(dialog.querySelectorAll('button:not([disabled]),input:not([disabled]),a[href],[tabindex]')).filter(function (el) { return el.tabIndex >= 0 && el.getClientRects().length; });
            var first = controls[0], last = controls[controls.length - 1]; if (!first) return;
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });
        Object.keys(fields).forEach(function (key) { fields[key].addEventListener('input', function () { fieldError(key, ''); if (key === 'quantity') stepper(); }); });
        [[minus, -1], [plus, 1]].forEach(function (pair) { pair[0].addEventListener('click', function () { var n = Number.parseInt(fields.quantity.value, 10) || 1; fields.quantity.value = Math.max(1, Math.min(9999, n + pair[1])); fields.quantity.dispatchEvent(new Event('input', {bubbles: true})); }); });
        form.addEventListener('submit', async function (event) {
            event.preventDefault(); if (submitting || received) return;
            var phone = fields.phone.value.trim().replace(/[\s.()\-]/g, ''); if (/^84\d{9,10}$/.test(phone)) phone = '+' + phone;
            var value = {product_id: config.landingId ? 0 : config.productId, landing_id: config.landingId || '', model: fields.model.value.trim(), quantity: Number(fields.quantity.value), area: fields.area.value.trim(), phone: phone, website: document.getElementById('tdt-quote-website').value};
            var errors = {model: value.model.length >= 2 ? '' : 'Nhập model máy hoặc mã mực bạn cần.', quantity: Number.isInteger(value.quantity) && value.quantity >= 1 && value.quantity <= 9999 ? '' : 'Nhập số lượng từ 1 đến 9.999.', area: value.area.length >= 3 ? '' : 'Nhập khu vực giao hàng để được báo phí.', phone: /^(?:0[35789]\d{8}|02\d{9}|\+84[35789]\d{8}|\+842\d{9})$/.test(phone) ? '' : 'Kiểm tra lại số điện thoại nhận báo giá.'};
            var first;
            Object.keys(errors).forEach(function (key) { fieldError(key, errors[key]); if (errors[key] && !first) first = fields[key]; });
            if (first) { status('Vui lòng kiểm tra các thông tin được đánh dấu.'); first.focus(); return; }
            submitting = true; busy(); showNotice('', false);
            try {
                value.token = await ensureToken(false);
                var data = await fetchJSON(config.submitUrl, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(value)});
                if (typeof data.reference !== 'string' || !/^BG-\d+$/.test(data.reference)) throw new Error('Chưa xác nhận được yêu cầu. Vui lòng thử gửi lại.');
                received = true; form.hidden = true; success.hidden = false;
                document.getElementById('tdt-quote-reference').textContent = data.reference;
                document.getElementById('tdt-quote-title').textContent = 'Yêu cầu đã được tiếp nhận';
                document.getElementById('tdt-quote-subtitle').textContent = 'Thành Đức đã lưu thông tin bạn gửi.';
                status('Đã nhận yêu cầu ' + data.reference + '.');
                try { document.dispatchEvent(new CustomEvent('tdt:quote-sent', {detail: {reference: data.reference, model: value.model}})); } catch (e) {}
                if (dialog.open) document.getElementById('tdt-quote-success-title').focus();
            } catch (error) {
                if (error.code === 'tdt_quote_token') { token = ''; expiresAt = 0; }
                showNotice(error.name === 'AbortError' ? 'Chưa nhận được xác nhận. Bạn có thể thử gửi lại hoặc gọi 0888 304 668.' : (error.message || 'Chưa gửi được yêu cầu. Vui lòng thử lại.'), !token || error.code === 'tdt_quote_token');
                status('Chưa xác nhận gửi thành công. Vui lòng kiểm tra thông báo.');
            } finally { submitting = false; busy(); }
        });
        panel.hidden = false;
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true}); else init();
})();
