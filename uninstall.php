<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }

global $wpdb;
$table = $wpdb->prefix . 'sra_chunks';
$wpdb->query("DROP TABLE IF EXISTS $table");
delete_option('sra_settings');
delete_option('sra_version');


