<?php
/**
 * Hides the WordPress login. The login page moves to a private address, and /wp-login.php and /wp-admin
 * show a normal "not found" page to anyone who is not logged in.
 *
 * Change the address (or turn this off) in wp-config.php:
 *   define('LP_LOGIN_SLUG', 'my-private-address');   // default: lotus-hyrje
 *   define('LP_LOGIN_SLUG', false);                  // turns the hiding off
 */
if (!defined('ABSPATH')) exit;

function lp_login_slug() {
    $slug = defined('LP_LOGIN_SLUG') ? LP_LOGIN_SLUG : 'lotus-hyrje';
    return $slug ? trim((string) $slug, '/') : '';
}

function lp_request_path() {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = (string) parse_url(home_url('/'), PHP_URL_PATH);
    if ($base !== '/' && strpos($path, $base) === 0) $path = '/' . substr($path, strlen($base));
    return '/' . trim($path, '/');
}

function lp_hide_404() {
    nocache_headers();
    status_header(404);
    $tpl = get_404_template();
    if ($tpl && file_exists($tpl)) { include $tpl; } else { echo 'Not found.'; }
    exit;
}

if (lp_login_slug()) {
    // Nobody can open the real login file directly.
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'wp-login.php' && !defined('LP_LOGIN_VIA_SLUG')) {
        add_action('plugins_loaded', function () { status_header(404); nocache_headers(); echo 'Not found.'; exit; }, 0);
    }

    // The private address shows the normal login page.
    add_action('wp_loaded', function () {
        if (lp_request_path() !== '/' . lp_login_slug()) return;
        define('LP_LOGIN_VIA_SLUG', true);
        global $pagenow, $user_login, $error, $interim_login, $action, $redirect_to;
        $pagenow = 'wp-login.php';
        require ABSPATH . 'wp-login.php';
        exit;
    }, 0);

    // Every link WordPress builds to the login page uses the private address.
    add_filter('site_url', function ($url, $path, $scheme) {
        if ($scheme === 'rest' || strpos($url, 'wp-login.php') === false) return $url;
        return str_replace('wp-login.php', lp_login_slug(), $url);
    }, 10, 3);

    // /wp-admin shows "not found" unless you are already logged in.
    add_action('init', function () {
        $p = lp_request_path();
        if (strpos($p, '/wp-admin') !== 0) return;
        if (in_array(basename($p), ['admin-ajax.php', 'admin-post.php'], true)) return;
        if (!is_user_logged_in()) lp_hide_404();
    }, 0);
}

// Less for attackers to probe.
add_filter('xmlrpc_enabled', '__return_false');
add_filter('rest_endpoints', function ($e) {
    if (!is_user_logged_in()) { unset($e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)']); }
    return $e;
});
// ?author=1 and /author/name/ would reveal usernames, and this site has no author pages.
add_action('parse_request', function ($wp) {
    if (!is_admin() && !is_user_logged_in() && (isset($_GET['author']) || isset($wp->query_vars['author_name']))) {
        status_header(404); nocache_headers(); echo 'Not found.'; exit;
    }
});
add_action('template_redirect', function () {
    if (is_author()) { global $wp_query; $wp_query->set_404(); status_header(404); nocache_headers(); include get_404_template(); exit; }
});
add_filter('login_errors', function () { return 'Incorrect username or password.'; });
