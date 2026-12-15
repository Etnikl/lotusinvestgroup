<?php
/** One-click import of the starting content: company texts, Lotus Living and its 17 apartment layouts. */
if (!defined('ABSPATH')) exit;

function lp_import_box() {
    echo '<div class="postbox"><h2 class="hndle" style="padding:8px 12px">Starting content</h2><div class="inside">';
    if (get_option('lp_imported')) {
        echo '<p>Lotus Living has already been imported.</p></div></div>';
        return;
    }
    echo '<p>Adds the company texts, the Lotus Living project, its 17 apartment layouts and all images. Run it once on a new site.</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="lp_import">';
    wp_nonce_field('lp_import');
    submit_button('Import Lotus Living', 'secondary', 'submit', false);
    echo '</form></div></div>';
}

add_action('admin_post_lp_import', function () {
    if (!current_user_can('manage_options')) wp_die('Not allowed.');
    check_admin_referer('lp_import');
    $done = lp_import();
    if (is_wp_error($done)) wp_die(esc_html($done->get_error_message()));
    wp_safe_redirect(admin_url('admin.php?page=lp-settings&updated=1'));
    exit;
});

function lp_import_image($file, $sq = '', $en = '') {
    static $done = [];
    if (isset($done[$file])) return $done[$file];
    $up = wp_upload_bits($file, null, file_get_contents(LP_DIR . 'demo/' . $file));
    if (!empty($up['error'])) return 0;
    $id = wp_insert_attachment([
        'post_mime_type' => wp_check_filetype($up['file'])['type'],
        'post_title' => $sq ?: pathinfo($file, PATHINFO_FILENAME),
        'post_excerpt' => $sq,
        'post_status' => 'inherit',
    ], $up['file']);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $up['file']));
    if ($sq) update_post_meta($id, '_wp_attachment_image_alt', $sq);
    if ($en) update_post_meta($id, 'lp_caption_en', $en);
    return $done[$file] = $id;
}

