<?php
/**
 * Every editable field, in one place. Add a field here and it shows up in the admin and is saved.
 * Types: text, textarea, number, select, check, image, gallery, list (repeating rows), project.
 * 'bi' => true stores an Albanian value (key) and an English one (key_en).
 */
if (!defined('ABSPATH')) exit;

function lp_icons() {
    return [
        'garage' => 'Garage', 'camera' => 'Security camera', 'home' => 'Smart home', 'cool' => 'Cooling / heating',
        'lift' => 'Elevator', 'play' => 'Playground', 'tree' => 'Green areas', 'shop' => 'Shops', 'check' => 'Check mark',
    ];
}

function lp_project_schema() {
    return [
        'Project card and hero' => [
            'logo'      => ['image', 'Project logo (transparent PNG)'],
            'hero'      => ['image', 'Large photo at the top of the project page'],
            'card_text' => ['textarea', 'Short description (card on the home page)', 'bi' => true],
            'slogan'    => ['text', 'Headline over the large photo', 'bi' => true],
            'lead'      => ['textarea', 'Text in the box on the large photo', 'bi' => true],
            'featured'  => ['check', 'Feature this project in the home page header'],
        ],
        'Introduction' => [
            'intro_a'    => ['text', 'Headline: beginning', 'bi' => true],
            'intro_mark' => ['text', 'Headline: highlighted part', 'bi' => true],
            'intro_b'    => ['text', 'Headline: end', 'bi' => true],
            'intro_text' => ['textarea', 'Introduction text', 'bi' => true],
            'facts'      => ['list', 'Number cards (4 look best)', 'fields' => [
                'num' => ['text', 'Number'], 'label' => ['text', 'Label', 'bi' => true],
            ]],
            'materials'  => ['list', 'Materials / highlights', 'fields' => [
                'img' => ['image', 'Photo'], 'title' => ['text', 'Title', 'bi' => true], 'text' => ['textarea', 'Text', 'bi' => true],
            ]],
        ],
        'Gallery' => [
            'gallery' => ['gallery', 'Photos. The caption comes from each image\'s "Caption" (Albanian) and "Caption (English)" in the Media Library.'],
        ],
        'Amenities' => [
            'am_title'  => ['text', 'Section title', 'bi' => true],
            'am_image'  => ['image', 'Side photo'],
            'amenities' => ['list', 'Amenities', 'fields' => [
                'icon' => ['select', 'Icon', 'options' => lp_icons()], 'label' => ['text', 'Name', 'bi' => true],
            ]],
        ],
        'Location' => [
            'loc_title' => ['text', 'Section title', 'bi' => true],
            'loc_text'  => ['textarea', 'Text', 'bi' => true],
            'loc_image' => ['image', 'Site plan or map image'],
        ],
    ];
}

function lp_flat_schema() {
    return [
        'Apartment' => [
            'project'    => ['project', 'Project'],
            'building'   => ['text', 'Building (for example A)'],
            'bedrooms'   => ['number', 'Bedrooms'],
            'area'       => ['number', 'Living area, m²'],
            'terrace'    => ['number', 'Terrace, m² (leave empty if none)'],
            'greenery'   => ['number', 'Greenery, m² (leave empty if none)'],
            'floor_from' => ['number', 'Floor (first)'],
            'floor_to'   => ['number', 'Floor (last, only if the layout repeats on several floors)'],
            'penthouse'  => ['check', 'This is a penthouse'],
            'status'     => ['select', 'Availability', 'options' => ['' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold']],
            'plan'       => ['image', 'Floor plan'],
        ],
    ];
}

function lp_settings_schema() {
    return [
        'Contact' => [
            'phones'   => ['list', 'Phone numbers shown on the website (add as many as needed)', 'fields' => [
                'num' => ['text', 'Number, as shown'], 'label' => ['text', 'Label (optional, for example Sales)', 'bi' => true],
            ]],
            'whatsapp' => ['text', 'The ONE number used for WhatsApp, with country code, digits only (38345777400)'],
            'email'    => ['text', 'Email'],
            'office'   => ['text', 'Office', 'bi' => true],
        ],
        'Home page header' => [
            'home_hero'  => ['image', 'Background photo'],
            'home_title' => ['text', 'Headline', 'bi' => true],
            'home_text'  => ['textarea', 'Text', 'bi' => true],
            'home_stats' => ['list', 'Numbers in the glass card', 'fields' => [
                'num' => ['text', 'Number'], 'label' => ['text', 'Label', 'bi' => true],
            ]],
        ],
        'What we do' => [
            'services' => ['list', 'Three cards', 'fields' => [
                'title' => ['text', 'Title', 'bi' => true], 'text' => ['textarea', 'Text', 'bi' => true],
            ]],
        ],
        'Contact form email' => [
            'mail_to'   => ['text', 'Send enquiries to (email; leave empty to use the email above)'],
            'smtp_host' => ['text', 'SMTP server (for example mail.example.com)'],
            'smtp_port' => ['number', 'SMTP port (587 for TLS, 465 for SSL)'],
            'smtp_sec'  => ['select', 'Encryption', 'options' => ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', '' => 'None']],
            'smtp_user' => ['text', 'SMTP username'],
            'smtp_pass' => ['password', 'SMTP password (leave empty to keep the saved one)'],
            'smtp_from' => ['text', 'Sender address (usually the same as the username)'],
        ],
        'Spam protection' => [
            'ts_site'   => ['text', 'Cloudflare Turnstile site key (optional, free: dash.cloudflare.com → Turnstile)'],
            'ts_secret' => ['password', 'Cloudflare Turnstile secret key (leave empty to keep the saved one)'],
        ],
        'Footer' => [
            'credit' => ['textarea', 'Credit line', 'bi' => true],
        ],
    ];
}
