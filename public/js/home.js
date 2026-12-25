/* หน้าหลัก: การ์ดเริ่มต้นใช้งาน และปุ่มดูเรื่องที่เหลือ */
(function (UX, d) {
    'use strict';
    /* เปิดผ่าน http บนโดเมนจริง: ดูจากเบราว์เซอร์ ไม่ดูจากเซิร์ฟเวอร์ เพราะหลังพร็อกซีเซิร์ฟเวอร์เห็นเป็น http เสมอ */
    if (location.protocol === 'http:' && !/^(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|\[)/.test(location.hostname)) d.querySelectorAll('[data-http-only]').forEach(function (n) { n.hidden = false; });
    var card = d.getElementById('homeStart'), late = d.getElementById('homeLatest'), el = d.querySelector('[data-home-start]');
    function swap(off) { card.hidden = off; late.hidden = !off; }
    if (card && el) {
        UX.start(el, { items: JSON.parse(el.getAttribute('data-home-start')), onHide: function () { UX.store.set('start-off', 1); swap(true); UX.undo('ซ่อนรายการตั้งค่าแล้ว', function () { UX.store.del('start-off'); swap(false); }, { icon: 'eye-slash' }); } });
        d.addEventListener('DOMContentLoaded', function () { if (UX.store.get('start-off')) swap(true); });
    }
    d.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-home-more]'); if (!b) return;
        d.querySelectorAll(b.getAttribute('data-home-more') + ' > [hidden]').forEach(function (x) { x.hidden = false; }); b.remove();
    });
})(window.UX, document);
