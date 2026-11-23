<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Twig;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** The Twig side of the consent: the configuration of the banner, the held scripts and frames, the link that reopens the panel. */
final class ConsentExtension extends AbstractExtension
{
    public function __construct(private readonly ConfigBuilder $config, private readonly ConsentGate $gate, private readonly RequestStack $requests)
    {
    }

    public function getFunctions(): array
    {
        $raw = ['is_safe' => ['html']];

        return [
            new TwigFunction('masilia_consent', $this->consent(...), $raw),
            new TwigFunction('masilia_consent_script', $this->gate->script(...), $raw),
            new TwigFunction('masilia_consent_iframe', $this->gate->iframe(...), $raw),
            new TwigFunction('masilia_consent_link', $this->link(...), $raw),
        ];
    }

    /** The configuration as JSON and the mount point of the banner; nothing when the site has no published policy. */
    public function consent(): string
    {
        $siteaccess = $this->requests->getCurrentRequest()?->attributes->get('siteaccess');
        $config = $siteaccess instanceof SiteAccess ? $this->config->build($siteaccess->name) : null;
        if ($config === null) {
            return '';
        }

        return '<script type="application/json" id="masilia-consent-config">' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . '</script><div id="masilia-consent-root"></div>';
    }

    public function link(string $label = ''): string
    {
        return '<button type="button" class="mc-link" data-masilia-consent-open>' . htmlspecialchars($label !== '' ? $label : 'Cookies', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</button>';
    }
}
