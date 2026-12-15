<?php
/** Favicon, page titles, meta description, social sharing tags and structured data. */
if (!defined('ABSPATH')) exit;

function li_seo_page() {
    $site = 'Lotus Invest Group';
    if (is_singular('lotus_project')) {
        $id = get_queried_object_id();
        $title = get_the_title($id);
        return [
            'title' => $title . ' | ' . $site,
            'desc' => lp_get($id, 'card_text') ?: lp_get($id, 'lead') ?: $site,
            'image' => li_url(lp_get($id, 'hero') ?: get_post_thumbnail_id($id), 'large'),
            'url' => get_permalink($id), 'project' => $id,
        ];
    }
    if (is_front_page()) {
        return [
            'title' => $site . ' | ' . (lp_setting('home_title') ?: 'Zhvillim ndërtimor në Kosovë'),
            'desc' => lp_setting('home_text') ?: 'Lotus Invest Group investon dhe zhvillon projekte ndërtimore në Kosovë.',
            'image' => li_url(lp_setting('home_hero'), 'large'),
            'url' => home_url('/'), 'project' => 0,
        ];
    }
    return null;
}

add_filter('pre_get_document_title', function ($t) {
    $p = li_seo_page();
    return $p ? $p['title'] : $t;
});

add_action('wp_head', function () {
    $dir = get_theme_file_uri('assets/');
    echo '<link rel="icon" href="' . esc_url($dir . 'favicon.svg') . '" type="image/svg+xml">' . "\n";
    echo '<link rel="icon" href="' . esc_url($dir . 'favicon.ico') . '" sizes="48x48">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($dir . 'apple-touch-icon.png') . '">' . "\n";
    echo '<meta name="theme-color" content="#263C35">' . "\n";

    $p = li_seo_page();
    if (!$p) return;
    $desc = wp_html_excerpt($p['desc'], 160, '…');
    $tags = [
        'og:type' => $p['project'] ? 'article' : 'website', 'og:site_name' => 'Lotus Invest Group',
        'og:title' => $p['title'], 'og:description' => $desc, 'og:url' => $p['url'], 'og:locale' => 'sq_AL',
        'twitter:card' => 'summary_large_image', 'twitter:title' => $p['title'], 'twitter:description' => $desc,
    ];
    if ($p['image']) { $tags['og:image'] = $p['image']; $tags['twitter:image'] = $p['image']; }
    echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($p['url']) . '">' . "\n";
    foreach ($tags as $k => $v) {
        $attr = strpos($k, 'og:') === 0 ? 'property' : 'name';
        echo '<meta ' . $attr . '="' . esc_attr($k) . '" content="' . esc_attr($v) . '">' . "\n";
    }

    $org = [
        '@type' => 'Organization', '@id' => home_url('/#org'), 'name' => 'Lotus Invest Group', 'url' => home_url('/'),
        'logo' => get_theme_file_uri('assets/icon-512.png'),
    ];
    if ($ph = lp_phones()) $org['telephone'] = array_column($ph, 'num');
    if ($em = lp_setting('email')) $org['email'] = $em;
    if ($of = lp_setting('office')) $org['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $of, 'addressCountry' => 'XK'];
    $graph = [$org];
    if ($p['project']) {
        $graph[] = array_filter([
            '@type' => 'Residence', 'name' => get_the_title($p['project']), 'description' => $desc, 'url' => $p['url'],
            'image' => $p['image'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Podujevë', 'addressCountry' => 'XK'],
        ]);
    }
    echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
}, 5);

// WordPress would otherwise print its own site icon links on top of ours.
add_filter('site_icon_meta_tags', '__return_empty_array');
