<?php
/** Branded login page: Lotus colours, logo and font. */
if (!defined('ABSPATH')) exit;

add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return 'Lotus Invest Group'; });
add_filter('login_title', function () { return 'Hyrje | Lotus Invest Group'; });

add_action('login_enqueue_scripts', function () {
    wp_enqueue_style('li-font', 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap', [], null);
});

add_action('login_head', function () {
    $logo = get_theme_file_uri('assets/lig-dark.svg');
    $bg = function_exists('lp_setting') ? li_url(lp_setting('home_hero'), 'large') : '';
    ?>
<style>
body.login{font-family:Manrope,system-ui,sans-serif;min-height:100vh;display:grid;place-items:center;margin:0;padding:24px 0;
  background:linear-gradient(rgba(23,40,34,.9),rgba(23,40,34,.94))<?php echo $bg ? ',url("' . esc_url($bg) . '") center/cover no-repeat' : ''; ?>,#263C35;color:#F5F2EB}
body.login #login{width:min(420px,92vw);padding:0;margin:0}
body.login h1{margin:0 0 22px}
body.login h1 a{background:url("<?php echo esc_url($logo); ?>") center/contain no-repeat;filter:brightness(0) invert(.95);width:230px;height:84px;margin:0 auto;display:block;outline:0;box-shadow:none}
body.login form{background:#F5F2EB;border:0;border-radius:26px;padding:30px 28px 26px;margin:0;box-shadow:0 2px 4px rgba(10,20,16,.2),0 24px 50px rgba(10,20,16,.45)}
body.login label{font-weight:600;font-size:.9rem;color:#263C35}
body.login form .input,body.login input[type=text],body.login input[type=password]{font-family:inherit;font-size:1rem;border:1px solid #D7C6AE;border-radius:14px;padding:10px 14px;min-height:46px;background:#fff;color:#1d2a26;box-shadow:none}
body.login form .input:focus,body.login input[type=text]:focus,body.login input[type=password]:focus{border-color:#A58A65;box-shadow:0 0 0 3px rgba(165,138,101,.3);outline:0}
body.login .button.wp-hide-pw{color:#263C35;height:46px}
body.login input[type=checkbox]{border-color:#A58A65;border-radius:6px}
body.login input[type=checkbox]:checked::before{filter:none;content:"";margin:2px;background:#263C35;border-radius:3px;width:calc(100% - 4px);height:calc(100% - 4px)}
body.login .forgetmenot{margin-top:6px}
body.login .submit{margin-top:14px}
.wp-core-ui.login .button-primary{width:100%;float:none;height:48px;border:0;border-radius:14px;background:#263C35;font-family:inherit;font-weight:700;font-size:1rem;text-shadow:none;box-shadow:0 8px 18px rgba(20,35,30,.3);transition:transform .2s,background .2s}
.wp-core-ui.login .button-primary:hover,.wp-core-ui.login .button-primary:focus{background:#35564b;transform:translateY(-2px);box-shadow:0 12px 22px rgba(20,35,30,.35)}
body.login #nav,body.login #backtoblog{text-align:center;padding:0;margin:18px 0 0}
body.login #nav a,body.login #backtoblog a,body.login .privacy-policy-page-link a{color:#D7C6AE;font-weight:600;text-decoration:none}
body.login #nav a:hover,body.login #backtoblog a:hover{color:#fff;text-decoration:underline}
body.login .message,body.login .success,body.login #login_error{border:0;border-left:4px solid #A58A65;border-radius:14px;background:#F5F2EB;color:#263C35;box-shadow:0 8px 20px rgba(10,20,16,.3);margin:0 0 16px}
body.login #login_error{border-left-color:#b3402f}
body.login .message,body.login .success,body.login #login_error{box-sizing:border-box;width:100%}
.language-switcher{display:none}
</style>
    <?php
});
