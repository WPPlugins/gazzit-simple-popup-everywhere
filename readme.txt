=== GazzIT Simple Popup Everywhere ===
Contributors: gazzit
Tags: popup, elementor popup, gutenberg popup, popup shortcode, modal
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight and high-converting popup builder compatible with both the native WordPress Block Editor and Elementor.

== Description ==

**GazzIT Simple Popup Everywhere** is a lightweight popup builder for WordPress. Build popups in the editor you already use - the **Block Editor** or **Elementor** (the free version is enough) - and show them with a shortcode, an Elementor widget, or automatically on every page.

No heavy scripts on every page: the popup's small stylesheet and script load only where a popup is actually shown. No external requests, no tracking, no cookies.

=== Free features ===

**Build**

* **Two editors:** create popups with the WordPress Block Editor or with Elementor - no Elementor Pro needed.
* **Any content:** blocks, shortcodes and embeds (contact forms, newsletter signups, videos) in Block Editor popups; any Elementor widget in Elementor popups.
* **Live popup view in the Block Editor:** the editing area looks like the popup itself - overlay, box size and colors, close button, position and style - and follows the settings as you change them, like in Elementor. Switch it off under ⋮ -> "Show as popup" if you prefer the plain editor.
* **Preview on your site:** the "Preview popup" button opens your site with the popup shown, including unsaved changes. Only you see it.
* **5 ready-made styles** (Minimal, Rounded Card, Bold Border, Dark Mode, Gradient Accent), or add your own CSS style from your theme.
* **Box styling:** width, background, overlay color, padding and corner radius in both editors; margin and border in Elementor.
* **Custom close button:** text or one of the built-in icons, left or right side, offsets, font size, and text, background and border styles for Normal and Hover states.
* **Custom CSS class** per popup.

**Show**

* **Show on:** only where you place the popup (shortcode or Elementor widget), or automatically on every page.
* **Shortcode:** `[gazzit-simplepopup id="123"]` in posts, pages, custom post types and widget areas.
* **"Simple Popup" Elementor widget:** drop a popup onto any Elementor page, and override its delay, overlay-click behavior or CSS class for that placement only.
* **Show delay:** open the popup after a number of seconds.
* **Frequency:** on every page load, or once per visitor for a day, a week, a month, a year or forever.

**Position and overlay**

* **Fixed position:** stays on screen at one of 9 positions - center, top, bottom, left, right or any of the 4 corners - with offsets from the edges.
* **Absolute position:** opens where the visitor currently is on the page (center, left or right) and scrolls away with the page.
* **Mobile-friendly:** side and corner popups use the full screen width on phones, and large offsets are reduced so the popup always fits.
* **Overlay:** show the dark overlay behind the popup (optionally closing the popup on click), or hide it so visitors can keep using the page.
* **Long content** scrolls inside the popup with a thin, minimal scrollbar.

**Built right**

* **Accessible:** popups are announced as dialogs, close with the Escape key, and move keyboard focus in and back out.
* **Not indexed:** popups are excluded from search, archives and sitemaps, and their own URLs are not reachable by visitors.
* **Admin toolbar shortcut:** "Edit Simple Popups" on any page that shows a popup.
* **Translation ready:** ships with translations for 16 languages.

=== Pro features ===

