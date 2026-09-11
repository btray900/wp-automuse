.DEFAULT_GOAL := help
SHELL := /usr/bin/env bash

.PHONY: help build verify release-check clean

help: ## List available targets
	@awk 'BEGIN {FS = ":.*##"; printf "Usage: make <target>\n\n"} /^[a-zA-Z_0-9-]+:.*?##/ {printf "  %-12s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

build: ## Build and verify the distributable plugin ZIP files
	./scripts/build-plugin.sh

verify: ## Validate PHP syntax and the built ZIP archive
	@find . -path ./vendor -prune -o -name '*.php' -type f -print0 | xargs -0 -n1 php -l
	@version=$$(sed -n 's/^ \* Version: //p' automuse-content.php | head -1); \
		unzip -t "dist/wp-auto-muse-pro-$${version}.zip"

release-check: ## Verify VERSION=vX.Y.Z matches the plugin before publishing
	@test -n "$(VERSION)" || (echo "VERSION is required" >&2; exit 1)
	@plugin_version=$$(sed -n 's/^ \* Version: //p' automuse-content.php | head -1); \
		test "$(VERSION)" = "v$${plugin_version}" || \
		(echo "$(VERSION) does not match plugin version v$${plugin_version}" >&2; exit 1)

clean: ## Remove generated release artifacts
	rm -rf dist