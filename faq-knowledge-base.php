<?php
/**
 * Plugin Name: FAQ Knowledge Base
 * Plugin URI: https://github.com/roi-amplified/faq-wp-plugin
 * Description: A flexible FAQ/Knowledge Base system with live search, drag-and-drop ordering, CSV import/export, approval workflow, and AI-optimized schema markup.
 * Version: 2.1.0
 * Author: ROI Amplified
 * Author URI: https://roiamplified.com
 * License: GPL v2 or later
 * Text Domain: faq-kb
 * GitHub Plugin URI: https://github.com/roi-amplified/faq-wp-plugin
 */

if (!defined('ABSPATH')) exit;

define('FAQ_KB_VERSION', '2.1.0');

// ============================================
// GitHub Auto-Updates
// ============================================
if (file_exists(plugin_dir_path(__FILE__) . 'includes/plugin-update-checker/plugin-update-checker.php')) {
    require_once plugin_dir_path(__FILE__) . 'includes/plugin-update-checker/plugin-update-checker.php';
    use YahnisElsts\PluginUpdateChecker\v5\PucFactory;
    
    $faqKbUpdateChecker = PucFactory::buildUpdateChecker(
        'https://github.com/roi-amplified/faq-wp-plugin/',
        __FILE__,
        'faq-knowledge-base'
    );
    
    // Set the branch that contains the stable release
    $faqKbUpdateChecker->setBranch('main');
    
    // Uncomment and add token for private repos:
    // $faqKbUpdateChecker->setAuthentication('ghp_xxxxxxxxxxxxxxxxxxxx');
}
define('FAQ_KB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FAQ_KB_PLUGIN_URL', plugin_dir_url(__FILE__));

