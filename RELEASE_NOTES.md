# Automuse Content Generator - Release Notes

## Version 2.6.8 (December 18, 2026)

### Comment Compatibility Fix

- Remove the additional email-format check introduced in 2.6.7 so existing generated-user email formats do not block manual or scheduled comment insertion.
- Add a regression test for existing author email formats.
- No API changes, database migration, or comment-policy changes are included.

---

## Version 2.6.7 (December 15, 2026)

### Comment Automation

- Assign each article a persistent Automuse comment cap: 70% receive 3–5, 25% receive 6–10, and 5% receive 11–15.
- Randomly select published articles with comments enabled, remaining capacity, and no active 24–72 hour cooldown.
- Create at most one scheduled comment per article per run; generate fewer comments when insufficient articles qualify.
- Enforce the shared cap for manual comments while allowing explicit article selection to bypass cooldown.
- Reject duplicate comment text on the same article and serialize overlapping comment-generation requests.
- Use article-specific generation for all plugin comment paths and explicitly report generation, insertion, and persistence failures.
- Respect inactive schedules and remove duplicate scheduler initialization.
- Leave human comments unrestricted and existing over-cap comments unchanged.

### Deployment

- Deploy the updated Automuse API with supported, centrally configured OpenAI models and explicit comment-generation errors before re-enabling comment automation.
- No database migration or comment deletion is performed by this plugin release. Existing paused schedules remain paused.

---

## Version 2.6.6 (September 11, 2026)

### Distribution and Security

- Plugin releases are now built and published from the public `btray900/wp-automuse` repository.
- WordPress update checks and ZIP downloads use public, immutable GitHub Release assets.
- The production API endpoint is `https://automuse-api.mobstacker.com` on standard HTTPS port 443.
- Credential verification sends `X-Site-ID` and `X-API-Secret` headers instead of URL query parameters.
- Production debug mode is disabled.

### UI Changes

- **Removed "Generate Post Now" debug buttons** from Weekly and Daily schedule cards
  - Manual testing is now done via beta tester users with Premium tier
  - Cleaned up schedule UI for a simpler, production-ready experience

### Content Generation Improvements

- **Two-call article generation**: Title is now generated separately, then fed into the article prompt — eliminates empty-title failures
- **Upgraded OpenAI models**: Replaced legacy `gpt-3.5-turbo` / `gpt-4` with `gpt-4.1-mini`, `gpt-4.1-nano`, `gpt-5.4-mini`, `gpt-5.4-nano`
- **Randomized article length**: `max_completion_tokens` randomly selected from 1024–8192 for natural variety
- **Anti-AI-cliché prompts**: System prompt now bans generic openings like "In a world where", "In the realm of", etc.
- **Markdown-to-WordPress formatting**: Articles with `###`, `**`, `***`, `-` lists now properly convert to WordPress block editor HTML instead of showing raw markdown characters

### Backend Changes

- Upgraded OpenAI Python library from 1.40.0 to 2.29.0+ (supports `max_completion_tokens`)
- Updated comment and user generation to use `gpt-4.1-nano` with `max_completion_tokens`
- Added `model` and `max_tokens` fields to generation success logs

---

## Version 2.3.32 (February 7, 2026)

### New Features

- **Enhanced Quick Stats Dashboard**: Real-time usage tracking with progress bars
  - Manual posts used vs limit with visual progress indicator
  - Scheduled posts generated vs expected for the billing period
  - Comments generated this billing period
  - Daily posts used vs 50/day limit
  - Billing cycle progress bar with days remaining
- **Billing Period Tracking**: Usage counters now align with Stripe billing cycles
  - Counters automatically reset when billing period renews
  - Clear visibility into remaining allowances

### Backend Improvements

- New `/premium/usage-stats` API endpoint for detailed usage data
- Stripe webhook handlers now track `current_period_start` and `current_period_end`
- Added `manual_posts_this_period`, `scheduled_posts_this_period`, and `comments_this_period` counters
- Schedule completion endpoints now accept counts for accurate tracking

### Bug Fixes

- Fixed `generation_source` not being set to "manual" for on-demand posts

---

## Version 2.3.31

### Initial Production Release

- Core content generation functionality
- Scheduled post automation (daily/weekly)
- Comment generation system
- User management and sync
- Tiered subscription support (Free, Premium)
