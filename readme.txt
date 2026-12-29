=== CR Gig Calendar ===
Contributors: christian-ries
Tags: calendar, gigs, events
Requires PHP: 8.3
Stable tag: 0.4.3
Requires at least: 6.2
Tested up to: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight calendar for musicians, bands, venues and concert organisers, with migration from MF Gig Calendar.

== Description ==

CR Gig Calendar is an independent project by Christian Ries (CR). It supports migration from MF Gig Calendar by Matthew Fries and is not affiliated with or endorsed by that project or its author. Manage concerts and other events using a dedicated database table, with text and table views, archives, search, event details, calendar exports and RSS. Administrators and editors can manage events.

== Installation ==

1. Back up your WordPress database.
2. Install and activate CR Gig Calendar.
3. Open CR Gig Calendar as an administrator. Choose to import MF Gig Calendar events or start with an empty calendar.
4. If migrating, compare the events before deactivating MF Gig Calendar. The original table is not modified and changes are not synchronised.
5. Keep existing [mfgigcal] shortcodes and widgets, or publish a page containing [crgigcal_list] for native views.
6. Review CR Gig Calendar > Settings and select the primary calendar page if necessary.

Activation does not create a table. Setup verifies imported fields before publishing the new table. Existing destination tables are never overwritten. Deactivation and uninstall preserve event data.

== Shortcodes ==

* [mfgigcal] — legacy renderer when MF Gig Calendar is inactive.
* [crgigcal_legacy] — test legacy rendering while MF Gig Calendar remains active.
* [crgigcal_list] — text or table view, archives and search through an internal menu.
* [crgigcal_archive year="2026"] — archive for the specified year.
* [crgigcal_event id="123"] — individual event details.

Legacy parameters include id, date, range, days, limit, offset, sort, link and details. The title parameter is accepted but unused. Native list supports view and details_url. The original widget settings are retained. The calendar URL can be inherited from MF Gig Calendar settings. Native and legacy RSS feeds are available at ?feed=crgigcal and ?feed=mfgigcal.

== Venue conventions ==

First line: venue name. Last line: postal code and town where applicable. HTML links are supported.

== Extension hooks ==

The crgigcal_event_actions action receives the event row object inside the event detail action box. Callbacks may echo HTML permitted in WordPress post content. PDF generation is not included. The crgigcal_legacy_widget_event_url filter receives the widget event base URL and can customise the event details destination.

Navigation extension: crgigcal_navigation_links filters an array of extra links, each with url and label keys. Additional arguments: calendar base URL, view, archive flag and detail flag. Links are escaped by the calendar.

== Calendar page settings ==

A single published public page containing [crgigcal_list] is detected automatically. If multiple pages exist, select the primary page under CR Gig Calendar > Settings. Existing legacy widget URLs retain precedence. No pages are created or modified.

General settings control the default upcoming view, available navigation items and event details footer. At least one upcoming view must remain enabled. Disabled native archive and search requests fall back to upcoming events; legacy shortcodes and individual event links remain available. Navigation settings are not access controls. Copyright notice is plain text. RSS dates default to ISO; European and American formats are also available.

== Languages ==

British English source strings and bundled German and French translations.

== Frequently Asked Questions ==

= Does migration delete the original events? =

No. The original table remains independent. Back up before migration.

= Can I use the plugin without MF Gig Calendar? =

Yes. Choose the empty calendar setup option.

== Changelog ==

= 0.4.3 =
* Restrict iCalendar downloads and Google Calendar links to public events.
* Automatically hide calendar export links for private and corporate events.

= 0.4.2 =

* Added an independent event-type filter (all, public, private, corporate) to the administration event list.
* Uses the existing event markers in event titles, venues or details, with corporate markers taking precedence and unmarked events classified as public. Private and corporate events can use the same venue.
* Existing event records, public calendar views and other administration filters are unchanged.

= 0.4.1 =

* Positioned venue labels immediately after their corresponding bars.

= 0.4.0 =

* Added optional native event and venue statistics.
* Added configurable reporting start year and organisation name.
* Integrated statistics into the existing calendar navigation.

= 0.3.2 =

