# Changelog

## 2.0.0

- Removed raw IP address display from the plugin's staff-facing tables and actions.
- Replaced raw IP select values with app-keyed opaque tokens resolved only on the server.
- Added Pelican role permission integration for viewing, creating, and updating IP bans.
- Added customer email notices for newly applied bans.
- Added privacy-safe Discord webhook logs for bans and unbans.
- Added plugin settings for email notifications and Discord webhook configuration.
- Kept IP enforcement, whitelist behavior, proxy-aware middleware placement, and self-lockout protection.
