<?php
if (!defined('ABSPATH')) exit;

function lp_register_types() {
    register_post_type('lotus_project', [
        'labels' => [
            'name' => 'Projects', 'singular_name' => 'Project', 'add_new_item' => 'Add project',
            'add_new' => 'Add project', 'edit_item' => 'Edit project', 'all_items' => 'All projects', 'menu_name' => 'Projects',
        ],
        'public' => true,
        'menu_icon' => 'dashicons-building',
        'menu_position' => 5,
        'supports' => ['title', 'thumbnail', 'page-attributes'],
        'rewrite' => ['slug' => 'projects', 'with_front' => false],
        'has_archive' => false,
    ]);
    register_post_type('lotus_flat', [
        'labels' => [
            'name' => 'Apartments', 'singular_name' => 'Apartment', 'add_new_item' => 'Add apartment',
            'add_new' => 'Add apartment', 'edit_item' => 'Edit apartment', 'all_items' => 'All apartments',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'edit.php?post_type=lotus_project',
        'supports' => ['title', 'page-attributes'],
    ]);
}
add_action('init', 'lp_register_types');