function lp_import() {
    if (get_option('lp_imported')) return new WP_Error('lp', 'Already imported.');
    if (function_exists('set_time_limit')) @set_time_limit(600);
    update_option('lp_imported', 1);

    // Turn [sq, en] pairs into the two stored keys.
    $bi = function (array $pairs) {
        $out = [];
        foreach ($pairs as $k => $v) { $out[$k] = $v[0]; $out[$k . '_en'] = $v[1]; }
        return $out;
    };
    $img = 'lp_import_image';

    $gallery = [];
    foreach ([
        ['front', 'Fasada kryesore', 'Main facade'], ['angle', 'Pamje nga këndi', 'Corner view'],
        ['hero', 'Fasada në perëndim', 'Facade at sunset'], ['corner', 'Vertikaliteti dhe ballkonet', 'Height and balconies'],
        ['street', 'Niveli i rrugës', 'Street level'], ['plaza', 'Hapësira publike para lokaleve', 'Public space in front of the shops'],
        ['side', 'Fasada anësore', 'Side facade'], ['winter', 'Fasada anësore në dimër', 'Side facade in winter'],
        ['roof', 'Tarracat e niveleve të sipërme', 'Upper floor terraces'], ['balcony', 'Mbrëmje në ballkon', 'Evening on the balcony'],
        ['lobby', 'Hyrja dhe korridori', 'Entrance and corridor'], ['living', 'Dhoma e ditës', 'Living room'],
        ['axon', 'Paraqitja aksonometrike', 'Axonometric view'], ['site', 'Situacioni i objektit', 'Site plan'],
    ] as $g) $gallery[] = $img($g[0] . '.jpg', $g[1], $g[2]);

    $facts = [];
    foreach ([
        ['2', 'objekte, secili me hyrje të veçantë', 'buildings, each with its own entrance'],
        ['9', 'kate banimi mbi përdhesë', 'residential floors above the ground floor'],
        ['17', 'tipe banesash, nga një deri në tri dhoma gjumi dhe penthouse', 'apartment layouts, one to three bedrooms and penthouses'],
        ['55–183 m²', 'sipërfaqe banimi, pa tarraca', 'living area, terraces extra'],
    ] as $f) $facts[] = ['num' => $f[0], 'label' => $f[1], 'label_en' => $f[2]];

    $materials = [
        ['img' => $img('travertine.jpg')] + $bi(['title' => ['Gur travertin', 'Travertine stone'], 'text' => ['Fasadë me gur natyral dhe karakter të përhershëm.', 'A natural stone facade with a timeless character.']]),
        ['img' => $img('window.jpg')] + $bi(['title' => ['Dritare antracit', 'Anthracite windows'], 'text' => ['Korniza PVC me përfundim antracit.', 'PVC frames in an anthracite finish.']]),
        ['img' => $img('glass.jpg')] + $bi(['title' => ['Ballkone me xham', 'Glass balconies'], 'text' => ['Parmakë me xham të laminuar që e lënë pamjen të hapur.', 'Laminated glass railings that keep the view open.']]),
    ];

    $amenities = [];
    foreach ([
        ['garage', 'Garazhë nëntokësore', 'Underground garage'], ['camera', 'Video-mbikëqyrje 24/7', '24/7 video surveillance'],
        ['home', 'Teknologji smart home', 'Smart home technology'], ['cool', 'Ftohje qendrore', 'Central cooling'],
        ['lift', 'Ashensorë', 'Elevators'], ['play', 'Kënd lojërash për fëmijë', "Children's playground"],
        ['tree', 'Sipërfaqe të gjelbra', 'Landscaped green areas'], ['shop', 'Lokale në përdhesë', 'Ground floor shops'],
    ] as $a) $amenities[] = ['icon' => $a[0], 'label' => $a[1], 'label_en' => $a[2]];

    $meta = [
        'logo' => $img('logo-lotus-living.png'), 'hero' => $img('corner.jpg'), 'featured' => '1',
        'facts' => $facts, 'materials' => $materials, 'gallery' => implode(',', $gallery),
        'am_image' => $img('street.jpg'), 'amenities' => $amenities, 'loc_image' => $img('site.jpg'),
    ] + $bi([
        'card_text' => ['Dy objekte banesore me lokale në përdhesë, në Podujevë. Ndërtimi fillon në vitin 2027.', 'Two residential buildings with ground floor shops in Podujevë. Construction begins in 2027.'],
        'slogan' => ['Ku jeta lulëzon', 'Where life blossoms'],
        'lead' => ['Dy objekte banesore në zemër të Podujevës. Ndërtimi fillon në vitin 2027.', 'Two residential buildings in the heart of Podujevë. Construction begins in 2027.'],
        'intro_a' => ['Një rezidencë e formuar nga', 'A residence shaped by'],
        'intro_mark' => ['travertini, antraciti dhe drita,', 'travertine, anthracite and light,'],
        'intro_b' => ['me lokale në përdhesë dhe gjelbërim përreth', 'with shops at street level and greenery around it'],
        'intro_text' => ['Lotus Living zhvillohet nga Lotus Invest Group. Hapjet e mëdha me xham sjellin dritë natyrale, ndërsa ballkonet dhe tarracat e zgjerojnë shtëpinë jashtë.', 'Lotus Living is developed by Lotus Invest Group. Large glazed openings bring in daylight, and balconies and terraces extend the home outdoors.'],
        'am_title' => ['Komoditet i përditshëm', 'Everyday comfort'],
        'loc_title' => ['Në zemër të Podujevës', 'In the heart of Podujevë'],
        'loc_text' => ['Pozitë qendrore, me shërbimet e përditshme dhe të qytetit në afërsi.', 'A central position with everyday amenities and city services close by.'],
    ]);

    $project = wp_insert_post(['post_type' => 'lotus_project', 'post_status' => 'publish', 'post_title' => 'Lotus Living', 'post_name' => 'lotus-living'], true);
    if (is_wp_error($project)) { delete_option('lp_imported'); return $project; }
    foreach ($meta as $k => $v) update_post_meta($project, 'lp_' . $k, wp_slash($v));
    set_post_thumbnail($project, $img('angle.jpg'));

    // code, building, floor from, floor to, bedrooms, area, terrace, greenery, penthouse
    $flats = [
        ['01','A',1,7,2,75.3], ['02','A',1,7,1,55.3], ['03','A',1,7,1,56.2], ['04','A',1,7,3,138.1],
        ['05','B',1,7,3,106.2], ['06','B',1,7,2,89.5], ['07','B',1,7,2,82.8], ['08','B',1,7,2,80.7],
        ['09','A',8,8,2,94.8,35.8], ['09A','A',8,8,3,121.7,35.7], ['10','A',8,8,2,99.7], ['11','A',8,8,2,90.6],
        ['12','B',8,8,2,72.2,18.3], ['12B','B',8,8,3,99.3,18.5], ['13','B',8,8,1,62.1,21.6],
        ['14','A',9,9,3,182.94,149.15,42.61,1], ['15','B',9,9,3,155.9,89.8,25.1,1],
    ];
    foreach ($flats as $i => $f) {
        $id = wp_insert_post(['post_type' => 'lotus_flat', 'post_status' => 'publish', 'post_title' => $f[0], 'menu_order' => $i + 1]);
        $m = ['project' => (string) $project, 'building' => $f[1], 'floor_from' => $f[2], 'floor_to' => $f[3], 'bedrooms' => $f[4],
              'area' => $f[5], 'terrace' => $f[6] ?? '', 'greenery' => $f[7] ?? '', 'penthouse' => empty($f[8]) ? '' : '1',
              'status' => '', 'plan' => $img('t' . strtolower($f[0]) . '.jpg')];
        foreach ($m as $k => $v) update_post_meta($id, 'lp_' . $k, (string) $v);
    }

    $stats = [];
    foreach ([['2', 'objekte', 'buildings'], ['17', 'tipe banesash', 'layouts'], ['2027', 'fillon ndërtimi', 'construction starts']] as $s) {
        $stats[] = ['num' => $s[0], 'label' => $s[1], 'label_en' => $s[2]];
    }
    $services = [
        $bi(['title' => ['Dizajn dhe planifikim', 'Design and planning'], 'text' => ['Nga koncepti te vendi ku ndihesh në shtëpi.', 'From concept to a place to belong.']]),
        $bi(['title' => ['Ndërtim', 'Construction'], 'text' => ['Ndërtim me cilësi, precizitet dhe vlerë afatgjatë.', 'Built with quality, precision and long-lasting value.']]),
        $bi(['title' => ['Zhvillim', 'Development'], 'text' => ['Hapësira moderne banimi për një të ardhme më të mirë.', 'Modern living spaces for a better tomorrow.']]),
    ];
    update_option('lp_settings', [
        'phones' => [['num' => '+383 45 777 400', 'label' => '', 'label_en' => '']], 'whatsapp' => '38345777400', 'email' => 'lotusinvest.ks@gmail.com',
        'home_hero' => (string) $img('hero.jpg'), 'home_stats' => $stats, 'services' => $services,
    ] + $bi([
        'office' => ['Podujevë, Kosovë', 'Podujevë, Kosovo'],
        'home_title' => ['Ndërtojmë vende për të jetuar', 'We build places to live'],
        'home_text' => ['Lotus Invest Group investon dhe zhvillon projekte ndërtimore në Kosovë.', 'Lotus Invest Group invests in and develops construction projects in Kosovo.'],
        'credit' => ['Vizualizimet dhe planet: GRAPE Project. Janë ilustruese dhe mund të ndryshojnë.', 'Visualisations and plans: GRAPE Project. Illustrative and subject to change.'],
    ]));
    flush_rewrite_rules();
    return $project;
}
