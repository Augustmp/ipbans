# IP Bans — Version 2.0.0

Privacy-first IP enforcement for Pelican Panel.

## Version 2.0 features

- IP addresses are stored and enforced internally but are never rendered in the staff-facing ban tables, user relation manager, ban confirmation messages, customer emails, or Discord audit logs.
- Staff can ban a customer's previously recorded connections from the customer's user page. The choices are anonymized (for example, "Saved address 1").
- Active bans continue to block matching clients from the Pelican panel with HTTP 403 / API 403 responses.
- Customer email notification is sent to the customer's registered email when a new ban is applied to their account.
- Discord webhook audit entries are sent for new bans and unbans. Logs include the customer, staff member, reason, number of affected connections, and timestamp — never the IP address.
- Role-based permissions use Pelican's `ipBan` permission group: view, create, update, and delete permissions are registered with Pelican roles.
- Existing whitelist protection, self-lockout protection, Wings remote API bypass, and fail-open behavior are retained.
- English and German translations.

## Staff permissions

Open **Admin → Roles**, edit the relevant staff role, and find the **IP Bans** permission group.

Grant only the permissions needed:
- **View**: see the IP ban list and a customer's ban history.
- **Create**: apply bans from a customer's user page.
- **Update**: lift individual bans or lift all bans for a customer.
- **Delete**: retained in Pelican's permission registry for compatibility; the v2 interface does not expose a delete action.

A staff member without the required permission will not see or be able to use the corresponding action. Do not grant Create or Update to staff who should only view ban history.

## Settings

Open the plugin settings in Pelican:
- **Whitelisted IPs**: optional IP/CIDR entries that must never be blocked.
- **Email customers when banned**: enables or disables customer email notices.
- **Discord webhook URL**: a Discord webhook that receives privacy-safe ban/unban audit entries.

The webhook URL is stored in the panel environment as `IPBANS_DISCORD_WEBHOOK`. Keep it secret. Email delivery uses Pelican's configured Laravel mail transport; configure and test panel email first.

## How staff apply a ban

1. Open **Admin → Users** and edit the customer.
2. Open the **IP Bans** relation section.
3. Select one or more anonymized saved-address entries.
4. Add a reason and confirm.
5. The panel applies the ban and sends the configured customer email and Discord audit event.

If the user has no recorded connections, the plugin cannot infer an address. The v2 staff UI intentionally does not provide a manual raw-address field because the requirement is to keep addresses hidden from staff.

## Installation / upgrade

1. Back up the existing plugin directory and database.
2. Replace the plugin files with this v2 package.
3. Keep the existing database tables; v2 does not require a destructive migration.
4. In Pelican, refresh/reload plugins as required by your installation.
5. Open plugin settings, configure the webhook, and verify mail settings.
6. Review staff roles and grant only the required `IP Bans` permissions.

## Important

- This blocks access to the **Pelican panel** (web and API). It does not firewall game server ports.
- Correct trusted-proxy / Cloudflare configuration is required so Pelican resolves the actual client address.
- The plugin does not put raw IP addresses in its own staff UI, emails, or Discord messages. Pelican's separate activity logs, server logs, database tools, or infrastructure logs may independently contain connection addresses; this plugin cannot hide those unrelated records.
- Email and webhook delivery failures are reported to the Laravel log and do not cancel the ban.


## GitHub automatic release updates

The source repository bundle includes `.github/workflows/release.yml`. Follow `GITHUB-RELEASE-SETUP.md` to connect the repository and publish versioned ZIP releases with Pelican's `update.json` feed. Replace `OWNER/REPO` in `plugin.json` before publishing. Pelican checks for updates when an administrator visits the Plugins page and offers its normal Update action; it does not silently install releases.


## Pelican Hub update feed

The `update_url` in `plugin.json` must remain:

`https://hub.pelican.dev/plugins/ip-bans/update.json`

Publish/sync releases through Pelican Hub. GitHub can host the source and release artifacts, but Pelican's update checks must use the Hub feed.
