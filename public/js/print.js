/* DealOne: ปุ่มพิมพ์ */
(function (d, w) {
    'use strict';
    var b = d.querySelector('[data-print]'); if (b) b.addEventListener('click', function () { w.print(); });
})(document, window);
