<?php
/** Read helpers used by the theme. */
if (!defined('ABSPATH')) exit;

/** A field of a project or apartment. */
function lp_get($post_id, $key, $default = '') {
    $v = get_post_meta($post_id, 'lp_' . $key, true);
    return ($v === '' || $v === []) ? $default : $v;
}

/** A company setting. */
function lp_setting($key, $default = '') {
    $o = get_option('lp_settings', []);
    return isset($o[$key]) && $o[$key] !== '' && $o[$key] !== [] ? $o[$key] : $default;
}

function lp_projects() {
    return get_posts(['post_type' => 'lotus_project', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']]);
}

/** Apartments of one project as plain arrays, in the order set in the admin. */
function lp_flats($project_id) {
    $posts = get_posts([
        'post_type' => 'lotus_flat', 'numberposts' => -1,
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        'meta_key' => 'lp_project', 'meta_value' => (int) $project_id,
    ]);
    return array_map(function ($p) {
        $plan = (int) lp_get($p->ID, 'plan', 0);
        $from = (int) lp_get($p->ID, 'floor_from', 0);
        return [
            'id' => $p->ID,
            'code' => $p->post_title,
            'b' => (string) lp_get($p->ID, 'building'),
            'r' => (int) lp_get($p->ID, 'bedrooms', 0),
            'area' => (float) lp_get($p->ID, 'area', 0),
            'terrace' => (float) lp_get($p->ID, 'terrace', 0),
            'green' => (float) lp_get($p->ID, 'greenery', 0),
            'from' => $from,
            'to' => max($from, (int) lp_get($p->ID, 'floor_to', 0)),
            'ph' => (bool) lp_get($p->ID, 'penthouse', false),
            'status' => (string) lp_get($p->ID, 'status'),
            'thumb' => $plan ? (string) wp_get_attachment_image_url($plan, 'medium_large') : '',
            'plan' => $plan ? (string) wp_get_attachment_url($plan) : '',
        ];
    }, $posts);
}

/** Phone numbers as [['num' =>, 'label' =>, 'label_en' =>], ...]; understands the older single "phone" setting. */
function lp_phones() {
    $rows = lp_setting('phones', []);
    if (!$rows && lp_setting('phone')) $rows = [['num' => lp_setting('phone'), 'label' => '', 'label_en' => '']];
    return array_values(array_filter($rows, function ($r) { return !empty($r['num']); }));
}
