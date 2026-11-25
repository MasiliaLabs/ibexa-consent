<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Twig;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Bundle\IbexaConsent\Cache\ResponseTags;
use Masilia\Bundle\IbexaConsent\Consent\PreviewGate;
use Masilia\Contracts\IbexaConsent\ConsentReader;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\WebpackEncoreBundle\Asset\TagRenderer;
use Symfony\WebpackEncoreBundle\Exception\EntrypointNotFoundException;
use Twig\Extension\RuntimeExtensionInterface;

final class ConsentRuntime implements RuntimeExtensionInterface
{
    /** The entry of the dedicated Encore build of the banner (see Resources/encore/consent.config.js). */
    private const ENTRY = 'masilia-consent';
    private const BUILD = 'consent';

    public function __construct(
        private readonly ConfigBuilder $config,
        private readonly ConsentGate $gate,
        private readonly RequestStack $requests,
        #[Autowire(service: 'webpack_encore.tag_renderer')]
        private readonly TagRenderer $tags,
        private readonly UrlGeneratorInterface $urls,
        private readonly PreviewGate $previews,
        private readonly ResponseTags $cacheTags,
        private readonly ConsentReader $reader,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * What the page needs for the cookie consent, in one call: the services the editor switched on (held back, inert, until their category
     * is accepted), the preload of the configuration, and the stylesheet and script of the banner. Nothing when the site has no published
     * policy. The banner reads its configuration by API, so the page is the same for every visitor.
     */
    public function consent(): string
    {
        $request = $this->requests->getCurrentRequest();
        $siteaccess = $request?->attributes->get('siteaccess');
        if (!$siteaccess instanceof SiteAccess) {
            return '';
        }
        // An editor who opens the site with ?masilia-consent-preview sees the draft (nothing is stored, nothing is logged).
        $preview = $request->query->has('masilia-consent-preview') && $this->previews->allowed($siteaccess->name);
        if (($preview ? $this->config->draft($siteaccess->name) : $this->config->build($siteaccess->name)) === null) {
            return '';
        }

        // The page prints what the published policy holds back: publishing purges it (see CachePurger). A preview is private, never cached.
        if (!$preview) {
            $site = $this->config->site($siteaccess->name);
            if ($site !== null) {
                $this->cacheTags->tagSite($site->identifier);
            }
        }

        $api = $this->urls->generate('masilia.ibexa_consent.config', $preview ? ['preview' => 1] : []);
        $held = '';
        foreach ($this->config->services($siteaccess->name, $preview) as $service) {
            try {
                $held .= $this->gate->script($service['service'], $service['settings'], $service['category']);
            } catch (\InvalidArgumentException) {
                // a setting that is not valid any more must not break the page: the service is simply not loaded
            }
        }

        try {
            $assets = $this->tags->renderWebpackLinkTags(self::ENTRY, null, self::BUILD)
                . $this->tags->renderWebpackScriptTags(self::ENTRY, null, self::BUILD, ['data-masilia-consent' => '', 'data-api' => $api]);
        } catch (EntrypointNotFoundException $e) {
            // The build of the banner was not made: the page still works, and what is held stays held (nothing is released without it).
            $this->logger?->warning('The cookie consent banner is not built (yarn encore): ' . $e->getMessage());
            $assets = '';
        }

        return '<link rel="preload" as="fetch" href="' . htmlspecialchars($api, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" crossorigin="anonymous">' . $held . $assets;
    }

    /** @param array<string, string> $settings */
    public function script(string $service, array $settings = [], ?string $category = null): string
    {
        return $this->gate->script($service, $settings, $category);
    }

    /** Did the visitor of this request accept the category? Not for a page the same for everyone: see ConsentReader. */
    public function granted(string $category): bool
    {
        return $this->reader->granted($category);
    }

    /** A block of markup held back until the category is accepted: {% apply masilia_consent_hold('marketing') %}…{% endapply %} */
    public function hold(string $html, string $category): string
    {
        return $this->gate->hold($html, $category);
    }

    /** @param array<string, string> $attributes */
    public function iframe(string $src, string $category, array $attributes = []): string
    {
        return $this->gate->iframe($src, $category, $attributes);
    }

    public function link(string $label = ''): string
    {
        return '<button type="button" class="masilia-consent-link" data-masilia-consent-open>' . htmlspecialchars($label !== '' ? $label : 'Cookies', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</button>';
    }
}
