<?php
/**
 * Plugin Name: Lotus Projects
 * Description: Projects, apartments and company settings for the Lotus Invest Group website. Bilingual (Albanian / English).
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * Author: Lotus Invest Group
 * Text Domain: lotus-projects
 */

if (!defined('ABSPATH')) exit;

define('LP_DIR', plugin_dir_path(__FILE__));
define('LP_URL', plugin_dir_url(__FILE__));

require LP_DIR . 'inc/schema.php';
require LP_DIR . 'inc/data.php';
require LP_DIR . 'inc/post-types.php';
require LP_DIR . 'inc/mail.php';
require LP_DIR . 'inc/security.php';
if (is_admin()) {
    require LP_DIR . 'inc/fields.php';
    require LP_DIR . 'inc/admin.php';
    require LP_DIR . 'inc/import.php';
}

register_activation_hook(__FILE__, function () {
    lp_register_types();
    flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
