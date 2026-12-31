=== FairConsent ===
Contributors: giacomomazzoni
Tags: cookie banner, cookie consent, gdpr, privacy policy, consent log
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie banner that blocks known services until consent, keeps a consent log on your site and drafts the cookie and privacy policies.

== Description ==

FairConsent shows a cookie banner and holds back the services it recognises (Google Analytics, Meta Pixel, YouTube, Google Maps and others) until the visitor agrees.

* Accept, Reject and Customise have the same weight. The X rejects.
* Known scripts, frames, images and style sheets are blocked both in the page and when JavaScript adds them.
* Blocked videos and maps show a notice with a button to allow them.
* Google Consent Mode v2 signals.
* The consent log is stored in your own database, without IP addresses. You can export it to CSV.
* "Scan the site" opens your pages and lists the services, external domains and forms it finds.
* Drafts of the cookie policy and the privacy policy in English and Italian, based on your details, active plugins and detected services.
* Forms without a privacy checkbox can get one.
* The HTML is the same for every visitor, so page caches keep working.

The plugin has no locked features and needs no account.

= What it does not do =

No plugin can make a site compliant by itself. The policies are drafts: read them, correct them and ask a professional when in doubt. The panel lists external domains it does not recognise, and they run until you decide what to do with them.

FairConsent is not a Google-certified CMP and does not support the IAB TCF. Do not use it on sites that show AdSense ads.

= External services =

The plugin sends no data to its author or to third parties. The services in its list, such as Google Analytics or YouTube, are contacted only if your site already uses them, and the plugin holds them back until consent. Google reCAPTCHA is allowed by default so that forms keep working; you can block it in the Services tab.

= Cookies =

After a choice the plugin saves the first-party cookie `fairconsent_consent` for about six months, to remember it.

== Installation ==

1. Install and activate the plugin.
2. In Settings > FairConsent fill in the data controller details and create the policy pages.
3. Press "Scan the site" in the Overview.
4. Review the notices and the external domains, then remove any other cookie banner.

Shortcodes: `[fairconsent_cookie_policy]`, `[fairconsent_privacy_policy]` and `[fairconsent_preferences text="Cookie preferences"]`. A normal link to `#fairconsent` also opens the preferences.

== Frequently Asked Questions ==

= The banner does not appear. Is it broken? =

If no detected service needs consent, the banner stays hidden and the panel says so. You can choose to show it always.

= Does it work with page caches? =

Yes. It clears WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache and WP Fastest Cache after a change. Clear hosting and CDN caches yourself.

= Why are its scripts not in the WordPress script queue? =

The blocker has to run before any other script in the page. If it waited in the queue, a tracker printed earlier in the head would start before the visitor chooses.

= What happens to the log if I uninstall? =

It stays in the database, because it is your record of consents. Tick "Also delete the log and the settings" first if you want it removed.

== Screenshots ==

1. The banner: Accept, Reject and Customise look the same.
2. The preferences, with the services used by the site.
3. A blocked video, with a button to allow it, and the cookie tab to change your mind.
4. The cookie policy draft.
5. Overview: the site scan and what is left to review.
6. Banner settings, with a live preview.
7. Detected services and external domains.
8. The consent log.

== Changelog ==

= 2.4.0 =
* First version in the WordPress.org directory.
