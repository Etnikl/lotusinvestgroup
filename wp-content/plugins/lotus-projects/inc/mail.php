<?php
/** Contact form: stores each enquiry, emails it, and sends through the SMTP account set in Lotus Settings. */
if (!defined('ABSPATH')) exit;

/* Enquiries are kept in the admin, so nothing is lost if an email fails. */
add_action('init', function () {
    register_post_type('lotus_inquiry', [
        'labels' => ['name' => 'Enquiries', 'singular_name' => 'Enquiry', 'all_items' => 'Enquiries', 'edit_item' => 'Enquiry'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=lotus_project',
        'supports' => ['title', 'editor'], 'capabilities' => ['create_posts' => 'do_not_allow'], 'map_meta_cap' => true,
    ]);
});

/** SMTP value: a constant in wp-config.php wins over the admin setting (LP_SMTP_HOST, LP_SMTP_PORT, LP_SMTP_SEC, LP_SMTP_USER, LP_SMTP_PASS, LP_SMTP_FROM). */
function lp_smtp($key) {
    $const = 'LP_SMTP_' . strtoupper($key);
    return defined($const) ? constant($const) : lp_setting('smtp_' . $key);
}

add_action('phpmailer_init', function ($m) {
    if (!lp_smtp('host')) return;
    $m->isSMTP();
    $m->Host = lp_smtp('host');
    $m->Port = (int) (lp_smtp('port') ?: 587);
    $sec = lp_smtp('sec');
    $m->SMTPSecure = $sec === 'ssl' ? 'ssl' : ($sec === 'tls' ? 'tls' : '');
    $m->SMTPAutoTLS = $sec === 'tls';
    if (lp_smtp('user')) { $m->SMTPAuth = true; $m->Username = lp_smtp('user'); $m->Password = lp_smtp('pass'); }
    $from = lp_smtp('from') ?: lp_smtp('user');
    if (is_email($from)) $m->setFrom($from, 'Lotus Invest Group', false);
});
add_filter('wp_mail_from_name', function () { return 'Lotus Invest Group'; });

add_action('rest_api_init', function () {
    register_rest_route('lotus/v1', '/inquiry', [
        'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'lp_handle_inquiry',
    ]);
});

/** Signed timestamp printed into the page; a form must come back with a valid, 3 seconds to 24 hours old token. */
function lp_form_token() {
    $t = time();
    return $t . '.' . hash_hmac('sha256', (string) $t, wp_salt('auth'));
}
function lp_token_ok($tok) {
    $p = explode('.', (string) $tok);
    if (count($p) !== 2 || !ctype_digit($p[0])) return false;
    $age = time() - (int) $p[0];
    return hash_equals(hash_hmac('sha256', $p[0], wp_salt('auth')), $p[1]) && $age >= 3 && $age <= DAY_IN_SECONDS;
}
function lp_turnstile_ok($response) {
    $secret = lp_setting('ts_secret');
    if (!lp_setting('ts_site') || !$secret) return true;
    if ((string) $response === '') return false;
    $res = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', ['timeout' => 10, 'body' => [
        'secret' => $secret, 'response' => $response, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]]);
    if (is_wp_error($res)) return true; // do not lose a real customer if Cloudflare is unreachable
    $j = json_decode(wp_remote_retrieve_body($res), true);
    return !empty($j['success']);
}

function lp_handle_inquiry(WP_REST_Request $r) {
    $fail = function ($code, $status = 400) { return new WP_REST_Response(['ok' => false, 'error' => $code], $status); };

    // Bots fill the hidden field or submit instantly.
    if ((string) $r['website'] !== '' || !lp_token_ok($r['tok'])) return new WP_REST_Response(['ok' => true]);
    if (!lp_turnstile_ok($r['cf'])) return $fail('captcha');

    $name = sanitize_text_field((string) $r['name']);
    $phone = sanitize_text_field((string) $r['phone']);
    $email = sanitize_email((string) $r['email']);
    $apt = sanitize_text_field((string) $r['apartment']);
    $msg = sanitize_textarea_field((string) $r['message']);
    $project = sanitize_text_field((string) $r['project']);
    if ($name === '' || $phone === '') return $fail('missing');
    if ((string) $r['email'] !== '' && !$email) return $fail('email');
    if (strlen($msg) > 3000) return $fail('long');
    // Links in the message are a spam sign; real customers rarely send them. Pretend it worked.
    if (preg_match_all('#https?://|www\\.#i', $name . ' ' . $msg) > 1) return new WP_REST_Response(['ok' => true]);
    $hash = 'lp_dup_' . md5($name . $phone . $msg);
    if (get_transient($hash)) return new WP_REST_Response(['ok' => true]);
    set_transient($hash, 1, 10 * MINUTE_IN_SECONDS);

    $key = 'lp_rate_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt());
    $n = (int) get_transient($key);
    if ($n >= 5) return $fail('rate', 429);
    set_transient($key, $n + 1, HOUR_IN_SECONDS);

    $lines = ['Name: ' . $name, 'Phone: ' . $phone];
    if ($email) $lines[] = 'Email: ' . $email;
    if ($project) $lines[] = 'Project: ' . $project;
    if ($apt) $lines[] = 'Apartment: ' . $apt;
    if ($msg !== '') { $lines[] = ''; $lines[] = $msg; }
    $body = implode("\n", $lines);

    wp_insert_post(['post_type' => 'lotus_inquiry', 'post_status' => 'publish', 'post_title' => $name . ' · ' . $phone, 'post_content' => $body]);

    $to = lp_setting('mail_to') ?: lp_setting('email');
    if (!is_email($to)) return $fail('config', 500);
    $headers = ['Content-Type: text/plain; charset=UTF-8'];
    if ($email) $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
    $sent = wp_mail($to, 'New enquiry' . ($project ? ' – ' . $project : '') . ' – ' . $name, $body, $headers);
    return $sent ? new WP_REST_Response(['ok' => true]) : $fail('send', 500);
}

/* Settings page: a test email, so the client's SMTP can be checked straight away. */
function lp_mail_test_box() {
    echo '<div class="postbox"><h2 class="hndle" style="padding:8px 12px">Test the email</h2><div class="inside">';
    if (isset($_GET['mail'])) {
        echo $_GET['mail'] === 'ok'
            ? '<div class="notice notice-success inline"><p>Test email sent. Check the inbox (and spam).</p></div>'
            : '<div class="notice notice-error inline"><p>Sending failed: ' . esc_html(get_transient('lp_mail_error') ?: 'unknown error') . '</p></div>';
    }
    echo '<p>Save the settings first, then send a test message to the address above.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lp_mail_test">';
    wp_nonce_field('lp_mail_test');
    submit_button('Send test email', 'secondary', 'submit', false);
    echo '</form></div></div>';
}

add_action('admin_post_lp_mail_test', function () {
    if (!current_user_can('manage_options')) wp_die('Not allowed.');
    check_admin_referer('lp_mail_test');
    add_action('wp_mail_failed', function ($e) { set_transient('lp_mail_error', $e->get_error_message(), 300); });
    $to = lp_setting('mail_to') ?: lp_setting('email');
    $ok = is_email($to) && wp_mail($to, 'Lotus website: test email', "This is a test message from the Lotus Invest Group website.\nIf you can read it, enquiries will arrive here.");
    wp_safe_redirect(admin_url('admin.php?page=lp-settings&mail=' . ($ok ? 'ok' : 'fail')));
    exit;
});
