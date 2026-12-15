<?php
if (!defined('ABSPATH')) exit;

/* ---------- edit screens ---------- */
function lp_meta_boxes() {
    foreach (['lotus_project' => lp_project_schema(), 'lotus_flat' => lp_flat_schema()] as $type => $schema) {
        foreach ($schema as $title => $fields) {
            add_meta_box('lp_' . sanitize_title($title), $title, function ($post) use ($fields) {
                wp_nonce_field('lp_save', 'lp_nonce', false);
                foreach ($fields as $key => $def) {
                    $value = get_post_meta($post->ID, 'lp_' . $key, true);
                    // New apartments can be opened already linked to a project.
                    if ($key === 'project' && !$value && isset($_GET['lp_project'])) $value = absint($_GET['lp_project']);
                    lp_render_field("lp[$key]", $def, $value, get_post_meta($post->ID, "lp_{$key}_en", true));
                }
            }, $type, 'normal', 'high');
        }
    }
}
add_action('add_meta_boxes', 'lp_meta_boxes');

function lp_save($post_id, $post) {
    $schemas = ['lotus_project' => 'lp_project_schema', 'lotus_flat' => 'lp_flat_schema'];
    if (!isset($schemas[$post->post_type], $_POST['lp_nonce'])) return;
    if (!wp_verify_nonce($_POST['lp_nonce'], 'lp_save') || !current_user_can('edit_post', $post_id)) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;

    $clean = lp_clean(lp_flatten($schemas[$post->post_type]()), wp_unslash($_POST['lp'] ?? []));
    foreach ($clean as $key => $value) update_post_meta($post_id, 'lp_' . $key, wp_slash($value));
}
add_action('save_post', 'lp_save', 10, 2);

/* English caption for gallery photos. */
add_filter('attachment_fields_to_edit', function ($fields, $post) {
    $fields['lp_caption_en'] = ['label' => 'Caption (English)', 'input' => 'text', 'value' => get_post_meta($post->ID, 'lp_caption_en', true)];
    return $fields;
}, 10, 2);
add_filter('attachment_fields_to_save', function ($post, $attachment) {
    if (isset($attachment['lp_caption_en'])) update_post_meta($post['ID'], 'lp_caption_en', sanitize_text_field($attachment['lp_caption_en']));
    return $post;
}, 10, 2);

/* ---------- apartment list: columns, project filter, quick overview ---------- */
add_filter('manage_lotus_flat_posts_columns', function ($cols) {
    return ['cb' => $cols['cb'], 'title' => 'Type', 'lp_project' => 'Project', 'lp_building' => 'Building', 'lp_bedrooms' => 'Bedrooms', 'lp_area' => 'm²', 'lp_status' => 'Availability'];
});
add_action('manage_lotus_flat_posts_custom_column', function ($col, $id) {
    if ($col === 'lp_project') {
        echo esc_html(get_the_title((int) lp_get($id, 'project', 0)));
    } elseif ($col === 'lp_status') {
        echo esc_html(lp_flat_schema()['Apartment']['status']['options'][lp_get($id, 'status')] ?? '');
    } elseif (strpos($col, 'lp_') === 0) {
        echo esc_html(lp_get($id, substr($col, 3)));
    }
}, 10, 2);
add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'lotus_flat') return;
    echo '<select name="lp_project"><option value="">All projects</option>';
    foreach (get_posts(['post_type' => 'lotus_project', 'numberposts' => -1, 'post_status' => 'any']) as $p) {
        echo '<option value="' . (int) $p->ID . '"' . selected(absint($_GET['lp_project'] ?? 0), $p->ID, false) . '>' . esc_html($p->post_title) . '</option>';
    }
    echo '</select>';
});
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'lotus_flat') return;
    if (!empty($_GET['lp_project'])) {
        $q->set('meta_key', 'lp_project');
        $q->set('meta_value', absint($_GET['lp_project']));
    }
    if (!isset($_GET['orderby'])) $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
});
add_filter('post_row_actions', function ($actions, $post) {
    if ($post->post_type === 'lotus_project') {
        $actions['lp_flats'] = '<a href="' . esc_url(admin_url('edit.php?post_type=lotus_flat&lp_project=' . $post->ID)) . '">Apartments</a>';
        $actions['lp_add'] = '<a href="' . esc_url(admin_url('post-new.php?post_type=lotus_flat&lp_project=' . $post->ID)) . '">Add apartment</a>';
    }
    return $actions;
}, 10, 2);

/* ---------- company settings ---------- */
add_action('admin_menu', function () {
    add_menu_page('Lotus Settings', 'Lotus Settings', 'manage_options', 'lp-settings', 'lp_settings_page', 'dashicons-admin-home', 6);
});

function lp_settings_page() {
    $saved = get_option('lp_settings', []);
    echo '<div class="wrap"><h1>Lotus Settings</h1>';
    if (isset($_GET['updated'])) echo '<div class="notice notice-success"><p>Saved.</p></div>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lp_settings">';
    wp_nonce_field('lp_settings');
    foreach (lp_settings_schema() as $title => $fields) {
        echo '<div class="postbox"><h2 class="hndle" style="padding:8px 12px">' . esc_html($title) . '</h2><div class="inside">';
        foreach ($fields as $key => $def) lp_render_field("lp[$key]", $def, $saved[$key] ?? '', $saved[$key . '_en'] ?? '');
        echo '</div></div>';
    }
    submit_button('Save settings');
    echo '</form>';
    lp_mail_test_box();
    lp_import_box();
    echo '</div>';
}

add_action('admin_post_lp_settings', function () {
    if (!current_user_can('manage_options')) wp_die('Not allowed.');
    check_admin_referer('lp_settings');
    $old = get_option('lp_settings', []);
    $new = lp_clean(lp_flatten(lp_settings_schema()), wp_unslash($_POST['lp'] ?? []));
    foreach (['smtp_pass', 'ts_secret'] as $k) if (($new[$k] ?? '') === '') $new[$k] = $old[$k] ?? '';
    update_option('lp_settings', $new);
    wp_safe_redirect(admin_url('admin.php?page=lp-settings&updated=1'));
    exit;
});

/* ---------- assets ---------- */
add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if ($hook !== 'toplevel_page_lp-settings' && !in_array($screen->post_type, ['lotus_project', 'lotus_flat'], true)) return;
    if (!in_array($hook, ['post.php', 'post-new.php', 'toplevel_page_lp-settings'], true)) return;
    wp_enqueue_media();
    wp_enqueue_style('lp-admin', LP_URL . 'admin.css', [], filemtime(LP_DIR . 'admin.css'));
    wp_enqueue_script('lp-admin', LP_URL . 'admin.js', ['jquery', 'jquery-ui-sortable'], filemtime(LP_DIR . 'admin.js'), true);
});
