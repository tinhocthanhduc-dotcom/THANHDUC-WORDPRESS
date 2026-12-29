<?php
// Standalone PHP fixture: no WordPress database, orders or customer data.
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
$GLOBALS['pages'] = [
    'dieu-kien-giao-dich-chung' => (object) ['ID'=>101, 'post_status'=>'publish'],
    'chinh-sach-bao-ve-du-lieu-ca-nhan' => (object) ['ID'=>102, 'post_status'=>'publish'],
];
$GLOBALS['hooks'] = [];
function add_filter($hook, $fn, $priority=10, $accepted=1) { $GLOBALS['hooks'][$hook] = $fn; }
function add_action($hook, $fn, $priority=10, $accepted=1) { add_filter($hook,$fn,$priority,$accepted); }
function get_page_by_path($slug,$type,$postType) { return $GLOBALS['pages'][$slug] ?? null; }
function get_post_field($name,$id,$context) { return 'fixture content '.$id; }
function home_url($path) { return 'https://example.test'.$path; }
function get_permalink($id) { return 'https://example.test/'.$id; }
function esc_url($s) { return $s; }
class FixtureErrors {
    public $messages = [];
    function add($code,$message) { $this->messages[$code] = $message; }
    function remove($code) { unset($this->messages[$code]); }
}
class FixtureOrder {
    public $meta = [];
    function update_meta_data($key,$value) { $this->meta[$key] = $value; }
}
function check($cond,$msg) { if (!$cond) { fwrite(STDERR,"FAIL: ".$msg.PHP_EOL); exit(1); } }
require __DIR__.'/../wp-content/plugins/thanhduc-tools/includes/legal-policy-2027.php';
check(count(tdt_legal_2027_links()) === 6,'six canonical links');
check(tdt_legal_2027_terms_page(0) === 101 && tdt_legal_2027_privacy_page(0) === 102,'published page ids');
$label = $GLOBALS['hooks']['woocommerce_get_terms_and_conditions_checkbox_text']('old text');
check(substr_count($label,'target="_blank"')===2 && strpos($label,'/dieu-kien-giao-dich-chung/')!==false && strpos($label,'/chinh-sach-bao-ve-du-lieu-ca-nhan/')!==false,'two clickable policy links');
$e = new FixtureErrors(); $e->add('terms','old'); $e->add('billing','unrelated');
tdt_legal_2027_validate_checkout(['terms'=>0,'terms-field'=>1],$e);
check(isset($e->messages['tdt_legal_required']) && isset($e->messages['billing']) && !isset($e->messages['terms']),'missing consent, replace only terms message');
$e = new FixtureErrors();
tdt_legal_2027_validate_checkout([],$e);
check(isset($e->messages['tdt_legal_required']),'missing terms-field cannot bypass');
$e = new FixtureErrors();
tdt_legal_2027_validate_checkout(['terms'=>1],$e);
check(!$e->messages,'accepted consent passes');
$o = new FixtureOrder();tdt_legal_2027_record_acceptance($o,[]);
check(!$o->meta,'no record without consent');
tdt_legal_2027_record_acceptance($o,['terms'=>1]);
$v=$o->meta['_tdt_legal_acceptance_2027'];
check($v['terms_page_id']===101 && $v['privacy_page_id']===102 && $v['terms_sha256']===hash('sha256','fixture content 101') && $v['privacy_sha256']===hash('sha256','fixture content 102') && !empty($v['accepted_at_utc']),'version and acceptance evidence');
$GLOBALS['pages']['chinh-sach-bao-ve-du-lieu-ca-nhan']->post_status='draft';
$e = new FixtureErrors();tdt_legal_2027_validate_checkout(['terms'=>1],$e);
check(isset($e->messages['tdt_legal_unavailable']),'unpublished policy blocks checkout');
foreach ([
    [['muc-in','muc-chinh-hang','muc-hp'],'Mực chính hãng'],
    [['muc-in','muc-thuong-hieu','muc-in-estar'],'Mực tương thích'],
    [['may-in','may-in-epson'],'Máy mới'],
    [['may-in-cu','may-a4-cu'],'Đã qua sử dụng'],
    [['may-in','may-in-cu'],'Liên hệ xác nhận'],
    [['muc-in','muc-nap-chai'],'Liên hệ xác nhận'],
    [['linh-kien-may-in'],'Liên hệ xác nhận'],
] as [$slugs,$expected]) check(tdt_legal_2027_condition_from_slugs($slugs)===$expected,'condition '.implode(',',$slugs));
check(tdt_legal_2027_condition_from_slugs(['muc-thuong-hieu'], 'Drum-2385') === 'Liên hệ xác nhận','drum placed in toner category not mislabeled');
check(tdt_legal_2027_condition_from_slugs(['muc-thuong-hieu'], 'Hop muc 071H co chip') === 'Mực tương thích','cartridge with chip still recognized');
echo "PASS: policy links, checkout missing/accepted/unavailable, acceptance evidence, 9 condition cases\n";
