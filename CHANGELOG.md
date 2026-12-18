# Changelog

All notable changes to `masilia/ibexa-consent` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

## [1.1.0] - 2026-12-19

### Changed
- The limitation **Site** of a role (its type, its mapper in the role editor, its label and the block that shows its value) is now the one of `masilia/ibexa-sites` 1.1, shared with the other packages that limit a policy to some sites. Ibexa keeps one limitation type per name, and two packages registering `Site` would have broken each other's checks. Requires `masilia/ibexa-sites` `^1.1`. Nothing changes for the roles: the limitation has the same name and the same values. The CI uses `masilia/ibexa-dev-tools` 1.0.7 and ignores the ten advisories of `api-platform/core` 4.1 that `ibexa/rest` pins.
- The check of a site passes `Masilia\Contracts\IbexaSites\SiteResource`.

### Deprecated
- `Masilia\Contracts\IbexaConsent\SiteResource`: use the class of `masilia/ibexa-sites`. The limitation checks that one only.

## [1.0.0] - 2026-12-06

First stable version. What a project can rely on, and what the next 1.x keep: the contracts (`src/contracts`), the configuration, the console commands (`masilia:consent:*`), the routes, the policies, the Twig function `masilia_consent()`, the assistant capabilities (`consent.*`) and the data of the banner that the theme reads. The classes of `src/lib` and `src/bundle` are `@internal`. See [UPGRADE.md](UPGRADE.md) to move from 0.2.

### Changed
- Requires `masilia/ibexa-admin-kit` `^1.0` (it was `^0.2`), `masilia/ibexa-sites` `^1.0` (it was `^0.3`) and PHP `^8.3` (it was `>=8.3`, which also allowed PHP 9). Update them together: `composer update masilia/ibexa-consent masilia/ibexa-sites masilia/ibexa-admin-kit`, then rebuild the admin (`php bin/console ibexa:encore:compile`) and hard-reload the page. The admin scripts import the kit from its entry points; nothing changes on the page.
- The classes of the library (`src/lib`) and of the bundle (`src/bundle`) are marked `@internal`, with the exception of the bundle class: what a project can rely on is the contracts, the configuration, the console commands, the routes and the Twig functions, as it always was. Nothing changes at run time.
- The code is formatted by PHP CS Fixer and refactored by Rector with the presets of `masilia/ibexa-dev-tools` 1.0 (`@Symfony`, PHP 8.3, typed constants, attributes of Symfony), PHPStan runs at level 8 with the strict rules (the policy document has a real type: `PolicyDocuments`, `Document`, `Category`…) and refuses an import of a class of another Masilia package (a package uses another through its contracts). The tools come from Packagist (no `repositories` entry is left), the shared workflows are pinned to a tag, the tests of the admin scripts run against the kit that Composer resolves (not a clone of it), the imports of the kit are checked, and the comparison with the previous version (`roave/backward-compatibility-check`) now stops a release that breaks the API without saying so.

### Fixed
- The tests of the consent page declare `symfony/twig-bridge` `^7.4` (development dependency): under `--prefer-lowest` Composer picked 6.4.0, which does not work with a current Twig.

## [0.2.0] - 2026-11-26

The assistant of `masilia/ibexa-ai` can handle the cookie policies. Additive: nothing changes for a project that does not install `masilia/ibexa-ai`.

### Added
- With `masilia/ibexa-ai` installed, the assistant of the admin handles the cookie policy of a site, through nine capabilities of the domain `consent`: `consent.sites`, `consent.describe`, `consent.catalogue`, `consent.check`, `consent.stats` (read), `consent.create`, `consent.edit`, `consent.publish` (write, with an approval card) and `consent.discard` (destructive). The roles of the user decide, with the policy `masilia_consent` and its **Site** limitation, as in the admin. `consent.edit` takes a list of operations that follow the rules of the editor of the admin; nothing is kept when one is wrong. Nothing to configure: they are loaded only when `masilia/ibexa-ai` is installed.
- A skill for the assistant (`Masilia\IbexaConsent\Skill\ConsentSkill`): the order of the steps, never to invent an id of measure, texts in every language of the site, to ask before a publication that asks every visitor again.
- Steps for `masilia:ai:os:selftest`: the policy of a throwaway site is created, edited, checked, published and given up, and what must be refused is; the site and its policy are deleted at the end.

### Changed
- `Masilia\IbexaConsent\Persistence\PolicyWriter` (internal, in `src/lib`: not a contract) has a new method, `delete(string $site)`, which removes everything kept for a site (used by the selftest). A project that implements the interface itself must add it.
- `masilia/ibexa-ai` (`^3.0`) is a `require-dev` and a `suggest` dependency: it is optional.

## [0.1.0] - 2026-11-26

