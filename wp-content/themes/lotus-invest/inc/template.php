<?php
/** Small output helpers. Albanian is printed; English travels in data-en and is swapped in the browser. */
if (!defined('ABSPATH')) exit;

/** Print one element with both languages. */
function li_el($tag, $sq, $en = '', $class = '') {
    if ($sq === '' && $en === '') return;
    $tag = tag_escape($tag);
    echo "<$tag" . ($class ? ' class="' . esc_attr($class) . '"' : '') . ' data-en="' . esc_attr($en !== '' ? $en : $sq) . '">' . esc_html($sq !== '' ? $sq : $en) . "</$tag>";
}

/** A bilingual project field. */
function li_field($tag, $id, $key, $class = '') {
    li_el($tag, lp_get($id, $key), lp_get($id, $key . '_en'), $class);
}

/** A bilingual company setting. */
function li_set($tag, $key, $class = '') {
    li_el($tag, lp_setting($key), lp_setting($key . '_en'), $class);
}

function li_url($attachment, $size = 'full') {
    return $attachment ? (string) wp_get_attachment_image_url((int) $attachment, $size) : '';
}

function li_img($attachment, $alt = '', $class = '', $size = 'full', $lazy = true) {
    $url = li_url($attachment, $size);
    if (!$url) return;
    echo '<img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '"' . ($class ? ' class="' . esc_attr($class) . '"' : '') . ($lazy ? ' loading="lazy"' : '') . '>';
}

function li_button($href, $sq, $en, $class = '') {
    echo '<a class="btn ' . esc_attr($class) . '" href="' . esc_url($href) . '">';
    li_el('span', $sq, $en);
    echo '<i aria-hidden="true">→</i></a>';
}
