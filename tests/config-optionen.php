<?php
/** config/optionen.json: Katalog gültig, Standards = Plugin-Standards, Export ohne Kontaktdaten, Import-Rundreise. */
define('ABSPATH', __DIR__);
function get_bloginfo($k = '') { return 'Testshop'; }
function home_url($p = '') { return 'https://shop.example' . $p; }
function get_option($k, $d = false) { return $k === 'admin_email' ? 'chef@shop.example' : $d; }
function absint($n) { return abs((int) $n); }
function sanitize_text_field($t) { return trim(strip_tags((string) $t)); }
function sanitize_textarea_field($t) { return trim(strip_tags((string) $t)); }
function sanitize_email($m) { return (string) filter_var((string) $m, FILTER_SANITIZE_EMAIL); }
function esc_url_raw($u) { return (string) $u; }
function sanitize_hex_color($c) { return preg_match('/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c) ? $c : null; }
$root = dirname(__DIR__) . '/mgd-barrierefrei-wordpress/';
spl_autoload_register(static function (string $c) use ($root): void {
    $p = 'Mgd\\Barrierefrei\\Kit\\';
    if (str_starts_with($c, $p)) { $f = $root . 'includes/Kit/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php'; if (is_file($f)) { require $f; } }
});
require $root . 'includes/class-mgd-barrierefrei-settings.php';
function check(bool $ok, string $name): void { if (!$ok) { fwrite(STDERR, 'FAIL ' . $name . "\n"); exit(1); } }

use Mgd\Barrierefrei\Kit\Config\{OptionCatalog, ConfigService, ConfigStore, ConfigFile};

$cat = OptionCatalog::fromJson((string) file_get_contents($root . 'config/optionen.json'));
check($cat !== null, 'Katalog gültig');
$d = MGD_Barrierefrei_Settings::defaults();
foreach ($cat->exportable() as $id) { check(array_key_exists($id, $d) && $cat->option($id)['default'] === $d[$id], 'Standard gleich: ' . $id); }

final class Mem implements ConfigStore {
    public array $v = []; public array $s = [];
    public function values(): array { return $this->v; }
    public function save(array $values): bool { $this->v = $values; return true; }
    public function snapshots(): array { return $this->s; }
    public function saveSnapshots(array $snapshots): bool { $this->s = $snapshots; return true; }
}
// gleiche Bereinigung wie in der Hauptdatei
$clean = static function (array $w): ?array {
    $c = MGD_Barrierefrei_Settings::sanitize(array_merge(MGD_Barrierefrei_Settings::defaults(), $w), MGD_Barrierefrei_Settings::defaults());
    return array_merge($w, array_intersect_key($c, $w));
};
// Dummy-Werte, die nie in der Datei landen dürfen
$st = new Mem(); $st->v = array_merge($d, array('button_label' => 'Lesehilfe', 'offset' => 40, 'enabled' => false, 'contact_email' => 'person@shop.example', 'contact_phone' => '0123 456789', 'responsible_name' => 'Erika Muster', 'license_key' => 'DUMMY-LIZENZ', 'api_token' => 'DUMMY-TOKEN'));
$r = (new ConfigService($cat, $st, null, $clean))->export('wordpress', '2.5.7');
$json = ConfigFile::toJson($r['file']);
foreach (array('license', 'token', 'DUMMY', 'shop.example', '456789', 'Erika', 'Testshop', 'contact_', 'organisation') as $x) { check(!str_contains($json, $x), 'nicht im Export: ' . $x); }

// anderes System: Import prüft + übernimmt
$st2 = new Mem(); $st2->v = $d;
$svc2 = new ConfigService($cat, $st2, null, $clean);
$p = $svc2->previewFile($json, 'wordpress');
check($p['ok'], 'Datei-Vorschau ok');
$f = ConfigFile::parse($json)['file'];
$a = $svc2->apply($f['options'], $p['revision'], array_column($p['changes'], 'id'));
check($a['ok'], 'Import ok');
check($st2->v['button_label'] === 'Lesehilfe' && $st2->v['offset'] === 40 && $st2->v['enabled'] === false, 'Werte übernommen');
check($st2->v['contact_email'] === $d['contact_email'] && $st2->v['organisation'] === 'Testshop', 'Kontaktdaten unangetastet');
check($svc2->rollback($a['snapshot'])['ok'] && $st2->v['offset'] === 0 && $st2->v['enabled'] === true, 'Rollback');
echo "ok\n";
