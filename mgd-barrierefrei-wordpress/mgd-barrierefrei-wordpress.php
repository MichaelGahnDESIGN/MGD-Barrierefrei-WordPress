<?php
/**
 * Plugin Name: MGD Barrierefrei
 * Plugin URI: https://theme.michael-gahn.de/plugins/plugin-barrierefrei-wordpress
 * Description: Bedienhilfe für Besucher und Generator für die Erklärung zur Barrierefreiheit, ohne Tracker.
 * Version: 2.5.11
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Michael Gahn DESIGN
 * Author URI: https://michael-gahn.de
 * License: GPL-2.0-or-later
 * Text Domain: mgd-barrierefrei
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('MGD_BARRIEREFREI_VERSION', '2.5.11');
define('MGD_BARRIEREFREI_FILE', __FILE__);
define('MGD_BARRIEREFREI_DIR', plugin_dir_path(__FILE__));
define('MGD_BARRIEREFREI_URL', plugin_dir_url(__FILE__));

require_once MGD_BARRIEREFREI_DIR . 'includes/class-mgd-barrierefrei-settings.php';
require_once MGD_BARRIEREFREI_DIR . 'includes/class-mgd-barrierefrei-statement.php';
require_once MGD_BARRIEREFREI_DIR . 'includes/class-mgd-barrierefrei-renderer.php';

// Baukasten aus MichaThemeV5-Pro > includes/Kit (bin/build-plugin-kit.php)
spl_autoload_register(static function (string $class): void {
    $prefix = 'Mgd\\Barrierefrei\\Kit\\';
    if (str_starts_with($class, $prefix)) {
        $file = MGD_BARRIEREFREI_DIR . 'includes/Kit/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

// Updater + MGD Tools Menü vom Baukasten
$mgd_updater = \Mgd\Barrierefrei\Kit\Platform\WordPress\Setup::updater(__FILE__, 'mgd-barrierefrei-wordpress', 'wordpress', MGD_BARRIEREFREI_VERSION, 'MGD Barrierefrei', \Mgd\Barrierefrei\Kit\Platform\WordPress\Tools::url());
// Reste vom alten Updater wegräumen, 1x pro Version
\Mgd\Barrierefrei\Kit\Platform\WordPress\Setup::cleanupLegacy('mgd-barrierefrei-wordpress', MGD_BARRIEREFREI_VERSION, ['mgd_barrierefrei_release_v1', 'mgd_admin_release_mgd-barrierefrei-wordpress']);

// Einstellungen unter MGD Tools - Seiten-Kennung bleibt mgd-barrierefrei, alte Links gehen weiter
\Mgd\Barrierefrei\Kit\Platform\WordPress\Setup::tools(__FILE__, 'mgd-barrierefrei-wordpress', 'wordpress', MGD_BARRIEREFREI_VERSION, 'MGD Barrierefrei', $mgd_updater, [
    'slug' => 'plugin-barrierefrei-wordpress',
    'repo' => 'MGD-Barrierefrei-WordPress',
    'settings' => ['page' => 'mgd-barrierefrei', 'legacy' => ['mgd-barrierefrei-info'], 'title' => 'Barrierefrei', 'cap' => 'manage_options', 'frame' => true, 'intro' => 'Hier stellst du Barrierefrei ein.', 'render' => static function (): void { MGD_Barrierefrei_Settings::$instance?->page(); }],
    'license' => false,
]);

// Konfig sichern (Export/Import/Snapshots) unter MGD Tools - nur Darstellung, Kontaktdaten bleiben draussen
\Mgd\Barrierefrei\Kit\Platform\WordPress\Setup::config('mgd-barrierefrei-wordpress', 'MGD Barrierefrei', 'wordpress', MGD_BARRIEREFREI_VERSION, MGD_BARRIEREFREI_DIR . 'config/optionen.json', MGD_Barrierefrei_Settings::OPTION_NAME, null,
    static function (array $werte): ?array {
        $clean = MGD_Barrierefrei_Settings::sanitize(array_merge(MGD_Barrierefrei_Settings::defaults(), $werte), MGD_Barrierefrei_Settings::defaults());
        // nur vorhandene Felder zurück
        return array_merge($werte, array_intersect_key($clean, $werte));
    });

add_action('plugins_loaded', static function (): void {
    $settings = new MGD_Barrierefrei_Settings();
    MGD_Barrierefrei_Settings::$instance = $settings;
    $statement = new MGD_Barrierefrei_Statement($settings);

    $settings->register($statement);
    (new MGD_Barrierefrei_Renderer($settings))->register();
});

register_activation_hook(__FILE__, static function (): void {
    if (get_option(MGD_Barrierefrei_Settings::OPTION_NAME, null) === null) {
        add_option(MGD_Barrierefrei_Settings::OPTION_NAME, MGD_Barrierefrei_Settings::defaults(), '', false);
    }
});
