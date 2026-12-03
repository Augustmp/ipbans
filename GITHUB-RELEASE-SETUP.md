# IP Bans v2.0.0 — GitHub + Pelican Hub publishing

## Repository layout

The GitHub repository root contains `plugin.json`, `src/`, `config/`, `database/`, `lang/`, and `README.md`.
This is intentional: the Hub GitHub sync can find `plugin.json` at the repository root.

The manifest's `id` is `ip-bans`, and the generated install ZIP wraps these files in an `ip-bans/` folder so the install folder name matches the plugin ID.

## Update URL

Keep this exact value in `plugin.json`:

`https://hub.pelican.dev/plugins/ip-bans/update.json`

Pelican Hub is the authoritative update feed. Do not replace it with a GitHub update URL.

## GitHub release workflow

The included `.github/workflows/release.yml`:
- Validates the root `plugin.json` and tag version.
- Packages the repository root into `ip-bans/<plugin files>/`.
- Publishes `ip-bans-<version>.zip` and `update.json` as GitHub Release assets.

For the current release, the manifest version is `2.0.0`, so the tag must be `v2.0.0`.
For a future v2 release, update the manifest version and changelog, commit, then push the matching tag (example `v2.0.1`).

## Pelican Hub sync

Connect/sync the GitHub repository in Pelican Hub. Hub should see `plugin.json` at the repository root. If the Hub requires a subdirectory setting, leave it blank because the manifest is now at the root.

After sync, use Hub's release/publish flow for the plugin. The `update_url` remains the Hub endpoint.

## Important

GitHub Actions publishing is separate from Hub sync/publishing. The workflow cannot approve or publish a marketplace listing on your behalf.
