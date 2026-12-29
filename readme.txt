=== Liaison.vision Website Security Badge ===
Contributors: liaisondev
Tags: security badge, trust badge, website security, https, footer
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows the free Liaison badge on your site: checked from outside every week, and visitors can click it to see what passed.

== Description ==

Liaison checks your website from outside once a week. If it passes, your badge shows the date of the last passed check. Visitors can click it to open a page listing what was checked.

This plugin puts that badge on your WordPress site without editing your theme.

* Paste the line of code from Liaison's email. The plugin fills in the rest.
* Show the badge at the bottom of every page, or only where you put the shortcode `[liaison_badge]`.
* Wide or round, dark or light.

The badge is free. There is no paid plan and no limit on visits.

= What a site needs to pass =

* HTTPS that works, with visitors on http:// sent to https://
* HSTS, the setting that tells browsers to always use HTTPS
* No private files open to the public, such as backups or configuration files

Not sure you pass? Ask for the badge anyway: Liaison tells you what to fix.

= What the badge does not say =

The badge says that your website passed Liaison's checks on the date shown. The checks only see what anyone can see from outside. They don't look at your WordPress admin, your plugins' code or how you store data, and a site that passes can still be broken into.

== External service ==

This plugin shows a picture hosted by Liaison (https://liaison.vision). You need to ask for the badge there first.

* **When a page shows the badge**, the visitor's browser loads the picture from liaison.vision. As with any picture hosted elsewhere, the browser sends its IP address, its browser details and, depending on your site, the address of your site. The picture's address holds your domain and, if you saved one, your owner code. Liaison doesn't store visitors' IP addresses or browser details, and sets no cookies. It keeps one date per website: when the badge was last seen on it.
* **When you click a button in the settings page**, your browser opens a page on liaison.vision. Two of those links contain your domain, and one contains your owner code.
* The plugin itself sends nothing from your server. Until you save a domain, nothing is loaded from liaison.vision.

[Badge terms](https://liaison.vision/en/badge-terms) and [privacy page](https://liaison.vision/en/privacy).

== Installation ==

1. Ask for the badge at [liaison.vision/en/badge](https://liaison.vision/en/badge) and confirm the email.
2. Install and activate this plugin.
3. Go to Settings, then Liaison Badge. Paste the line of code from the email and choose where to show the badge.
4. If you use a cache plugin, clear its cache.

== Frequently Asked Questions ==

= I saved my code and I see nothing. Why? =

Until your site passes its first check, the badge is an empty picture. Liaison emails you when it's live. If the email says something needs fixing, fix that first.

A broken picture is different: it means Liaison has no badge for the domain you saved. Check the domain, or ask for the badge first.

= What is the owner code? =

The 32 characters after `k=` in the line Liaison emailed you. Finding it on your home page is how Liaison knows the website is yours. It gives no access to your site.

= What happens if my site stops passing? =

Liaison emails you. After three failed checks in a row, the badge says it has lapsed. It turns green again once the site passes.

= How do I remove it? =

Deactivate the plugin and the badge is gone. Deleting the plugin removes its settings too. To stop the weekly checks as well, write to studio@liaison.vision.

= My site has a Content-Security-Policy =

Allow pictures from `https://liaison.vision` in `img-src`.

== Screenshots ==

1. The settings page: paste the line from Liaison's email and choose where the badge goes.
2. The badge at the bottom of a page.

== Changelog ==

= 1.0.0 =
* First version.
