<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();
if (!function_exists('lp_get')) { echo '<p style="padding:40px">Activate the Lotus Projects plugin to show this site.</p>'; wp_footer(); echo '</body></html>'; exit; }

$is_project = is_singular('lotus_project');
$pid = $is_project ? get_queried_object_id() : 0;
$home = is_front_page() ? '' : home_url('/');
$logo = get_theme_file_uri('assets/lig-dark.svg');
if (is_front_page() || $is_project) require get_theme_file_path('inc/preloader.php');
?>
<header>
  <?php if ($is_project) : ?>
    <a class="logo" href="<?php echo esc_url(get_permalink($pid)); ?>">
      <?php if (lp_get($pid, 'logo')) li_img(lp_get($pid, 'logo'), get_the_title($pid), '', 'large', false); else echo '<b>' . esc_html(get_the_title($pid)) . '</b>'; ?>
    </a>
  <?php else : ?>
    <a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url($logo); ?>" alt="Lotus Invest Group"></a>
  <?php endif; ?>
  <nav id="nav">
    <?php
    if ($is_project) {
        echo '<a href="' . esc_url(home_url('/')) . '">← Lotus Invest Group</a>';
        echo '<a href="#project" data-en="The project">Projekti</a>';
        if (lp_flats($pid)) echo '<a href="#apartments" data-en="Apartments">Banesat</a>';
        if (lp_get($pid, 'gallery')) echo '<a href="#gallery" data-en="Gallery">Galeria</a>';
        if (lp_get($pid, 'amenities')) echo '<a href="#amenities" data-en="Amenities">Përparësitë</a>';
        if (lp_get($pid, 'loc_title')) echo '<a href="#location" data-en="Location">Lokacioni</a>';
        echo '<a href="#contact" data-en="Contact">Kontakti</a>';
    } else {
        echo '<a href="' . esc_url($home . '#projects') . '" data-en="Projects">Projektet</a>';
        echo '<a href="' . esc_url($home . '#about') . '" data-en="What we do">Çfarë bëjmë</a>';
        echo '<a href="' . esc_url($home . '#contact') . '" data-en="Contact">Kontakti</a>';
    }
    ?>
  </nav>
  <div class="lang" role="group" aria-label="Language"><button data-lang="sq" aria-pressed="true">SQ</button><button data-lang="en" aria-pressed="false">EN</button></div>
  <a id="hwa" target="_blank" rel="noopener">WhatsApp</a>
  <button id="menu" aria-label="Menu" aria-expanded="false">☰</button>
</header>
