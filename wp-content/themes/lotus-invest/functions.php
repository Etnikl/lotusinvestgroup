<?php
if (!defined('ABSPATH')) exit;

require get_theme_file_path('inc/icons.php');
require get_theme_file_path('inc/template.php');
require get_theme_file_path('inc/seo.php');
require get_theme_file_path('inc/login.php');

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['script', 'style']);
});

add_action('wp_enqueue_scripts', function () {
    $v = function ($f) { return (string) filemtime(get_theme_file_path($f)); };
    wp_enqueue_style('li-font', 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap', [], null);
    wp_enqueue_style('li-site', get_theme_file_uri('assets/site.css'), [], $v('assets/site.css'));
    wp_enqueue_script('li-site', get_theme_file_uri('assets/site.js'), [], $v('assets/site.js'), true);
});

add_action('admin_notices', function () {
    if (!function_exists('lp_get')) echo '<div class="notice notice-error"><p>The Lotus Invest theme needs the <strong>Lotus Projects</strong> plugin. Please activate it.</p></div>';
});
