<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Meta Pixel (Facebook, Instagram).
 *
 * @internal
 */
final class MetaPixelProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('meta_pixel', 'Meta Pixel', 'marketing', ['_fbp', '_fbc'], ['id'], Details::of([
            '_fbp' => ['Tells visitors apart to measure advertisements', 'Distingue les visiteurs pour mesurer les publicités', 'يميز بين الزوار لقياس الإعلانات', '3 months', '3 mois', '3 أشهر'],
            '_fbc' => ['Remembers the click on an advertisement', 'Mémorise le clic sur une publicité', 'يتذكر النقر على إعلان', '3 months', '3 mois', '3 أشهر'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^\d{10,20}$/', $id) !== 1) {
            throw new InvalidArgumentException('The pixel id of Meta is a number of 10 to 20 digits.');
        }

        return new ScriptSpec(
            'https://connect.facebook.net/en_US/fbevents.js',
            sprintf("window.fbq=window.fbq||function(){(window.fbq.q=window.fbq.q||[]).push(arguments)};fbq('init',%s);fbq('track','PageView');", json_encode($id, JSON_THROW_ON_ERROR | JSON_HEX_TAG)),
            true,
        );
    }
}
