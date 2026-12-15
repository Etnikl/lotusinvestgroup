# Lotus Invest Group website

WordPress site for Lotus Invest Group and its projects, starting with Lotus Living (Podujevë). Albanian and English.

| Folder | What it is |
|---|---|
| `wp-content/themes/lotus-invest` | The design |
| `wp-content/plugins/lotus-projects` | Projects, apartments, company settings, starting content |
| `deploy/setup-server.sh` | Creates the test WordPress on an Ubuntu + Apache server |
| `deploy/update.sh` | Pulls from GitHub and updates the site |
| `build.sh` | Makes the ZIP files for upload |

## First install on the server
As root. On a brand-new empty Ubuntu 24.04 server, run `bash /opt/lotus/deploy/provision-ubuntu.sh` first (after the clone step below); it installs Apache, MySQL, PHP, HTTPS tools, firewall and swap. On a server that already runs WordPress, skip it. The repository is private, so the server gets its own read-only key.

```bash
mkdir -p /root/.ssh && ssh-keygen -t ed25519 -f /root/.ssh/lotus_deploy -N "" && cat /root/.ssh/lotus_deploy.pub
```
Add the printed line in GitHub → this repository → Settings → Deploy keys (leave write access off). Then:

```bash
git clone -c core.sshCommand="ssh -i /root/.ssh/lotus_deploy -o IdentitiesOnly=yes" git@github.com:Etnikl/lotusinvestgroup.git /opt/lotus
bash /opt/lotus/deploy/setup-server.sh
```

## Updating the site after a code change
```bash
bash /opt/lotus/deploy/update.sh
```
This updates the theme and plugin only. Projects, apartments and uploads stay as they are.

`build.sh` makes ZIP files, for installing by upload on other hosting.

## Everyday editing
- **Add or edit a project:** Projects → Add project. Set the title, featured image and the fields below, then Publish. "Order" sets its position.
- **Add or edit an apartment:** Projects → All apartments. Choose its project, area, floor, plan and availability (Available, Reserved, Sold). Filters on the website build themselves.
- **Company texts, phone, WhatsApp:** Lotus Settings.
- **Gallery captions:** in the Media Library, "Caption" is Albanian, "Caption (English)" is English.

## Before going live
- Get GRAPE Project's written permission to publish the renders and floor plans.
- Allow search engines: Settings → Reading (the setup script turns indexing off).

The contact form opens WhatsApp with the message filled in; nothing is stored on the server.

## SEO
The theme prints the favicon, page titles, meta description, canonical link, social sharing tags and structured data (Organization, and Residence on project pages) from the texts entered in the admin. WordPress creates the sitemap at `/wp-sitemap.xml`. For a public site, allow search engines in Settings → Reading and submit that sitemap in Google Search Console.

## Contact form email
The form works on the website only (no WhatsApp hand-off). It saves every enquiry in **Enquiries** in the admin side menu, with a red count of unread ones, and emails it. An enquiry is marked as read when opened. Set the recipient and the SMTP account in **Lotus Settings → Contact form email**, save, then press **Send test email**. Keeping the SMTP password out of the database is also possible: add `define('LP_SMTP_PASS', '...');` (and `LP_SMTP_HOST`, `LP_SMTP_PORT`, `LP_SMTP_SEC`, `LP_SMTP_USER`, `LP_SMTP_FROM`) to `wp-config.php`; these override the admin fields. If sending fails, the visitor is asked to try again or call. Spam protection: a hidden trap field, a signed page token (the form must be at least 3 seconds old and under 24 hours old), messages with several links, repeated identical messages, and a limit of 5 messages per hour per visitor are all dropped. For stronger protection, enter free Cloudflare Turnstile keys in Lotus Settings → Spam protection; the form then shows a "not a robot" check.

## Phone numbers
Lotus Settings → Phone numbers: add as many as needed, each with an optional label (Sales, Office...). They all show in the contact section. WhatsApp uses only the one number in the separate WhatsApp field.

## Hidden login
The login page is at `/lotus-hyrje` instead of `/wp-login.php`. `/wp-login.php` and `/wp-admin` show a "not found" page to anyone who is not logged in. XML-RPC, the public user list and author pages (which reveal usernames) are switched off. Change the address, or turn the hiding off, in `wp-config.php`:

```php
define('LP_LOGIN_SLUG', 'my-private-address');   // your own address
define('LP_LOGIN_SLUG', false);                  // hiding off
```
If you are ever locked out, add the `false` line through the server console and the normal login works again.
This hides the door; it does not replace strong passwords. Use a long unique password for every admin account.
