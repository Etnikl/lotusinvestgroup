<?php
get_header();
the_post();
$id = get_the_ID();
$title = get_the_title();
$flats = lp_flats($id);
?>
<main>
<div class="hero wrap" id="top">
  <?php li_img(lp_get($id, 'hero', get_post_thumbnail_id()), $title, '', 'full', false); ?>
  <?php li_field('h1', $id, 'slogan'); ?>
  <?php if (lp_get($id, 'lead')) : ?>
    <div class="notch"><div><?php li_field('p', $id, 'lead'); li_button('#contact', 'Pyet për një banesë', 'Ask about an apartment', 'light'); ?></div></div>
  <?php endif; ?>
</div>

<section class="intro wrap" id="project">
  <h2><?php li_field('span', $id, 'intro_a'); echo ' '; li_field('em', $id, 'intro_mark'); echo ' '; li_field('span', $id, 'intro_b'); ?></h2>
  <?php li_field('p', $id, 'intro_text'); ?>
  <?php if ($facts = lp_get($id, 'facts', [])) : ?>
    <div class="facts"><?php foreach ($facts as $f) { echo '<div><b>' . esc_html($f['num']) . '</b>'; li_el('span', $f['label'], $f['label_en']); echo '</div>'; } ?></div>
  <?php endif; ?>
</section>

<?php if ($materials = lp_get($id, 'materials', [])) : ?>
<section class="wrap" style="padding-top:0">
  <div class="materials">
    <?php foreach ($materials as $m) { echo '<div>'; li_img($m['img'], '', '', 'large'); li_el('h3', $m['title'], $m['title_en']); li_el('p', $m['text'], $m['text_en']); echo '</div>'; } ?>
  </div>
</section>
<?php endif; ?>

<?php if ($flats) :
    $buildings = $rooms = $floors = [];
    foreach ($flats as $f) {
        if ($f['b'] !== '') $buildings[$f['b']] = $f['b'];
        if ($f['r']) $rooms[$f['r']] = $f['r'];
        if ($f['ph']) $floors['ph'] = 'Penthouse';
        elseif ($f['from']) $floors[$f['from'] . '-' . $f['to']] = $f['from'] === $f['to'] ? (string) $f['from'] : $f['from'] . '–' . $f['to'];
    }
    ksort($buildings); ksort($rooms);
    $filter = function ($key, $sq, $en, $options) {
        if (count($options) < 2) return;
        echo '<fieldset data-f="' . esc_attr($key) . '">';
        li_el('legend', $sq, $en);
        echo '<button data-v="" aria-pressed="true" data-en="All">Të gjitha</button>';
        foreach ($options as $value => $label) echo '<button data-v="' . esc_attr($value) . '" aria-pressed="false">' . esc_html($label) . '</button>';
        echo '</fieldset>';
    };
?>
<section id="apartments">
  <div class="wrap">
    <div class="head"><h2 data-en="Find your apartment">Gjeje banesën tënde</h2><p data-en="Open a layout to see its rooms. Prices are given on request.">Hape një tip për të parë dhomat. Çmimet jepen me kërkesë.</p></div>
    <div class="filters" id="filters">
      <?php $filter('b', 'Objekti', 'Building', $buildings); $filter('r', 'Dhoma gjumi', 'Bedrooms', $rooms); $filter('f', 'Kati', 'Floor', $floors); ?>
    </div>
    <p id="count" aria-live="polite"></p>
    <div class="grid" id="grid"></div>
  </div>
  <dialog id="dlg" aria-labelledby="dt">
    <div class="dtop"><div><h3 id="dt"></h3><p id="dd"></p></div><button id="close" aria-label="Close">✕</button></div>
    <div id="planbox"><img id="plan" alt=""></div>
    <div class="dfoot"><p id="dn"></p><a class="btn" id="ask" target="_blank" rel="noopener"><span data-en="Ask the price on WhatsApp">Pyet për çmimin në WhatsApp</span><i aria-hidden="true">→</i></a></div>
  </dialog>
</section>
<?php endif; ?>

<?php if ($gallery = array_filter(explode(',', lp_get($id, 'gallery')))) : ?>
<section id="gallery">
  <div class="wrap">
    <div class="head"><h2 data-en="Around and inside">Jashtë dhe brenda</h2><div class="arrows"><button id="prev" aria-label="Previous">←</button><button id="next" aria-label="Next">→</button></div></div>
    <div class="rail" id="rail" tabindex="0">
      <?php foreach ($gallery as $g) : $sq = (string) wp_get_attachment_caption($g); ?>
        <figure><?php li_img($g, $sq, '', '1536x1536'); li_el('figcaption', $sq, (string) get_post_meta($g, 'lp_caption_en', true)); ?></figure>
      <?php endforeach; ?>
    </div>
    <div class="thumbs" id="thumbs"><?php foreach ($gallery as $i => $g) { echo '<button aria-label="' . (int) ($i + 1) . '">'; li_img($g, '', '', 'thumbnail'); echo '</button>'; } ?></div>
  </div>
</section>
<?php endif; ?>

<?php if ($amenities = lp_get($id, 'amenities', [])) : ?>
<section id="amenities" class="wrap" style="padding-top:0">
  <div class="am">
    <?php li_img(lp_get($id, 'am_image'), '', '', 'large'); ?>
    <div>
      <?php li_field('h2', $id, 'am_title'); ?>
      <ul><?php foreach ($amenities as $a) { echo '<li>' . li_icon($a['icon']); li_el('span', $a['label'], $a['label_en']); echo '</li>'; } ?></ul>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (lp_get($id, 'loc_title')) : ?>
<section id="location" class="wrap loc" style="padding-top:0">
  <div><?php li_field('h2', $id, 'loc_title'); li_field('p', $id, 'loc_text'); ?></div>
  <?php li_img(lp_get($id, 'loc_image'), lp_get($id, 'loc_title'), '', 'large'); ?>
</section>
<?php endif; ?>
</main>
<?php
require get_theme_file_path('inc/contact.php');
get_footer();
