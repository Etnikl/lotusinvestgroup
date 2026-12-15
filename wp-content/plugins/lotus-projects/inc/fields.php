<?php
/** Renders and saves the fields described in schema.php. */
if (!defined('ABSPATH')) exit;

function lp_render_field($name, $def, $value, $value_en = '') {
    list($type, $label) = $def;
    $id = sanitize_html_class(str_replace(['[', ']'], '_', $name));
    echo '<div class="lp-field lp-' . esc_attr($type) . '"><label class="lp-label" for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';

    if (!empty($def['bi'])) {
        $en_name = preg_replace('/\]$/', '_en]', $name);
        echo '<div class="lp-bi">';
        foreach (['SQ' => [$name, $value, $id], 'EN' => [$en_name, $value_en, $id . '_en']] as $lang => $f) {
            echo '<div><span class="lp-tag">' . $lang . '</span>';
            if ($type === 'textarea') {
                echo '<textarea rows="3" id="' . esc_attr($f[2]) . '" name="' . esc_attr($f[0]) . '">' . esc_textarea($f[1]) . '</textarea>';
            } else {
                echo '<input type="text" id="' . esc_attr($f[2]) . '" name="' . esc_attr($f[0]) . '" value="' . esc_attr($f[1]) . '">';
            }
            echo '</div>';
        }
        echo '</div></div>';
        return;
    }

    switch ($type) {
        case 'textarea':
            echo '<textarea rows="3" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
            break;
        case 'number':
            echo '<input type="number" step="any" min="0" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
            break;
        case 'password':
            echo '<input type="password" autocomplete="new-password" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="" placeholder="' . ($value ? '•••••••• (saved)' : '') . '">';
            break;
        case 'check':
            echo '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1"' . checked($value, '1', false) . '>';
            break;
        case 'select':
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
            foreach ($def['options'] as $k => $text) {
                echo '<option value="' . esc_attr($k) . '"' . selected((string) $value, (string) $k, false) . '>' . esc_html($text) . '</option>';
            }
            echo '</select>';
            break;
        case 'project':
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" required><option value="">Choose a project</option>';
            foreach (get_posts(['post_type' => 'lotus_project', 'numberposts' => -1, 'post_status' => 'any']) as $p) {
                echo '<option value="' . (int) $p->ID . '"' . selected((int) $value, $p->ID, false) . '>' . esc_html($p->post_title) . '</option>';
            }
            echo '</select>';
            break;
        case 'image':
        case 'gallery':
            $ids = array_filter(array_map('intval', explode(',', (string) $value)));
            echo '<div class="lp-media" data-multiple="' . ($type === 'gallery' ? 1 : 0) . '">';
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(implode(',', $ids)) . '">';
            echo '<ul class="lp-thumbs">';
            foreach ($ids as $att) {
                echo '<li data-id="' . $att . '">' . wp_get_attachment_image($att, 'thumbnail') . '<button type="button" class="lp-x" aria-label="Remove image">×</button></li>';
            }
            echo '</ul><button type="button" class="button lp-pick">' . ($type === 'gallery' ? 'Add photos' : 'Choose image') . '</button></div>';
            break;
        case 'list':
            $rows = is_array($value) ? array_values($value) : [];
            echo '<div class="lp-list"><div class="lp-rows">';
            foreach ($rows as $i => $row) lp_render_row($name, $def, $i, $row);
            echo '</div><template>';
            lp_render_row($name, $def, '__i__', []);
            echo '</template><button type="button" class="button lp-add">Add row</button></div>';
            break;
        default:
            echo '<input type="text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
    }
    echo '</div>';
}

function lp_render_row($name, $def, $i, $row) {
    echo '<div class="lp-row"><div class="lp-tools"><button type="button" class="button-link lp-up">↑</button><button type="button" class="button-link lp-down">↓</button><button type="button" class="button-link lp-del">Remove</button></div>';
    foreach ($def['fields'] as $k => $f) {
        lp_render_field($name . '[' . $i . '][' . $k . ']', $f, $row[$k] ?? '', $row[$k . '_en'] ?? '');
    }
    echo '</div>';
}

/** Clean submitted values according to a flat [key => definition] map. */
function lp_clean($fields, $in) {
    $out = [];
    foreach ($fields as $key => $def) {
        $type = $def[0];
        $keys = empty($def['bi']) ? [$key] : [$key, $key . '_en'];
        foreach ($keys as $k) {
            $v = $in[$k] ?? '';
            if ($type === 'list') {
                $rows = [];
                foreach (is_array($v) ? $v : [] as $row) {
                    if (!is_array($row)) continue;
                    $clean = lp_clean($def['fields'], $row);
                    $has = array_filter($clean, function ($x, $n) use ($def) {
                        return $x !== '' && ($def['fields'][$n][0] ?? '') !== 'select';
                    }, ARRAY_FILTER_USE_BOTH);
                    if ($has) $rows[] = $clean;
                }
                $out[$k] = $rows;
                continue;
            }
            $v = is_string($v) ? $v : '';
            switch ($type) {
                case 'textarea': $out[$k] = sanitize_textarea_field($v); break;
                case 'number':   $out[$k] = is_numeric(str_replace(',', '.', $v)) ? (string) (0 + str_replace(',', '.', $v)) : ''; break;
                case 'check':    $out[$k] = $v ? '1' : ''; break;
                case 'password': $out[$k] = trim($v); break;
                case 'select':   $out[$k] = array_key_exists($v, $def['options']) ? $v : ''; break;
                case 'project':  $out[$k] = (string) absint($v); break;
                case 'image':
                case 'gallery':  $out[$k] = implode(',', array_filter(array_map('absint', explode(',', $v)))); break;
                default:         $out[$k] = sanitize_text_field($v);
            }
        }
    }
    return $out;
}

function lp_flatten($schema) {
    $fields = [];
    foreach ($schema as $group) $fields += $group;
    return $fields;
}
