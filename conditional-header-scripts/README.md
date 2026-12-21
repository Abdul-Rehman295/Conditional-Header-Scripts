# Conditional Header & Footer Scripts

**Version:** 1.3.0
**Requires WordPress:** 6.0 or newer
**Requires PHP:** 7.4 or newer
**License:** GPL-2.0-or-later

Add custom scripts, meta tags, styles, links and JSON-LD to your WordPress site, in the **header** (`<head>`) or the **footer** (before `</body>`), and choose exactly which **pages** and **posts** each one loads on.

![Script Manager admin page](../screenshots/script-manager-page.png)

---

## Contents

- [Features](#features)
- [Installation](#installation)
- [Using the plugin](#using-the-plugin)
- [How the display conditions work](#how-the-display-conditions-work)
- [Screenshots](#screenshots)
- [Good to know](#good-to-know)
- [Security](#security)
- [Data storage and uninstalling](#data-storage-and-uninstalling)
- [Changelog](#changelog)
- [Testing](#testing)

---

## Features

- **Header or footer placement** for every script.
- **Three display conditions:** entire website, only selected pages/posts, or entire website except selected pages/posts.
- **Separate selection boxes for pages and posts**, each with its own search and "selected" counter.
- **Edit popup:** edit any saved script in a popup without leaving the page.
- **Delete confirmation popup** that names the script before anything is removed.
- **Saved Scripts list** that shows 10 rows and then scrolls inside the card, with the column headings staying in place.
- **Code editor** with line numbers, a copy button and a full-screen mode.
- **Enable / disable** each script without deleting it.
- **Status, placement and condition at a glance** in the Saved Scripts list.
- **Works on small screens:** two-column sections stack into one column.
- **No external files loaded:** the admin screen uses the system font and inline icons.

---

## Installation

### New install

1. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**.
2. Choose `conditional-header-scripts-1.3.0.zip` and click **Install Now**.
3. Click **Activate Plugin**.
4. Open **Header & Footer Scripts** in the admin menu.

### Updating from an earlier version

1. Go to **Plugins → Add Plugin → Upload Plugin** and upload the new zip.
2. When WordPress asks, choose **Replace current with uploaded**.

Your saved scripts are kept. Scripts saved with version 1.0.0 or 1.1.0 (which had no placement setting) keep loading in the header.

---

## Using the plugin

### Add a script

1. Enter a **Script Name** (only you see this).
2. Paste the **Code**, including its tags, for example `<script>…</script>`, `<style>…</style>` or `<meta …>`.
3. Choose the **Placement**: Header or Footer.
4. Choose the **Display Condition**.
5. If you chose "Only selected" or "except selected", tick the pages and/or posts in **Select Pages** and **Select Posts**. Use the search boxes to find them quickly.
6. Tick **Enable script**. New scripts are **off** until you tick this.
7. Click **Save Script**.
8. Clear your page cache, then check the page source to confirm the code is there.

Click **Reset** to clear the form.

### Edit a script

Click **Edit** next to a script in the Saved Scripts list. A popup opens with all of its settings filled in. Make your changes and click **Save Changes**.

To close the popup without saving, click **Cancel**, the **×** button, anywhere outside the popup, or press **Escape**.

![Edit popup](../screenshots/edit-popup.png)

### Delete a script

Click **Delete** next to a script. A popup asks you to confirm and shows the script's name. Click **Delete Script** to remove it, or **Cancel** to keep it. Deleting cannot be undone.

![Delete confirmation popup](../screenshots/delete-popup.png)

### Code editor tools

- **Copy** (top-right of the code box) copies the code to your clipboard.
- **Full screen** (top-right) expands the editor. Press **Escape** or click the button again to return.
- Drag the bottom edge of the code box to make it taller.

---

## How the display conditions work

| Display condition | Selected pages/posts | Other pages and posts | Home, archives, search, 404 |
|---|---|---|---|
| **Entire website** | Loads | Loads | Loads |
| **Only selected pages/posts** | Loads | Does not load | Does not load |
| **Entire website except selected pages/posts** | Does not load | Loads | Loads |

Notes:

- A **static front page** and the page set as your **Posts page** (Settings → Reading) can both be selected like any other page.
- Only standard **pages** and **posts** can be selected. Custom post types (for example WooCommerce products) and the WooCommerce shop page are not in the lists.
- Nothing is printed in **wp-admin**, in **RSS feeds**, or in **post previews**.

### Header or footer?

| Use **Header** for | Use **Footer** for |
|---|---|
| Meta tags, site verification tags | Chat widgets |
| Stylesheets and `<style>` blocks | Scripts that should run after the page content |
| JSON-LD / schema markup | Review or social widgets |
| Most analytics and tracking snippets (GTM, Meta Pixel, GA4) | Scripts a vendor tells you to put before `</body>` |

Footer scripts depend on your theme calling `wp_footer()`. Almost all themes do.

---

## Screenshots

**Script Manager page**, with the Saved Scripts list and the Add Script form:

![Script Manager page](../screenshots/script-manager-page.png)

**Edit popup:**

![Edit popup](../screenshots/edit-popup.png)

**Delete confirmation popup:**

![Delete popup](../screenshots/delete-popup.png)

---

## Good to know

- **Always include the tags.** Code is printed exactly as you paste it. Bare JavaScript or CSS without `<script>` or `<style>` tags will appear as broken text on the page.
- **PHP code does not run.** This plugin is for HTML, CSS and JavaScript only.
- **Clear your cache after every change**, including caching plugins, your host's cache and any CDN.
- **Caching and optimisation plugins** can move, combine or delay scripts. If a script doesn't run, check their "delay JavaScript" or "combine" settings first.
- **The menu is missing?** You need to be an Administrator with permission to add unfiltered HTML. On WordPress multisite only Super Admins have this, and hosts that set `DISALLOW_UNFILTERED_HTML` hide the menu for everyone.
- **Only add code you trust.** Scripts run on every visitor's browser.

---

## Security

- Only users with both the `manage_options` and `unfiltered_html` capabilities can see the screen, save or delete scripts.
- Every save and delete is protected by a WordPress nonce.
- Selected page and post IDs are checked on save: only real pages go in the pages list and only real posts in the posts list.
- All names, labels and data shown in the admin screen are escaped. The script code itself is printed unescaped on the front end on purpose, since that is the plugin's job.

---

## Data storage and uninstalling

- All scripts are stored in one WordPress option: `chs_snippets_v1` (not autoloaded).
- Deactivating or deleting the plugin **does not** remove this option, so your scripts come back if you reinstall it.
- To remove the data completely, delete the `chs_snippets_v1` option from the `wp_options` table (or with WP-CLI: `wp option delete chs_snippets_v1`).

---

## Changelog

### 1.3.0
- New admin design: "Script Manager" banner, Saved Scripts card and Add Script card.
- Edit popup: edit a script without leaving the page.
- Delete confirmation popup, replacing the browser's confirm box.
- Saved Scripts list shows 10 rows, then scrolls, with sticky column headings.
- Code editor with line numbers, copy button and full-screen mode.
- Reset button on the Add Script form.
- Responsive layout for small screens.
- Saving, deleting and front-end output are unchanged from 1.2.0.

### 1.2.0
- Added **Placement**: Header (`<head>`) or Footer (before `</body>`).
- Placement column in the Saved Scripts list.
- Menu renamed to **Header & Footer Scripts**.
- Scripts saved with earlier versions keep loading in the header.

### 1.1.0
- Added a separate **Select Posts** box next to **Select Pages**.
- Include and exclude conditions now work with individual posts.
- Fixed: the page set as "Posts page" can now be targeted.
- The list shows what each script targets, e.g. "(1 page, 2 posts)".
- Lighter queries when loading the page and post lists.

### 1.0.0
- First version: header scripts with page-only include/exclude rules.

---

## Testing

Version 1.3.0 was tested on a fresh WordPress 6.8.13 install running PHP 8.3:

- **66 admin and front-end checks:** saving, editing, deleting, header and footer output on pages, posts, the static homepage, the posts page, archives, search and 404; no output in feeds, previews or wp-admin; rejection of bad input, wrong nonces, logged-out users and non-admin users. All passed.
- **29 browser checks in Chrome:** both popups, the 10-row scroll, search boxes, counters, the code editor tools, Reset, and a narrow screen, with no JavaScript errors. All passed.
- No PHP warnings or notices from the plugin.

Not tested: PHP 7.4, custom themes, and caching or optimisation plugins.
