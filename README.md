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

The banner is React, started from the Twig of `masilia_consent()` and built by the Encore of the host (React preset in classic runtime, `react` and `react-dom` 19):

```js
// webpack.config.js, front config
const consent = require('./vendor/masilia/ibexa-consent/src/bundle/Resources/encore/masilia.config.js');
consent.addEntry(Encore, 'masilia-consent');   // before getWebpackConfig()
// ... const config = Encore.getWebpackConfig();
consent.patchConfig(config);                   // after it (resolves react from the host when the package is linked)
```

```twig
{# layout of a front theme #}
{{ encore_entry_link_tags('masilia-consent') }}   {# in <head> #}
{{ masilia_consent() }}                           {# before </body>: configuration, held scripts, mount point #}
{{ encore_entry_script_tags('masilia-consent') }}
```

The page is the same for every visitor (the choice is read from the cookie in the browser), so Varnish keeps it.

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

The policy sets `position` (bottom, bottom-left, bottom-right, top), `layout` (card, bar), `theme` (light, dark, auto) and an accent colour from the admin. To change the mount point itself, override `@ibexadesign/masilia_consent/banner.html.twig` in a design.

## Tests

```bash
vendor/bin/phpunit && vendor/bin/phpstan analyse   # PHP
npm test                                           # logic of the front (Node)
( cd src/bundle/Resources/public/admin && node --experimental-strip-types --import ./test-hooks/register.mjs --test consent/*.test.ts )
```