First release: the cookie consent of the front sites of Ibexa 5, one policy per site of the `masilia/ibexa-sites` registry.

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
- Admin: the first tab, **Banner and panel**, replaces the Banner and Style tabs. It draws the banner, the panel and the button that is left after the choice from the policy being edited, in a frame with the stylesheet of the real front build, at a desktop or a phone width. A text is edited by clicking it in the preview; the settings (position, layout, theme, accent colour with a picker and a contrast warning, emphasis, reopen button, cookie) open in a window and apply to the preview as they are set. The components of the banner are the ones of the visitor (`renderText` draws a text; the default draws it as it is), the catalogue gives the storage keys and the details of the cookies for the panel, and the text of the buttons is now readable on any accent colour (`--mc-accent-fg`).
- Admin: the category badge leads the name of a service, a badge is as wide as its text, and the Show / Hide buttons of the sections are translated.
- Admin preview: the errors of a category are shown where the server's validator reports them, a text that is needed and empty is framed, the editor opens above a text when there is no room below it, the focus returns to the text that was clicked and to the Settings button, the colour is checked twice (the text of the buttons on it, and it against the background), and the texts of the preview have an accessible name.
- Admin: in the services list and in the window that adds a service, the category badge comes after the name and what the service sets is in an information tooltip (hover, and keyboard focus in the window) instead of a line of grey text.
- Front: the header, the tabs and the footer of the preferences panel are no longer squeezed on a short window (the content scrolls instead).
- Admin: the badge of a category has a colour of its own (necessary, analytics, preferences and marketing each have one; a category the editor makes keeps the same colour), in the services list, the cookies list and the window that adds a service; the category filters of that window are buttons (outlined when not selected) that say which one is pressed.
- Import: after a file is imported, the settings it brings from the environment it was written in (the id of a measure, a script address) are listed to be checked before publishing: in a notice of the editor until the policy is published, and in the output of `masilia:consent:import`. Nothing about publishing changes: an import still publishes only with `--publish`.
- Admin: Preview, Export, Import, Discard changes, Save and Publish are in the context menu of the admin (the `ibexa-context-menu` under `.ibexa-content-menu-wrapper`, where the pages of the admin put their actions) instead of the header of the policy. Preview is a split button, as the admin's "Save and close": the button opens the draft on the site of the language being edited, the chevron opens the list of the languages of the site, each a link to the draft on the site of that language (a new tab); with one language it is one plain button. The state of the policy (published version, unpublished changes) is a badge beside the name of the site.
- Admin: the pages are built on the components and the page template of `masilia/ibexa-admin-kit` (alerts, link buttons, the context menu and its split button, popovers, the colour and segmented fields, the information tooltip is the admin's own, the page skeleton): nothing of Ibexa's markup is written here any more (the three small fields of the actions of a header, a row and the catalogue use the admin's small input: a little smaller than before; the first breadcrumb is the admin's own "Admin"). The language code beside an address is a `CapsTag`. It needs `masilia/ibexa-admin-kit` `^0.2`.
- Admin, list of the policies: no separate Languages column; the language of each address is a badge beside it, in the Fronts column.
- **Behaviour change.** Admin > Cookie manager is now a list of the cookie policies of the sites the roles of the user let him see (name, where it is served, languages, status: no policy / draft / published / changes not published, services, date), with a search and a status filter; a line opens the editor of the site at `/consent/<site>`, and a site without a policy gets one from the list. The editor has no site dropdown any more and links back to the list. A site without a front siteaccess is marked, in the list and in its editor, as served nowhere.
- **Behaviour change.** The roles alone decide what a user reaches (`masilia_consent/view|manage`, limitation "Site"): the rule "the current admin siteaccess must be an admin of the site" is gone. A role **without** the "Site" limitation now reaches every site of the registry from any admin; give the limitation to keep an editor to his own site. `SiteScope` takes no admin siteaccess, and `SiteNotAllowed::for()` takes the function instead of the admin.
- Fix: adding the policy Cookie consent / View or Manage to a role failed with "policyMap configuration is referring to a non-existent identifier": the limitations of a function in `policies.yaml` are a list (`view: [Site]`), not a map. A test now reads the policy through Ibexa's own policy map builder.
- Admin: the list of the policies sits in the container of the admin pages (`ibexa-container`).
- Fix: the page of a role that holds the Cookie consent policy failed with "Could not find a block for Site: ibexa_limitation_site_value": the bundle now ships that block (the names of the sites) and declares it in `limitation_value_templates`.
- `manage` includes `view`: a role with `masilia_consent/manage` and no `view` now gets the "Cookies" menu entry, the list and the editor of the sites it manages (before, it saw nothing). `IbexaSitePermissions::can('view')` also accepts `manage` on that site; the new `ConsentAccess::mayEnter()` decides the menu entry, the pages and the API.
- Menu: an editor without the policy `setup/administrate` has no Admin group (Ibexa removes it), so the "Cookies" entry never showed for him. For such a user it is now a first-level entry of the sidebar, right after "Content" (added after Ibexa's rule has run); for those who see the Admin group it stays under Admin.
- The menu entry and the title of the page (heading, breadcrumb and browser tab) are **Cookie manager** ("Gestionnaire de cookies" in French). The heading of the list stays "Cookie policies".
- Fix: the Statistics tab showed no data even though choices were recorded. Reading the counts through the ORM failed (a date cannot be part of the identifier of a managed entity: "DateTimeImmutable could not be converted to string") and the tab showed that failure as "no data". The counts are now read with a plain query (tested against a real SQLite database), and the Statistics and Log tabs show the error when their call fails instead of an empty tab.

[Unreleased]: https://github.com/MasiliaLabs/ibexa-consent/compare/1.1.0...HEAD
[1.1.0]: https://github.com/MasiliaLabs/ibexa-consent/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/MasiliaLabs/ibexa-consent/compare/0.2.0...1.0.0
[0.2.0]: https://github.com/MasiliaLabs/ibexa-consent/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/MasiliaLabs/ibexa-consent/releases/tag/0.1.0
