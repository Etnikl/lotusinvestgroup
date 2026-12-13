<?php
get_header();
$projects = lp_projects();
$featured = null;
foreach ($projects as $p) { if (lp_get($p->ID, 'featured')) { $featured = $p; break; } }
if (!$featured && $projects) $featured = $projects[0];
?>
<main>
  <div class="ghero">
    <?php li_img(lp_setting('home_hero'), '', 'bg', 'full', false); ?>
    <div class="intro-copy">
      <?php li_set('h1', 'home_title'); li_set('p', 'home_text'); ?>
      <div class="acts"><?php li_button('#projects', 'Shiko projektet', 'See our projects', 'light'); ?><a class="ghost" href="#contact" data-en="Contact us">Na kontaktoni</a></div>
    </div>
    <div class="dock">
      <?php if ($featured) : ?>
        <a class="glass feat" href="<?php echo esc_url(get_permalink($featured)); ?>"><?php echo get_the_post_thumbnail($featured, 'medium', ['alt' => '']); ?><span><small data-en="Current project">Projekti aktual</small><b><?php echo esc_html($featured->post_title); ?></b><em data-en="View project">Hape projektin</em></span></a>
      <?php endif; ?>
      <?php if ($stats = lp_setting('home_stats', [])) : ?>
        <div class="glass nums"><?php foreach ($stats as $s) { echo '<div><b>' . esc_html($s['num']) . '</b>'; li_el('span', $s['label'], $s['label_en']); echo '</div>'; } ?></div>
      <?php endif; ?>
    </div>
  </div>
  <section id="projects" class="wrap">
    <div class="head"><h2 data-en="Our projects">Projektet tona</h2></div>
    <div class="plist">
      <?php foreach ($projects as $p) : ?>
        <article class="proj">
          <img src="<?php echo esc_url((string) get_the_post_thumbnail_url($p, 'large')); ?>" alt="<?php echo esc_attr($p->post_title); ?>" loading="lazy">
          <div>
            <?php if (lp_get($p->ID, 'logo')) li_img(lp_get($p->ID, 'logo'), $p->post_title, '', 'large'); else echo '<h3>' . esc_html($p->post_title) . '</h3>'; ?>
            <?php li_field('p', $p->ID, 'card_text'); li_button(get_permalink($p), 'Hape projektin', 'View project'); ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php if ($services = lp_setting('services', [])) : ?>
    <section id="about" class="wrap" style="padding-top:0">
      <div class="head"><h2 data-en="What we do">Çfarë bëjmë</h2></div>
      <div class="services">
        <?php foreach ($services as $i => $s) : $icon = 'service' . ($i % 3); ?>
          <div><span class="badge"><?php echo li_icon($icon); ?></span><?php echo li_icon($icon, 'mark'); li_el('h3', $s['title'], $s['title_en']); li_el('p', $s['text'], $s['text_en']); ?></div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php
require get_theme_file_path('inc/contact.php');
get_footer();