class FAQ_Knowledge_Base {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomy'));
        add_action('init', array($this, 'register_shortcodes'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_faq_kb_import_csv', array($this, 'handle_csv_import'));
        add_action('wp_ajax_faq_kb_add_item', array($this, 'handle_add_item'));
        add_action('wp_ajax_faq_kb_export_csv', array($this, 'handle_csv_export'));
        add_action('wp_ajax_faq_kb_update_order', array($this, 'handle_update_order'));
        add_action('wp_ajax_faq_kb_live_search', array($this, 'handle_live_search'));
        add_action('wp_ajax_nopriv_faq_kb_live_search', array($this, 'handle_live_search'));
        add_action('wp_ajax_faq_kb_get_category_faqs', array($this, 'handle_get_category_faqs'));
        
        // Category fields
        add_action('faq_category_add_form_fields', array($this, 'add_category_fields'));
        add_action('faq_category_edit_form_fields', array($this, 'edit_category_fields'));
        add_action('created_faq_category', array($this, 'save_category_fields'));
        add_action('edited_faq_category', array($this, 'save_category_fields'));
        add_action('created_faq_category', array($this, 'auto_create_category_page'), 20);
        add_action('pre_delete_term', array($this, 'maybe_delete_category_page'), 10, 2);
        
        // Approved meta box
        add_action('add_meta_boxes', array($this, 'add_approved_meta_box'));
        add_action('save_post_faq_item', array($this, 'save_approved_meta'));
        
        // Admin columns for approved status
        add_filter('manage_faq_item_posts_columns', array($this, 'add_approved_column'));
        add_action('manage_faq_item_posts_custom_column', array($this, 'render_approved_column'), 10, 2);
        add_filter('manage_edit-faq_item_sortable_columns', array($this, 'sortable_approved_column'));
        
        // Schema output
        add_action('wp_footer', array($this, 'output_faq_schema'));
        
        register_activation_hook(__FILE__, array($this, 'activate'));
    }
    
    public function activate() {
        $this->register_post_type();
        $this->register_taxonomy();
        flush_rewrite_rules();
        add_option('faq_kb_auto_create_pages', '1');
        add_option('faq_kb_enable_schema', '1');
        add_option('faq_kb_primary_color', '#00a5b5');
        add_option('faq_kb_accent_color', '#008a98');
    }
    
    public function register_post_type() {
        register_post_type('faq_item', array(
            'labels' => array(
                'name' => 'FAQs',
                'singular_name' => 'FAQ',
                'menu_name' => 'FAQ Knowledge Base',
                'all_items' => 'All Questions',
                'add_new' => 'Add Question',
                'add_new_item' => 'Add New Question',
                'edit_item' => 'Edit Question',
                'search_items' => 'Search Questions',
                'not_found' => 'No questions found',
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => array('title', 'editor', 'page-attributes'),
            'show_in_rest' => true,
        ));
        
        // Register approved meta
        register_post_meta('faq_item', '_faq_approved', array(
            'type' => 'boolean',
            'single' => true,
            'default' => false,
            'show_in_rest' => true,
        ));
    }
    
    public function register_taxonomy() {
        register_taxonomy('faq_category', 'faq_item', array(
            'labels' => array(
                'name' => 'Categories',
                'singular_name' => 'Category',
                'add_new_item' => 'Add New Category',
            ),
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
        ));
    }
    
    public function add_category_fields() {
        $auto_create = get_option('faq_kb_auto_create_pages', '1');
        ?>
        <?php if ($auto_create === '1') : ?>
        <div class="form-field">
            <p style="background: #d4edda; padding: 10px; border-radius: 4px; border: 1px solid #c3e6cb;">
                <strong>Note:</strong> A page will be automatically created for this category.
            </p>
        </div>
        <?php endif; ?>
        <div class="form-field">
            <label for="faq_cat_icon">Category Icon</label>
            <select name="faq_cat_icon" id="faq_cat_icon">
                <option value="dashicons-editor-help">Help (Default)</option>
                <option value="dashicons-admin-users">Users / Account</option>
                <option value="dashicons-cart">Billing / Payments</option>
                <option value="dashicons-smartphone">Mobile App</option>
                <option value="dashicons-shield">Legal / Security</option>
                <option value="dashicons-code-standards">Developers</option>
                <option value="dashicons-welcome-learn-more">Getting Started</option>
                <option value="dashicons-admin-settings">Settings</option>
            </select>
        </div>
        <div class="form-field">
            <label for="faq_cat_order">Display Order</label>
            <input type="number" name="faq_cat_order" id="faq_cat_order" value="0" min="0">
        </div>
        <?php
    }
    
    public function edit_category_fields($term) {
        $page_link = get_term_meta($term->term_id, 'faq_cat_page_link', true);
        $icon = get_term_meta($term->term_id, 'faq_cat_icon', true) ?: 'dashicons-editor-help';
        $order = get_term_meta($term->term_id, 'faq_cat_order', true) ?: 0;
        $pages = get_pages();
        ?>
        <tr class="form-field">
            <th scope="row"><label for="faq_cat_page_link">Link to Page</label></th>
            <td>
                <select name="faq_cat_page_link" id="faq_cat_page_link">
                    <option value="">-- Select --</option>
                    <?php foreach ($pages as $page) : ?>
                        <option value="<?php echo $page->ID; ?>" <?php selected($page_link, $page->ID); ?>><?php echo esc_html($page->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($page_link && get_post($page_link)) : ?>
                    <p class="description"><a href="<?php echo get_permalink($page_link); ?>" target="_blank">View Page</a></p>
                <?php endif; ?>
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="faq_cat_icon">Icon</label></th>
            <td>
                <select name="faq_cat_icon" id="faq_cat_icon">
                    <option value="dashicons-editor-help" <?php selected($icon, 'dashicons-editor-help'); ?>>Help</option>
                    <option value="dashicons-admin-users" <?php selected($icon, 'dashicons-admin-users'); ?>>Users</option>
                    <option value="dashicons-cart" <?php selected($icon, 'dashicons-cart'); ?>>Billing</option>
                    <option value="dashicons-smartphone" <?php selected($icon, 'dashicons-smartphone'); ?>>Mobile</option>
                    <option value="dashicons-shield" <?php selected($icon, 'dashicons-shield'); ?>>Legal</option>
                    <option value="dashicons-code-standards" <?php selected($icon, 'dashicons-code-standards'); ?>>Developer</option>
                    <option value="dashicons-welcome-learn-more" <?php selected($icon, 'dashicons-welcome-learn-more'); ?>>Getting Started</option>
                    <option value="dashicons-admin-settings" <?php selected($icon, 'dashicons-admin-settings'); ?>>Settings</option>
                </select>
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="faq_cat_order">Order</label></th>
            <td><input type="number" name="faq_cat_order" id="faq_cat_order" value="<?php echo esc_attr($order); ?>" min="0"></td>
        </tr>
        <?php
    }
    
    public function save_category_fields($term_id) {
        if (isset($_POST['faq_cat_page_link'])) update_term_meta($term_id, 'faq_cat_page_link', sanitize_text_field($_POST['faq_cat_page_link']));
        if (isset($_POST['faq_cat_icon'])) update_term_meta($term_id, 'faq_cat_icon', sanitize_text_field($_POST['faq_cat_icon']));
        if (isset($_POST['faq_cat_order'])) update_term_meta($term_id, 'faq_cat_order', intval($_POST['faq_cat_order']));
    }
    
    public function auto_create_category_page($term_id) {
        if (get_option('faq_kb_auto_create_pages', '1') !== '1') return;
        if (get_term_meta($term_id, 'faq_cat_page_link', true)) return;
        
        $term = get_term($term_id, 'faq_category');
        if (!$term || is_wp_error($term)) return;
        
        $parent_page_id = get_option('faq_kb_hub_page', 0);
        $back_url = $parent_page_id ? get_permalink($parent_page_id) : '';
        
        $shortcode = '[faq_category category="' . $term->slug . '"';
        if ($back_url) $shortcode .= ' back_url="' . $back_url . '"';
        $shortcode .= ']';
        
        $page_id = wp_insert_post(array(
            'post_title' => $term->name,
            'post_content' => $shortcode,
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_parent' => $parent_page_id ?: 0,
        ));
        
        if ($page_id && !is_wp_error($page_id)) {
            update_term_meta($term_id, 'faq_cat_page_link', $page_id);
            update_post_meta($page_id, '_faq_kb_auto_created', '1');
        }
    }
    
    public function maybe_delete_category_page($term_id, $taxonomy) {
        if ($taxonomy !== 'faq_category') return;
        if (get_option('faq_kb_delete_pages_on_category_delete') !== '1') return;
        
        $page_id = get_term_meta($term_id, 'faq_cat_page_link', true);
        if ($page_id && get_post_meta($page_id, '_faq_kb_auto_created', true) === '1') {
            wp_trash_post($page_id);
        }
    }
    
    public function register_shortcodes() {
        add_shortcode('faq_knowledge_base', array($this, 'shortcode_main_hub'));
        add_shortcode('faq_category', array($this, 'shortcode_category'));
        add_shortcode('faq_search', array($this, 'shortcode_search'));
    }
    
    public function shortcode_main_hub($atts) {
        $atts = shortcode_atts(array('title' => 'How can we help?', 'show_search' => 'yes', 'columns' => 2), $atts);
        
        $categories = get_terms(array(
            'taxonomy' => 'faq_category',
            'hide_empty' => false,
            'meta_key' => 'faq_cat_order',
            'orderby' => 'meta_value_num',
            'order' => 'ASC',
        ));
        
        if (empty($categories)) return '<p>No FAQ categories found.</p>';
        
        ob_start();
        ?>
        <div class="faq-kb-hub">
            <?php if ($atts['title']) : ?><h2 class="faq-kb-hub-title"><?php echo esc_html($atts['title']); ?></h2><?php endif; ?>
            
            <?php if ($atts['show_search'] === 'yes') : ?>
            <div class="faq-kb-search-wrap">
                <div class="faq-kb-search-box">
                    <span class="faq-kb-search-icon dashicons dashicons-search"></span>
                    <input type="text" class="faq-kb-live-search" placeholder="Search the Knowledge Base" autocomplete="off">
                    <div class="faq-kb-search-results"></div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="faq-kb-categories" data-columns="<?php echo esc_attr($atts['columns']); ?>">
                <?php foreach ($categories as $cat) : 
                    $page_id = get_term_meta($cat->term_id, 'faq_cat_page_link', true);
                    $icon = get_term_meta($cat->term_id, 'faq_cat_icon', true) ?: 'dashicons-editor-help';
                    $link = $page_id ? get_permalink($page_id) : '#';
                ?>
                <a href="<?php echo esc_url($link); ?>" class="faq-kb-category-card">
                    <div class="faq-kb-category-icon"><span class="dashicons <?php echo esc_attr($icon); ?>"></span></div>
                    <div class="faq-kb-category-content">
                        <h3 class="faq-kb-category-title"><?php echo esc_html($cat->name); ?></h3>
                        <?php if ($cat->description) : ?><p class="faq-kb-category-desc"><?php echo esc_html($cat->description); ?></p><?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function shortcode_category($atts) {
        $atts = shortcode_atts(array(
            'category' => '', 'title' => '', 'show_back' => 'yes', 
            'back_url' => '', 'back_text' => 'Back to Help Center', 'style' => 'accordion',
            'show_unapproved' => 'no'
        ), $atts);
        
        if (empty($atts['category'])) return '<p>Please specify a category.</p>';
        
        $category = is_numeric($atts['category']) 
            ? get_term($atts['category'], 'faq_category')
            : get_term_by('slug', $atts['category'], 'faq_category');
        
        if (!$category) return '<p>Category not found.</p>';
        
        $query_args = array(
            'post_type' => 'faq_item',
            'posts_per_page' => -1,
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'tax_query' => array(array('taxonomy' => 'faq_category', 'field' => 'term_id', 'terms' => $category->term_id)),
        );
        
        // Only show approved FAQs on frontend unless explicitly requested
        if ($atts['show_unapproved'] !== 'yes') {
            $query_args['meta_query'] = array(
                array('key' => '_faq_approved', 'value' => '1', 'compare' => '=')
            );
        }
        
        $faqs = get_posts($query_args);
        
        global $faq_kb_current_faqs;
        $faq_kb_current_faqs = $faqs;
        
        ob_start();
        ?>
        <div class="faq-kb-category-page">
            <?php if ($atts['show_back'] === 'yes' && $atts['back_url']) : ?>
            <a href="<?php echo esc_url($atts['back_url']); ?>" class="faq-kb-back-link">
                <span class="dashicons dashicons-arrow-left-alt"></span> <?php echo esc_html($atts['back_text']); ?>
            </a>
            <?php endif; ?>
            
            <h2 class="faq-kb-category-page-title"><?php echo esc_html($atts['title'] ?: $category->name); ?></h2>
            
            <?php if (empty($faqs)) : ?>
                <p>No questions in this category yet.</p>
            <?php else : ?>
            <div class="faq-kb-items faq-kb-style-<?php echo esc_attr($atts['style']); ?>">
                <?php foreach ($faqs as $faq) : ?>
                <div class="faq-kb-item" id="faq-<?php echo $faq->ID; ?>">
                    <button class="faq-kb-question" aria-expanded="false">
                        <span class="faq-kb-question-text"><?php echo esc_html($faq->post_title); ?></span>
                        <span class="faq-kb-toggle-icon"><span class="dashicons dashicons-plus-alt2"></span></span>
                    </button>
                    <div class="faq-kb-answer" aria-hidden="true"><?php echo wp_kses_post(wpautop($faq->post_content)); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function shortcode_search($atts) {
        $atts = shortcode_atts(array('placeholder' => 'Search the Knowledge Base'), $atts);
        ob_start();
        ?>
        <div class="faq-kb-search-wrap">
            <div class="faq-kb-search-box">
                <span class="faq-kb-search-icon dashicons dashicons-search"></span>
                <input type="text" class="faq-kb-live-search" placeholder="<?php echo esc_attr($atts['placeholder']); ?>" autocomplete="off">
                <div class="faq-kb-search-results"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function output_faq_schema() {
        if (get_option('faq_kb_enable_schema') !== '1') return;
        global $faq_kb_current_faqs;
        if (empty($faq_kb_current_faqs)) return;
        
        $schema = array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array());
        foreach ($faq_kb_current_faqs as $faq) {
            $schema['mainEntity'][] = array(
                '@type' => 'Question',
                'name' => $faq->post_title,
                'acceptedAnswer' => array('@type' => 'Answer', 'text' => wp_strip_all_tags($faq->post_content))
            );
        }
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES) . '</script>';
    }
    
    public function add_admin_menu() {
        add_submenu_page('edit.php?post_type=faq_item', 'Manage FAQs', 'Manage & Import', 'manage_options', 'faq-kb-manage', array($this, 'render_manage_page'));
        add_submenu_page('edit.php?post_type=faq_item', 'Settings', 'Settings', 'manage_options', 'faq-kb-settings', array($this, 'render_settings_page'));
    }
    
    public function register_settings() {
        register_setting('faq_kb_settings', 'faq_kb_primary_color');
        register_setting('faq_kb_settings', 'faq_kb_accent_color');
        register_setting('faq_kb_settings', 'faq_kb_enable_schema');
        register_setting('faq_kb_settings', 'faq_kb_auto_create_pages');
        register_setting('faq_kb_settings', 'faq_kb_hub_page');
        register_setting('faq_kb_settings', 'faq_kb_delete_pages_on_category_delete');
        register_setting('faq_kb_settings', 'faq_kb_show_unapproved');
    }
    
    /**
     * Add Approved meta box
     */
    public function add_approved_meta_box() {
        add_meta_box(
            'faq_kb_approved',
            'Approval Status',
            array($this, 'render_approved_meta_box'),
            'faq_item',
            'side',
            'high'
        );
    }
    
    public function render_approved_meta_box($post) {
        wp_nonce_field('faq_kb_approved_nonce', 'faq_kb_approved_nonce');
        $approved = get_post_meta($post->ID, '_faq_approved', true);
        ?>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="faq_approved" value="1" <?php checked($approved, '1'); ?>>
            <span style="font-weight: 500;">Approved for display</span>
        </label>
        <p class="description" style="margin-top: 8px;">Only approved questions appear on the front-end.</p>
        <?php
    }
    
    public function save_approved_meta($post_id) {
        if (!isset($_POST['faq_kb_approved_nonce']) || !wp_verify_nonce($_POST['faq_kb_approved_nonce'], 'faq_kb_approved_nonce')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        
        $approved = isset($_POST['faq_approved']) ? '1' : '0';
        update_post_meta($post_id, '_faq_approved', $approved);
    }
    
    /**
     * Admin columns for approved status
     */
    public function add_approved_column($columns) {
        $new_columns = array();
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            if ($key === 'title') {
                $new_columns['faq_approved'] = 'Approved';
            }
        }
        return $new_columns;
    }
    
    public function render_approved_column($column, $post_id) {
        if ($column === 'faq_approved') {
            $approved = get_post_meta($post_id, '_faq_approved', true);
            if ($approved === '1') {
                echo '<span style="color: #00a32a; font-weight: 500;">&#10003; Yes</span>';
            } else {
                echo '<span style="color: #d63638;">&#10005; No</span>';
            }
        }
    }
    
    public function sortable_approved_column($columns) {
        $columns['faq_approved'] = 'faq_approved';
        return $columns;
    }
    
    public function admin_scripts($hook) {
        $screen = get_current_screen();
        if (strpos($hook, 'faq-kb') !== false || (isset($screen->post_type) && $screen->post_type === 'faq_item')) {
            wp_enqueue_style('faq-kb-admin', FAQ_KB_PLUGIN_URL . 'assets/css/admin.css', array(), FAQ_KB_VERSION);
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('faq-kb-admin', FAQ_KB_PLUGIN_URL . 'assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), FAQ_KB_VERSION, true);
            wp_localize_script('faq-kb-admin', 'faqKbAdmin', array('ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('faq_kb_nonce')));
        }
    }
    
    public function frontend_scripts() {
        wp_enqueue_style('dashicons');
        wp_enqueue_style('faq-kb-frontend', FAQ_KB_PLUGIN_URL . 'assets/css/frontend.css', array(), FAQ_KB_VERSION);
        wp_enqueue_script('faq-kb-frontend', FAQ_KB_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), FAQ_KB_VERSION, true);
        wp_localize_script('faq-kb-frontend', 'faqKbFrontend', array('ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('faq_kb_search_nonce')));
        
        $primary = get_option('faq_kb_primary_color', '#00a5b5');
        $accent = get_option('faq_kb_accent_color', '#008a98');
        wp_add_inline_style('faq-kb-frontend', ":root{--faq-kb-primary:{$primary};--faq-kb-accent:{$accent};}");
    }
    
    public function render_manage_page() {
        $categories = get_terms(array('taxonomy' => 'faq_category', 'hide_empty' => false, 'meta_key' => 'faq_cat_order', 'orderby' => 'meta_value_num', 'order' => 'ASC'));
        ?>
        <div class="wrap faq-kb-admin-wrap">
            <h1>FAQ Knowledge Base</h1>
            
            <div class="faq-kb-tabs">
                <button class="faq-kb-tab active" data-tab="quick-add">Quick Add</button>
                <button class="faq-kb-tab" data-tab="import">Import CSV</button>
                <button class="faq-kb-tab" data-tab="export">Export CSV</button>
                <button class="faq-kb-tab" data-tab="reorder">Reorder</button>
                <button class="faq-kb-tab" data-tab="shortcodes">Shortcodes</button>
            </div>
            
            <div class="faq-kb-tab-content active" id="tab-quick-add">
                <div class="faq-kb-admin-card">
                    <h2>Quick Add Question</h2>
                    <form id="faq-kb-quick-add">
                        <p><label><strong>Category:</strong></label>
                        <select name="category" id="quick_category" required style="width:100%;max-width:400px">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat) : ?><option value="<?php echo $cat->term_id; ?>"><?php echo esc_html($cat->name); ?></option><?php endforeach; ?>
                            <option value="__new__">+ Create New Category</option>
                        </select></p>
                        <p id="new-category-wrap" style="display:none"><label><strong>New Category:</strong></label><input type="text" name="new_category" id="new_category" style="width:100%;max-width:400px"></p>
                        <p><label><strong>Question:</strong></label><input type="text" name="question" id="quick_question" required style="width:100%"></p>
                        <p><label><strong>Answer:</strong></label><textarea name="answer" id="quick_answer" rows="6" style="width:100%" required></textarea></p>
                        <p><label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="approved" value="1" checked> <strong>Approved</strong> (will display on front-end)</label></p>
                        <button type="submit" class="button button-primary button-large">Add Question</button>
                    </form>
                    <div id="quick-add-results"></div>
                </div>
            </div>
            
            <div class="faq-kb-tab-content" id="tab-import">
                <div class="faq-kb-admin-card">
                    <h2>Import from CSV</h2>
                    <p>Format: <code>category, question, answer, approved</code></p>
                    <p class="description">The "approved" column is optional. Use "yes" or "no" (or "1"/"0"). If omitted, questions default to not approved.</p>
                    <p><a href="<?php echo FAQ_KB_PLUGIN_URL; ?>assets/sample.csv" download class="button">Download Sample</a></p>
                    <form id="faq-kb-csv-import" enctype="multipart/form-data" style="margin-top:15px">
                        <p><input type="file" name="csv_file" accept=".csv" required></p>
                        <p><label><input type="checkbox" name="create_categories" value="1" checked> Create categories if missing</label></p>
                        <button type="submit" class="button button-primary">Import CSV</button>
                    </form>
                    <div id="csv-import-results"></div>
                </div>
            </div>
            
            <div class="faq-kb-tab-content" id="tab-export">
                <div class="faq-kb-admin-card">
                    <h2>Export to CSV</h2>
                    <form id="faq-kb-csv-export">
                        <p><label><strong>Category:</strong></label>
                        <select name="export_category" id="export_category" style="width:100%;max-width:400px">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat) : ?><option value="<?php echo $cat->term_id; ?>"><?php echo esc_html($cat->name); ?></option><?php endforeach; ?>
                        </select></p>
                        <button type="submit" class="button button-primary">Download CSV</button>
                    </form>
                </div>
            </div>
            
            <div class="faq-kb-tab-content" id="tab-reorder">
                <div class="faq-kb-admin-card">
                    <h2>Reorder Questions</h2>
                    <p>Drag and drop to reorder.</p>
                    <p><select id="reorder_category" style="width:100%;max-width:400px">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $cat) : ?><option value="<?php echo $cat->term_id; ?>"><?php echo esc_html($cat->name); ?></option><?php endforeach; ?>
                    </select></p>
                    <div id="faq-reorder-list" class="faq-kb-reorder-list"><p class="description">Select a category to load questions.</p></div>
                    <div id="reorder-results"></div>
                </div>
            </div>
            
            <div class="faq-kb-tab-content" id="tab-shortcodes">
                <div class="faq-kb-admin-card">
                    <h2>Main Hub</h2>
                    <code>[faq_knowledge_base]</code>
                    <p style="margin-top:10px">Options: <code>title=""</code> <code>show_search="yes"</code> <code>columns="2"</code></p>
                </div>
                <div class="faq-kb-admin-card">
                    <h2>Category Pages</h2>
                    <table class="widefat"><thead><tr><th>Category</th><th>Shortcode</th><th>Page</th></tr></thead><tbody>
                    <?php foreach ($categories as $cat) : 
                        $page_id = get_term_meta($cat->term_id, 'faq_cat_page_link', true);
                    ?>
                    <tr>
                        <td><?php echo esc_html($cat->name); ?></td>
                        <td><code>[faq_category category="<?php echo $cat->slug; ?>"]</code></td>
                        <td><?php echo $page_id ? '<a href="' . get_permalink($page_id) . '" target="_blank">View</a>' : '<em>None</em>'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody></table>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function render_settings_page() {
        $pages = get_pages();
        ?>
        <div class="wrap faq-kb-admin-wrap">
            <h1>FAQ Knowledge Base Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('faq_kb_settings'); ?>
                
                <div class="faq-kb-admin-card">
                    <h2>Page Generation</h2>
                    <table class="form-table">
                        <tr><th>Auto-Create Pages</th><td><label><input type="checkbox" name="faq_kb_auto_create_pages" value="1" <?php checked(get_option('faq_kb_auto_create_pages', '1'), '1'); ?>> Create page when category is added</label></td></tr>
                        <tr><th>Main Hub Page</th><td>
                            <select name="faq_kb_hub_page"><option value="">-- None --</option>
                            <?php foreach ($pages as $page) : ?><option value="<?php echo $page->ID; ?>" <?php selected(get_option('faq_kb_hub_page'), $page->ID); ?>><?php echo esc_html($page->post_title); ?></option><?php endforeach; ?>
                            </select><p class="description">Category pages become children of this page.</p>
                        </td></tr>
                        <tr><th>Delete Pages</th><td><label><input type="checkbox" name="faq_kb_delete_pages_on_category_delete" value="1" <?php checked(get_option('faq_kb_delete_pages_on_category_delete'), '1'); ?>> Trash pages when category deleted</label></td></tr>
                    </table>
                </div>
                
                <div class="faq-kb-admin-card">
                    <h2>Appearance</h2>
                    <table class="form-table">
                        <tr><th>Primary Color</th><td><input type="color" name="faq_kb_primary_color" value="<?php echo esc_attr(get_option('faq_kb_primary_color', '#00a5b5')); ?>"></td></tr>
                        <tr><th>Accent Color</th><td><input type="color" name="faq_kb_accent_color" value="<?php echo esc_attr(get_option('faq_kb_accent_color', '#008a98')); ?>"></td></tr>
                    </table>
                </div>
                
                <div class="faq-kb-admin-card">
                    <h2>SEO & AI</h2>
                    <table class="form-table">
                        <tr><th>FAQ Schema</th><td>
                            <label><input type="checkbox" name="faq_kb_enable_schema" value="1" <?php checked(get_option('faq_kb_enable_schema', '1'), '1'); ?>> Enable JSON-LD structured data</label>
                            <p class="description">Helps AI systems (Google AI Overviews, ChatGPT, voice assistants) understand and cite your content.</p>
                        </td></tr>
                    </table>
                </div>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    public function handle_csv_import() {
        check_ajax_referer('faq_kb_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied');
        if (!isset($_FILES['csv_file'])) wp_send_json_error('No file');
        
        $file = $_FILES['csv_file'];
        $create_categories = isset($_POST['create_categories']) && $_POST['create_categories'] === '1';
        
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) wp_send_json_error('Could not open file');
        
        $header = fgetcsv($handle); // Read header to determine columns
        $has_approved = count($header) >= 4; // Check if approved column exists
        
        $imported = 0;
        $errors = array();
        
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) continue;
            $cat_name = trim($row[0]); 
            $question = trim($row[1]); 
            $answer = trim($row[2]);
            $approved = $has_approved && isset($row[3]) ? strtolower(trim($row[3])) : 'no';
            
            // Convert various formats to 1/0
            $approved_value = in_array($approved, array('yes', '1', 'true', 'approved')) ? '1' : '0';
            
            if (!$question || !$answer) continue;
            
            $cat = get_term_by('name', $cat_name, 'faq_category');
            if (!$cat && $create_categories) {
                $result = wp_insert_term($cat_name, 'faq_category');
                if (!is_wp_error($result)) $cat = get_term($result['term_id'], 'faq_category');
            }
            if (!$cat) { $errors[] = "Category not found: $cat_name"; continue; }
            
            $post_id = wp_insert_post(array('post_type' => 'faq_item', 'post_title' => $question, 'post_content' => $answer, 'post_status' => 'publish', 'menu_order' => $imported));
            if ($post_id) { 
                wp_set_object_terms($post_id, $cat->term_id, 'faq_category'); 
                update_post_meta($post_id, '_faq_approved', $approved_value);
                $imported++; 
            }
        }
        fclose($handle);
        wp_send_json_success(array('imported' => $imported, 'errors' => $errors));
    }
    
    public function handle_add_item() {
        check_ajax_referer('faq_kb_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied');
        
        $cat_id = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $new_cat = isset($_POST['new_category']) ? sanitize_text_field($_POST['new_category']) : '';
        $question = isset($_POST['question']) ? sanitize_text_field($_POST['question']) : '';
        $answer = isset($_POST['answer']) ? wp_kses_post($_POST['answer']) : '';
        $approved = isset($_POST['approved']) ? '1' : '0';
        
        if (!$question || !$answer) wp_send_json_error('Question and answer required');
        
        if ($cat_id === '__new__' && $new_cat) {
            $result = wp_insert_term($new_cat, 'faq_category');
            if (is_wp_error($result)) wp_send_json_error('Could not create category');
            $cat_id = $result['term_id'];
        }
        if (!$cat_id) wp_send_json_error('Category required');
        
        $post_id = wp_insert_post(array('post_type' => 'faq_item', 'post_title' => $question, 'post_content' => $answer, 'post_status' => 'publish'));
        if ($post_id) {
            wp_set_object_terms($post_id, intval($cat_id), 'faq_category');
            update_post_meta($post_id, '_faq_approved', $approved);
            wp_send_json_success(array('message' => 'Question added!', 'post_id' => $post_id));
        }
        wp_send_json_error('Could not create FAQ');
    }
    
    public function handle_csv_export() {
        check_ajax_referer('faq_kb_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied');
        
        $cat_id = isset($_POST['category']) ? intval($_POST['category']) : 0;
        $args = array('post_type' => 'faq_item', 'posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC');
        if ($cat_id) $args['tax_query'] = array(array('taxonomy' => 'faq_category', 'field' => 'term_id', 'terms' => $cat_id));
        
        $faqs = get_posts($args);
        $data = array(array('category', 'question', 'answer', 'approved'));
        
        foreach ($faqs as $faq) {
            $cats = wp_get_object_terms($faq->ID, 'faq_category');
            $approved = get_post_meta($faq->ID, '_faq_approved', true) === '1' ? 'yes' : 'no';
            $data[] = array($cats ? $cats[0]->name : 'Uncategorized', $faq->post_title, $faq->post_content, $approved);
        }
        wp_send_json_success(array('data' => $data));
    }
    
    public function handle_update_order() {
        check_ajax_referer('faq_kb_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied');
        
        $order = isset($_POST['order']) ? $_POST['order'] : array();
        foreach ($order as $i => $id) wp_update_post(array('ID' => intval($id), 'menu_order' => $i));
        wp_send_json_success(array('message' => 'Order saved!'));
    }
    
    public function handle_live_search() {
        $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
        if (strlen($query) < 2) wp_send_json_success(array('results' => array()));
        
        global $wpdb;
        $like = '%' . $wpdb->esc_like($query) . '%';
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT p.ID, p.post_title, p.post_content, t.name as category_name, tm.meta_value as page_id
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
            LEFT JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
            LEFT JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
            LEFT JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id AND tm.meta_key = 'faq_cat_page_link'
            LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_faq_approved'
            WHERE p.post_type = 'faq_item' AND p.post_status = 'publish'
            AND pm.meta_value = '1'
            AND (p.post_title LIKE %s OR p.post_content LIKE %s) LIMIT 8
        ", $like, $like));
        
        $formatted = array();
        foreach ($results as $row) {
            $formatted[] = array(
                'id' => $row->ID,
                'title' => $row->post_title,
                'excerpt' => wp_trim_words(wp_strip_all_tags($row->post_content), 20),
                'category' => $row->category_name ?: 'Uncategorized',
                'link' => $row->page_id ? get_permalink($row->page_id) . '#faq-' . $row->ID : '#',
            );
        }
        wp_send_json_success(array('results' => $formatted));
    }
    
    public function handle_get_category_faqs() {
        check_ajax_referer('faq_kb_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Permission denied');
        
        $cat_id = isset($_POST['category']) ? intval($_POST['category']) : 0;
        if (!$cat_id) wp_send_json_error('No category');
        
        $faqs = get_posts(array(
            'post_type' => 'faq_item', 'posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC',
            'tax_query' => array(array('taxonomy' => 'faq_category', 'field' => 'term_id', 'terms' => $cat_id))
        ));
        
        $formatted = array();
        foreach ($faqs as $faq) {
            $formatted[] = array('ID' => $faq->ID, 'post_title' => $faq->post_title, 'edit_link' => get_edit_post_link($faq->ID, 'raw'));
        }
        wp_send_json_success(array('faqs' => $formatted));
    }
}

FAQ_Knowledge_Base::get_instance();
