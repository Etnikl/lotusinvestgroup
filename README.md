# Lotus Invest Group website

WordPress site for Lotus Invest Group and its projects, starting with Lotus Living (Podujevë). Albanian and English.

| Folder | What it is |
|---|---|
| `wp-content/themes/lotus-invest` | The design |
| `wp-content/plugins/lotus-projects` | Projects, apartments, company settings, starting content |
| `deploy/setup-server.sh` | Creates the test WordPress on an Ubuntu + Apache server |
| `build.sh` | Makes the ZIP files for upload |

## Install
1. `./build.sh`
2. WordPress admin → Plugins → Add New → Upload `lotus-projects-plugin.zip` → Activate.
3. Appearance → Themes → Add New → Upload `lotus-invest-theme.zip` → Activate.
4. Lotus Settings → **Import Lotus Living** (once).

## Everyday editing
- **Add or edit a project:** Projects → Add project. Set the title, featured image and the fields below, then Publish. "Order" sets its position.
- **Add or edit an apartment:** Projects → All apartments. Choose its project, area, floor, plan and availability (Available, Reserved, Sold). Filters on the website build themselves.
- **Company texts, phone, WhatsApp:** Lotus Settings.
- **Gallery captions:** in the Media Library, "Caption" is Albanian, "Caption (English)" is English.

## Before going live
- Get GRAPE Project's written permission to publish the renders and floor plans.
- Allow search engines: Settings → Reading (the setup script turns indexing off).

The contact form opens WhatsApp with the message filled in; nothing is stored on the server.
