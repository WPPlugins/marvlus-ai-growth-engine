=== Marvlus AI Growth Engine ===
Contributors: marvlus
Tags: ai, seo, blog, automation, auto publish
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Marvlus writes SEO and AI-optimized blog articles for your topics and publishes them to your site automatically.

== Description ==

Marvlus AI Growth Engine connects your WordPress site to Marvlus (https://marvlus.ai). Marvlus writes articles for the topics you want to win on Google and in AI answers, and this plugin publishes them to your blog.

**What it does**

* Publishes each article Marvlus sends, or saves it as a draft or schedules it, depending on your Marvlus settings
* Adds the meta description to Yoast SEO, Rank Math, All in One SEO and SEOPress (and uses it as the excerpt)
* Downloads and sets the featured image, with alt text
* Creates and assigns tags and the category
* Never creates duplicates: an article sent again updates the same post
* Only accepts requests signed with your API key (HMAC SHA-256)

**How it works**

1. In Marvlus, open Blog and connect WordPress to get your API key.
2. In WordPress, go to Settings → Marvlus and paste the key.
3. Copy the webhook URL shown there and paste it into Marvlus.

**Third-party service**

This plugin receives content from Marvlus (https://marvlus.ai). It does not send any data from your site to Marvlus; Marvlus sends articles to your site's webhook URL. Each article includes its title, content, excerpt, meta description, tags, category, featured image URL, publish status and date, and optionally a canonical URL. The featured image is downloaded from the URL in the article.

* Terms of Service: https://marvlus.ai/terms/
* Privacy Policy: https://marvlus.ai/privacy/

== Installation ==

1. Upload the plugin through Plugins → Add New → Upload Plugin, or copy the folder to `/wp-content/plugins/marvlus-ai-growth-engine/`.
2. Activate it on the Plugins screen.
3. Go to Settings → Marvlus, paste your API key and save.
4. Copy the webhook URL into Marvlus.

== Frequently Asked Questions ==

= Do I need a Marvlus account? =

Yes. Marvlus writes the articles; this plugin publishes them.

= Can I check articles before they go live? =

Yes. Choose "Save as a draft for me to check" in Marvlus. Leave "Let Marvlus save drafts and schedule posts" on in the plugin settings (it is on by default). If you turn it off, every article is published as soon as it arrives.

= Who is the author of the posts? =

The user you pick under Settings → Marvlus → Author. By default, the site's first administrator.

= Is the connection secure? =

Yes. Every request must be signed with your API key. Requests without a valid signature are rejected.

= What is stored in my database? =

Your API key and settings, the time of the last article received, and a few hidden fields on each post Marvlus created (the Marvlus article ID, the image URL and the canonical URL) so updates go to the right post.

= What happens if I delete the plugin? =

Its settings and hidden fields are removed. Your posts, images, meta descriptions and canonical URLs stay.

== Screenshots ==

1. Settings → Marvlus: connect, publishing settings and status.

== Changelog ==

= 1.0.0 =
* First release of Marvlus AI Growth Engine.
