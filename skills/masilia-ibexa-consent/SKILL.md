---
name: masilia-ibexa-consent
description: Install, configure, integrate and troubleshoot the cookie consent of the front sites of Ibexa 5 with masilia/ibexa-consent (one policy per site of the ibexa-sites registry, banner and panel in the language of the siteaccess, scripts and frames of other packages held back until accepted, Google Consent Mode, statistics, export/import). Use whenever the user talks about cookies, a cookie banner or panel, consent, GDPR/RGPD on the front office, Google Analytics / Tag Manager / Matomo / Meta Pixel / Hotjar / LinkedIn or a YouTube/Vimeo/Google Maps embed that must wait for consent, `masilia:consent:*` commands, `masilia_consent()` in Twig, a ConsentServiceProvider, or masilia/ibexa-consent, even without the package name.
---

# masilia/ibexa-consent

One policy **per site** of the `masilia/ibexa-sites` registry (categories, texts per language, services, cookies, style). Admin > Cookie manager is a **list** of the policies of the sites the user may see (open one to edit it); what the user reaches is decided by his roles only (policy `masilia_consent/view|manage`, limitation **Site**; `manage` includes `view`; no limitation = every site, from any admin). The banner is a small standalone TypeScript app (Preact: ~15 kB gzip) that reads its configuration by API and keeps the choice in a cookie of the browser, so pages stay identical for every visitor and Varnish keeps them.

## Install
`composer require masilia/ibexa-consent`; enable `MasiliaIbexaConsentBundle`; import `@MasiliaIbexaConsentBundle/Resources/config/routes.yaml`; `doctrine:migrations:migrate`; `yarn add preact` (optional: ~45 kB with React otherwise); in `webpack.config.js` after the project config: `module.exports = [ibexaConfig, ...customConfigs, projectConfig, require('./vendor/masilia/ibexa-consent/src/bundle/Resources/encore/consent.config.js')(Encore)];`; `yarn encore dev|production`; put `{{ masilia_consent() }}` in the layout of each front theme (it prints the style, the script and the held services); give a role `masilia_consent/view` and `/manage` (the policy has a **Site** limitation); `masilia:consent:init <site>` then edit in the admin (Admin > **Cookies**) and **Publish**. Inside DDEV prefix with `ddev exec`.

## Everyday work
- Edit the working copy freely; nothing changes on the site until **Publish** (it freezes a snapshot and raises the version: every visitor is asked again). "Unpublished changes" shows when the copy moved; **Discard changes** goes back to what is live; **Preview (en/fr…)** opens the draft on the site for an editor who is logged in.
- Publishing is refused while a language of the site lacks its texts (title, text, accept, reject, and each category name). Languages come from the site, never typed.
- Services: Admin > Cookie manager > Services > Add (catalogue with search): Google Analytics 4, Tag Manager, Matomo, Meta Pixel, Hotjar, LinkedIn Insight, YouTube, Vimeo, Google Maps and **Custom script** (an https address, several allowed, each named). A cookie of the project itself is declared in the Cookies tab.
- Move a policy between environments: `masilia:consent:export <site> [file]`, `masilia:consent:import <file> --site=<id> [--publish]` (the same as the Export / Import buttons). What an editor wrote in dev reaches prod this way; service settings (an analytics id) may need changing on the target.
- Admin first tab **Banner and panel**: a preview of the banner / panel / reopen button (frame with the real front stylesheet; needs `yarn encore dev`); click a text to edit it in place, the **Settings** button opens position, layout, theme, accent colour (picker), emphasis, reopen and cookie, applied to the preview as they are set; all texts remain in a form folded under the preview. Still needs Save then Publish.
- Statistics tab: choices per category and per day (counts only). `masilia:consent:purge-log [--days=N]` removes old log entries.
- Config (`masilia_ibexa_consent`): `cookie.name`, `cookie.retention_days` (defaults of a new policy), `log.enabled`, `log.retention_days`, `log.anonymize_ip`.

## Integrating
- A package that sets cookies implements `Masilia\Contracts\IbexaConsent\ConsentServiceProvider` (`definition()`: identifier, label, category, cookies, requiredSettings, details, storage, multiple; `script()` returns a `ScriptSpec` or `null`); it never prints its script.
- Hold back markup: `{{ masilia_consent_script('ga4', {id}) }}`, `{{ masilia_consent_iframe(url, 'marketing', attrs) }}`, `{% apply masilia_consent_hold('marketing') %}…{% endapply %}`, or attributes `data-consent-category` + `data-consent-src` (img, video source, iframe) / `data-consent-href` (stylesheet).
- Read the consent: browser `window.masiliaConsent.has()/choices()/open()/onChange(cb, {immediate})` and the event `masilia:consent`; PHP `ConsentReader` (a page that depends on it is no longer cacheable) and the event `ConsentRecorded`.
- Style: CSS variables `--mc-*` on `.masilia-consent`; the policy sets position, layout, theme, accent, reject/accept emphasis, reopen button.

## Rules
- Fail closed: no published policy, a failed fetch or a missing build means no banner **and everything stays held**.
- Withdrawing a category removes its cookies and storage keys and reloads (a script that ran cannot be taken back); accepting never reloads.
- "Reject" is as visible as "Accept" by default (`emphasis: equal`). A required category (`necessary`) is always on.
- Never type passwords or API keys on the user's behalf.

## Troubleshooting
- Preview says "banner is not built": `public/build/consent/entrypoints.json` missing, run `yarn encore dev` (the page loads the stylesheet of that build).
- No banner: `curl <site>/masilia/consent/config` (404 = not published or an admin siteaccess); `public/build/consent/entrypoints.json` missing = run Encore; `{{ masilia_consent() }}` missing in the layout.
- Stale text after publishing: the configuration is cached `s-maxage=300` and `max-age=60`; the pages that print held services are cached by Varnish too.
- `The "…/views/themes/standard" directory does not exist` after an update: delete the non-debug container files `var/cache/<env>/App_Kernel<Env>Container.php*`.
- No "Cookie manager" entry in the menu: the user has neither `masilia_consent/view` nor `/manage`. The Admin group itself disappears for a user without `setup/administrate` (Ibexa's MenuPermissionsListener): such an editor gets "Cookie manager" as a first-level entry after "Content" instead. `setup/administrate` is only a menu switch (the Admin group and the Languages entry): it opens no page by itself, each page has its own policy (`role/read`, `section/view`, `setup/system_info`, `masilia_consent/view|manage`…), so it is not needed for Cookies. Role cannot see a site in the list: the policies `masilia_consent/view` and `/manage` are limited to other sites ("Site" limitation), or the role has no `masilia_consent` policy. `/consent/<site>` answers 403 for a site the roles do not allow and 404 for one that is not in the registry. A site without a front siteaccess is listed with a warning: nothing is shown to visitors until one is added (Admin > Sites).
- Tests: `vendor/bin/phpunit`, `phpstan`, `npm ci && npm run typecheck && npm test` (jsdom runs the real bundle).
