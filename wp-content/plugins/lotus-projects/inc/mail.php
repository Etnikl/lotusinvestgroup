<?php
/** Contact form: stores each enquiry, emails it, and sends through the SMTP account set in Lotus Settings. */
if (!defined('ABSPATH')) exit;

/* Enquiries are kept in the admin, so nothing is lost if an email fails. */
add_action('init', function () {
    register_post_type('lotus_inquiry', [
        'labels' => ['name' => 'Enquiries', 'singular_name' => 'Enquiry', 'all_items' => 'All enquiries', 'edit_item' => 'Enquiry', 'menu_name' => 'Enquiries', 'search_items' => 'Search enquiries', 'not_found' => 'No enquiries yet.'],
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email-alt', 'menu_position' => 4,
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

    wp_insert_post(['post_type' => 'lotus_inquiry', 'post_status' => 'publish', 'post_title' => $name, 'post_content' => $body,
        'meta_input' => ['lp_phone' => $phone, 'lp_email' => $email, 'lp_project' => $project, 'lp_apt' => $apt]]);

    $to = lp_setting('mail_to') ?: lp_setting('email');
    $headers = ['Content-Type: text/plain; charset=UTF-8'];
    if ($email) $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
    $err = '';
    add_action('wp_mail_failed', function ($e) use (&$err) { $err = $e->get_error_message(); });
    $sent = is_email($to) && wp_mail($to, 'New enquiry' . ($project ? ' – ' . $project : '') . ' – ' . $name, $body, $headers);
    if ($sent) {
        delete_option('lp_mail_error');
    } else {
        // The enquiry is already saved, so the visitor is told it worked; the admin is warned that email is not working.
        update_option('lp_mail_error', ['time' => time(), 'msg' => $err ?: 'The server could not send the email. Set up SMTP in Lotus Settings.'], false);
    }
    return new WP_REST_Response(['ok' => true]);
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
    if ($ok) delete_option('lp_mail_error');
    wp_safe_redirect(admin_url('admin.php?page=lp-settings&mail=' . ($ok ? 'ok' : 'fail')));
    exit;
});

/* ---------- Enquiries in the admin: unread count in the side menu, columns, marked as read when opened ---------- */
function lp_unread_count() {
    $q = new WP_Query(['post_type' => 'lotus_inquiry', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1,
        'meta_query' => [['key' => 'lp_read', 'compare' => 'NOT EXISTS']], 'no_found_rows' => false]);
    return (int) $q->found_posts;
}

add_action('admin_menu', function () {
    global $menu;
    $n = lp_unread_count();
    if (!$n || !is_array($menu)) return;
    foreach ($menu as $i => $item) {
        if (($item[2] ?? '') === 'edit.php?post_type=lotus_inquiry') {
            $menu[$i][0] .= ' <span class="awaiting-mod">' . $n . '</span>';
            break;
        }
    }
}, 99);

add_filter('manage_lotus_inquiry_posts_columns', function () {
    return ['cb' => '<input type="checkbox">', 'title' => 'Name', 'lp_state' => '', 'lp_phone' => 'Phone', 'lp_email' => 'Email', 'lp_project' => 'Project', 'lp_apt' => 'Apartment', 'date' => 'Received'];
});
add_action('manage_lotus_inquiry_posts_custom_column', function ($col, $id) {
    if ($col === 'lp_state') {
        echo get_post_meta($id, 'lp_read', true) ? '' : '<span style="background:#d63638;color:#fff;border-radius:10px;padding:2px 9px;font-size:11px;font-weight:600">New</span>';
    } else {
        echo esc_html(get_post_meta($id, $col, true));
    }
}, 10, 2);
add_filter('manage_edit-lotus_inquiry_sortable_columns', function ($c) { return $c; });

add_filter('views_edit-lotus_inquiry', function ($views) {
    $n = lp_unread_count();
    $cls = (($_GET['lp_new'] ?? '') === '1') ? ' class="current"' : '';
    $views['lp_new'] = '<a href="' . esc_url(admin_url('edit.php?post_type=lotus_inquiry&lp_new=1')) . '"' . $cls . '>New <span class="count">(' . $n . ')</span></a>';
    return $views;
});
add_action('pre_get_posts', function ($q) {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'lotus_inquiry' && ($_GET['lp_new'] ?? '') === '1') {
        $q->set('meta_query', [['key' => 'lp_read', 'compare' => 'NOT EXISTS']]);
    }
});

// Opening an enquiry marks it as read.
add_action('load-post.php', function () {
    $id = absint($_GET['post'] ?? 0);
    if ($id && get_post_type($id) === 'lotus_inquiry' && current_user_can('edit_post', $id)) update_post_meta($id, 'lp_read', time());
});

// Bulk action to mark several as read.
add_filter('bulk_actions-edit-lotus_inquiry', function ($a) { $a['lp_mark_read'] = 'Mark as read'; return $a; });
add_filter('handle_bulk_actions-edit-lotus_inquiry', function ($url, $action, $ids) {
    if ($action === 'lp_mark_read') foreach ($ids as $id) if (current_user_can('edit_post', $id)) update_post_meta($id, 'lp_read', time());
    return $url;
}, 10, 3);

/* Warn in the admin when the last email could not be sent. */
add_action('admin_notices', function () {
    $e = get_option('lp_mail_error');
    if (!$e || !current_user_can('manage_options')) return;
    echo '<div class="notice notice-warning"><p><strong>Enquiry emails are not being delivered.</strong> Enquiries are still saved under Enquiries. Last error: '
        . esc_html($e['msg']) . '. Fix it in <a href="' . esc_url(admin_url('admin.php?page=lp-settings')) . '">Lotus Settings → Contact form email</a> and press “Send test email”.</p></div>';
});
