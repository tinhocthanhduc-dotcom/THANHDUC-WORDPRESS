// node tests/conversion-tracking.js — kiểm tra nhận diện link gọi/Zalo.
const assert = require('assert');
const {classify} = require('../wp-content/plugins/thanhduc-tools/assets/js/conversion-tracking.js');
const cases = [
  ['tel:0888304668', 'bam_goi'], [' TEL:+84888304668', 'bam_goi'],
  ['https://zalo.me/0888304668', 'bam_zalo'], ['http://zalo.me/g/abc', 'bam_zalo'],
  ['https://chat.zalo.me/?phone=0888304668', 'bam_zalo'], ['zalo://conversation?phone=1', 'bam_zalo'],
  ['https://zalo.me', 'bam_zalo'],
  ['https://notzalo.me/x', null], ['https://zalo.me.evil.com/x', null], ['https://thanhduc.vn/lien-he/', null],
  ['mailto:a@b.c', null], ['', null], [null, null],
];
for (const [href, want] of cases) assert.strictEqual(classify(href), want, `${href} -> ${want}`);
console.log(`conversion-tracking: ${cases.length} cases passed`);
