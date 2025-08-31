<?php
/**
 * Plugin Name: Site RAG Assistant
 * Description: Scrape your WordPress site's content and power an AI Q&A that answers strictly from your site's content.
 * Version: 0.1.0
 * Author: Your Name
 * License: GPLv2 or later
 * Text Domain: site-rag-assistant
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

define('SRA_VERSION', '0.1.0');
define('SRA_PLUGIN_FILE', __FILE__);
define('SRA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SRA_PLUGIN_URL', plugin_dir_url(__FILE__));

// Autoload classes in includes/
spl_autoload_register(function ($class) {
    if (strpos($class, 'SRA_') !== 0) {
        return;
    }
    $file = SRA_PLUGIN_DIR . 'includes/' . 'class-' . strtolower(str_replace('SRA_', '', $class)) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once SRA_PLUGIN_DIR . 'includes/helpers.php';

function sra_run() {
    $plugin = new SRA_Plugin();
    $plugin->run();
}

register_activation_hook(__FILE__, ['SRA_Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['SRA_Plugin', 'deactivate']);

add_action('plugins_loaded', 'sra_run');


