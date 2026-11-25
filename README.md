# masilia/ibexa-consent

Cookie consent for the front sites of Ibexa 5. One policy per site of the `masilia/ibexa-sites` registry, texts in the language of the siteaccess, scripts of other packages held back until the visitor accepts their category, a banner and a preferences panel (React) that a theme can restyle.

An editor manages only the sites of the admin siteaccess he works in (`/consent` page of the admin, role policy `masilia_consent`).

## Install

```bash
composer require masilia/ibexa-consent
php bin/console doctrine:migrations:migrate
php bin/console masilia:consent:init <site identifier>   # default policy, as a draft: 4 categories, texts in en/fr/ar
```

Register the bundle and import its routes (`@MasiliaIbexaConsentBundle/Resources/config/routes.yaml`). Publish the policy from the **Cookies** page of the admin.

## Front office

The banner is a small standalone app (TypeScript, the React API on Preact: about 15 kB gzip with its styles). It reads its configuration
by API (`GET /masilia/consent/config`, cacheable, language of the siteaccess) and keeps the visitor's choice in a cookie of the browser, so
the HTML of a page is the same for every visitor and Varnish can keep it.

**1. Build it** with the Encore of the host. The package gives a build of its own, named `consent` (one JavaScript and one CSS file, no
shared runtime chunk). In the `webpack.config.js` of the host, after the config of the project:

```js
const consentConfig = require('./vendor/masilia/ibexa-consent/src/bundle/Resources/encore/consent.config.js');
module.exports = [ibexaConfig, ...customConfigs, projectConfig, consentConfig(Encore)];
```

```bash
yarn add preact          # optional: the banner is built with Preact when it is there (~15 kB gzip), with the React of the host otherwise (~45 kB)
yarn encore dev          # or production
```

The bundle declares the Symfony side itself (the build `consent` of `webpack_encore`): nothing to write in `config/packages/`.

**2. Print it** with one call in the layout of each front theme:

```twig
{{ masilia_consent() }}
```

It prints the preload of the configuration, the stylesheet and the script of the banner (`<script defer data-masilia-consent data-api="…">`,
which mounts the app by itself), and the services the editor switched on, held back. Nothing is printed for a site without a published
policy, and if the configuration cannot be read nothing is shown and everything stays held.

Outside Twig: `MasiliaConsent.mount({ api: '/masilia/consent/config' })`, `MasiliaConsent.mount({ config })` with a configuration you give,
and the function it returns takes the app away again.

### Holding the scripts of other packages

A package that sets cookies never prints its script: it implements `Masilia\Contracts\IbexaConsent\ConsentServiceProvider` (tag `masilia.consent.service` by autoconfiguration, shown in the catalogue of the admin) or calls the gate:

```twig
{{ masilia_consent_script('ga4', {id: 'G-XXXXXXXXXX'}) }}
{{ masilia_consent_iframe('https://www.youtube.com/embed/ID', 'marketing', {title: 'Video'}) }}
{{ masilia_consent_link('Cookies') }}   {# reopens the panel #}
```

Held scripts are `type="text/plain"` and run, without reloading the page, once their category is accepted. Withdrawing a consent removes the cookies of the service and reloads the page (a script that already ran cannot be taken back); accepting never reloads. Google Consent Mode v2 is set to denied until the visitor decides.

In the browser: `window.masiliaConsent.has('analytics')`, `.choices()`, `.open()`, and the event `masilia:consent`.

### Theming

Every colour and measure is a CSS variable on `.masilia-consent`:

```css
.masilia-consent { --mc-accent: #b00020; --mc-radius: 0; --mc-font: "Inter", sans-serif; }
```

The policy sets `position` (bottom, bottom-left, bottom-right, top), `layout` (card, bar), `theme` (light, dark, auto) and an accent colour from the admin.

## Tests

```bash
vendor/bin/phpunit && vendor/bin/phpstan analyse   # PHP
npm ci && npm run typecheck && npm test            # the banner: types, logic, and the page as jsdom runs it with the real bundle
( cd src/bundle/Resources/public/admin && node --experimental-strip-types --import ./test-hooks/register.mjs --test consent/*.test.ts )
```
