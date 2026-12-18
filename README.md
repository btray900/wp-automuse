# WP Auto Muse Pro

AI-powered content generation plugin for WordPress. Automatically generate posts, comments, and manage users with customizable schedules and creative prompts.

## Release Notes

See [RELEASE_NOTES.md](RELEASE_NOTES.md) for version history and recent changes.

## Installation

### Download

Download the latest ZIP from the [GitHub Releases page](https://github.com/btray900/wp-automuse/releases/latest), then install it from **Plugins > Add New > Upload Plugin** in WordPress.

The plugin checks the same public GitHub Releases feed for updates. Plugin package downloads do not require Automuse API credentials; API credentials remain required for Automuse application features.

## Development

Install the development dependencies with Composer, then build a release ZIP:

```bash
composer install
make build
```

Artifacts are written to `dist/`. The build excludes development dependencies and validates the archive before completion.

Run the focused dependency-free PHP behavior tests (no WordPress installation or API credentials required):

```bash
php tests/comments.php
```

## Comment targeting and limits

- Every article receives a durable, randomly assigned Automuse comment cap on first consideration: 70% receive 3–5, 25% receive 6–10, and 5% receive 11–15 (uniform within each range). The cap is stored in `_automuse_comment_cap` post metadata and never rerolled on later runs.
- All plugin comment paths share that cap. Only existing comments marked `automuse_generated=1` count, including pending, spam, and trashed comments; human comments are neither counted nor restricted. Existing over-cap articles are skipped, not cleaned up. Permanently deleting generated comments frees capacity; the assigned cap remains unchanged.
- Scheduled runs randomly choose eligible published articles with comments enabled, up to the configured **Comments per Run** allowance. Each article receives at most one comment per run. Successful insertion persists a randomized 24–72 hour cooldown in `_automuse_comment_next_at` (Unix timestamp). No eligible articles means no generation API calls; too few means a smaller batch, never repeated targets.
- Random manual generation observes the same eligibility, cap and cooldown. Explicit manual article selection may bypass cooldown and request several comments, but only up to the remaining shared cap. It cannot bypass publication or open-comments requirements. Manual requests remain 1–10 comments and account allowances are enforced by the API.
- Only active (`is_active=true`), due schedules run, including through the legacy debug trigger. Paused schedules, including `is_active=false, next_run=null`, remain paused. The trigger uses article-specific `/premium/generate-single-comment`, not the legacy generic batch endpoint.

Configure the per-run maximum and enable/disable automation in **Generate Content > Schedules**. Weights, ranges and cooldown bounds are plugin policy, not additional backend settings. Existing assigned caps are retained on update. No database migration or reset is required, and this policy does not enable paused schedules.

Generation, insertion, metadata and cooldown persistence failures are reported, never replaced with canned comments or success. Partial AJAX results use the existing error display and explicitly state how many comments were actually created; retrying an explicit target creates additional comments up to its cap, not an idempotent replay. Scheduled failures/shortfalls are logged through PHP's error log; the latest attempted run is also stored in the `automuse_last_comment_run` WordPress option with a timestamp, counts (when available), and error messages. Due runs with no eligible articles still advance the backend schedule slot to avoid retry loops; completion API failures are reported separately.

Before insertion, the shared path rejects duplicate text already present on that article (including human, pending, spam and trashed comments), ignoring HTML markup, entity encoding, case and whitespace differences. Duplicates are reported without insertion, cap consumption or cooldown changes. There are no automatic regeneration retries; an explicit-target batch stops on its first duplicate instead of spending more attempts on the same article.

Cron, manual AJAX and the legacy trigger share a site-wide generation lock (`automuse_comment_generation_lock`) to prevent overlapping insertions. It is released on completion and expires after one hour following an interrupted request. Tests use WordPress/API doubles; staging validation against WordPress and the deployed API is still recommended before enabling schedules.

## Release

The plugin header version and `AUTOMUSE_VERSION` must match. Push a matching version tag to publish a GitHub Release:

```bash
git tag -a v2.6.8 -m "WP Auto Muse Pro 2.6.8"
git push origin main v2.6.8
```

GitHub Actions builds and validates `wp-auto-muse-pro-2.6.8.zip`, then attaches it and `SHA256SUMS` to the public release.

For version 2.6.7, deploy the updated Automuse API before re-enabling comment automation. Publishing a plugin tag makes the release available to WordPress updaters; it does not deploy the API. No database migration or comment deletion is performed by the plugin update.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
