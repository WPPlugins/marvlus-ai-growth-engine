<?php
/**
 * Plugin Name:       Marvlus AI Growth Engine
 * Description:       Marvlus writes SEO and AI-optimized blog articles for your topics and publishes them to this site automatically.
 * Version:           1.0.0
 * Author:            Marvlus
 * Author URI:        https://marvlus.ai
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       marvlus-ai-growth-engine
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

/*
This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
*/

if (!defined('ABSPATH')) exit;

final class Marvlus_Auto_Publisher {
    const VERSION    = '1.0.0';
    const OPT_GROUP  = 'marvlus_auto_publisher_group';
    const OPT_NAME   = 'marvlus_auto_publisher';
    const LAST_OPT   = 'marvlus_auto_publisher_last';
    const PAGE       = 'marvlus-ai-growth-engine';
    const NS         = 'marvlus/v1';
    const ROUTE      = '/article';
    const SIG_HEADER = 'x-marvlus-signature';

    // Post meta keys (all removed on uninstall)
    const META_ARTICLE_ID = '_marvlus_article_id';
    const META_HASH       = '_marvlus_payload_hash';
    const META_CANONICAL  = '_marvlus_canonical_url';
    const META_IMAGE_URL  = '_marvlus_image_url';

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'register']);
        add_action('rest_api_init', [$this, 'rest']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'action_links']);
    }

    /* ------------------------------------------------------------------ */
    /* Settings                                                            */
    /* ------------------------------------------------------------------ */

    private function opts() {
        $defaults = [
            'api_key'               => '',
            'default_author'        => 0,   // 0 = first administrator
            'category_fallback'     => '',
            'trust_incoming_status' => '1',
        ];
        $saved = get_option(self::OPT_NAME, []);
        return wp_parse_args(is_array($saved) ? $saved : [], $defaults);
    }

    public function sanitize_options($input) {
        $input = is_array($input) ? $input : [];
        return [
            'api_key'               => isset($input['api_key']) ? trim(sanitize_text_field($input['api_key'])) : '',
            'default_author'        => isset($input['default_author']) ? absint($input['default_author']) : 0,
            'category_fallback'     => isset($input['category_fallback']) ? sanitize_text_field($input['category_fallback']) : '',
            // An unchecked box isn't sent at all, so missing means "off".
            'trust_incoming_status' => !empty($input['trust_incoming_status']) ? '1' : '0',
        ];
    }

    public function register() {
        register_setting(self::OPT_GROUP, self::OPT_NAME, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_options'],
        ]);
    }

    public function menu() {
        add_options_page(
            __('Marvlus AI Growth Engine', 'marvlus-ai-growth-engine'),
            __('Marvlus', 'marvlus-ai-growth-engine'),
            'manage_options',
            self::PAGE,
            [$this, 'settings_page']
        );
    }

    public function action_links($links) {
        $url = admin_url('options-general.php?page=' . self::PAGE);
        array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'marvlus-ai-growth-engine') . '</a>');
        return $links;
    }

    public function enqueue_admin_assets($hook) {
        if ($hook !== 'settings_page_' . self::PAGE) return;
        wp_enqueue_style('marvlus-ai-growth-engine', plugins_url('assets/admin.css', __FILE__), [], self::VERSION);
        wp_enqueue_script('marvlus-ai-growth-engine', plugins_url('assets/admin.js', __FILE__), [], self::VERSION, true);
    }

    private function webhook_url() {
        return rest_url(self::NS . self::ROUTE);
    }

    /** Who articles are published under: the chosen user, or the first administrator. */
    private function author_id($o) {
        $id = (int) $o['default_author'];
        if ($id && get_userdata($id)) return $id;
        $admins = get_users(['role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID']);
        return $admins ? (int) $admins[0] : 1;
    }

    /* ------------------------------------------------------------------ */
    /* Settings page                                                       */
    /* ------------------------------------------------------------------ */

    public function settings_page() {
        if (!current_user_can('manage_options')) return;

        $o    = $this->opts();
        $last = get_option(self::LAST_OPT, []);
        $has_key = $o['api_key'] !== '';

        if (!$has_key) {
            $status = ['class' => 'is-off', 'label' => __('Not connected', 'marvlus-ai-growth-engine'),
                       'text'  => __('Add your API key to connect this site to Marvlus.', 'marvlus-ai-growth-engine')];
        } elseif (empty($last['time'])) {
            $status = ['class' => 'is-waiting', 'label' => __('Waiting for first article', 'marvlus-ai-growth-engine'),
                       'text'  => __('Your key is saved. Articles show up here as soon as Marvlus sends them.', 'marvlus-ai-growth-engine')];
        } else {
            $status = ['class' => 'is-on', 'label' => __('Connected', 'marvlus-ai-growth-engine'),
                       /* translators: %s: time since, e.g. "4 hours" */
                       'text'  => sprintf(__('Last article received %s ago.', 'marvlus-ai-growth-engine'), human_time_diff((int) $last['time']))];
        }
        ?>
        <div class="wrap mv-wrap">
            <div class="mv-header">
                <img src="<?php echo esc_url(plugins_url('assets/marvlus-logo.png', __FILE__)); ?>" alt="Marvlus" class="mv-logo" width="148" height="44">
                <h1 class="mv-title"><?php esc_html_e('AI Growth Engine', 'marvlus-ai-growth-engine'); ?></h1>
            </div>
            <p class="mv-subtitle"><?php esc_html_e('Marvlus writes SEO and AI-optimized articles for your topics and publishes them here, so you get found on Google and recommended by AI.', 'marvlus-ai-growth-engine'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields(self::OPT_GROUP); ?>

                <div class="mv-grid">
                    <div class="mv-col">

                        <section class="mv-card">
                            <h2 class="mv-card-title"><?php esc_html_e('Connect', 'marvlus-ai-growth-engine'); ?></h2>

                            <div class="mv-field">
                                <label for="mv-api-key" class="mv-label"><?php esc_html_e('API key', 'marvlus-ai-growth-engine'); ?></label>
                                <div class="mv-input-row">
                                    <input type="password" id="mv-api-key" class="mv-input" autocomplete="off" spellcheck="false"
                                           name="<?php echo esc_attr(self::OPT_NAME . '[api_key]'); ?>" value="<?php echo esc_attr($o['api_key']); ?>"
                                           placeholder="<?php esc_attr_e('Paste your key from Marvlus', 'marvlus-ai-growth-engine'); ?>">
                                    <button type="button" class="mv-btn mv-btn-sm" data-mv-toggle="mv-api-key"
                                            data-show="<?php esc_attr_e('Show', 'marvlus-ai-growth-engine'); ?>"
                                            data-hide="<?php esc_attr_e('Hide', 'marvlus-ai-growth-engine'); ?>"><?php esc_html_e('Show', 'marvlus-ai-growth-engine'); ?></button>
                                </div>
                                <p class="mv-help"><?php esc_html_e('In Marvlus, open Blog and connect WordPress to get your key.', 'marvlus-ai-growth-engine'); ?></p>
                            </div>

                            <div class="mv-field">
                                <span class="mv-label"><?php esc_html_e('Webhook URL', 'marvlus-ai-growth-engine'); ?></span>
                                <div class="mv-input-row">
                                    <code class="mv-code" id="mv-webhook"><?php echo esc_html($this->webhook_url()); ?></code>
                                    <button type="button" class="mv-btn mv-btn-sm" data-mv-copy="mv-webhook"
                                            data-done="<?php esc_attr_e('Copied', 'marvlus-ai-growth-engine'); ?>"><?php esc_html_e('Copy', 'marvlus-ai-growth-engine'); ?></button>
                                </div>
                                <p class="mv-help"><?php esc_html_e('Paste this into Marvlus, next to your key.', 'marvlus-ai-growth-engine'); ?></p>
                            </div>
                        </section>

                        <section class="mv-card">
                            <h2 class="mv-card-title"><?php esc_html_e('Publishing', 'marvlus-ai-growth-engine'); ?></h2>

                            <div class="mv-row">
                                <label for="mv-author" class="mv-row-label"><?php esc_html_e('Author', 'marvlus-ai-growth-engine'); ?></label>
                                <div class="mv-row-value">
                                    <?php wp_dropdown_users([
                                        'id'               => 'mv-author',
                                        'name'             => self::OPT_NAME . '[default_author]',
                                        'selected'         => (int) $o['default_author'],
                                        'capability'       => ['edit_posts'],
                                        'show_option_none' => __('First administrator', 'marvlus-ai-growth-engine'),
                                        'option_none_value'=> 0,
                                        'class'            => 'mv-select',
                                    ]); ?>
                                </div>
                            </div>

                            <div class="mv-row">
                                <label for="mv-category" class="mv-row-label"><?php esc_html_e('Default category', 'marvlus-ai-growth-engine'); ?></label>
                                <div class="mv-row-value">
                                    <?php wp_dropdown_categories([
                                        'id'                => 'mv-category',
                                        'name'              => self::OPT_NAME . '[category_fallback]',
                                        'selected'          => $o['category_fallback'],
                                        'value_field'       => 'name',
                                        'hide_empty'        => 0,
                                        'show_option_none'  => __('None', 'marvlus-ai-growth-engine'),
                                        'option_none_value' => '',
                                        'class'             => 'mv-select',
                                    ]); ?>
                                    <p class="mv-help"><?php esc_html_e('Used when an article arrives without a category.', 'marvlus-ai-growth-engine'); ?></p>
                                </div>
                            </div>

                            <div class="mv-row">
                                <span class="mv-row-label"><?php esc_html_e('Drafts and scheduling', 'marvlus-ai-growth-engine'); ?></span>
                                <div class="mv-row-value">
                                    <label class="mv-check">
                                        <input type="checkbox" name="<?php echo esc_attr(self::OPT_NAME . '[trust_incoming_status]'); ?>" value="1" <?php checked($o['trust_incoming_status'], '1'); ?>>
                                        <span><?php esc_html_e('Let Marvlus save drafts and schedule posts', 'marvlus-ai-growth-engine'); ?></span>
                                    </label>
                                    <p class="mv-help"><?php esc_html_e('Off: every article is published as soon as it arrives.', 'marvlus-ai-growth-engine'); ?></p>
                                </div>
                            </div>
                        </section>

                        <div class="mv-actions">
                            <button type="submit" class="mv-btn mv-btn-primary"><?php esc_html_e('Save changes', 'marvlus-ai-growth-engine'); ?></button>
                        </div>
                    </div>

                    <div class="mv-col">
                        <section class="mv-card">
                            <h2 class="mv-card-title"><?php esc_html_e('Status', 'marvlus-ai-growth-engine'); ?></h2>
                            <p class="mv-status <?php echo esc_attr($status['class']); ?>"><span class="mv-dot" aria-hidden="true"></span><?php echo esc_html($status['label']); ?></p>
                            <p class="mv-muted"><?php echo esc_html($status['text']); ?></p>
                            <?php if (!empty($last['post_id']) && get_post((int) $last['post_id'])) : ?>
                                <div class="mv-last">
                                    <span class="mv-row-label"><?php esc_html_e('Latest article', 'marvlus-ai-growth-engine'); ?></span>
                                    <a href="<?php echo esc_url(get_edit_post_link((int) $last['post_id'], '')); ?>"><?php echo esc_html(get_the_title((int) $last['post_id'])); ?></a>
                                </div>
                            <?php endif; ?>
                        </section>

                        <section class="mv-card">
                            <h2 class="mv-card-title"><?php esc_html_e('How it works', 'marvlus-ai-growth-engine'); ?></h2>
                            <ol class="mv-steps">
                                <li><span class="mv-step-num">1</span><span><?php esc_html_e('Copy your API key from Marvlus and paste it here.', 'marvlus-ai-growth-engine'); ?></span></li>
                                <li><span class="mv-step-num">2</span><span><?php esc_html_e('Copy the webhook URL and paste it into Marvlus.', 'marvlus-ai-growth-engine'); ?></span></li>
                                <li><span class="mv-step-num">3</span><span><?php esc_html_e('Marvlus publishes each article with its meta description, tags, category and featured image.', 'marvlus-ai-growth-engine'); ?></span></li>
                            </ol>
                            <p class="mv-muted"><?php esc_html_e('Works with Yoast SEO, Rank Math, All in One SEO and SEOPress.', 'marvlus-ai-growth-engine'); ?></p>
                            <p class="mv-links">
                                <a href="https://marvlus.ai/docs/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Docs', 'marvlus-ai-growth-engine'); ?></a>
                                <a href="https://marvlus.ai/support/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Support', 'marvlus-ai-growth-engine'); ?></a>
                            </p>
                        </section>
                    </div>
                </div>
            </form>

            <section class="mv-card mv-dev">
                <h2 class="mv-card-title"><?php esc_html_e('For developers', 'marvlus-ai-growth-engine'); ?></h2>
                <p class="mv-muted"><?php
                    echo wp_kses(
                        sprintf(
                            /* translators: %s: header name */
                            esc_html__('POST JSON to the webhook URL with the header %s, where the HMAC is computed on the raw body with your API key. Send "event": "ping" to test the connection without creating a post.', 'marvlus-ai-growth-engine'),
                            '<code>X-Marvlus-Signature: sha256=&lt;hmac-hex&gt;</code>'
                        ),
                        ['code' => []]
                    ); ?></p>
<pre class="mv-pre">curl -X POST "<?php echo esc_html($this->webhook_url()); ?>" \
  -H "Content-Type: application/json" \
  -H "X-Marvlus-Signature: sha256=&lt;hmac-hex&gt;" \
  -d '{
    "event": "article.created",
    "article": {
      "id": "art_123",
      "title": "AI Content Strategy for SaaS",
      "slug": "ai-content-strategy-saas",
      "html": "&lt;p&gt;...&lt;/p&gt;",
      "excerpt": "Quick guide...",
      "meta_description": "How to build an AI content strategy for your SaaS.",
      "tags": ["ai", "saas", "seo"],
      "category": "Guides",
      "featured_image_url": "https://example.com/img.jpg",
      "status": "publish",
      "publish_at_iso8601": null,
      "canonical_url": null
    }
  }'</pre>
            </section>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /* Webhook                                                             */
    /* ------------------------------------------------------------------ */

    public function rest() {
        register_rest_route(self::NS, self::ROUTE, [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle'],
            'permission_callback' => [$this, 'check_signature'],
        ]);
    }

    public function check_signature(WP_REST_Request $req) {
        $o = $this->opts();
        if ($this->verify_sig($req->get_body(), $o['api_key'], $req->get_header(self::SIG_HEADER))) {
            return true;
        }
        return new WP_Error('invalid_signature', 'Invalid or missing signature.', ['status' => 401]);
    }

    private function verify_sig($raw, $secret, $header) {
        if (!$secret || !$header) return false;
        $parts = explode('=', trim($header), 2);
        if (count($parts) !== 2 || strtolower($parts[0]) !== 'sha256') return false;
        $expected = hash_hmac('sha256', (string) $raw, $secret);
        return hash_equals($expected, strtolower(trim($parts[1])));
    }

    public function handle(WP_REST_Request $req) {
        $o    = $this->opts();
        $raw  = $req->get_body();
        $data = json_decode($raw, true);

        if (is_array($data) && ($data['event'] ?? '') === 'ping') {
            return new WP_REST_Response([
                'ok'      => true,
                'site'    => get_bloginfo('name'),
                'version' => self::VERSION,
            ], 200);
        }

        if (!is_array($data) || empty($data['article']) || !is_array($data['article'])) {
            return new WP_REST_Response(['error' => 'invalid_payload'], 400);
        }

        $a = $data['article'];
        $title            = isset($a['title']) && $a['title'] !== '' ? wp_strip_all_tags($a['title']) : '(untitled)';
        $slug             = isset($a['slug']) ? sanitize_title($a['slug']) : '';
        $content          = isset($a['html']) ? wp_kses_post($a['html']) : '';
        $excerpt          = isset($a['excerpt']) ? wp_strip_all_tags($a['excerpt']) : '';
        $meta_description = isset($a['meta_description']) ? wp_strip_all_tags($a['meta_description']) : '';
        $tags             = isset($a['tags']) ? array_filter(array_map('sanitize_text_field', (array) $a['tags'])) : [];
        $cat              = isset($a['category']) ? sanitize_text_field($a['category']) : '';
        $img              = isset($a['featured_image_url']) ? esc_url_raw($a['featured_image_url']) : '';
        $incoming_status  = isset($a['status']) ? strtolower((string) $a['status']) : '';
        $publish_at       = $a['publish_at_iso8601'] ?? null;
        $canonical        = isset($a['canonical_url']) ? esc_url_raw($a['canonical_url']) : '';
        $article_id       = isset($a['id']) ? sanitize_text_field((string) $a['id']) : '';

        // Same article sent again: update it (when it has an id) or skip it
        // (an identical retry), instead of creating a duplicate post.
        $existing_id = $article_id !== '' ? $this->find_post(self::META_ARTICLE_ID, $article_id) : 0;
        $hash = hash('sha256', $raw);
        if (!$existing_id && $article_id === '') {
            $dupe = $this->find_post(self::META_HASH, $hash);
            if ($dupe) {
                return new WP_REST_Response($this->result($dupe, true), 200);
            }
        }

        $status = 'publish';
        if ($o['trust_incoming_status'] === '1') {
            if (in_array($incoming_status, ['draft', 'publish', 'future', 'pending'], true)) {
                $status = $incoming_status;
            }
        }

        $postarr = [
            'post_title'   => $title,
            'post_name'    => $slug ?: sanitize_title($title),
            'post_content' => $content,
            'post_excerpt' => $excerpt !== '' ? $excerpt : $meta_description,
            'post_status'  => $status,
            'post_author'  => $this->author_id($o),
            'post_type'    => 'post',
        ];

        if (!empty($publish_at) && $o['trust_incoming_status'] === '1') {
            try {
                $dt = new DateTime((string) $publish_at);
                $dt->setTimezone(new DateTimeZone('UTC'));
                $postarr['post_date_gmt'] = $dt->format('Y-m-d H:i:s');
                $postarr['post_date']     = get_date_from_gmt($postarr['post_date_gmt']);
                if ($status !== 'draft') {
                    // WordPress publishes future posts itself at that time.
                    $postarr['post_status'] = $dt->getTimestamp() > time() ? 'future' : 'publish';
                }
            } catch (Exception $e) {
                // Bad date: ignore it and use the status above.
            }
        }

        if ($existing_id) {
            $postarr['ID'] = $existing_id;
            $post_id = wp_update_post(wp_slash($postarr), true);
        } else {
            $post_id = wp_insert_post(wp_slash($postarr), true);
        }
        if (is_wp_error($post_id)) {
            return new WP_REST_Response(['error' => $post_id->get_error_message()], 500);
        }

        if ($article_id !== '') update_post_meta($post_id, self::META_ARTICLE_ID, $article_id);
        update_post_meta($post_id, self::META_HASH, $hash);

        wp_set_post_terms($post_id, $tags, 'post_tag', false);

        $cat_name = $cat !== '' ? $cat : $o['category_fallback'];
        if ($cat_name !== '') {
            $term = term_exists($cat_name, 'category');
            if (!$term) $term = wp_insert_term($cat_name, 'category');
            if (!is_wp_error($term) && !empty($term['term_id'])) {
                wp_set_post_terms($post_id, [(int) $term['term_id']], 'category', false);
            }
        }

        // Featured image (skipped when the same image is already set).
        $image_error = null;
        if ($img && (get_post_meta($post_id, self::META_IMAGE_URL, true) !== $img || !has_post_thumbnail($post_id))) {
            $attach_id = $this->sideload($img, $post_id, $title);
            if (is_wp_error($attach_id)) {
                $image_error = $attach_id->get_error_message();
            } elseif ($attach_id) {
                set_post_thumbnail($post_id, $attach_id);
                update_post_meta($post_id, self::META_IMAGE_URL, $img);
            }
        }

        if ($meta_description !== '') {
            update_post_meta($post_id, '_yoast_wpseo_metadesc', $meta_description);
            update_post_meta($post_id, 'rank_math_description', $meta_description);
            update_post_meta($post_id, '_aioseo_description', $meta_description);
            update_post_meta($post_id, '_seopress_titles_desc', $meta_description);
        }

        if ($canonical !== '') {
            update_post_meta($post_id, self::META_CANONICAL, $canonical);
            update_post_meta($post_id, '_yoast_wpseo_canonical', $canonical);
            update_post_meta($post_id, 'rank_math_canonical_url', $canonical);
            update_post_meta($post_id, '_seopress_robots_canonical', $canonical);
        }

        update_option(self::LAST_OPT, ['time' => time(), 'post_id' => (int) $post_id], false);

        $result = $this->result($post_id, false);
        $result['updated'] = (bool) $existing_id;
        if ($image_error) $result['image_error'] = $image_error;
        return new WP_REST_Response($result, 200);
    }

    private function result($post_id, $duplicate) {
        $status = get_post_status($post_id);
        return [
            'ok'        => true,
            'post_id'   => (int) $post_id,
            'status'    => $status,
            'url'       => get_permalink($post_id),
            'edit_link' => get_edit_post_link($post_id, ''),
            'published' => $status === 'publish',
            'duplicate' => $duplicate,
        ];
    }

    private function find_post($meta_key, $value) {
        $ids = get_posts([
            'post_type'        => 'post',
            'post_status'      => 'any',
            'meta_key'         => $meta_key,
            'meta_value'       => $value,
            'fields'           => 'ids',
            'numberposts'      => 1,
            'suppress_filters' => true,
        ]);
        return $ids ? (int) $ids[0] : 0;
    }

    private function sideload($url, $post_id, $desc = '') {
        if (!wp_http_validate_url($url)) {
            return new WP_Error('bad_image_url', 'Featured image URL is not a public http(s) address.');
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmp = download_url($url);
        if (is_wp_error($tmp)) return $tmp;

        // Image CDNs often serve URLs without a file extension; WordPress
        // rejects those, so name the file from its real type.
        $name = sanitize_file_name(basename((string) wp_parse_url($url, PHP_URL_PATH)));
        $mime = function_exists('wp_get_image_mime') ? wp_get_image_mime($tmp) : false;
        $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif'];
        if (!$mime || !isset($exts[$mime])) {
            wp_delete_file($tmp);
            return new WP_Error('not_an_image', 'Featured image URL did not return an image.');
        }
        if (!preg_match('/\.(jpe?g|png|gif|webp|avif)$/i', $name)) {
            $name = ($name !== '' ? $name : 'marvlus-image') . '.' . $exts[$mime];
        }

        $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], $post_id, $desc);
        if (is_wp_error($id)) {
            wp_delete_file($tmp);
            return $id;
        }
        if ($desc !== '') {
            update_post_meta($id, '_wp_attachment_image_alt', $desc);
        }
        return $id;
    }
}

new Marvlus_Auto_Publisher();
