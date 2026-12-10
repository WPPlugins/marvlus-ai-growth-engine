# Marvlus AI Growth Engine

WordPress plugin that publishes the blog articles Marvlus writes for your topics.

## Setup

1. Install and activate the plugin.
2. Go to **Settings → Marvlus**, paste your API key from Marvlus and save.
3. Copy the webhook URL into Marvlus.

## Webhook (for the Marvlus app)

`POST {site}/wp-json/marvlus/v1/article`

Header: `X-Marvlus-Signature: sha256=<hex HMAC-SHA256 of the raw body, keyed with the site's API key>`

```json
{
  "event": "article.created",
  "article": {
    "id": "art_123",
    "title": "AI Content Strategy for SaaS",
    "slug": "ai-content-strategy-saas",
    "html": "<p>...</p>",
    "excerpt": "Quick guide...",
    "meta_description": "How to build an AI content strategy for your SaaS.",
    "tags": ["ai", "saas", "seo"],
    "category": "Guides",
    "featured_image_url": "https://example.com/img.jpg",
    "status": "publish",
    "publish_at_iso8601": null,
    "canonical_url": null
  }
}
```

- `status`: `publish`, `draft`, `pending` or `future` (used only when "Let Marvlus save drafts and schedule posts" is on; otherwise always `publish`).
- `publish_at_iso8601`: a future date schedules the post (WordPress publishes it at that time).
- `id`: optional but recommended. Sending the same `id` again updates that post instead of creating a new one. Without an `id`, an identical retry returns the existing post.
- `{"event": "ping"}` (signed) tests the connection without creating a post.

Response: `{ ok, post_id, status, url, edit_link, published, duplicate, updated }`, plus `image_error` if the featured image couldn't be downloaded. A bad signature returns 401, a bad body 400.

## Requirements

WordPress 6.0+, PHP 7.4+.

## License

GPL v2 or later.