* Enqueue administration styles and scripts using WordPress APIs.
* Escape rendered event titles and sanitise generated rich event and extension content.
* Clarify independent project status and improve readme formatting.

= 0.3.1 =

* Rename the replacement widget to CR Gig Calendar while preserving its original widget ID and settings.
* Update the widget description and translations.

= 0.3.0 =

* Rename the native Mobile view to Text view, including internal identifiers.
* Bundle reviewed German and French translations.
* Translate setup and error messages.
* Include configurable native navigation and ISO-first RSS date settings.

= 0.3.0-RC3 =

* Configure available native calendar views; disabled archive and search requests fall back to upcoming events.
* Order RSS formats ISO, European, American.

= 0.3.0-RC2 =

* Hide Add new event until calendar initialisation succeeds.
* Default RSS event dates to ISO, retaining explicitly saved CR Gig Calendar preferences.
* Use DD-MM-YYYY for European RSS event dates.

= 0.3.0-RC1 =

* Update installation and shortcode documentation.
* Remove site-specific widget URL override; retain extension filter.
* Add translation template.

= 0.3.0-beta.2 =

* Use explicit prepared legacy queries for each date filter and sort order.
* Sanitise administration request method and page inputs.
* Document the trusted WordPress charset used in schema creation.

= 0.3.0-beta.1 =

* Initial audit corrections for SQL identifiers, output escaping and translation strings.

= 0.3.0-alpha.14 =

* Add RSS 2.0 feeds, legacy feed routes and RSS settings.

= 0.3.0-alpha.13 =

* Show identical start and end dates only once in the administration event list.

= 0.3.0-alpha.12 =

* Use normal font weight for individual settings labels.

= 0.3.0-alpha.11 =

* Group event footer information under a separate settings heading.

= 0.3.0-alpha.10 =

* Rename the first administration submenu to Events.
* Add default upcoming view and optional event footer settings.

= 0.3.0-alpha.9 =

* Detect the primary calendar page and add settings interface.

= 0.3.0-alpha.8 =

* Reduce spacing above publication information.

= 0.3.0-alpha.7 =

* Add event actions extension hook and remove redundant back link.

= 0.3.0-alpha.6 =

* Restore event details heading, calendar submenu and normal-weight date.

= 0.3.0-alpha.5 =

* Restore calendar action box and publication separator using scoped neutral styling.
* Fix namespaced calendar line-folding callback.

= 0.3.0-alpha.4 =

* Render native event details with WordPress content filters and calendar exports.

= 0.3.0-alpha.3 =

* Integrate whole-word title and details search into the Events submenu.

= 0.3.0-alpha.2 =

* Add native responsive calendar, archive and basic event detail shortcodes.
* Preserve legacy functionality and database schema.

= 0.2.6 =

* Apply the yellow warning button to Delete in the event overview.

= 0.2.5 =

* Separate editor actions into save, duplicate/cancel and delete groups.

= 0.2.4 =

* Reorder editor actions, restrict field widths to event inputs, format plain-line venues while preserving existing block markup, and correct the legacy widget venue field.

= 0.2.3 =

* Restore original calendar markup and stylesheet; add legacy widget takeover.

= 0.2.2 =

* Separate time and venue into block elements, preserve venue line breaks and scope legacy styles.

= 0.2.1 =

* Align editor actions and distinguish Delete with a yellow warning button.

= 0.2.0 =

* Preliminary legacy shortcode renderer and isolated test navigation.

= 0.1.6 =

* Limit the event editing form to 900px while retaining responsive layout.

= 0.1.5 =

* Limit venue editor width to 640px on wide screens.

= 0.1.4 =

* Limit date and time column width and increase spacing before venue.

= 0.1.3 =

* Align venue label with editor tabs and editor border with start date.

= 0.1.2 =

* Larger event title and compact venue editor alignment.

= 0.1.1 =

* Administrator-confirmed setup, verified migration and independent coexistence.

= 0.1.0 =

* Initial administrative development release.

== Acknowledgements ==

Thanks to Matthew Fries, creator of MF Gig Calendar, for the inspiration and original database foundation.
