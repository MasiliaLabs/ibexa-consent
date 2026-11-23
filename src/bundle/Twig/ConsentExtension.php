<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** The Twig functions of the consent; the work is done by ConsentRuntime (it needs Twig itself, so it is loaded lazily). */
final class ConsentExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        $raw = ['is_safe' => ['html']];

        return [
            new TwigFunction('masilia_consent', [ConsentRuntime::class, 'consent'], $raw),
            new TwigFunction('masilia_consent_script', [ConsentRuntime::class, 'script'], $raw),
            new TwigFunction('masilia_consent_iframe', [ConsentRuntime::class, 'iframe'], $raw),
            new TwigFunction('masilia_consent_link', [ConsentRuntime::class, 'link'], $raw),
        ];
    }
}
