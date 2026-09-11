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

## Release

The plugin header version and `AUTOMUSE_VERSION` must match. Push a matching version tag to publish a GitHub Release:

```bash
git tag v2.6.6
git push origin main v2.6.6
```

GitHub Actions builds and validates `wp-auto-muse-pro-2.6.6.zip`, then attaches it and `SHA256SUMS` to the public release.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
