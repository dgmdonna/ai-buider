<?php
/**
 * Plugin Name: AI Landing Builder Wizard & Platform Engine (Native Menu Mapper)
 * Description: Enterprise theme automation system with end-to-end Base64 encryption, dynamic tracking injections, and a native navigation menu extraction engine.
 * Version:     5.0.0
 * Author:      AI Architecture Engine
 * License:     GPL-2.0+
 * Requires PHP: 8.0
 */

declare(strict_types=1);

if (!defined('ABSPATH')) exit;

final class AI_Landing_Builder_Plugin {
    private static ?AI_Landing_Builder_Plugin $instance = null;
    public static function get_instance(): self { return self::$instance ??= new self(); }

    private function __construct() {
        add_action('admin_init', [$this, 'register_platform_settings_metadata']);
        add_action('admin_menu', [$this, 'add_wizard_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_wizard_assets']);
        add_action('rest_api_init', [$this, 'register_rest_endpoints']);
        add_filter('script_loader_tag', [$this, 'apply_deferred_execution_strategy'], 10, 2);
        
        add_action('wp_head', [$this, 'inject_global_tracking_scripts_to_head'], 1);
    }

    public function register_platform_settings_metadata(): void {
        register_setting('ai_landing_builder_options', 'ai_landing_tracking_scripts');
    }

    public function add_wizard_menu(): void {
        add_menu_page('AI Landing Suite', 'AI Landing Suite', 'manage_options', 'ai-landing-wizard', [$this, 'render_wizard_view'], 'dashicons-superhero', 2);
    }

    public function render_wizard_view(): void {
        echo '<div id="ai-landing-wizard-root"></div>';
    }

