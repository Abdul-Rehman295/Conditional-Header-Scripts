<?php
/**
 * Plugin Name: Conditional Header & Footer Scripts
 * Description: Add scripts, styles, meta tags and JSON-LD to the header or footer, on the whole site or on chosen pages and posts.
 * Version: 1.3.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;

final class CHS_Manager {
    const OPTION = 'chs_snippets_v1';

    /** Selectable content types: stored row key => post type and labels. */
    const TARGETS = [
        'pages' => ['type' => 'page', 'one' => 'page', 'many' => 'pages', 'title' => 'Select pages', 'search' => 'Search pages…'],
        'posts' => ['type' => 'post', 'one' => 'post', 'many' => 'posts', 'title' => 'Select posts', 'search' => 'Search posts…'],
    ];

    /** Where a snippet can be printed: stored value => labels. Rows saved before 1.2.0 have no location and print in the header. */
    const LOCATIONS = [
        'head' => ['short' => 'Header', 'label' => 'Header (inside <head>)'],
        'footer' => ['short' => 'Footer', 'label' => 'Footer (before </body>)'],
    ];

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_chs_save', [__CLASS__, 'save']);
        add_action('admin_post_chs_delete', [__CLASS__, 'delete']);
        add_action('wp_head', [__CLASS__, 'output_head'], 20);
        add_action('wp_footer', [__CLASS__, 'output_footer'], 20);
    }

    private static function allowed() {
        return current_user_can('manage_options') && current_user_can('unfiltered_html');
    }

    private static function guard() {
        if (!self::allowed()) wp_die('You do not have permission to manage raw scripts.', '', ['response' => 403]);
    }

    private static function rows() {
        $rows = get_option(self::OPTION, []);
        return is_array($rows) ? $rows : [];
    }

    /** Saved IDs for one target of a row, always as a clean list of integers. Rows saved by 1.0.0 have no "posts" key. */
    private static function ids($row, $key) {
        $ids = isset($row[$key]) && is_array($row[$key]) ? $row[$key] : [];
        return array_values(array_filter(array_map('absint', $ids)));
    }

    /** Placement of a row, falling back to the header for old or unexpected values. */
    private static function location($row) {
        $location = isset($row['location']) && is_string($row['location']) ? $row['location'] : 'head';
        return isset(self::LOCATIONS[$location]) ? $location : 'head';
    }

    public static function menu() {
        if (self::allowed()) add_menu_page('Header & Footer Scripts', 'Header & Footer Scripts', 'manage_options', 'chs-manager', [__CLASS__, 'screen'], 'dashicons-editor-code', 81);
    }

    private static function redirect() {
        wp_safe_redirect(admin_url('admin.php?page=chs-manager&updated=1'));
        exit;
    }

    private static function posted_id() {
        return isset($_POST['id']) && is_string($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
    }

    /** Submitted IDs for one field, keeping only IDs that really are of the expected post type. */
    private static function posted_ids($field, $type) {
        $ids = [];
        $raw = isset($_POST[$field]) && is_array($_POST[$field]) ? $_POST[$field] : [];
        foreach ($raw as $value) {
            if (!is_scalar($value)) continue;
            $value = absint($value);
            if ($value && get_post_type($value) === $type) $ids[] = $value;
        }
        return array_values(array_unique($ids));
    }

    public static function save() {
        self::guard();
        check_admin_referer('chs_save');
        $rows = self::rows();
        $id = self::posted_id();
        if ($id && !isset($rows[$id])) wp_die('Unknown snippet.');
        if (!$id) $id = wp_generate_uuid4();
        $name = isset($_POST['name']) && is_string($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $code = isset($_POST['code']) && is_string($_POST['code']) ? wp_unslash($_POST['code']) : '';
        $mode = isset($_POST['mode']) && is_string($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'invalid';
        if (!$name || !trim($code) || !in_array($mode, ['all', 'include', 'exclude'], true)) wp_die('A name, code and valid condition are required.');
        $location = isset($_POST['location']) && is_string($_POST['location']) ? sanitize_key(wp_unslash($_POST['location'])) : 'head';
        if (!isset(self::LOCATIONS[$location])) wp_die('Choose a valid placement (header or footer).');
        $row = ['name' => $name, 'code' => $code, 'location' => $location, 'mode' => $mode, 'enabled' => !empty($_POST['enabled'])];
        $total = 0;
        foreach (self::TARGETS as $key => $target) {
            $row[$key] = self::posted_ids($key, $target['type']);
            $total += count($row[$key]);
        }
        if ($mode !== 'all' && !$total) wp_die('Select at least one page or post for this condition.');
        $rows[$id] = $row;
        update_option(self::OPTION, $rows, false);
        self::redirect();
    }

    public static function delete() {
        self::guard();
        $id = self::posted_id();
        check_admin_referer('chs_delete_' . $id);
        $rows = self::rows();
        unset($rows[$id]);
        update_option(self::OPTION, $rows, false);
        self::redirect();
    }

    /**
     * ID of the page or post being viewed, or 0 on archives, search, 404 and similar.
     * The page assigned as "Posts page" counts as itself when the blog index is shown.
     */
    private static function current_id() {
        if (is_singular() || (is_home() && !is_front_page())) return (int) get_queried_object_id();
        return 0;
    }

    public static function output_head() {
        self::output('head');
    }

    public static function output_footer() {
        self::output('footer');
    }

    private static function output($location) {
        if (is_admin() || is_feed() || is_preview()) return;
        $current = self::current_id();
        foreach (self::rows() as $row) {
            if (empty($row['enabled']) || empty($row['code']) || empty($row['mode'])) continue;
            if (self::location($row) !== $location) continue;
            $targets = array_merge(self::ids($row, 'pages'), self::ids($row, 'posts'));
            $selected = $current && in_array($current, $targets, true);
            if ($row['mode'] === 'all' || ($row['mode'] === 'include' && $selected) || ($row['mode'] === 'exclude' && $targets && !$selected)) {
                // Intentional raw output: only users with unfiltered_html and manage_options can save snippets.
                echo "\n" . $row['code'] . "\n";
            }
        }
    }

    /** Lightweight list of selectable items for one post type (no meta or term cache priming). */
    private static function items($type) {
        $query = new WP_Query([
            'post_type' => $type,
            'post_status' => ['publish', 'private', 'draft', 'pending', 'future'],
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        return $query->posts;
    }

    /** "2 pages, 1 post" style summary of a row's selection. */
    private static function summary($row) {
        $parts = [];
        foreach (self::TARGETS as $key => $target) {
            $count = count(self::ids($row, $key));
            if ($count) $parts[] = $count . ' ' . ($count === 1 ? $target['one'] : $target['many']);
        }
        return $parts ? implode(', ', $parts) : 'nothing selected';
    }

    /** Inline SVG icon (static markup, no user input). */
    private static function icon($name) {
        $paths = [
            'code' => '<path d="m8 6-6 6 6 6M16 6l6 6-6 6M14 4l-4 16"/>',
            'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'edit' => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
            'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
            'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
            'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
            'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
            'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
            'file' => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
            'save' => '<path d="M5 3h12l4 4v14H5V3Z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/>',
            'reset' => '<path d="M4 12a8 8 0 1 0 3-6.2"/><path d="M4 4v5h5"/>',
            'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'check' => '<path d="m5 12 5 5 9-10"/>',
        ];
        return '<svg class="chs-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
    }

    public static function screen() {
        self::guard();
        $rows = self::rows();
        $id = isset($_GET['edit']) && is_string($_GET['edit']) ? sanitize_key(wp_unslash($_GET['edit'])) : '';
        if (!isset($rows[$id])) $id = '';
        $modes = ['all' => 'Entire website', 'include' => 'Selected pages/posts', 'exclude' => 'Exclude selected pages/posts'];
        $post_url = admin_url('admin-post.php');
        // Data for the edit popup: the same values the form fields hold, per saved script.
        $data = [];
        foreach ($rows as $key => $item) {
            $data[$key] = [
                'name' => (string) ($item['name'] ?? ''),
                'code' => (string) ($item['code'] ?? ''),
                'location' => self::location($item),
                'mode' => (string) ($item['mode'] ?? 'include'),
                'pages' => self::ids($item, 'pages'),
                'posts' => self::ids($item, 'posts'),
                'enabled' => !empty($item['enabled']),
            ];
        }
        $json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        ?>
        <div class="wrap chs-wrap"><hr class="wp-header-end">
        <style>
            .chs-wrap{margin:0 0 0 -20px}
            .chs-app{--p:#5b21d6;--pd:#4a18b8;--soft:#f1ebff;--line:#e4e2f0;--ink:#1e1b3a;--mut:#5f5d7a;background:#f4f2fb;min-height:calc(100vh - 32px);padding-bottom:40px;color:var(--ink);font-size:14px;line-height:1.5}
            .chs-app *{box-sizing:border-box}
            .chs-app .chs-ico{flex:none;vertical-align:middle}
            .chs-hero{display:flex;align-items:center;gap:18px;padding:30px 36px 96px;background:radial-gradient(900px 260px at 100% 0,#6d3fe0 0,rgba(109,63,224,0) 70%),linear-gradient(110deg,#12132b 0,#1f1a4a 55%,#3a2390 100%);color:#fff}
            .chs-hero h1{margin:0;padding:0;font-size:26px;font-weight:700;line-height:1.2;color:#fff}
            .chs-hero p{margin:4px 0 0;font-size:15px;color:#d5cdf5}
            .chs-tile{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:var(--p);color:#fff;flex:none}
            .chs-tile-lg{width:58px;height:58px;border-radius:14px}.chs-tile-lg .chs-ico{width:28px;height:28px}
            .chs-tile-danger{background:#fde8e8;color:#c81e1e}
            .chs-body{margin:-72px 16px 0;display:flex;flex-direction:column;gap:20px;max-width:1180px}
            .chs-card{background:#fff;border-radius:16px;padding:26px 28px;box-shadow:0 1px 2px rgba(30,27,58,.06),0 12px 32px rgba(30,27,58,.08)}
            .chs-card-head{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-bottom:20px}
            .chs-card-head h2,.chs-modal h2{margin:0;padding:0;font-size:19px;font-weight:700;line-height:1.3;color:var(--ink)}
            .chs-card-head p,.chs-modal-head p{margin:2px 0 0;color:var(--mut);font-size:13px}
            .chs-headico{color:var(--p);display:inline-flex}.chs-headico .chs-ico{width:34px;height:34px}
            .chs-grow{flex:1;min-width:180px}
            .chs-app .chs-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:36px;padding:0 14px;border-radius:9px;border:1px solid transparent;font-size:13px;font-weight:600;line-height:1;text-decoration:none;cursor:pointer;transition:background .15s,border-color .15s,box-shadow .15s}
            .chs-app .chs-btn:focus-visible,.chs-app .chs-x:focus-visible,.chs-app .chs-tool:focus-visible{outline:2px solid var(--p);outline-offset:2px;box-shadow:none}
            .chs-app .chs-btn-primary{background:var(--p);color:#fff;box-shadow:0 4px 12px rgba(91,33,214,.3)}.chs-app .chs-btn-primary:hover{background:var(--pd);color:#fff}
            .chs-app .chs-btn-ghost{background:#fff;color:var(--ink);border-color:#d5d2e6}.chs-app .chs-btn-ghost:hover{background:#f7f5fd;border-color:#b9b3d9;color:var(--ink)}
            .chs-app .chs-btn-danger{background:#fdecec;color:#b91c1c;border-color:#f6c9c9}.chs-app .chs-btn-danger:hover{background:#fbdada;color:#991b1b}
            .chs-app .chs-btn-danger-solid{background:#c81e1e;color:#fff}.chs-app .chs-btn-danger-solid:hover{background:#a51717;color:#fff}
            .chs-app .chs-btn-sm{min-height:30px;padding:0 10px;font-size:12px;border-radius:8px}.chs-btn-sm .chs-ico{width:15px;height:15px}
            .chs-app .chs-btn-lg{min-height:44px;padding:0 20px;font-size:14px}
            .chs-alert{display:flex;align-items:center;gap:10px;background:#e9f9ef;border:1px solid #b7e6c6;color:#14532d;border-radius:12px;padding:12px 16px;font-weight:600}
            .chs-table-wrap{border:1px solid var(--line);border-radius:12px;overflow:auto;max-height:520px}
            .chs-table{width:100%;border-collapse:separate;border-spacing:0;font-size:13px}
            .chs-table th{position:sticky;top:0;z-index:1;background:#f3f0fb;text-align:left;padding:12px 14px;font-weight:700;color:var(--ink);white-space:nowrap}
            .chs-table td{padding:9px 14px;border-top:1px solid var(--line);vertical-align:middle;color:var(--ink)}
            .chs-table tbody tr:hover td{background:#faf9fe}
            .chs-table .chs-col-actions{text-align:center}
            .chs-name{display:flex;align-items:center;gap:12px;font-weight:600}.chs-name .chs-ico{color:var(--p)}
            .chs-pill{display:inline-block;padding:3px 12px;border-radius:999px;font-size:12px;font-weight:600}
            .chs-pill-head{background:#ece4ff;color:#4c1dbf}.chs-pill-footer{background:#e1ecff;color:#1d4fbf}
            .chs-status{display:inline-flex;align-items:center;gap:8px;white-space:nowrap}.chs-status i{width:9px;height:9px;border-radius:50%;background:#8b8aa0}.chs-status.is-on i{background:#16a34a}
            .chs-actions{display:flex;gap:8px;justify-content:center;flex-wrap:nowrap}
            .chs-empty{text-align:center;color:var(--mut);padding:26px 14px!important}
            .chs-form{display:flex;flex-direction:column;gap:20px}
            .chs-field{display:flex;flex-direction:column;gap:8px}
            .chs-app .chs-label,.chs-app legend{font-size:15px;font-weight:700;color:var(--ink);padding:0}.chs-req{color:#d11a2a;font-weight:700;margin-left:2px}
            .chs-app .chs-input{width:100%;min-height:40px;padding:0 14px;border:1px solid #cfcce0;border-radius:9px;background:#fff;color:var(--ink);font-size:14px;box-shadow:none}
            .chs-app .chs-input:focus,.chs-app .chs-list input:focus,.chs-app .chs-radio input:focus,.chs-app .chs-check input:focus{border-color:var(--p);box-shadow:0 0 0 2px rgba(91,33,214,.25);outline:0}
            .chs-app .chs-input-name{max-width:560px}
            .chs-editor{position:relative;display:flex;height:190px;min-height:140px;resize:vertical;overflow:hidden;border-radius:12px;background:#1f2233}
            .chs-editor:focus-within{box-shadow:0 0 0 2px rgba(91,33,214,.55)}
            .chs-gutter{flex:none;width:52px;padding:16px 12px 16px 0;text-align:right;background:#272b40;color:#8e93b3;font:13px/1.6 Consolas,Menlo,Monaco,monospace;white-space:pre;overflow:hidden;user-select:none}
            .chs-app .chs-editor textarea{flex:1;min-width:0;height:100%;min-height:0;margin:0;padding:16px 96px 16px 14px;border:0;border-radius:0;background:transparent;color:#e8eaf6;font:13px/1.6 Consolas,Menlo,Monaco,monospace;white-space:pre;overflow:auto;resize:none;box-shadow:none;outline:0;tab-size:2}
            .chs-app .chs-editor textarea::placeholder{color:#9499b8}
            .chs-editor-tools{position:absolute;top:10px;right:14px;display:flex;gap:8px}
            .chs-app .chs-tool{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border:0;border-radius:8px;background:#343a55;color:#e8eaf6;cursor:pointer}.chs-app .chs-tool:hover{background:#454c6e}
            .chs-editor.is-full{position:fixed;inset:48px 24px 24px;z-index:100200;height:auto;resize:none;box-shadow:0 0 0 100vmax rgba(18,19,43,.7)}
            .chs-hint{display:flex;align-items:center;gap:8px;margin:0;font-size:12px;color:var(--mut)}.chs-hint .chs-ico{color:var(--p);width:16px;height:16px}
            .chs-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px 40px}
            .chs-rule{border-top:1px solid var(--line);padding-top:18px}
            .chs-app fieldset.chs-group{border:0;margin:0;padding:0;min-width:0;display:flex;flex-direction:column;gap:6px}
            .chs-app fieldset.chs-group+fieldset.chs-group{border-left:1px solid var(--line);padding-left:24px}
            .chs-app legend{display:flex;align-items:center;gap:10px;margin-bottom:10px;float:left;width:100%}.chs-app legend .chs-ico{color:var(--p);width:22px;height:22px}
            .chs-app legend+*{clear:both}
            .chs-app .chs-radio{display:flex;align-items:center;gap:12px;padding:8px 12px;border:1px solid transparent;border-radius:9px;cursor:pointer;font-size:14px}
            .chs-app .chs-radio.is-checked{background:var(--soft);border-color:#cdbcf7}
            .chs-app .chs-radio input,.chs-app .chs-check input,.chs-app .chs-list input{margin:0;flex:none}
            .chs-app input[type=radio]:checked,.chs-app input[type=checkbox]:checked{border-color:var(--p)}
            .chs-app input[type=radio]:checked::before{background-color:var(--p)}
            .chs-note{margin:0;color:var(--mut);font-size:13px}
            .chs-picker{display:flex;flex-direction:column;gap:10px;min-width:0}
            .chs-picker-title{display:flex;align-items:center;gap:10px;font-size:15px;font-weight:700}.chs-picker-title .chs-ico{color:var(--p);width:22px;height:22px}
            .chs-count{font-weight:400;font-size:13px;color:var(--mut)}
            .chs-picker-box{border:1px solid #cfcce0;border-radius:10px;overflow:hidden;background:#fff}
            .chs-search{display:flex;align-items:center;gap:8px;padding:0 12px;border-bottom:1px solid #cfcce0;color:var(--mut)}
            .chs-app .chs-search input{flex:1;min-width:0;min-height:38px;border:0;background:transparent;box-shadow:none;padding:0;font-size:13px;color:var(--ink);outline:0}
            .chs-search:focus-within{box-shadow:inset 0 0 0 2px rgba(91,33,214,.35)}
            .chs-list{height:172px;overflow:auto;padding:10px 14px;display:flex;flex-direction:column;gap:2px}
            .chs-app .chs-list label{display:flex;align-items:center;gap:12px;padding:5px 2px;font-size:13px;cursor:pointer}
            .chs-app .chs-check{display:inline-flex;align-items:center;gap:12px;font-size:14px;cursor:pointer;align-self:flex-start}
            .chs-form-actions{display:flex;flex-wrap:wrap;gap:12px}
            .chs-app [hidden]{display:none!important}
            .chs-modal{position:fixed;inset:0;z-index:100100;display:flex;align-items:flex-start;justify-content:center;padding:48px 16px;overflow-y:auto;background:rgba(18,19,43,.62)}
            .chs-modal-box{width:100%;background:#fff;border-radius:16px;box-shadow:0 24px 70px rgba(18,19,43,.45)}
            .chs-modal-lg{max-width:980px}.chs-modal-sm{max-width:440px;padding:28px;text-align:center;margin-top:8vh}
            .chs-modal-head{display:flex;align-items:center;gap:14px;padding:20px 26px;border-bottom:1px solid var(--line)}
            .chs-modal-body{padding:24px 26px 26px}
            .chs-app .chs-x{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border:1px solid #d5d2e6;border-radius:9px;background:#fff;color:var(--ink);cursor:pointer}.chs-app .chs-x:hover{background:#f7f5fd}
            .chs-modal-sm h2{margin:16px 0 8px}.chs-modal-sm p{margin:0 0 22px;color:var(--mut);font-size:14px}.chs-modal-sm p strong{color:var(--ink)}
            .chs-modal-actions{display:flex;gap:12px;justify-content:center}
            body.chs-modal-open{overflow:hidden}
            @media (max-width:782px){.chs-wrap{margin-left:-10px}.chs-hero{padding:24px 18px 90px}.chs-body{margin-left:10px;margin-right:10px}.chs-card{padding:18px 16px}.chs-cols{grid-template-columns:minmax(0,1fr)}.chs-app fieldset.chs-group+fieldset.chs-group{border-left:0;padding-left:0}.chs-modal{padding:16px 8px}.chs-modal-body{padding:18px 16px}}
            @media (prefers-reduced-motion:reduce){.chs-app .chs-btn{transition:none}}
        </style>
        <div class="chs-app" id="chs-app">
            <header class="chs-hero">
                <span class="chs-tile chs-tile-lg"><?php echo self::icon('code'); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                <div><h1>Script Manager</h1><p>Manage header and footer scripts for your website</p></div>
            </header>
            <div class="chs-body">
                <?php if (isset($_GET['updated'])): ?><div class="chs-alert" role="status"><?php echo self::icon('check'); // phpcs:ignore ?> Changes saved. Clear any page cache before testing.</div><?php endif; ?>

                <section class="chs-card">
                    <div class="chs-card-head">
                        <span class="chs-headico"><?php echo self::icon('layers'); // phpcs:ignore ?></span>
                        <div class="chs-grow"><h2>Saved Scripts</h2><p>View, edit, and manage your saved scripts.</p></div>
                        <a class="chs-btn chs-btn-primary chs-btn-lg" href="#chs-add" data-chs-add><?php echo self::icon('plus'); // phpcs:ignore ?> Add New Script</a>
                    </div>
                    <div class="chs-table-wrap" data-chs-scroll>
                    <table class="chs-table"><thead><tr><th>Name</th><th>Placement</th><th>Condition</th><th>Status</th><th class="chs-col-actions">Actions</th></tr></thead><tbody>
                    <?php foreach ($rows as $key => $item): $item_mode = $item['mode'] ?? ''; $item_loc = self::location($item); ?>
                        <tr>
                            <td><span class="chs-name"><?php echo self::icon('code'); // phpcs:ignore ?><span><?php echo esc_html($item['name'] ?? ''); ?></span></span></td>
                            <td><span class="chs-pill chs-pill-<?php echo esc_attr($item_loc); ?>"><?php echo esc_html(self::LOCATIONS[$item_loc]['short']); ?></span></td>
                            <td><?php echo esc_html($modes[$item_mode] ?? 'Unknown'); ?><?php if ($item_mode === 'include' || $item_mode === 'exclude') echo esc_html(' (' . self::summary($item) . ')'); ?></td>
                            <td><?php echo !empty($item['enabled']) ? '<span class="chs-status is-on"><i></i>Active</span>' : '<span class="chs-status"><i></i>Disabled</span>'; ?></td>
                            <td><div class="chs-actions">
                                <a class="chs-btn chs-btn-ghost chs-btn-sm" href="<?php echo esc_url(add_query_arg(['page' => 'chs-manager', 'edit' => $key], admin_url('admin.php'))); ?>" data-chs-edit="<?php echo esc_attr($key); ?>"><?php echo self::icon('edit'); // phpcs:ignore ?> Edit</a>
                                <button type="button" class="chs-btn chs-btn-danger chs-btn-sm" data-chs-delete="<?php echo esc_attr($key); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('chs_delete_' . $key)); ?>" data-name="<?php echo esc_attr($item['name'] ?? ''); ?>"><?php echo self::icon('trash'); // phpcs:ignore ?> Delete</button>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="5" class="chs-empty">No scripts yet. Add your first one below.</td></tr><?php endif; ?>
                    </tbody></table>
                    </div>
                </section>

                <section class="chs-card" id="chs-add">
                    <div class="chs-card-head">
                        <span class="chs-tile"><?php echo self::icon('code'); // phpcs:ignore ?></span>
                        <div class="chs-grow"><h2>Add Script</h2><p>Create a new script and set where it should load.</p></div>
                    </div>
                    <div id="chs-form-home">
                    <form id="chs-form" class="chs-form" method="post" action="<?php echo esc_url($post_url); ?>">
                        <input type="hidden" name="action" value="chs_save"><input type="hidden" name="id" id="chs-id" value="">
                        <?php wp_nonce_field('chs_save'); ?>
                        <div class="chs-field"><label class="chs-label" for="chs-name">Script Name <span class="chs-req">*</span></label><input id="chs-name" class="chs-input chs-input-name" type="text" name="name" required placeholder="Enter a script name (e.g., Google Analytics)" value=""></div>
                        <div class="chs-field"><label class="chs-label" for="chs-code">Code <span class="chs-req">*</span></label>
                            <div class="chs-editor" id="chs-editor">
                                <div class="chs-gutter" aria-hidden="true">1</div>
                                <textarea id="chs-code" name="code" required spellcheck="false" wrap="off" placeholder="&lt;!-- Paste your script code here --&gt;"></textarea>
                                <div class="chs-editor-tools">
                                    <button type="button" class="chs-tool" data-chs-copy aria-label="Copy code" title="Copy code"><?php echo self::icon('copy'); // phpcs:ignore ?></button>
                                    <button type="button" class="chs-tool" data-chs-full aria-label="Toggle full screen editor" title="Full screen"><?php echo self::icon('expand'); // phpcs:ignore ?></button>
                                </div>
                            </div>
                            <p class="chs-hint"><?php echo self::icon('info'); // phpcs:ignore ?> Paste complete script, style, meta, link or JSON-LD code. Only add trusted code.</p>
                        </div>
                        <div class="chs-cols chs-rule">
                            <fieldset class="chs-group"><legend><?php echo self::icon('layers'); // phpcs:ignore ?> <span>Placement <span class="chs-req">*</span></span></legend>
                            <?php foreach (self::LOCATIONS as $value => $labels): ?>
                                <label class="chs-radio"><input type="radio" name="location" value="<?php echo esc_attr($value); ?>" <?php checked('head', $value); ?>> <span><strong><?php echo esc_html($labels['short']); ?></strong><?php echo esc_html(substr($labels['label'], strlen($labels['short']))); ?></span></label>
                            <?php endforeach; ?>
                            </fieldset>
                            <fieldset class="chs-group"><legend><?php echo self::icon('monitor'); // phpcs:ignore ?> <span>Display Condition <span class="chs-req">*</span></span></legend>
                            <?php foreach (['all' => 'Entire website', 'include' => 'Only selected pages/posts', 'exclude' => 'Entire website except selected pages/posts'] as $value => $label): ?>
                                <label class="chs-radio"><input type="radio" name="mode" value="<?php echo esc_attr($value); ?>" <?php checked('include', $value); ?>> <span><?php echo esc_html($label); ?></span></label>
                            <?php endforeach; ?>
                            </fieldset>
                        </div>
                        <p class="chs-note">Meta tags, styles and most tracking snippets belong in the header. Use the footer for scripts that should load after the page content.</p>
                        <div id="chs-pickers" class="chs-cols chs-rule">
                        <?php foreach (self::TARGETS as $key => $target): $items = self::items($target['type']); ?>
                            <div class="chs-picker" data-chs-picker>
                                <label class="chs-picker-title" for="chs-search-<?php echo esc_attr($key); ?>"><?php echo self::icon('file'); // phpcs:ignore ?> <span><?php echo esc_html(ucwords($target['title'])); ?></span> <span class="chs-count" data-chs-count></span></label>
                                <div class="chs-picker-box">
                                    <div class="chs-search"><?php echo self::icon('search'); // phpcs:ignore ?><input type="search" id="chs-search-<?php echo esc_attr($key); ?>" placeholder="<?php echo esc_attr($target['search']); ?>" data-chs-search></div>
                                    <div class="chs-list">
                                    <?php foreach ($items as $item): ?>
                                        <label><input type="checkbox" name="<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($item->ID); ?>"> <?php echo esc_html(($item->post_title ?: '(Untitled)') . ' — #' . $item->ID . ' (' . $item->post_status . ')'); ?></label>
                                    <?php endforeach; ?>
                                    <?php if (!$items): ?><em>No <?php echo esc_html($target['many']); ?> found.</em><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <label class="chs-check"><input type="checkbox" name="enabled" value="1"> Enable script</label>
                        <div class="chs-form-actions">
                            <button type="submit" class="chs-btn chs-btn-primary chs-btn-lg" id="chs-submit"><?php echo self::icon('save'); // phpcs:ignore ?> <span data-chs-save-label>Save Script</span></button>
                            <button type="reset" class="chs-btn chs-btn-ghost chs-btn-lg" data-chs-reset><?php echo self::icon('reset'); // phpcs:ignore ?> Reset</button>
                            <button type="button" class="chs-btn chs-btn-ghost chs-btn-lg" data-chs-close data-chs-cancel hidden>Cancel</button>
                        </div>
                    </form>
                    </div>
                </section>
            </div>

            <div class="chs-modal" id="chs-edit-modal" role="dialog" aria-modal="true" aria-labelledby="chs-edit-title" hidden>
                <div class="chs-modal-box chs-modal-lg">
                    <div class="chs-modal-head">
                        <span class="chs-tile"><?php echo self::icon('edit'); // phpcs:ignore ?></span>
                        <div class="chs-grow"><h2 id="chs-edit-title">Edit Script</h2><p>Update the script and where it should load.</p></div>
                        <button type="button" class="chs-x" data-chs-close aria-label="Close"><?php echo self::icon('close'); // phpcs:ignore ?></button>
                    </div>
                    <div class="chs-modal-body" id="chs-edit-slot"></div>
                </div>
            </div>

            <div class="chs-modal" id="chs-delete-modal" role="alertdialog" aria-modal="true" aria-labelledby="chs-delete-title" aria-describedby="chs-delete-text" hidden>
                <div class="chs-modal-box chs-modal-sm">
                    <span class="chs-tile chs-tile-lg chs-tile-danger"><?php echo self::icon('trash'); // phpcs:ignore ?></span>
                    <h2 id="chs-delete-title">Delete this script?</h2>
                    <p id="chs-delete-text"><strong data-chs-delete-name></strong> will be removed and will stop loading on your site. This cannot be undone.</p>
                    <form method="post" action="<?php echo esc_url($post_url); ?>">
                        <input type="hidden" name="action" value="chs_delete"><input type="hidden" name="id" id="chs-delete-id" value=""><input type="hidden" name="_wpnonce" id="chs-delete-nonce" value="">
                        <div class="chs-modal-actions">
                            <button type="button" class="chs-btn chs-btn-ghost chs-btn-lg" data-chs-close>Cancel</button>
                            <button type="submit" class="chs-btn chs-btn-danger-solid chs-btn-lg" id="chs-delete-confirm"><?php echo self::icon('trash'); // phpcs:ignore ?> Delete Script</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </div>
        <script>
        (function () {
            var app = document.getElementById('chs-app');
            if (!app) return;
            var DATA = <?php echo wp_json_encode((object) $data, $json_flags); ?>;
            var EDIT = <?php echo wp_json_encode($id, $json_flags); ?>;
            function q(s, r) { return (r || app).querySelector(s); }
            function qa(s, r) { return Array.prototype.slice.call((r || app).querySelectorAll(s)); }
            var form = document.getElementById('chs-form'), home = document.getElementById('chs-form-home'), slot = document.getElementById('chs-edit-slot');
            var editModal = document.getElementById('chs-edit-modal'), delModal = document.getElementById('chs-delete-modal');
            var pickers = document.getElementById('chs-pickers'), code = document.getElementById('chs-code'), editor = document.getElementById('chs-editor'), gutter = q('.chs-gutter');
            var idField = document.getElementById('chs-id'), lastFocus = null;

            function lines() {
                var n = code.value.split('\n').length, s = '';
                for (var i = 1; i <= n; i++) s += i + '\n';
                gutter.textContent = s;
                gutter.scrollTop = code.scrollTop;
            }
            function tally(picker) { q('[data-chs-count]', picker).textContent = '(' + picker.querySelectorAll('input[type="checkbox"]:checked').length + ' selected)'; }
            function filter(picker, text) {
                text = text.toLowerCase();
                qa('.chs-list label', picker).forEach(function (el) { el.style.display = el.textContent.toLowerCase().indexOf(text) === -1 ? 'none' : ''; });
            }
            function sync() {
                var mode = q('input[name="mode"]:checked', form), hide = !mode || mode.value === 'all';
                pickers.hidden = hide;
                qa('.chs-radio', form).forEach(function (label) { label.classList.toggle('is-checked', label.querySelector('input').checked); });
                qa('[data-chs-picker]', form).forEach(tally);
                lines();
            }
            function clearSearch() { qa('[data-chs-picker]', form).forEach(function (picker) { q('[data-chs-search]', picker).value = ''; filter(picker, ''); }); }
            function setRadio(name, value) { qa('input[name="' + name + '"]', form).forEach(function (el) { el.checked = el.value === value; }); }
            function setChecks(key, ids) { qa('input[name="' + key + '[]"]', form).forEach(function (el) { el.checked = ids.indexOf(parseInt(el.value, 10)) !== -1; }); }
            function editUI(on) {
                q('[data-chs-cancel]', form).hidden = !on;
                q('[data-chs-reset]', form).hidden = on;
                q('[data-chs-save-label]', form).textContent = on ? 'Save Changes' : 'Save Script';
            }
            function resetForm() { form.reset(); idField.value = ''; clearSearch(); editUI(false); sync(); }
            function openModal(modal, focusEl) {
                lastFocus = document.activeElement;
                modal.hidden = false;
                document.body.classList.add('chs-modal-open');
                (focusEl || q('button, input:not([type="hidden"])', modal)).focus();
            }
            function closeModals() {
                editor.classList.remove('is-full');
                if (!editModal.hidden) { editModal.hidden = true; home.appendChild(form); resetForm(); }
                delModal.hidden = true;
                document.body.classList.remove('chs-modal-open');
                if (lastFocus && document.contains(lastFocus)) lastFocus.focus();
            }
            function openEdit(id) {
                var row = DATA[id];
                if (!row) return;
                form.reset(); clearSearch();
                idField.value = id;
                document.getElementById('chs-name').value = row.name;
                code.value = row.code;
                setRadio('location', row.location);
                setRadio('mode', row.mode);
                setChecks('pages', row.pages);
                setChecks('posts', row.posts);
                q('input[name="enabled"]', form).checked = !!row.enabled;
                slot.appendChild(form);
                editUI(true); sync();
                openModal(editModal, document.getElementById('chs-name'));
            }
            function openDelete(button) {
                document.getElementById('chs-delete-id').value = button.getAttribute('data-chs-delete');
                document.getElementById('chs-delete-nonce').value = button.getAttribute('data-nonce');
                q('[data-chs-delete-name]').textContent = button.getAttribute('data-name') || 'This script';
                openModal(delModal, q('[data-chs-close]', delModal));
            }

            app.addEventListener('click', function (e) {
                var t = e.target.closest ? e.target.closest('[data-chs-edit],[data-chs-delete],[data-chs-close],[data-chs-add],[data-chs-copy],[data-chs-full]') : null;
                if (!t) { if (e.target === editModal || e.target === delModal) closeModals(); return; }
                if (t.hasAttribute('data-chs-edit')) { e.preventDefault(); openEdit(t.getAttribute('data-chs-edit')); }
                else if (t.hasAttribute('data-chs-delete')) { openDelete(t); }
                else if (t.hasAttribute('data-chs-close')) { closeModals(); }
                else if (t.hasAttribute('data-chs-add')) { e.preventDefault(); document.getElementById('chs-add').scrollIntoView({ block: 'start' }); document.getElementById('chs-name').focus(); }
                else if (t.hasAttribute('data-chs-full')) { editor.classList.toggle('is-full'); code.focus(); }
                else if (t.hasAttribute('data-chs-copy')) {
                    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(code.value);
                    else { code.select(); try { document.execCommand('copy'); } catch (err) {} }
                    t.setAttribute('title', 'Copied');
                }
            });
            document.addEventListener('keydown', function (e) {
                var modal = !editModal.hidden ? editModal : (!delModal.hidden ? delModal : null);
                if (e.key === 'Escape') {
                    if (editor.classList.contains('is-full')) { editor.classList.remove('is-full'); return; }
                    if (modal) closeModals();
                    return;
                }
                if (e.key !== 'Tab' || !modal) return;
                var items = qa('a[href], button, input:not([type="hidden"]), textarea, select', modal).filter(function (el) { return !el.disabled && el.offsetParent !== null; });
                if (!items.length) return;
                var first = items[0], last = items[items.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            });
            form.addEventListener('change', sync);
            form.addEventListener('reset', function () { setTimeout(function () { clearSearch(); sync(); }, 0); });
            code.addEventListener('input', lines);
            code.addEventListener('scroll', function () { gutter.scrollTop = code.scrollTop; });
            qa('[data-chs-picker]', form).forEach(function (picker) {
                q('[data-chs-search]', picker).addEventListener('input', function () { filter(picker, this.value); });
            });

            // Saved scripts: show 10 rows, then scroll inside the list.
            var wrap = q('[data-chs-scroll]'), trs = qa('tbody tr', wrap);
            if (trs.length > 10) {
                var h = q('thead', wrap).offsetHeight;
                for (var i = 0; i < 10; i++) h += trs[i].offsetHeight;
                wrap.style.maxHeight = (h + 2) + 'px';
            } else { wrap.style.maxHeight = 'none'; }

            sync();
            if (EDIT) openEdit(EDIT);
        })();
        </script>
        <?php
    }
}
CHS_Manager::init();
