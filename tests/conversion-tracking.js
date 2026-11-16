// node tests/conversion-tracking.js — kiểm tra nhận diện link gọi/Zalo.
const assert = require('assert');
const {classify, pickUtm} = require('../wp-content/plugins/thanhduc-tools/assets/js/conversion-tracking.js');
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

assert.deepStrictEqual(pickUtm('?utm_source=facebook&utm_medium=social&utm_campaign=c-2701-136x&utm_content=bai-fb-1&ref=1'),
  {source: 'facebook', medium: 'social', campaign: 'c-2701-136x', content: 'bai-fb-1'});
assert.deepStrictEqual(pickUtm('utm_source=Zalo&utm_campaign=C-2701-136X'), {source: 'zalo', campaign: 'c-2701-136x'});
assert.strictEqual(pickUtm('?utm_campaign=x'), null);              // thiếu nguồn
assert.strictEqual(pickUtm('?utm_source=%3Cscript%3E'), null);     // ký tự lạ bị bỏ
assert.strictEqual(pickUtm(''), null);
assert.deepStrictEqual(pickUtm('?utm_source=facebook&utm_evil=1&utm_term=a%20b'), {source: 'facebook'});
console.log('conversion-tracking: utm cases passed');
