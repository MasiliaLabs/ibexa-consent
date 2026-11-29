<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Hotjar.
 *
 * @internal
 */
final class HotjarProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('hotjar', 'Hotjar', 'analytics', ['_hjSessionUser_*', '_hjSession_*', '_hjFirstSeen'], ['id'], Details::of([
            '_hjSessionUser_*' => ['Tells visitors apart', 'Distingue les visiteurs', 'يميز بين الزوار', '1 year', '1 an', 'سنة'],
            '_hjSession_*' => ['Keeps the state of the visit', 'Conserve l’état de la visite', 'يحفظ حالة الزيارة', '30 minutes', '30 minutes', '30 دقيقة'],
            '_hjFirstSeen' => ['Tells whether it is the first visit', 'Indique s’il s’agit de la première visite', 'يحدد ما إذا كانت الزيارة الأولى', '30 minutes', '30 minutes', '30 دقيقة'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^\d{4,10}$/', $id) !== 1) {
            throw new InvalidArgumentException('The site id of Hotjar is a number.');
        }

        return new ScriptSpec(null, sprintf(
            "(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:%s,hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r);})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');",
            $id,
        ));
    }
}
