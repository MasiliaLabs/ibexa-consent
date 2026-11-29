<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * LinkedIn Insight Tag.
 *
 * @internal
 */
final class LinkedInInsightProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('linkedin_insight', 'LinkedIn Insight Tag', 'marketing', ['li_sugr', 'bcookie', 'lidc', 'UserMatchHistory', 'AnalyticsSyncHistory'], ['id'], Details::of([
            'li_sugr' => ['Tells visitors apart for advertising', 'Distingue les visiteurs pour la publicité', 'يميز بين الزوار للإعلان', '3 months', '3 mois', '3 أشهر'],
            'bcookie' => ['Identifies the browser', 'Identifie le navigateur', 'يعرّف المتصفح', '1 year', '1 an', 'سنة'],
            'lidc' => ['Routes the requests to the right server', 'Dirige les requêtes vers le bon serveur', 'يوجه الطلبات إلى الخادم المناسب', '1 day', '1 jour', 'يوم'],
            'UserMatchHistory' => ['Matches visitors to advertisements', 'Associe les visiteurs aux publicités', 'يربط الزوار بالإعلانات', '30 days', '30 jours', '30 يومًا'],
            'AnalyticsSyncHistory' => ['Keeps the state of the synchronisation with LinkedIn', 'Conserve l’état de la synchronisation avec LinkedIn', 'يحفظ حالة المزامنة مع LinkedIn', '30 days', '30 jours', '30 يومًا'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^\d{4,10}$/', $id) !== 1) {
            throw new InvalidArgumentException('The partner id of LinkedIn is a number.');
        }

        return new ScriptSpec(null, sprintf(
            "window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(%s);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0];var b=document.createElement('script');b.type='text/javascript';b.async=true;b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s);})(window.lintrk);",
            json_encode($id, JSON_THROW_ON_ERROR | JSON_HEX_TAG),
        ));
    }
}
