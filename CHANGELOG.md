# Changelog

All notable changes to `masilia/ibexa-consent` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

### Added
- Cookie consent for the front sites of Ibexa 5: one policy per site of the `masilia/ibexa-sites` registry, edited in the admin by the people who manage that site only (role policy `masilia_consent`).
- Texts in the language of the siteaccess (the languages of the site), categories, services and cookies per site, a banner and a preferences panel with a table of the cookies of each category, light, dark or automatic theme and an accent colour.
- Scripts and frames of other packages held back until the visitor accepts their category, released without reloading the page; Google Consent Mode v2.
- A contract for packages that set cookies (`Masilia\Contracts\IbexaConsent\ConsentServiceProvider`), provided for Google Analytics 4, Google Tag Manager, Matomo, Meta Pixel, Hotjar, LinkedIn Insight, YouTube, Vimeo and Google Maps, each cookie explained in English, French and Arabic. A provider may have no script (frames and cookies only), may declare `localStorage` / `sessionStorage` keys, and may be added several times to a site.
- Bundle configuration `masilia_ibexa_consent` (cookie name and lifetime of a new policy, log on or off, its retention and the truncation of the IP address).
- A "Site" limitation for the policies `masilia_consent/view` and `masilia_consent/manage`: a role gives access to some sites of the registry only (chosen in the role editor).
- Publication by snapshots: the working copy of a policy is edited freely and nothing changes on the site until it is published; a publication freezes the configuration visitors get (and the document, to take the changes back), raises the version and asks every visitor again. The admin shows "Unpublished changes", can discard them, refuses to publish when a language of the site lacks its texts, and opens a preview of the draft on each language of the site.
- A public, cacheable endpoint `GET /masilia/consent/config` that gives the banner its configuration (the language of the siteaccess, an `ETag`), and `masilia:consent:publish <site>`.
- The log keeps whether the visitor accepted all, rejected all or customized.
- The banner is a standalone TypeScript app, built by a dedicated Encore build named `consent` that the package configures (`Resources/encore/consent.config.js`): one JavaScript and one CSS file, Preact when `preact` is installed. `{{ masilia_consent() }}` is the only call a layout needs.
- A "Custom script" service: the editor adds a script by its https address (no code typed in the admin), as many times as needed, each with its own name.
- For the project and other packages: `{% apply masilia_consent_hold('marketing') %}` and the attributes `data-consent-category` with `data-consent-src` / `data-consent-href` hold back any markup, image, video source or stylesheet; `ConsentReader` (PHP) and `masilia_consent_granted()`; the event `ConsentRecorded`; `window.masiliaConsent.onChange()`; the storage keys of a service are removed on withdrawal.
- Statistics (choices per category and per day, rate of acceptance), kept as counts only; `masilia:consent:export` and `masilia:consent:import` (and buttons in the admin) to move a policy between sites and environments; `masilia:consent:purge-log`.
- Banner: "Reject" and "Accept" are as visible as each other by default (the `emphasis` style option), a link to the policy of privacy (address and label per language), and a small button that reopens the panel once the visitor has chosen (the `reopen` style option).
- Admin: the services are added from a window with a search and a filter by category; a language whose texts are incomplete is marked; leaving the page with unsaved changes asks first.
- The public log endpoint accepts a choice only from the site's own origin and thirty a minute from one address; publishing what is already live changes nothing (visitors are not asked again); the draft preview follows the "Site" limitation of the role; the snapshot cache expires after five minutes; what an editor gives can no longer close a script tag; the statistics cover 30 or 90 days.
- Publishing purges the HTTP cache: the answer of the configuration endpoint and every page that prints the services of the policy carry the tag `masilia-consent-<site>` (`xkey`), which a publication purges through Ibexa's purge client, so Varnish gives the new policy at once.
- Admin: the category badge leads the name of a service, a badge is as wide as its text, and the Show / Hide buttons of the sections are translated.

