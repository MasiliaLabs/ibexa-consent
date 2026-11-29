<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;

final class Fixtures
{
    /** A site in English and French, with an admin siteaccess. */
    public static function mattcch(): Site
    {
        return new Site(
            'mattcch_group',
            'Mattcch',
            SiteStatus::Active,
            2,
            'mattcch',
            [new SiteAccessDefinition('mattcch', ['eng-GB'], 'mattcch.org'), new SiteAccessDefinition('mattcch_fr', ['fre-FR', 'eng-GB'], 'mattcch.org', 'fr')],
            sessionCookieDomain: 'mattcch.org',
            adminSiteaccesses: [new SiteAccessDefinition('admin_mattcch', ['eng-GB'], 'admin.mattcch.org')],
        );
    }

    /**
     * A draft policy of mattcch_group with the default texts in English and French, two categories, Google Analytics 4 on and a
     * cookie declared by hand.
     */
    public static function store(string $status = 'draft'): InMemoryPolicyStore
    {
        $store = new InMemoryPolicyStore(new PolicyRecord('mattcch_group', 1, $status));
        $necessary = new CategoryRecord('mattcch_group', 'necessary', true, true, 0);
        $necessary->id = 1;
        $analytics = new CategoryRecord('mattcch_group', 'analytics', false, false, 1);
        $analytics->id = 2;
        $store->categories = [$necessary, $analytics];
        $store->translations['policy:mattcch_group'] = ['en' => DefaultPolicy::policyTexts()['en'], 'fr' => DefaultPolicy::policyTexts()['fr']];
        $store->translations['category:1'] = ['en' => DefaultPolicy::categoryTexts()['necessary']['en'], 'fr' => DefaultPolicy::categoryTexts()['necessary']['fr']];
        $store->translations['category:2'] = ['en' => DefaultPolicy::categoryTexts()['analytics']['en'], 'fr' => DefaultPolicy::categoryTexts()['analytics']['fr']];
        $store->services = [new ServiceRecord('mattcch_group', 'ga4', 'analytics', ['id' => 'G-ABC123'])];
        $cookie = new CookieRecord('mattcch_group', 'my_pref', 'analytics', 'Mattcch', '1 year');
        $cookie->id = 4;
        $store->cookies = [$cookie];
        $store->translations['cookie:4'] = ['en' => ['description' => 'Remembers the layout']];

        return $store;
    }
}
