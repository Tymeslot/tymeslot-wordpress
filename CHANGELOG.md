# Changelog

All notable changes to the Tymeslot for WordPress plugin are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/), and the
project adheres to [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-02

### Added
- Booking pages and meeting types: `page` and `type` shortcode attributes,
  and matching fields in the block sidebar and the embed generator. Each is
  validated as one slug segment; an invalid one renders nothing rather than
  a different page.
- Paper and Folio themes.
- Accent colour (`data-primary-color` / `primaryColor`), per embed or as a
  site default. Core now applies it on public booking pages.
- Czech, Dutch, Polish, Portuguese and Spanish booking languages.

### Changed
- Snippets match Core's current generator byte for byte: the popup is a
  link to the booking page (no native alert when embed.js is missing),
  `data-meeting-type` and the options' key order follow Core, the popup and
  link labels are in the embed's language, and links carry `locale=`.
- On the live page the popup link keeps WordPress button styling
  (`wp-element-button`).
- Usernames are validated at Core's length, 3 to 30 characters.
- Block controls opt into the 40px default size.
- Tested up to WordPress 7.2.

### Fixed
- The settings screen's wordmark: it was inlined through a kses allow-list
  that stripped its positioning and gradients; it is now an `<img>`.
- Uninstall on multisite now covers networks of more than 100 sites.

## [1.0.0] - 2026-06-23

### Added
- Tymeslot Booking Gutenberg block with inline, popup, floating-button, and
  direct-link modes.
- `[tymeslot]` shortcode with `username`, `mode`, `theme`, `locale`,
  `layout`, `height`, `width`, and `label` attributes.
- Branded admin screen with a Setup tab, a live embed generator (server-rendered
  preview + copy-to-clipboard), and a Help tab.
- Live embedding check: a browser-side probe loads the real booking page in
  the Setup tab and reports whether this site’s domain is allow-listed.
- Embed guard: when a booking page can’t be embedded (the domain isn’t
  allow-listed), the front end shows a clear message in place of the booker
  instead of letting the Tymeslot homepage render inside the page — with an
  actionable hint for logged-in administrators. Covers inline, popup, and
  floating modes.
- Support for self-hosted Tymeslot instances via a configurable instance URL.
- Theme (Quill, Rhythm), layout, language, height, and width
  options, with site-wide defaults.
- Snippet engine verified byte-identical to the Tymeslot Core dashboard
  generator.
