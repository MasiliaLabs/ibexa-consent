<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Twig;

use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

final class ConsentRuntime implements RuntimeExtensionInterface
{
    /** The markup of the banner and the panel: a design overrides it (@ibexadesign/masilia_consent/banner.html.twig). */
    private const TEMPLATE = '@ibexadesign/masilia_consent/banner.html.twig';

    public function __construct(
        private readonly ConfigBuilder $config,
        private readonly ConsentGate $gate,
        private readonly RequestStack $requests,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $urls,
        private readonly AuthorizationCheckerInterface $authorization,
    ) {
    }

    /** The configuration as JSON, the banner and the panel; nothing when the site has no published policy. */
    public function consent(): string
    {
        $request = $this->requests->getCurrentRequest();
        $siteaccess = $request?->attributes->get('siteaccess');
        // An editor who opens the site with ?masilia-consent-preview sees the draft (nothing is stored, nothing is logged).
        $preview = $request?->query->has('masilia-consent-preview') === true && $this->authorization->isGranted(new Attribute('masilia_consent', 'view'));
        $config = $siteaccess instanceof SiteAccess ? ($preview ? $this->config->draft($siteaccess->name) : $this->config->build($siteaccess->name)) : null;
        if ($config === null) {
            return '';
        }

        $config['logUrl'] = $this->urls->generate('masilia.ibexa_consent.log');

        // The services the editor switched on are held back here, inert, until the visitor accepts their category.
        $held = '';
        foreach ($this->config->services($siteaccess->name, $preview) as $service) {
            try {
                $held .= $this->gate->script($service['service'], $service['settings'], $service['category']);
            } catch (\InvalidArgumentException) {
                // a setting that is not valid any more must not break the page: the service is simply not loaded
            }
        }

        return '<script type="application/json" id="masilia-consent-config">'
            . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            . '</script>' . $held . $this->twig->render(self::TEMPLATE, ['config' => $config]);
    }

    /** @param array<string, string> $settings */
    public function script(string $service, array $settings = [], ?string $category = null): string
    {
        return $this->gate->script($service, $settings, $category);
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
