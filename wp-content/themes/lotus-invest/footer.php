<footer class="wrap">
  <img src="<?php echo esc_url(get_theme_file_uri('assets/lig-dark.svg')); ?>" alt="Lotus Invest Group">
  <p>© <?php echo esc_html(wp_date('Y')); ?> Lotus Invest Group</p>
  <?php li_set('p', 'credit'); ?>
</footer>
<div class="fab">
  <button id="up" aria-label="Back to top" hidden>↑</button>
  <a id="float" hidden target="_blank" rel="noopener"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.6-4.6A9 9 0 1 1 8 19.6z"/></svg>WhatsApp</a>
</div>
<?php
$pid = is_singular('lotus_project') ? get_queried_object_id() : 0;
$data = [
    'tok' => lp_form_token(),
    'rest' => esc_url_raw(rest_url('lotus/v1/inquiry')),
    'wa' => preg_replace('/\D/', '', lp_setting('whatsapp')),
    'project' => $pid ? get_the_title($pid) : '',
    'flats' => $pid ? lp_flats($pid) : [],
];
echo '<script>window.LOTUS=' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
if (lp_setting('ts_site')) echo '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
wp_footer();
?>
</body>
</html>