    public function enqueue_wizard_assets($hook): void {
        if ($hook !== 'toplevel_page_ai-landing-wizard') return;
        wp_enqueue_media();
        wp_enqueue_script('wp-element');
        wp_enqueue_script('wp-api-fetch');
        
        wp_add_inline_style('wp-components', '
            #ai-landing-wizard-root { margin: 24px 20px 0 0; font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; }
            .wiz-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 32px; max-width: 800px; margin: 0 auto; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
            .wiz-header { border-bottom: 1px solid #edf2f7; padding-bottom: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
            .wiz-tabs { display: flex; gap: 8px; border-bottom: 2px solid #e2e8f0; margin-bottom: 24px; padding-bottom: 1px; }
            .wiz-tab-btn { padding: 10px 20px; border: none; background: none; cursor: pointer; font-size: 14px; font-weight: 600; color: #718096; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; }
            .wiz-tab-btn.active { color: #3182ce; border-bottom-color: #3182ce; }
            .wiz-field { margin-bottom: 20px; }
            .wiz-field label { display: block; font-weight: 600; margin-bottom: 8px; color: #2d3748; }
            .wiz-input { width: 100%; padding: 10px; border: 1px solid #cbd5e0; border-radius: 4px; font-size: 14px; }
            .wiz-box { background: #f7fafc; border: 1px solid #e2e8f0; font-family: monospace; font-size: 13px; padding: 14px; width: 100%; height: 200px; border-radius: 6px; margin-bottom: 16px; color: #2d3748; line-height: 1.5; }
            .logo-preview { max-width: 140px; display: block; margin: 10px 0; border: 1px dashed #cbd5e0; padding: 6px; background: #f7fafc; }
            .wiz-buttons-row { display: flex; gap: 12px; margin-top: 24px; }
            .zip-upload-zone { border: 2px dashed #cbd5e0; padding: 25px; text-align: center; background: #f7fafc; border-radius: 6px; margin-bottom: 20px; cursor: pointer; font-weight: 600; color: #4a5568; }
        ');
    }

    public function register_rest_endpoints(): void {
        register_rest_route('ai-landing-builder/v1', '/complete-setup', [
            'methods' => 'POST',
            'callback' => [$this, 'process_final_setup'],
            'permission_callback' => function() { return current_user_can('manage_options'); }
        ]);
        register_rest_route('ai-landing-builder/v1', '/save-settings', [
            'methods' => 'POST',
            'callback' => [$this, 'process_settings_update'],
            'permission_callback' => function() { return current_user_can('manage_options'); }
        ]);
        register_rest_route('ai-landing-builder/v1', '/get-settings', [
            'methods' => 'GET',
            'callback' => [$this, 'get_platform_settings_payload'],
            'permission_callback' => function() { return current_user_can('manage_options'); }
        ]);
    }

    public function apply_deferred_execution_strategy(string $tag, string $handle): string {
        if ('corp-child-custom-ai' === $handle) { return str_replace(' src=', ' defer src=', $tag); }
        return $tag;
    }

    public function inject_global_tracking_scripts_to_head(): void {
        $encoded_scripts = get_option('ai_landing_tracking_scripts', '');
        if (!empty($encoded_scripts)) {
            $decoded = base64_decode($encoded_scripts, true);
            echo "\n" . ($decoded !== false ? $decoded : $encoded_scripts) . "\n";
        }
    }

    public function get_platform_settings_payload(): \WP_REST_Response {
        $logo_id = get_option('site_logo') ?: get_theme_mod('custom_logo');
        $raw_scripts = get_option('ai_landing_tracking_scripts', '');
        $decoded = base64_decode($raw_scripts, true);
        return new \WP_REST_Response([
            'site_name'        => get_option('blogname'),
            'site_tagline'     => get_option('blogdescription'),
            'logo_id'          => $logo_id,
            'logo_url'         => $logo_id ? wp_get_attachment_image_url((int)$logo_id, 'full') : '',
            'tracking_scripts' => ($decoded !== false ? $decoded : $raw_scripts)
        ], 200);
    }

    public function process_settings_update($request): \WP_REST_Response {
        $params = $request->get_json_params();
        if (isset($params['site_name'])) update_option('blogname', sanitize_text_field($params['site_name']));
        if (isset($params['site_tagline'])) update_option('blogdescription', sanitize_text_field($params['site_tagline']));
        if (!empty($params['logo_id'])) { update_option('site_logo', intval($params['logo_id'])); set_theme_mod('custom_logo', intval($params['logo_id'])); }
        if (isset($params['tracking_scripts'])) { update_option('ai_landing_tracking_scripts', base64_encode($params['tracking_scripts'])); }
        return new \WP_REST_Response(['status' => 'success'], 200);
    }

    private function parse_html_element_to_block_array(\DOMNode $node, \DOMDocument $dom): ?array {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent); if (empty($text)) return null;
            return ['blockName' => 'core/paragraph', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => '<p>'.esc_html($text).'</p>', 'innerContent' => ['<p>'.esc_html($text).'</p>']];
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) return null;
        /** @var \DOMElement $node */
        $tag = strtolower($node->tagName); $html = $dom->saveHTML($node);
        switch ($tag) {
            case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                return ['blockName' => 'core/heading', 'attrs' => ['level' => intval(substr($tag, 1))], 'innerBlocks' => [], 'innerHTML' => $html, 'innerContent' => [$html]];
            case 'p': return ['blockName' => 'core/paragraph', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => $html, 'innerContent' => [$html]];
            case 'a':
                $class_attr = $node->getAttribute('class');
                if (str_contains($class_attr, 'btn') || str_contains($class_attr, 'button')) {
                    $btn_html = '<div class="wp-block-button"><a class="wp-block-button__link '.esc_attr($class_attr).'" href="'.esc_url($node->getAttribute('href')).'">'.esc_html($node->textContent).'</a></div>';
                    return ['blockName' => 'core/buttons', 'attrs' => [], 'innerBlocks' => [['blockName' => 'core/button', 'attrs' => ['className' => $class_attr], 'innerBlocks' => [], 'innerHTML' => $btn_html, 'innerContent' => [$btn_html]]], 'innerHTML' => '<div class="wp-block-buttons">'.$btn_html.'</div>', 'innerContent' => ['<div class="wp-block-buttons">', null, '</div>']];
                }
                return ['blockName' => 'core/paragraph', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => '<p>'.$html.'</p>', 'innerContent' => ['<p>'.$html.'</p>']];
            case 'ul': case 'ol': return ['blockName' => 'core/list', 'attrs' => ['ordered' => ($tag === 'ol')], 'innerBlocks' => [], 'innerHTML' => $html, 'innerContent' => [$html]];
            case 'img': return ['blockName' => 'core/image', 'attrs' => ['url' => $node->getAttribute('src'), 'sizeSlug' => 'full'], 'innerBlocks' => [], 'innerHTML' => '<figure class="wp-block-image size-full"><img src="'.esc_url($node->getAttribute('src')).'" alt="'.esc_attr($node->getAttribute('alt')).'"/></figure>', 'innerContent' => ['<figure class="wp-block-image size-full"><img src="'.esc_url($node->getAttribute('src')).'" alt="'.esc_attr($node->getAttribute('alt')).'"/></figure>']];
            default: return ['blockName' => 'core/html', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => $html, 'innerContent' => [$html]];
        }
    }

    public function process_final_setup($request): \WP_REST_Response {
        $files = $request->get_file_params(); $params = $request->get_body_params() ?: $request->get_json_params();
        $site_name = sanitize_text_field($params['site_name'] ?? ''); $site_tagline = sanitize_text_field($params['site_tagline'] ?? '');
        $logo_id = intval($params['logo_id'] ?? 0); 
        
        $html = isset($params['html_b64']) ? base64_decode($params['html_b64']) : ($params['html_content'] ?? '');
        $css  = isset($params['css_b64']) ? base64_decode($params['css_b64']) : ($params['css_content'] ?? '');
        $custom_pasted_js = isset($params['js_b64']) ? base64_decode($params['js_b64']) : ($params['js_content'] ?? '');

        if (!empty($files['project_zip'])) {
            $zip_file = $files['project_zip']['tmp_name'];
            if (class_exists('ZipArchive')) {
                $zip = new \ZipArchive();
                if ($zip->open($zip_file) === true) {
                    $extract_dir = get_temp_dir() . 'ai_built_' . time(); @mkdir($extract_dir); $zip->extractTo($extract_dir); $zip->close();
                    $ri = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($extract_dir));
                    foreach ($ri as $file) {
                        if ($file->isDir()) continue;
                        $filename = $file->getFilename(); $ext = strtolower($file->getExtension());
                        if (str_contains($filename, 'config') || str_contains($filename, 'lock') || $ext === 'json') continue;
                        if ($filename === 'index.html') $html = file_get_contents($file->getPathname());
                        elseif ($ext === 'css') $css .= "\n" . file_get_contents($file->getPathname());
                        elseif ($ext === 'js') $custom_pasted_js .= "\n" . file_get_contents($file->getPathname());
                    }
                }
            }
        }

        if (empty(trim($html))) { $html = '<section class="ai-fallback"><h2>AI Landing Compiled</h2></section>'; }
        if ($site_name) update_option('blogname', $site_name);
        if ($site_tagline) update_option('blogdescription', $site_tagline);
        if ($logo_id) { update_option('site_logo', $logo_id); set_theme_mod('custom_logo', $logo_id); }

        $target_parent_slug = 'siteorigin-corp'; $target_child_slug = 'siteorigin-corp-child';
        $theme_root = get_theme_root(); $child_path = $theme_root . '/' . $target_child_slug; $plugin_dir = plugin_dir_path(__FILE__);

        if (!file_exists($child_path) || !wp_get_theme($target_child_slug)->exists()) {
            $parent_zip = $plugin_dir . 'siteorigin-corp.zip'; $child_zip = $plugin_dir . 'siteorigin-corp-child.zip';
            if (class_exists('ZipArchive')) {
                $zip = new \ZipArchive();
                if (file_exists($parent_zip) && $zip->open($parent_zip) === true) { $zip->extractTo($theme_root); $zip->close(); }
                if (file_exists($child_zip) && $zip->open($child_zip) === true) { $zip->extractTo($theme_root); $zip->close(); }
            }
        }

        wp_clean_themes_cache(); switch_theme($target_child_slug);
        update_option('template', $target_parent_slug); update_option('stylesheet', $target_child_slug);

        require_once ABSPATH . 'wp-admin/includes/file.php'; WP_Filesystem(); global $wp_filesystem;
        $style_file = $child_path . '/style.css';
        $custom_css = "\n\n/* ========================================== \n   AI Generated Styles \n   ========================================== */\nbody { background: #ffffff !important; }\n.site-header .site-branding img { max-width: 180px !important; }\n" . $css;
        if ($wp_filesystem && file_exists($child_path)) {
            $existing = $wp_filesystem->exists($style_file) ? $wp_filesystem->get_contents($style_file) : "/*\nTheme Name: SiteOrigin Corp Child\nTemplate: siteorigin-corp\n*/\n";
            $wp_filesystem->put_contents($style_file, $existing . $custom_css, FS_CHMOD_FILE);
        }

        // 2. Extract Navigation elements natively and build a WordPress Menu core structure
        if (!empty($html)) {
            $dom = new \DOMDocument(); libxml_use_internal_errors(true);
            @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $xpath = new \DOMXPath($dom);
            
            // Look for any anchor items living inside navigation schemas
            $nav_links = $xpath->query('//nav//a | //header//a[not(img)]');
            if ($nav_links->length > 0) {
                $menu_name = 'AI Generated Menu';
                $menu_exists = wp_get_nav_menu_object($menu_name);
                if ($menu_exists) {
                    wp_delete_nav_menu($menu_name);
                }
                $menu_id = wp_create_nav_menu($menu_name);
                
                foreach ($nav_links as $link) {
                    /** @var \DOMElement $link */
                    $label = trim($link->textContent);
                    $url = $link->getAttribute('href');
                    if (!empty($label) && !empty($url)) {
                        wp_update_nav_menu_item($menu_id, 0, [
                            'menu-item-title'  => $label,
                            'menu-item-url'    => $url,
                            'menu-item-status' => 'publish'
                        ]);
                    }
                }
                // Register our dynamically compiled menu directly to the parent theme's primary header slot context
                $locations = get_theme_mod('nav_menu_locations');
                $locations['primary'] = $menu_id;
                set_theme_mod('nav_menu_locations', $locations);
            }
            
            // Clean dynamic inline code elements
            $script_nodes = $xpath->query('//script');
            foreach ($script_nodes as $script) {
                if (!empty($script->textContent)) { $extracted_inline_js .= "\n" . $script->textContent . "\n"; }
                $script->parentNode->removeChild($script);
            }
            $html = $dom->saveHTML(); libxml_clear_errors();
        }

        $unified_deferred_js = trim($extracted_inline_js . "\n" . $custom_pasted_js);
        if ($wp_filesystem && file_exists($child_path) && !empty($unified_deferred_js)) {
            $js_dir = $child_path . '/assets/js';
            if (!$wp_filesystem->is_dir($child_path . '/assets')) $wp_filesystem->mkdir($child_path . '/assets', FS_CHMOD_DIR);
            if (!$wp_filesystem->is_dir($js_dir)) $wp_filesystem->mkdir($js_dir, FS_CHMOD_DIR);
            $wp_filesystem->put_contents($js_dir . '/custom-ai.js', $unified_deferred_js, FS_CHMOD_FILE);

            $functions_file = $child_path . '/functions.php';
            $enqueue_snippet = "\nadd_action('wp_enqueue_scripts', function() {\n    \$js_path = get_stylesheet_directory() . '/assets/js/custom-ai.js';\n    if (file_exists(\$js_path)) {\n        wp_enqueue_script('corp-child-custom-ai', get_stylesheet_directory_uri() . '/assets/js/custom-ai.js', array(), filemtime(\$js_path), true);\n    }\n}, 25);\n";
            $existing_functions = $wp_filesystem->exists($functions_file) ? $wp_filesystem->get_contents($functions_file) : "<?php\n";
            if (!str_contains($existing_functions, 'corp-child-custom-ai')) { $wp_filesystem->put_contents($functions_file, $existing_functions . $enqueue_snippet, FS_CHMOD_FILE); }
        }

        $final_block_objects = [];
        if (!empty($html)) {
            $dom = new \DOMDocument(); libxml_use_internal_errors(true);
            @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $xpath = new \DOMXPath($dom); $sections = $xpath->query('//section | //div[contains(@class, "section")]');
            if ($sections && $sections->length > 0) {
                foreach ($sections as $section) {
                    if (in_array(strtolower($section->parentNode->nodeName), ['section', 'header', 'footer', 'nav', 'script', 'style'])) continue;
                    $section_class = ($section instanceof \DOMElement) ? $section->getAttribute('class') : '';
                    $section_id = ($section instanceof \DOMElement) ? $section->getAttribute('id') : '';
                    $inner_blocks = [];
                    foreach ($section->childNodes as $child) {
                        if ($child->nodeType === XML_ELEMENT_NODE || ($child->nodeType === XML_TEXT_NODE && trim($child->textContent))) {
                            $parsed_child = $this->parse_html_element_to_block_array($child, $dom);
                            if ($parsed_child) $inner_blocks[] = $parsed_child;
                        }
                    }
                    $block_meta = ['layout' => ['type' => 'constrained']];
                    if (!empty($section_class)) $block_meta['className'] = $section_class;
                    if (!empty($section_id)) $block_meta['id'] = $section_id;
                    $div_open = '<div '.(!empty($section_id)?'id="'.esc_attr($section_id).'" ':'').'class="wp-block-group '.esc_attr($section_class).'">';
                    $final_block_objects[] = ['blockName' => 'core/group', 'attrs' => $block_meta, 'innerBlocks' => $inner_blocks, 'innerHTML' => $div_open.'</div>', 'innerContent' => [$div_open, null, '</div>']];
                }
            } else {
                $body = $dom->getElementsByTagName('body')->item(0); $nodes = $body ? $body->childNodes : $dom->childNodes;
                if ($nodes) { foreach ($nodes as $node) { $parsed = $this->parse_html_element_to_block_array($node, $dom); if ($parsed) $final_block_objects[] = $parsed; } }
            }
            libxml_clear_errors();
        }

        require_once ABSPATH . 'wp-includes/blocks.php'; $post_content_serialized = serialize_blocks($final_block_objects);
        $homepage_exists = get_page_by_path('home', OBJECT, 'page');
        if ($homepage_exists) {
            $page_title = !empty($site_name) ? $site_name : 'AI Generated Page'; $page_slug = sanitize_title($page_title);
            $existing_internal_page = get_page_by_path($page_slug, OBJECT, 'page');
            $post_args = ['post_title' => $page_title, 'post_content' => $post_content_serialized, 'post_status' => 'publish', 'post_type' => 'page', 'post_name' => $page_slug];
            $post_id = $existing_internal_page ? wp_update_post(array_merge($post_args, ['ID' => $existing_internal_page->ID])) : wp_insert_post($post_args);
            $redirect_url = get_permalink($post_id);
        } else {
            $post_args = ['post_title' => 'Home', 'post_content' => $post_content_serialized, 'post_status' => 'publish', 'post_type' => 'page', 'post_name' => 'home'];
            $post_id = wp_insert_post($post_args); update_option('show_on_front', 'page'); update_option('page_on_front', $post_id);
            $redirect_url = home_url('/');
        }
        update_option('ai_landing_wizard_completed', 'true');
        return new \WP_REST_Response(['status' => 'success', 'home_url' => $redirect_url], 200);
    }

    // ==========================================
    // WIZARD DASHBOARD REACTOR PANEL (TAB CONTEXT)
    // ==========================================
    public function render_react_wizard_js(): void {
        global $plugin_page; if ($plugin_page !== 'ai-landing-wizard') return;
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const el = wp.element.createElement;
            const useState = wp.element.useState;
            const useEffect = wp.element.useEffect;

            const App = () => {
                const [activeTab, setActiveTab] = useState('import');
                const [step, setStep] = useState(1);
                const [siteName, setSiteName] = useState('');
                const [siteTagline, setSiteTagline] = useState('');
                const [logoId, setLogoId] = useState(0);
                const [logoUrl, setLogoUrl] = useState('');
                const [trackingScripts, setTrackingScripts] = useState('');

                const [html, setHtml] = useState('');
                const [css, setCss] = useState('');
                const [js, setJs] = useState('');
                const [zipFile, setZipFile] = useState(null);
                const [loading, setLoading] = useState(false);
                const [successUrl, setSuccessUrl] = useState('');

                useEffect(() => {
                    wp.apiFetch({ path: '/ai-landing-builder/v1/get-settings' }).then(res => {
                        setSiteName(res.site_name || ''); setSiteTagline(res.site_tagline || '');
                        setLogoId(res.logo_id || 0); setLogoUrl(res.logo_url || '');
                        setTrackingScripts(res.tracking_scripts || '');
                    });
                }, []);

                const openMediaModal = () => {
                    const frame = wp.media({ title: 'Select Corporate Logo Asset', multiple: false });
                    frame.on('select', () => {
                        const attachment = frame.state().get('selection').first().toJSON();
                        setLogoId(attachment.id); setLogoUrl(attachment.url);
                    }).open();
                };

                const saveGlobalSettings = () => {
                    setLoading(true);
                    wp.apiFetch({
                        path: '/ai-landing-builder/v1/save-settings',
                        method: 'POST',
                        data: { site_name: siteName, site_tagline: siteTagline, logo_id: logoId, tracking_scripts: trackingScripts }
                    }).then(() => alert('Configuration saved.')).finally(() => setLoading(false));
                };

                const executeCompilationPipeline = () => {
                    setLoading(true);
                    const formData = new FormData();
                    formData.append('site_name', siteName);
                    formData.append('site_tagline', siteTagline);
                    formData.append('logo_id', logoId);
                    
                    if (zipFile) {
                        formData.append('project_zip', zipFile);
                    } else {
                        formData.append('html_b64', btoa(unescape(encodeURIComponent(html))));
                        formData.append('css_b64', btoa(unescape(encodeURIComponent(css))));
                    }
                    formData.append('js_b64', btoa(unescape(encodeURIComponent(js))));

                    fetch('<?php echo rest_url("ai-landing-builder/v1/complete-setup"); ?>', {
                        method: 'POST', body: formData, headers: { 'X-WP-Nonce': '<?php echo wp_create_nonce("wp_rest"); ?>' }
                    })
                    .then(res => { if(!res.ok) throw new Error(); return res.json(); })
                    .then(res => { if (res && res.status === 'success') { setSuccessUrl(res.home_url); setStep(4); } else alert('Compilation structural failure.'); })
                    .catch(() => alert('Server pipeline drop.'))
                    .finally(() => setLoading(false));
                };

                return el('div', { className: 'wiz-card' },
                    el('div', { className: 'wiz-header' }, el('h2', { style: { margin: 0 } }, 'AI Landing Builder Management Suite')),
                    el('div', { className: 'wiz-tabs' },
                        el('button', { className: 'wiz-tab-btn ' + (activeTab === 'import' ? 'active' : ''), onClick: () => setActiveTab('import') }, 'Import Project'),
                        el('button', { className: 'wiz-tab-btn ' + (activeTab === 'settings' ? 'active' : ''), onClick: () => setActiveTab('settings') }, 'Settings & Analytics')
                    ),

                    activeTab === 'import' && el('div', null,
                        step === 1 && el('div', null,
                            el('div', { className: 'wiz-step-indicator' }, 'Step 1 of 3: Page Definition'),
                            el('div', { className: 'wiz-field' }, el('label', null, 'Target Page Title'), el('input', { className: 'wiz-input', value: siteName, onChange: e => setSiteName(e.target.value) })),
                            el('div', { className: 'wiz-field' }, el('label', null, 'Tagline Slogan'), el('input', { className: 'wiz-input', value: siteTagline, onChange: e => setSiteTagline(e.target.value) })),
                            el('button', { className: 'button button-primary', onClick: () => setStep(2) }, 'Next Step →')
                        ),
                        step === 2 && el('div', null,
                            el('div', { className: 'wiz-step-indicator' }, 'Step 2 of 3: System Prompting Core Matrix Rules'),
                            el('textarea', { id: 'pbox', className: 'wiz-box', readOnly: true, value: "IMPORTANT WORDPRESS + GUTENBERG COMPATIBILITY REQUIREMENTS\n- Separate visual content blocks into independent <section> tags with custom classes and IDs.\n- Any inner structural components should layout natively within standard wrapping nested divs inside your sections.\n- Do NOT include Tailwind CDNs. Write raw vanilla HTML and modular CSS components inside a separate style.css context.\n- Scripts may be supplied inline or embedded inside <script> blocks at the bottom of the HTML page structure." }),
                            el('div', { className: 'wiz-buttons-row' },
                                el('button', { className: 'button button-secondary wiz-btn-left', onClick: () => setStep(1) }, '← Back'),
                                el('button', { className: 'button button-primary', onClick: () => { navigator.clipboard.writeText(document.getElementById('pbox').value); setStep(3); } }, 'Copy Directives & Continue →')
                            )
                        ),
                        step === 3 && el('div', null,
                            el('div', { className: 'wiz-step-indicator' }, 'Step 3 of 3: Asset Stack Processing Ingestion'),
                            el('div', { className: 'zip-upload-zone', onClick: () => document.getElementById('zip-field-upload').click() },
                                el('span', null, zipFile ? '📦 Package Targeted: ' + zipFile.name : '📁 Click to Upload AI Build ZIP Package')),
                            el('input', { id: 'zip-field-upload', type: 'file', accept: '.zip', style: { display: 'none' }, onChange: e => setZipFile(e.target.files[0]) }),
                            !zipFile && el('div', null,
                                el('textarea', { placeholder: 'Paste raw index.html data tree...', className: 'wiz-box', style: { height: '100px' }, value: html, onChange: e => setHtml(e.target.value) }),
                                el('textarea', { placeholder: 'Paste style rules sheet raw text contents here...', className: 'wiz-box', style: { height: '70px' }, value: css, onChange: e => setCss(e.target.value) })
                            ),
                            el('textarea', { placeholder: 'Paste animation interactions scripts JavaScript (Optional)...', className: 'wiz-box', style: { height: '60px' }, value: js, onChange: e => setJs(e.target.value) }),
                            el('div', { className: 'wiz-buttons-row' },
                                el('button', { className: 'button button-secondary wiz-btn-left', onClick: () => setStep(2), disabled: loading }, '← Back'),
                                el('button', { className: 'button button-primary button-large', onClick: executeCompilationPipeline, disabled: loading }, loading ? 'Ingesting Asset Package...' : 'Compile Project to Gutenberg Blocks')
                            )
                        ),
                        step === 4 && el('div', { style: { textAlign: 'center', padding: '20px 0' } },
                            el('h3', null, '🎉 Compilation Deployment Finalized!'),
                            el('a', { href: successUrl, className: 'button button-primary button-large' }, 'Launch Live Page View')
                        )
                    ),

                    activeTab === 'settings' && el('div', null,
                        el('div', { className: 'wiz-field' },
                            el('label', null, 'Brand Platform Logotype Image Asset'),
                            logoUrl && el('img', { src: logoUrl, className: 'logo-preview' }),
                            el('button', { className: 'button button-secondary', onClick: openMediaModal }, 'Upload or Change Logo Image')
                        ),
                        el('div', { className: 'wiz-field' },
                            el('label', null, 'Global `<head>` Tracking & Analytical Injection Modules (Google Tag Manager, Facebook Pixel Scripts)'),
                            el('textarea', { className: 'wiz-box', value: trackingScripts, onChange: e => setTrackingScripts(e.target.value), placeholder: '' })
                        ),
                        el('button', { className: 'button button-primary button-large', onClick: saveGlobalSettings, disabled: loading }, 'Save Configuration Settings')
                    )
                );
            };
            wp.element.render(el(App, null), document.getElementById('ai-landing-wizard-root'));
        });
        </script>
        <?php
    }
}

add_action('admin_footer', [AI_Landing_Builder_Plugin::get_instance(), 'render_react_wizard_js']);
AI_Landing_Builder_Plugin::get_instance();