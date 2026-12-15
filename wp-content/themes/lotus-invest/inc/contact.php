<section id="contact">
  <div class="wrap ct">
    <div>
      <h2 data-en="Talk to us">Na kontaktoni</h2>
      <p data-en="Leave your number and what you are looking for. The sales team will call you with details.">Lini numrin dhe çfarë kërkoni. Ekipi i shitjes ju telefonon me detaje.</p>
      <dl>
        <?php if ($phone = lp_setting('phone')) : ?><dt data-en="Phone">Telefoni</dt><dd><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a></dd><?php endif; ?>
        <?php if ($email = lp_setting('email')) : ?><dt>Email</dt><dd><a href="mailto:<?php echo esc_attr(antispambot($email)); ?>"><?php echo esc_html(antispambot($email)); ?></a></dd><?php endif; ?>
        <?php if (lp_setting('office')) : ?><dt data-en="Office">Zyra</dt><?php li_set('dd', 'office'); endif; ?>
      </dl>
    </div>
    <form id="form">
      <label for="name"><span data-en="Name">Emri</span><input id="name" required autocomplete="name"></label>
      <label for="phone"><span data-en="Phone">Telefoni</span><input id="phone" type="tel" required autocomplete="tel"></label>
      <label for="email"><span data-en="Email (optional)">Email (opsionale)</span><input id="email" type="email" autocomplete="email"></label>
      <label for="apt"<?php echo is_singular('lotus_project') && lp_flats(get_queried_object_id()) ? '' : ' hidden'; ?>><span data-en="Apartment">Banesa</span><select id="apt"></select></label>
      <label for="msg"><span data-en="Message">Mesazhi</span><textarea id="msg" rows="3"></textarea></label>
      <input type="text" id="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;opacity:0;height:0">
      <div><button class="btn" type="submit"><span data-en="Send request">Dërgo kërkesën</span><i aria-hidden="true">→</i></button></div>
      <p id="sent" role="status"></p>
      <a class="btn" id="send" target="_blank" rel="noopener" hidden><span data-en="Send on WhatsApp instead">Dërgoje në WhatsApp</span><i aria-hidden="true">→</i></a>
    </form>
  </div>
</section>