The optional [Pro add-on](https://spe.gazzit.nl) adds these features on top of the free plugin. Everything listed under "Free features" stays free.

* **Schedule (Pro):** show a popup only between a start and an end date/time, in your site's timezone. Either side can be left open.
* **Click triggers (Pro):** open a popup when a visitor clicks any element matching a CSS selector, e.g. a button with `#newsletter-button` or links with `.open-offer`.
* **Open popup on click (Pro):** pick any block in the Block Editor or any Elementor element - a button, image or container - and choose in its settings which popup it opens when clicked. No CSS selectors needed; a "Close the popup" option turns a button inside a popup into a close button.
* **Popup templates (Pro):** a library of ready-made, designed popups (newsletter, coupon, announcement, event, video, age check and more) for both the Block Editor and Elementor. Insert one with a click - content and design are filled in for you.

Pro settings appear in the same places as the free settings: the popup's settings box in the Block Editor, or the Settings tab in Elementor.

=== How to use ===

**1. Create a popup**
Go to **Simple Popup -> Add Simple Popup**.

**2. Design it**
Build the content with the **Block Editor** or click **Edit with Elementor**. Both show the popup as it will look while you edit; in the Block Editor, "Preview popup" shows it on your site.

**3. Configure it**
Block Editor: use the "Simple popup settings" box in the sidebar. Elementor: open the page settings (gear icon) - behavior and position are on the **Settings** tab, box and close button styling on the **Style** tab. You can set:

* **Show on** - only where you place it, or every page
* **Position** - fixed (9 positions) or absolute (center, left or right), with offsets
* **Overlay** - show or hide, and whether clicking it closes the popup
* **Show popup** - every page load, or once per visitor for a chosen period
* **Popup box** - width, background, overlay color, padding and corner radius
* **Show delay**, **close button** and **popup style**

**4. Display it**

* **Shortcode:** copy the shortcode from the popups list (e.g. `[gazzit-simplepopup id="123"]`) into any page, post or widget area.
* **Elementor widget:** drag the **Simple Popup** widget onto a page and pick the popup.
* **Every page:** set "Show on" to "Every page" - nothing else to place.

=== Privacy ===

The plugin does not send any data to external services and does not set cookies. When a popup is set to "Once per visitor", the time it was shown is stored only in the visitor's own browser (localStorage) so it isn't shown again too soon.

=== Support & Feedback ===

Questions or ideas? Use the support forum on WordPress.org. If the plugin helps you, a review is very welcome!

== Installation ==

= 1. Standard WordPress Installation =
1. Log in to your WordPress Dashboard.
2. Navigate to **Plugins** -> **Add New**.
3. In the search bar, type `GazzIT Simple Popup Everywhere`.
4. Click **Install Now**, then click **Activate**.
5. Access your new popup menu in your WordPress Dashboard sidebar.

= 2. Manual Installation (Via Upload) =
1. Download the plugin `.zip` file.
2. Go to **Plugins** -> **Add New** -> **Upload Plugin**.
3. Select the `.zip` file, click **Install Now**, and then click **Activate Plugin**.

== Frequently Asked Questions ==

= Do I need Elementor? =
No. Popups can be built with the standard WordPress Block Editor. Elementor (the free version is enough) is only needed if you want to design popups with Elementor.

= How do I show a popup? =
Set its "Show on" setting to "Every page" to show it on every page, or place it where you want it with the `[gazzit-simplepopup id="123"]` shortcode or the "Simple Popup" Elementor widget.

= Can I put a contact form or newsletter signup in a popup? =
Yes. Shortcodes and blocks from form plugins work inside Block Editor popups, and Elementor widgets work inside Elementor popups.

= Can popups be opened by search engines or visitors directly? =
No. Popups are excluded from search, archives and the XML sitemap, marked "noindex", and visitors who open a popup's own URL directly are redirected to the home page. Only people who can edit the popup can open that URL.

= What is the difference between Free and Pro? =
The free plugin has everything you need to build, style, position and show popups (see "Free features"). The optional Pro add-on adds scheduling, click triggers (also set right on any Elementor element) and ready-made popup templates.

= How do I add a "No thanks" or "Got it" button that closes the popup? =
Give the button (or any element inside the popup) the CSS class `gsp-close`. In the Block Editor that is Advanced → Additional CSS class(es); in Elementor, Advanced → CSS Classes.

= How do I add my own popup style? =
Place a CSS file in your theme's `/gazzit-simplepopup/popup-styles/` folder. The file name becomes the style's slug, so `my-style.css` must use `.gazzit_simplepopup.popup-style-my-style` as its selector prefix. An optional `/* Style Name: My Style */` header sets the label shown in the dropdown.

== Screenshots ==
1. A newsletter popup built with Elementor, shown in the center of the screen with the dark overlay.
2. Bottom right position with the overlay hidden - visitors can keep using the page while the popup is open.
3. On phones popups adapt to the screen: centered, or stretched to the full width for side and corner positions.
4. Five ready-made style presets: Rounded Card, Dark Mode, Minimal, Bold Border and Gradient Accent. Long content scrolls inside the popup with a thin scrollbar.
5. Block Editor: the editing area shows the popup as it will look - overlay, box, close button and position - and follows the "Simple popup settings" live (here padding, corner radius and border).
6. "Preview popup" opens your site with the popup shown right away, including unsaved changes. Only you see it.
7. Elementor: the "Popup position" section on the Settings tab - position mode, position, offsets and overlay.
8. Elementor: popup box and close button styling on the Style tab, and the result.
9. The "Simple Popup" Elementor widget places a popup on any Elementor page and can override its delay, overlay click and CSS class for that placement.
10. All popups in one list, with a ready-to-copy shortcode for each.
11. Pro add-on (Pro): ready-made popup templates in Elementor, including form templates for Elementor Pro.
12. Pro add-on (Pro): the same templates in the Block Editor - the picker opens on its own for a new popup.
13. Pro add-on (Pro): show a popup only between two dates, and open it when a visitor clicks any element matching a CSS selector.

== Changelog ==

= 1.8.1 =
* Changed: the "Overlay" (show/hide) setting is now next to the overlay color, in the Style tab in Elementor and in the "Popup box" settings in the Block Editor. The overlay color ("Popup background curtain" is now called "Overlay color") is only shown while the overlay is on.
* Fix: with CSS optimization plugins (e.g. WP-Optimize) popups could appear unstyled, or with the default corners, border and width instead of their own settings. The stylesheet now loads in the page head whenever the page shows a popup, and each popup's own settings no longer depend on the order the styles load in.

= 1.8.0 =
* Block Editor: the editing area now shows the popup as it will look - overlay, box width, padding, corners, background, border, close button, position on screen and the chosen style - and updates live while you change the settings. It can be switched off under ⋮ -> "Show as popup".
* New "Preview popup" button (settings box and the editor's Preview menu): opens your site with the popup shown right away, using the current, unsaved settings and content. Only people who can edit the popup see it.
* Block Editor popups now load the styles of the blocks they use (columns, buttons, ...) themselves, so they look right also on pages that don't load block styles, such as some Elementor pages.

= 1.7.0 =
* Block Editor popups get a "Popup box" section in the settings box: width, padding, corner radius, border on/off, background color and overlay color (Elementor popups already had these in the Style tab).
* A short note links to the Pro add-on's ready-made popup templates (shown only while Pro is not active).
* Any element inside a popup with the CSS class `gsp-close` (for example a "No thanks" button) now closes the popup.

= 1.6.1 =
* Fixed "Use the popup's own setting" showing as "Use the popup&#039;s own setting" in the "Simple Popup" Elementor widget fields.
* The shortcode in the popups list is no longer cut off.
* Fixed the settings box adding a horizontal scrollbar to the Block Editor sidebar (caused by the hidden help tooltips).
* Removed the unused popup "Categories" (admin menu, list column and editor panel). Existing category terms are left untouched and are removed when the plugin is deleted.

= 1.6.0 =
**Positioning**
* New "Position mode" setting: "Fixed" keeps the popup on screen at one of 9 positions (center, top, bottom, left, right, top left, top right, bottom left, bottom right); "Absolute" opens it where the visitor currently is on the page (center, left or right) and lets it scroll away with the page.
* Offsets from the screen edges, shown only for the edges the chosen position uses (default: 20px).
* On phones, side and corner popups use (almost) the full screen width and large offsets are reduced, so the popup always fits.
* The default position is now the true center of the screen (it used to sit 15% from the top).

**Overlay**
* New "Overlay" setting: hide the dark overlay to let visitors keep using the page while the popup is open.

**Scrolling**
* Long popups now scroll inside the popup box with a thin, minimal scrollbar, instead of the browser's default one.

**Styles**
* Dark Mode preset: headings and Elementor text are now readable (light) instead of keeping the theme's dark colors.

**Other**
* The "Popup position" setting that chooses where a popup appears is renamed to "Show on" ("Only where placed" / "Every page"). Existing settings are kept.
* Note for custom styles: popup content is now wrapped in a `.gsp-body` element, which holds the padding and the scrollbar.

= 1.5.0 =
**Content rendering**
* Block Editor popups now render like regular post content: shortcodes (e.g. contact forms), blocks and embeds work inside popups.
* Elementor popups no longer lose forms, inputs, iframes or SVGs.

**Elementor**
* Fixed popup settings showing one value in the Elementor panel while a different value was actually used (Show popup, Splash close, Close button, Delay). The values shown in the panel are now the real defaults.
* Fixed resetting a field back to its default in the Elementor panel (e.g. clearing a color or offset) leaving the old value in place.

**Classic editor**
* Fixed "Popup splash close: No" being shown as "Yes" again after saving.
* Fixed the close button border radius field showing an invalid value after saving.

**Accessibility**
* The popup is now announced as a dialog, the close button is a real button, Escape closes the popup, and keyboard focus moves into the popup and back when it closes.

**Front end**
* The popup's stylesheet and script are only loaded on pages that actually display a popup.
* The popup now fits small screens (max width/height with scrolling) and appears above sticky headers.
* All popup CSS is now scoped to the popup, so it can no longer affect theme elements with generic class names.
* No inline `<script>` tags anymore; popup settings travel with the popup's markup.

**WordPress.org guidelines and housekeeping**
* Popups are no longer publicly listed: no archive, excluded from search and the XML sitemap, "noindex", and direct visits by non-editors redirect to the home page.
* The admin menu now uses the standard post type menu (the old top-level "Simple Popup" page had no content).
* Removed unused legacy code, including an unused public AJAX endpoint.
* Translations are now loaded on `init`, as required by recent WordPress versions.
* Requires WordPress 6.9 or later.

= 1.4.1 =
* Updated the screenshot descriptions in this readme for accuracy.

= 1.4.0 =
**New: Full close button customization**
* Added a complete style panel for the popup's close button, with a live preview directly inside the Elementor editor while you edit the popup itself.
* Position: choose which side of the popup the close button sits on (left or right), with its own vertical and horizontal offset.
* Font size, with the icon scaling proportionally alongside it when "Icon" is selected.
* Text color and background color, each with independent Normal and Hover states.
* Border type, width, color, and per-corner radius, also with independent Normal and Hover states.
* "Popup settings" in the Elementor panel is now split into a "General" section (behavior: position, show frequency, close button type/text/icon) and a "Close button style" section under the Style tab, so appearance and behavior aren't mixed together in one long list.

**New: Border styling for the popup box**
* Added Border Type, Border Width, Border Color, and Border Radius to the popup's own visual settings (Style tab), matching the same field group as the close button above.

**Bug fixes**
* Fixed a popup embedded directly in a post's own content (via the shortcode or the "Simple Popup" widget) incorrectly showing up on blog listing/archive pages too, not just the post's own page - many themes render full post content (not just an excerpt) in the post list, which was triggering the popup once per post shown there.
* Fixed Elementor page settings that could silently fail to save when changed a second time in the same editing session without reloading the page first (most commonly noticed on the "Show popup" field) - caused by Elementor's editor comparing against a default value that itself shifted between saves; defaults are now fixed instead of computed from existing settings.
* Fixed the close button's text/background color losing their value entirely when set to a color with transparency (an alpha channel) or to one of the site's Global Colors, instead of just a plain hex color.
* Fixed the classic close-button style (plain grey box) and replaced it with a cleaner default: transparent background, black text, 5px corner rounding.

**Removed**
* Removed the "Simple Popup" widget's own width/background/margin/padding override fields. They only duplicated settings that already exist on the popup itself and caused confusion about which one actually took effect; all visual styling for a popup now lives in one place - on the popup - regardless of where it's displayed.

= 1.3.0 =
**Translations**
* The plugin is now fully translation-ready and ships with translations for 16 languages: English, German, Spanish, Polish, French, Dutch, Italian, Portuguese, Ukrainian, Russian, Czech, Bulgarian, Romanian, Greek, Slovenian, and Croatian.
* Fixed translations not loading at all - the loader call was present in the code but had been left disabled.
* Regenerated the translation template (.pot) to include every translatable string added across recent versions; it previously only covered a small, outdated subset.

**Bug fixes**
* Fixed the admin stylesheet and script (admin.css, admin.js) not loading on the popup edit screen due to an incorrect asset URL - the "Simple popup settings" metabox and its interactive fields (the text/icon toggle, the once-per-visitor duration field) could silently fail to work correctly as a result.
* Fixed the same class of incorrect-URL issue for the Elementor canvas preview stylesheet.
* Renamed the post list's "Add Post" button (and related admin labels) to properly say "Add Simple Popup" - they previously fell back to WordPress's generic defaults instead of the plugin's own naming.
* Corrected a wrong shortcode example in this readme's usage instructions ([simple_popup] was never a real shortcode - the correct one is [gazzit-simplepopup]).
* Fixed a handful of small text inconsistencies and a typo across the settings screens.

**Usability**
* Added short help tooltips next to every field in the "Simple popup settings" metabox.
* Added matching field-level descriptions to every control in the Elementor document panel and the "Simple Popup" widget's panel.

= 1.2.0 =
* Added a "Show popup" setting: display it every page load (previous, still default, behavior) or only once per visitor.
* When set to "Once per visitor", a new "Remember for" setting controls how long that's remembered in the visitor's browser: a day, a week, a month (default), a year, or forever.
* Available and synced in both the classic metabox and the Elementor document panel, same as the other popup settings.
* "Once per visitor" is tracked via the visitor's own browser storage - no data is sent to or stored on the server, and clearing browser data or using a different browser/device resets it.

= 1.1.0 =
**Elementor integration**
* Popup document settings (Position, Splash close, Delay, Class) are now available directly in Elementor's document panel, in sync with the classic metabox - whichever editor you last saved with wins, and the other editor's fields update to match.
* The classic "Simple popup settings" metabox is now automatically hidden once a popup has been built with Elementor, to avoid duplicate/confusing controls.
* New "Simple Popup" Elementor widget: insert any existing popup on any page or post by dragging it onto the canvas and picking a popup from a dropdown. Not available while editing a popup itself, to avoid nesting a popup inside itself.
* The widget supports optional per-placement overrides (splash close, delay, class, width, background, background curtain, margin, padding) - leaving a field blank uses the popup's own saved setting; filling it in overrides it for that placement only, without touching the popup's own settings.
* The popup now renders live inside the Elementor editor: it appears when you select the "Simple Popup" widget (in the canvas or the Structure panel), and hides again when you switch to editing a different widget, instead of either staying invisible the whole time or auto-popping up on every editor load.
* Fixed a WP_Styles _doing_it_wrong notice ("dependencies that are not registered: elementor-frontend") that could appear - and silently break the widget's live preview - when editing an Elementor-built popup through the widget.
* Fixed the popup's own CSS occasionally appearing as raw, unstyled text inside the popup when switching which popup is selected in the widget.

**Popup styling**
* Added 5 ready-made popup style presets (Minimal, Rounded Card, Dark Mode, Gradient Accent, Bold Border), selectable from a new "Popup style" dropdown - previously this field existed but wasn't connected to anything.
* Theme developers can add their own custom styles by placing a CSS file in their active theme's /gazzit-simplepopup/popup-styles/ folder; a theme file with the same name as a bundled preset overrides it. An optional `/* Style Name: ... */` header at the top of the file controls its label in the dropdown.
* The close button can now be plain text (customizable) or one of 4 built-in icons, chosen per popup. Developers can add their own icons via the `gazzit_simplepopup_close_icons` filter.
* Popup margin and padding, previously only visible while editing the popup's layout in Elementor, are now actually applied to the popup as it appears on the site.

**Admin experience**
* Redesigned the "Simple popup settings" metabox with clearer field grouping, icons and descriptions, matching native WordPress admin styling.
* Added an "Edit Simple Popups" link in the admin toolbar on any front-end page that's actually displaying one or more popups (via shortcode or site-wide display), linking straight to the correct editor (Elementor or classic) for each one.

**Bug fixes**
* Fixed a JavaScript bug where explicitly turning "Popup splash close" off could still close the popup on splash click, because the string "0" is truthy in JavaScript.
* Fixed a template bug where a message box could be left with an unclosed `<div>`.
* Fixed a template bug that double-printed the "Simple popup" admin page heading.
* Removed a redundant ID-sanitizing call in the popup shortcode handler.
* General code cleanup: removed stray closing PHP tags, redundant database lookups, and tightened output escaping in several templates.
* Reconciled the plugin's version number, which had drifted out of sync between the plugin header (1.0.1) and this readme's Stable tag (1.0.3).

= 1.0.2 =
* Fix template to canvas in Elementor at creating popup.

= 1.0.1 =
* Added plugin icon and official screenshots to repository assets.
* Improved plugin activation hook and initialization checks.
* Enhanced Elementor compatibility and fixed editor preview rendering.

= 1.0.0 =
* Initial release of the GazzIT Simple Popup Everywhere plugin.

== Upgrade Notice ==

= 1.8.1 =
Fixes unstyled popups or wrong corners/borders on sites that combine or minify CSS (e.g. WP-Optimize).

= 1.8.0 =
See your popup as it will look while you edit it in the Block Editor, and preview it on your site before saving.

= 1.7.0 =
Block Editor popups can now set their own width, padding, corner radius, background and overlay color.

= 1.6.1 =
Removes the unused popup Categories and fixes a few small admin display issues.

= 1.6.0 =
New positions (9 fixed, 3 absolute) with offsets, an optional overlay, and a minimal scrollbar inside the popup. Popups are now centered on screen by default.

= 1.5.0 =
Shortcodes, forms and embeds now work inside popups, plus accessibility, mobile and Elementor settings fixes. Requires WordPress 6.9+.
