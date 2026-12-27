# CR Gig Calendar

A free, lightweight WordPress event calendar for musicians, bands, venues and concert organisers, with built-in migration from MF Gig Calendar.

Developed by Christian Ries, Luxembourg.

- **[Download the latest installable release](https://github.com/christian-ries/cr-gig-calendar/releases/latest)**
- [Project website](https://sounds.lu/crgigcal/)
- [Full documentation](readme.txt)
- [Report an issue](https://github.com/christian-ries/cr-gig-calendar/issues)

## Features

- Upcoming events in responsive text and table views
- Event archives, whole-word search and individual event details
- Event creation, editing and duplication
- Administration filters for public, private and corporate events
- Optional event and venue statistics
- Upcoming-event widget, iCalendar (ICS) export, Google Calendar links and RSS feeds
- Configurable calendar navigation
- English, German and French translations
- Compatibility with MF Gig Calendar shortcodes and widget settings
- Verified migration from MF Gig Calendar or fresh calendar initialisation
- Extension hooks for site-specific functionality

## Installation

Requires WordPress 6.2 or later and PHP 8.3 or later.

1. Back up your WordPress database.
2. Download the named plugin installation ZIP attached to the [latest release](https://github.com/christian-ries/cr-gig-calendar/releases/latest), rather than GitHub's automatically generated source archive.
3. In WordPress, choose Plugins → Add New → Upload Plugin. Upload and activate CR Gig Calendar.
4. Open CR Gig Calendar as an administrator. Choose to import existing MF Gig Calendar events or start with an empty calendar.
5. For a new calendar, publish a page containing `[crgigcal_list]`. Review CR Gig Calendar → Settings.

CR Gig Calendar is distributed independently through GitHub, not the WordPress.org plugin directory. Updates are installed manually using the release ZIP.

## Migrating from MF Gig Calendar

- Leave the original plugin active while importing its events.
- The import verifies the copied event fields. The original table is not modified, and an existing destination table is never overwritten.
- Compare the imported events and review the calendar pages, widget and links before deactivating MF Gig Calendar.
- Existing `[mfgigcal]` pages and widget settings can be retained. Use `[crgigcal_list]` for native calendar views.
- The original and imported tables remain independent; changes are not synchronised.

Take a verified backup and test any site-specific integrations before switching.

CR Gig Calendar is an independent project. It is not affiliated with or endorsed by MF Gig Calendar or its author. Thanks to Matthew Fries, creator of MF Gig Calendar, for the inspiration and original database foundation.

## Documentation

See [readme.txt](readme.txt) for installation instructions, shortcodes, configuration, migration, extension hooks and the changelog.

## Licence

GNU General Public License version 2 or later. See [LICENSE](LICENSE).

## Author

[Christian Ries](https://sounds.lu/cries/), Luxembourg.
