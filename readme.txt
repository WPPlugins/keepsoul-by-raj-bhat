=== KeepSoul by Raj Bhat ===
Tags: security, integrity, malware detection
Requires at least: 6.4
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 1.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only WordPress core integrity and heuristic scans.

== Description ==
Full scan compares installed core files against official WordPress checksums and reports unexpected files in core directories and the root. Quick scan checks seven root files for suspicious function calls. Neither scan proves a site is malware-free. Plugins, themes and uploads are outside scope. Reports expire after one hour and can be downloaded by the administrator. Optional email sends a summary only.

== External services ==
Full scan uses the WordPress core checksum API at https://api.wordpress.org/core/checksums/1.0/ with the installed version and release locale. The service receives ordinary HTTP connection metadata. No local file contents are transmitted. See https://wordpress.org/about/privacy/.

== Installation ==
Install the ZIP through Plugins > Add New > Upload Plugin. Deactivate previous KeepSoul versions before activating this renamed plugin. Open Settings > KeepSoul by Raj Bhat. Test on staging before production.

== Upgrade notice ==
= 1.1.3 =
Deactivate the previous KeepSoul plugin before installing this renamed package.

= 1.1.1 =
Read-only scans. Disable the old plugin before installing. Restrict access to legacy wp-content/wp-keep-up data, securely remove old sensitive backups and logs, and rotate exposed credentials and salts.

== Changelog ==
= 1.1.3 =
* Adopt distinctive plugin name and matching directory slug and text domain.
* Scan functionality unchanged.

= 1.1.2 =
* Add separate scan cards, scope explanations and report counts.
* Preserve the existing scanning engines and CSV export.

= 1.1.1 =
* Rename display name and slug to KeepSoul.
* Document translation placeholders and CSV response stream handling.
* Shorten upgrade notice and exclude development release notes.
* WordPress version verification remains pending.

= 1.1.0 =
* Replace downloaded archive comparison with official checksums.
* Replace obsolete character thresholds with advisory heuristics.
* Protect scan and CSV actions with capability and nonce checks.
* Remove credential attachments, public scan triggers and destructive actions.
* Add PHPDoc and PHP 8.4 syntax validation.
* WordPress runtime compatibility and coding-standard checks remain pending.
