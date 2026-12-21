
# Conditional Header Scripts

A lightweight WordPress plugin that allows administrators to manage custom header and footer scripts and control where they appear across a website without modifying theme files.

![Version](https://img.shields.io/badge/version-1.3.0-blue)
![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)
![License](https://img.shields.io/badge/license-GPL--2.0%2B-green)

## Overview

Conditional Header Scripts provides a centralized interface for managing custom code in the WordPress `<head>` section or footer.

It is designed for developers, SEO professionals, digital marketers, and website administrators who need precise control over where custom scripts load without editing theme files or installing unnecessarily complex plugins.

## Features

- Add unlimited custom header and footer snippets.
- Choose header or footer placement for each snippet.
- Insert JavaScript, CSS, HTML meta tags, and link tags.
- Add JSON-LD structured data and schema markup.
- Manage analytics and third-party tracking scripts.
- Enable or disable individual snippets.
- Edit and delete existing snippets.
- Search and select individual WordPress pages and posts.
- Apply page- and post-specific inclusion and exclusion rules.
- Lightweight, single-file architecture.
- Custom admin interface with a line-numbered code editor, copy and full-screen tools, and edit and delete popups.
- No external libraries or dependencies.
- WordPress capability checks and nonce verification.

## Display Conditions

The plugin supports three display conditions:

| Condition | Description |
| --- | --- |
| Entire website | Load the snippet across the website. |
| Only selected pages/posts | Load the snippet exclusively on selected pages and posts. |
| Entire website except selected pages/posts | Load the snippet across the website except on selected pages and posts. |

Multiple snippets can run independently with different display conditions.

## Common Use Cases

- Page-specific schema markup
- Google Analytics tracking
- Google Tag Manager head snippets
- Meta Pixel tracking
- Website verification meta tags
- Custom JavaScript
- Page-specific CSS
- Third-party integrations
- SEO and structured data optimization
- Conversion tracking
- Custom font and resource links

## Installation

### Manual Installation

1. Download this repository.
2. Create a folder named `conditional-header-scripts`.
3. Place `conditional-header-scripts.php` inside the folder.
4. Upload the folder to `/wp-content/plugins/`.
5. Navigate to WordPress Dashboard > Plugins.
6. Activate Conditional Header Scripts.
7. Open Header & Footer Scripts from the WordPress admin sidebar.

### ZIP Installation

1. Download the repository as a ZIP file.
2. Navigate to WordPress Dashboard > Plugins > Add New Plugin.
3. Click Upload Plugin.
4. Upload the ZIP file.
5. Install and activate the plugin.

## How to Use

1. Open Header & Footer Scripts in the WordPress dashboard.
2. Click Add New Script.
3. Enter a descriptive script name.
4. Paste your complete code.
5. Choose the header or footer, then your display condition.
6. Select the relevant pages or posts if required.
7. Check Enable Script.
8. Click Save Script.
9. Clear your website cache and verify the output.

## Usage Examples

### Website Verification

```html
<meta name="google-site-verification" content="YOUR_CODE">
```

### Custom JavaScript

```html
<script>
    console.log('Conditional Header Scripts is active.');
</script>
```

### Custom CSS

```html
<style>
    body {
        scroll-behavior: smooth;
    }
</style>
```

### JSON-LD Schema Markup

```html
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "Your Company Name",
    "url": "https://example.com"
}
</script>
```

## Project Structure

```text
conditional-header-scripts/
├── conditional-header-scripts.php
└── README.md
```

The plugin uses a single-file architecture containing PHP, internal CSS, and vanilla JavaScript.

## Technical Architecture

- Object-oriented PHP architecture
- WordPress Plugin API
- WordPress Options API
- WordPress Admin Menu API
- WordPress `wp_head` and `wp_footer` action hooks
- Native WordPress conditional tags
- Vanilla JavaScript
- Internal CSS
- UUID-based snippet identification

Snippet configurations are stored in the WordPress database using the Options API.

No additional database tables are required.

## Security

The plugin implements the following security mechanisms:

- WordPress capability-based access control.
- Requires both `manage_options` and `unfiltered_html` capabilities.
- Nonce verification for saving and deleting snippets.
- Direct PHP file access prevention.
- Input validation and sanitization where appropriate.
- Escaped administrative interface output.
- Safe administrative redirects.

Custom snippets are intentionally rendered without sanitization to preserve their functionality.

Only trusted users should be granted permission to manage snippets. Never insert untrusted JavaScript or HTML.

## Performance

The plugin is designed to minimize unnecessary overhead.

- No external plugin dependencies.
- No additional database tables.
- No external frontend CSS or JavaScript libraries.
- Snippet options are stored with autoload disabled.
- Only enabled snippets matching their display conditions are rendered.
- Snippets are not rendered in administrative screens, feeds, or previews.

Website performance may depend on the custom scripts added through the plugin.

## Requirements

| Requirement | Minimum Version |
| --- | --- |
| WordPress | 6.0 |
| PHP | 7.4 |
| Database | WordPress-compatible |
| Dependencies | None |

The active theme must support the standard WordPress `wp_head()` and `wp_footer()` hooks.

## Current Limitations

- Conditional selection supports WordPress pages and posts.
- Custom post types and taxonomy-specific rules are not supported.
- PHP snippets are not executed.
- Saved snippets remain in the database unless explicitly deleted.
- Page caching may require a cache purge after changes.

## Changelog

### Version 1.3.0

- Header or footer placement for each snippet.
- Inclusion and exclusion rules for posts as well as pages.
- Redesigned admin screen with code editor, edit popup and delete confirmation.
- Existing snippets saved by 1.0.0 keep working and load in the header.

### Version 1.0.0

- Initial release.
- Custom header script management.
- Page-specific inclusion and exclusion rules.
- Searchable page selector.
- Individual snippet activation and deactivation.
- Administrative security checks.
- Native WordPress dashboard integration.

## Contributing

Contributions, bug reports, and feature suggestions are welcome.

1. Fork the repository.
2. Create a feature branch.
3. Commit your changes.
4. Push your branch.
5. Submit a pull request.

## License

This project is licensed under the GNU General Public License v2.0 or later.

https://www.gnu.org/licenses/gpl-2.0.html

---

Built for developers, SEO professionals, and WordPress administrators who need greater control over their website's header code.
