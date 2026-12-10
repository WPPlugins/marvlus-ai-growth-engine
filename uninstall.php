<?php
/**
 * Uninstall: runs when Marvlus AI Growth Engine is deleted from WordPress.
 * Removes the plugin's settings and its own post meta. Published posts,
 * featured images and SEO plugin fields (meta descriptions, canonicals) stay.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('marvlus_auto_publisher');
delete_option('marvlus_auto_publisher_last');

foreach (['_marvlus_article_id', '_marvlus_payload_hash', '_marvlus_canonical_url', '_marvlus_image_url'] as $marvlus_meta_key) {
    delete_post_meta_by_key($marvlus_meta_key);
}
