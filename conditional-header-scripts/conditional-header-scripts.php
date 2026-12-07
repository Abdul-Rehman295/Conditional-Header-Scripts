<?php
/**
 * Plugin Name: Conditional Header Scripts
 * Description: Manage custom head snippets with per-page inclusion and exclusion rules.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) exit;
final class CHS_Manager {
    const OPTION = 'chs_snippets_v1';
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_chs_save', [__CLASS__, 'save']);
        add_action('admin_post_chs_delete', [__CLASS__, 'delete']);
        add_action('wp_head', [__CLASS__, 'output'], 20);
    }
    private static function allowed() {
        return current_user_can('manage_options') && current_user_can('unfiltered_html');
    }
    private static function guard() {
        if (!self::allowed()) wp_die('You do not have permission to manage raw scripts.', '', ['response'=>403]);
    }
    private static function rows() {
        $rows = get_option(self::OPTION, []);
        return is_array($rows) ? $rows : [];
    }
    public static function menu() {
        if (self::allowed()) add_menu_page('Header Scripts', 'Header Scripts', 'manage_options', 'chs-manager', [__CLASS__, 'screen'], 'dashicons-editor-code', 81);
    }
    private static function redirect() {
        wp_safe_redirect(admin_url('admin.php?page=chs-manager&updated=1')); exit;
    }
    private static function posted_id() {
        return isset($_POST['id']) && is_string($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
    }
    public static function save() {
        self::guard(); check_admin_referer('chs_save');
        $rows = self::rows(); $id = self::posted_id();
        if ($id && !isset($rows[$id])) wp_die('Unknown snippet.');
        if (!$id) $id = wp_generate_uuid4();
        $name = isset($_POST['name']) && is_string($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $code = isset($_POST['code']) && is_string($_POST['code']) ? wp_unslash($_POST['code']) : '';
        $mode = isset($_POST['mode']) && is_string($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'invalid';
        if (!$name || !trim($code) || !in_array($mode, ['all','include','exclude'], true)) wp_die('A name, code and valid condition are required.');
        $pages = [];
        foreach ((array) ($_POST['pages'] ?? []) as $page) {
            if (!is_scalar($page)) continue;
            $page = absint($page);
            if ($page && get_post_type($page) === 'page') $pages[] = $page;
        }
        $pages = array_values(array_unique($pages));
        if ($mode !== 'all' && !$pages) wp_die('Select at least one page for this condition.');
        $rows[$id] = ['name'=>$name,'code'=>$code,'mode'=>$mode,'pages'=>$pages,'enabled'=>!empty($_POST['enabled'])];
        update_option(self::OPTION, $rows, false); self::redirect();
    }
    public static function delete() {
        self::guard(); $id = self::posted_id(); check_admin_referer('chs_delete_'.$id);
        $rows = self::rows(); unset($rows[$id]); update_option(self::OPTION, $rows, false); self::redirect();
    }
    public static function output() {
        if (is_admin() || is_feed() || is_preview()) return;
        foreach (self::rows() as $row) {
            if (empty($row['enabled']) || empty($row['code'])) continue;
            $selected = is_page($row['pages']) && !empty($row['pages']);
            if ($row['mode'] === 'all' || ($row['mode'] === 'include' && $selected) || ($row['mode'] === 'exclude' && !$selected && !empty($row['pages']))) {
                // Intentional raw output: only users with unfiltered_html and manage_options can save snippets.
                echo "\n" . $row['code'] . "\n";
            }
        }
    }
    public static function screen() {
        self::guard(); $rows = self::rows();
        $id = isset($_GET['edit']) && is_string($_GET['edit']) ? sanitize_key(wp_unslash($_GET['edit'])) : '';
        $row = $rows[$id] ?? ['name'=>'','code'=>'','mode'=>'include','pages'=>[],'enabled'=>false];
        if (!isset($rows[$id])) $id = '';
        $pages = get_posts(['post_type'=>'page','post_status'=>['publish','private','draft','pending','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        ?>
        <div class="wrap chs-wrap"><h1>Header Scripts <a class="page-title-action" href="<?php echo esc_url(admin_url('admin.php?page=chs-manager')); ?>">Add New</a></h1>
        <?php if (isset($_GET['updated'])): ?><div class="notice notice-success is-dismissible"><p>Changes saved. Clear any page cache before testing.</p></div><?php endif; ?>
        <style>.chs-wrap .chs-panel{background:#fff;border:1px solid #dcdcde;padding:24px;margin:20px 0;max-width:1050px}.chs-wrap textarea{width:100%;font-family:monospace;min-height:220px}.chs-pages{max-height:240px;overflow:auto;border:1px solid #c3c4c7;padding:12px}.chs-pages label{display:block;padding:5px}.chs-wrap .chs-actions{display:flex;gap:10px;align-items:center}.chs-wrap .chs-active{color:#008044}</style>
        <div class="chs-panel"><h2>Saved scripts</h2><table class="widefat striped"><thead><tr><th>Name</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($rows as $key=>$item): ?><tr><td><?php echo esc_html($item['name']); ?></td><td><?php echo esc_html(['all'=>'Entire website','include'=>'Selected pages','exclude'=>'Exclude selected pages'][$item['mode']] ?? 'Unknown'); ?><?php if ($item['mode'] !== 'all') echo ' ('.count($item['pages']).')'; ?></td><td><?php echo !empty($item['enabled']) ? '<span class="chs-active">Active</span>' : 'Disabled'; ?></td><td><div class="chs-actions"><a href="<?php echo esc_url(add_query_arg(['page'=>'chs-manager','edit'=>$key],admin_url('admin.php'))); ?>">Edit</a><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('Delete this script?');"><input type="hidden" name="action" value="chs_delete"><input type="hidden" name="id" value="<?php echo esc_attr($key); ?>"><?php wp_nonce_field('chs_delete_'.$key); ?><button class="button-link-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4">No scripts yet.</td></tr><?php endif; ?></tbody></table></div>
        <div class="chs-panel"><h2><?php echo $id ? 'Edit script' : 'Add script'; ?></h2><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="chs_save"><input type="hidden" name="id" value="<?php echo esc_attr($id); ?>"><?php wp_nonce_field('chs_save'); ?>
        <p><label for="chs-name"><strong>Script name</strong></label><br><input id="chs-name" class="regular-text" name="name" required value="<?php echo esc_attr($row['name']); ?>"></p>
        <p><label for="chs-code"><strong>Header code</strong></label><br><textarea id="chs-code" name="code" required spellcheck="false"><?php echo esc_textarea($row['code']); ?></textarea><span class="description">Paste complete script, style, meta, link or JSON-LD tags. Only add trusted, head-compatible code.</span></p>
        <fieldset><legend><strong>Display condition</strong></legend><?php foreach (['all'=>'Entire website','include'=>'Only selected pages','exclude'=>'Entire website except selected pages'] as $value=>$label): ?><p><label><input type="radio" name="mode" value="<?php echo esc_attr($value); ?>" <?php checked($row['mode'],$value); ?>> <?php echo esc_html($label); ?></label></p><?php endforeach; ?></fieldset>
        <div id="chs-picker"><p><label for="chs-search"><strong>Select pages</strong></label></p><input type="search" id="chs-search" placeholder="Search pages…" class="regular-text"><div class="chs-pages"><?php foreach ($pages as $page): ?><label><input type="checkbox" name="pages[]" value="<?php echo esc_attr($page->ID); ?>" <?php checked(in_array($page->ID,$row['pages'],true)); ?>> <?php echo esc_html(($page->post_title ?: '(Untitled)').' — #'.$page->ID.' ('.$page->post_status.')'); ?></label><?php endforeach; ?></div></div>
        <p><label><input type="checkbox" name="enabled" value="1" <?php checked($row['enabled']); ?>> Enable script</label></p><?php submit_button('Save Script'); ?></form></div></div>
        <script>(function(){var picker=document.getElementById('chs-picker'), search=document.getElementById('chs-search');function sync(){picker.hidden=document.querySelector('input[name="mode"]:checked').value==='all';}document.querySelectorAll('input[name="mode"]').forEach(function(el){el.addEventListener('change',sync);});search.addEventListener('input',function(){var q=search.value.toLowerCase();picker.querySelectorAll('.chs-pages label').forEach(function(el){el.hidden=el.textContent.toLowerCase().indexOf(q)===-1;el.style.display=el.hidden?'none':'block';});});sync();})();</script>
        <?php
    }
}
CHS_Manager::init();
