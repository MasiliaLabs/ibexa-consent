<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyPatch;
use Masilia\IbexaConsent\Policy\PolicyPatchResult;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Provider\CustomServiceProvider;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Provider\MatomoProvider;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

/** The edits an assistant makes to a policy: the same rules as the editor of the admin, one line per change for the approval. */
final class PolicyPatchTest extends TestCase
{
    private const LANGUAGES = ['en', 'fr'];

    private function gate(): ConsentGate
    {
        return new ConsentGate([new Ga4Provider(), new MatomoProvider(), new CustomServiceProvider()]);
    }

    /** The policy of the fixtures: necessary and analytics, GA4 on, one cookie. @return array<string, mixed> */
    private function document(): array
    {
        $document = (new PolicyDocuments(Fixtures::store()))->read(Fixtures::mattcch());
        self::assertNotNull($document);

        return $document;
    }

    /** @param list<array<string, mixed>> $operations */
    private function apply(array $operations, ?array $document = null): PolicyPatchResult
    {
        return (new PolicyPatch($this->gate()))->apply($document ?? $this->document(), $operations, self::LANGUAGES);
    }

    /** @param list<array<string, mixed>> $operations */
    private function problem(array $operations): string
    {
        $result = $this->apply($operations);
        self::assertFalse($result->ok(), 'the operation should be refused');

        return implode(' | ', $result->problems);
    }

    public function testATextIsSetInItsLanguageOnlyAndTheLineShowsBeforeAndAfter(): void
    {
        $before = $this->document();
        $result = $this->apply([['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Vos cookies']]);

        self::assertTrue($result->ok());
        self::assertSame('Vos cookies', $result->document['texts']['fr']['title']);
        self::assertSame($before['texts']['en'], $result->document['texts']['en']);
        self::assertSame([['fr · title', '«' . $before['texts']['fr']['title'] . '» → «Vos cookies»']], $result->changes);
    }

    public function testAnOperationThatChangesNothingLeavesNoLine(): void
    {
        $same = $this->document()['texts']['en']['title'];
        $result = $this->apply([['op' => 'set_text', 'language' => 'en', 'key' => 'title', 'value' => $same]]);

        self::assertTrue($result->ok());
        self::assertSame([], $result->changes);
        self::assertSame($this->document(), $result->document);
    }

    public function testATextOfAnotherLanguageOrAnUnknownKeyIsRefused(): void
    {
        self::assertStringContainsString('one of the languages of the site: en, fr', $this->problem([['op' => 'set_text', 'language' => 'ar', 'key' => 'title', 'value' => 'x']]));
        self::assertStringContainsString('"key" is one of title, text', $this->problem([['op' => 'set_text', 'language' => 'en', 'key' => 'headline', 'value' => 'x']]));
        self::assertStringContainsString('"value" is the text', $this->problem([['op' => 'set_text', 'language' => 'en', 'key' => 'title']]));
    }

    public function testTheStyleAndTheSettingsOfThePolicyAreSet(): void
    {
        $result = $this->apply([
            ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'],
            ['op' => 'set_style', 'field' => 'accent', 'value' => '#1A56DB'],
            ['op' => 'set_policy', 'field' => 'retentionDays', 'value' => '90'],
            ['op' => 'set_policy', 'field' => 'cookieName', 'value' => 'my_consent'],
        ]);

        self::assertTrue($result->ok());
        self::assertSame('dark', $result->document['policy']['style']['theme']);
        self::assertSame('#1A56DB', $result->document['policy']['style']['accent']);
        self::assertSame(90, $result->document['policy']['retentionDays'], 'a number of days, not a text');
        self::assertSame('my_consent', $result->document['policy']['cookieName']);
        self::assertSame('style · theme', $result->changes[0][0]);
        self::assertSame('«light» → «dark»', $result->changes[0][1]);
    }

    public function testAStyleFieldAndADurationAreChecked(): void
    {
        self::assertStringContainsString('"field" is one of position, layout', $this->problem([['op' => 'set_style', 'field' => 'font', 'value' => 'x']]));
        self::assertStringContainsString('a number of days', $this->problem([['op' => 'set_policy', 'field' => 'retentionDays', 'value' => 'a year']]));
    }

    public function testACategoryGetsASlugAsIdentifierAndTheSameOneTwiceIsRefused(): void
    {
        $result = $this->apply([['op' => 'add_category', 'language' => 'fr', 'name' => 'Réseaux sociaux']]);

        self::assertTrue($result->ok());
        $categories = $result->document['categories'];
        $added = end($categories);
        self::assertSame('reseaux_sociaux', $added['identifier']);
        self::assertFalse($added['required']);
        self::assertFalse($added['defaultEnabled'], 'off until the visitor accepts');
        self::assertSame(['fr' => ['name' => 'Réseaux sociaux', 'description' => '']], $added['texts']);
        self::assertSame('category · add', $result->changes[0][0]);

        self::assertStringContainsString('there is a category "analytics" already', $this->problem([['op' => 'add_category', 'language' => 'en', 'name' => 'Analytics']]));
        self::assertStringContainsString('use a name written in letters', $this->problem([['op' => 'add_category', 'language' => 'en', 'name' => '123']]));
        self::assertStringContainsString('"name" is the name of the category', $this->problem([['op' => 'add_category', 'language' => 'en', 'name' => '  ']]));
    }

    public function testNecessaryCannotBeRemovedNorACategoryThatIsUsed(): void
    {
        self::assertStringContainsString('"necessary" cannot be removed', $this->problem([['op' => 'remove_category', 'identifier' => 'necessary']]));

        $used = $this->problem([['op' => 'remove_category', 'identifier' => 'analytics']]);
        self::assertStringContainsString('still used by service ga4, cookie my_pref', $used);

        $free = $this->apply([['op' => 'add_category', 'language' => 'en', 'name' => 'Social'], ['op' => 'remove_category', 'identifier' => 'social']]);
        self::assertTrue($free->ok(), implode(' ', $free->problems));
        self::assertSame(['necessary', 'analytics'], array_column($free->document['categories'], 'identifier'));
    }

    public function testTheTextOfACategoryAndItsDefaultAreSetButARequiredOneStaysOn(): void
    {
        $result = $this->apply([
            ['op' => 'set_category_text', 'identifier' => 'analytics', 'language' => 'fr', 'key' => 'description', 'value' => 'Mesure la fréquentation'],
            ['op' => 'set_category_default', 'identifier' => 'analytics', 'enabled' => true],
        ]);

        self::assertTrue($result->ok());
        self::assertSame('Mesure la fréquentation', $result->document['categories'][1]['texts']['fr']['description']);
        self::assertTrue($result->document['categories'][1]['defaultEnabled']);

        self::assertStringContainsString('is required: it is always on', $this->problem([['op' => 'set_category_default', 'identifier' => 'necessary', 'enabled' => false]]));
        self::assertStringContainsString('there is no category "nope" (the categories: necessary, analytics)', $this->problem([['op' => 'set_category_text', 'identifier' => 'nope', 'language' => 'en', 'key' => 'name', 'value' => 'x']]));
        self::assertStringContainsString('true or false', $this->problem([['op' => 'set_category_default', 'identifier' => 'analytics', 'enabled' => 'yes']]));
    }

    public function testAServiceStartsInItsOwnCategoryWithEmptySettingsToFill(): void
    {
        $result = $this->apply([['op' => 'add_service', 'provider' => 'matomo', 'settings' => ['url' => 'https://stats.example.org']]]);

        self::assertTrue($result->ok());
        $services = $result->document['services'];
        $added = end($services);
        self::assertSame(['provider' => 'matomo', 'instance' => '', 'category' => 'analytics', 'settings' => ['url' => 'https://stats.example.org', 'site_id' => ''], 'enabled' => true], $added);
        self::assertSame('in "analytics", url=https://stats.example.org, site_id=(to fill)', $result->changes[0][1]);
    }

    public function testAServiceWhoseCategoryTheSiteLacksGoesToTheFirstCategoryAVisitorCanRefuse(): void
    {
        $document = $this->document();
        $document['categories'] = [$document['categories'][0], ['identifier' => 'stats', 'required' => false, 'defaultEnabled' => false, 'texts' => []]];
        $document['services'] = [];
        $document['cookies'] = [];

        $result = $this->apply([['op' => 'add_service', 'provider' => 'ga4', 'category' => 'stats'], ['op' => 'add_service', 'provider' => 'matomo']], $document);
        self::assertTrue($result->ok(), implode(' ', $result->problems));

        $noAnalytics = $document;
        $noAnalytics['categories'] = [$document['categories'][0], ['identifier' => 'other', 'required' => false, 'defaultEnabled' => false, 'texts' => []]];
        $fallback = $this->apply([['op' => 'add_service', 'provider' => 'ga4']], $noAnalytics);
        self::assertSame('other', $fallback->document['services'][0]['category'], 'never "necessary": it is always on, so the service would run without consent');
    }

    public function testAProviderThatIsAddedOnceIsNotAddedTwiceAndOneThatAllowsSeveralNeedsAName(): void
    {
        self::assertStringContainsString('the service ga4 is on the policy already', $this->problem([['op' => 'add_service', 'provider' => 'ga4']]));
        self::assertStringContainsString('is added once: leave "instance" out', $this->problem([['op' => 'add_service', 'provider' => 'matomo', 'instance' => 'main']]));
        self::assertStringContainsString('can be added several times: give "instance"', $this->problem([['op' => 'add_service', 'provider' => 'custom']]));

        $result = $this->apply([
            ['op' => 'add_service', 'provider' => 'custom', 'instance' => 'Chat widget', 'settings' => ['src' => 'https://chat.example.org/w.js']],
            ['op' => 'add_service', 'provider' => 'custom', 'instance' => 'Heatmap'],
        ]);
        self::assertTrue($result->ok(), implode(' ', $result->problems));
        self::assertSame(['', 'chat_widget', 'heatmap'], array_column($result->document['services'], 'instance'));
        self::assertStringContainsString('custom · chat_widget', $result->changes[0][0]);
        self::assertStringContainsString('custom · chat_widget is on the policy already', $this->problem([['op' => 'add_service', 'provider' => 'custom', 'instance' => 'Chat widget'], ['op' => 'add_service', 'provider' => 'custom', 'instance' => 'chat widget']]), 'two names that give the same slug are one service');
    }

    public function testAnUnknownProviderIsRefusedWithTheListOfTheCatalogue(): void
    {
        self::assertStringContainsString('there is no service "tiktok" (consent.catalogue lists them: ga4, matomo, custom)', $this->problem([['op' => 'add_service', 'provider' => 'tiktok']]));
        self::assertStringContainsString('"matomo" has no setting "token" (its settings: url, site_id)', $this->problem([['op' => 'add_service', 'provider' => 'matomo', 'settings' => ['token' => 'x']]]));
    }

    public function testAServiceIsSwitchedMovedAndFilledByItsKeyAndRemoved(): void
    {
        $result = $this->apply([
            ['op' => 'set_service_setting', 'provider' => 'ga4', 'name' => 'id', 'value' => 'G-NEW999'],
            ['op' => 'set_service', 'provider' => 'ga4', 'enabled' => false],
            ['op' => 'set_service', 'provider' => 'ga4', 'category' => 'necessary'],
        ]);

        self::assertTrue($result->ok(), implode(' ', $result->problems));
        self::assertSame('G-NEW999', $result->document['services'][0]['settings']['id']);
        self::assertFalse($result->document['services'][0]['enabled']);
        self::assertSame('necessary', $result->document['services'][0]['category'], 'the validator, not the patch, decides what a category may hold');
        self::assertSame(['service ga4 · id', 'service ga4 · enabled', 'service ga4 · category'], array_column($result->changes, 0));

        $removed = $this->apply([['op' => 'remove_service', 'provider' => 'ga4']]);
        self::assertSame([], $removed->document['services']);
        self::assertSame([['service · remove', 'ga4']], $removed->changes);
    }

    public function testAServiceThatIsNotThereOrAnEmptyChangeIsRefused(): void
    {
        self::assertStringContainsString('the policy has no service matomo (its services: ga4)', $this->problem([['op' => 'set_service', 'provider' => 'matomo', 'enabled' => true]]));
        self::assertStringContainsString('give "enabled" (on or off) or "category"', $this->problem([['op' => 'set_service', 'provider' => 'ga4']]));
        self::assertStringContainsString('"name" is one of the settings of this service: id', $this->problem([['op' => 'set_service_setting', 'provider' => 'ga4', 'name' => 'src', 'value' => 'x']]));
        self::assertStringContainsString('there is no category "nope"', $this->problem([['op' => 'set_service', 'provider' => 'ga4', 'category' => 'nope']]));
    }

    public function testCookiesAreTrimmedNotDuplicatedAndNeedTheirCategory(): void
    {
        $result = $this->apply([
            ['op' => 'add_cookie', 'pattern' => '  _pref_*  ', 'category' => 'analytics'],
            ['op' => 'set_cookie', 'pattern' => '_pref_*', 'vendor' => 'Mattcch', 'lifetime' => '1 year'],
            ['op' => 'set_cookie_text', 'pattern' => '_pref_*', 'language' => 'fr', 'value' => 'Garde vos réglages'],
        ]);

        self::assertTrue($result->ok(), implode(' ', $result->problems));
        $cookies = $result->document['cookies'];
        $added = end($cookies);
        self::assertSame(['pattern' => '_pref_*', 'category' => 'analytics', 'provider' => 'Mattcch', 'lifetime' => '1 year', 'texts' => ['fr' => ['description' => 'Garde vos réglages']]], $added);

        self::assertStringContainsString('the cookie "my_pref" is declared already', $this->problem([['op' => 'add_cookie', 'pattern' => 'my_pref', 'category' => 'analytics']]));
        self::assertStringContainsString('"category" is needed', $this->problem([['op' => 'add_cookie', 'pattern' => '_x']]), 'a cookie put in "necessary" by default would run before any consent');
        self::assertStringContainsString('give "category", "vendor"', $this->problem([['op' => 'set_cookie', 'pattern' => 'my_pref']]));
        self::assertStringContainsString('there is no cookie "nope" (the cookies: my_pref)', $this->problem([['op' => 'remove_cookie', 'pattern' => 'nope']]));

        $removed = $this->apply([['op' => 'remove_cookie', 'pattern' => 'my_pref']]);
        self::assertSame([], $removed->document['cookies']);
    }

    public function testAnEmptyVendorOrLifetimeClearsIt(): void
    {
        $result = $this->apply([['op' => 'set_cookie', 'pattern' => 'my_pref', 'vendor' => '', 'lifetime' => '']]);

        self::assertNull($result->document['cookies'][0]['provider']);
        self::assertNull($result->document['cookies'][0]['lifetime']);
    }

    public function testAnUnknownOperationIsRefusedWithTheListAndTheOthersStillRun(): void
    {
        $result = $this->apply([
            ['op' => 'explode'],
            ['op' => 'set_text', 'language' => 'en', 'key' => 'title', 'value' => 'Changed'],
            'not an operation',
        ]);

        self::assertFalse($result->ok());
        self::assertCount(2, $result->problems);
        self::assertStringStartsWith('operations[0]: "op" is one of set_text, set_style', $result->problems[0]);
        self::assertStringStartsWith('operations[2]:', $result->problems[1]);
        self::assertSame('Changed', $result->document['texts']['en']['title'], 'what is valid is applied: the capability refuses the whole call when there is a problem');
    }

    public function testTheOperationsAreTheOnesTheCapabilityDocumentsAndEachIsHandled(): void
    {
        // every name of OPERATIONS reaches a method: an operation without an arm would be removed as "remove_cookie" by the default branch
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/lib/Policy/PolicyPatch.php');
        foreach (PolicyPatch::OPERATIONS as $name) {
            self::assertStringContainsString(sprintf("'%s' =>", $name), $source, sprintf('"%s" has no arm in the match', $name));
        }
    }

    public function testWhatTheEditsProduceIsWhatTheValidatorAccepts(): void
    {
        $result = $this->apply([
            ['op' => 'set_text', 'language' => 'fr', 'key' => 'accept', 'value' => 'Tout accepter'],
            ['op' => 'add_category', 'language' => 'en', 'name' => 'Social media'],
            ['op' => 'set_category_text', 'identifier' => 'social_media', 'language' => 'fr', 'key' => 'name', 'value' => 'Réseaux sociaux'],
            ['op' => 'add_service', 'provider' => 'custom', 'instance' => 'Share buttons', 'category' => 'social_media', 'settings' => ['src' => 'https://share.example.org/b.js']],
            ['op' => 'add_cookie', 'pattern' => 'share_*', 'category' => 'social_media'],
        ]);
        self::assertTrue($result->ok(), implode(' ', $result->problems));

        $problems = (new PolicyValidator($this->gate()))->validate($result->document);
        self::assertSame([], $problems, json_encode($problems, JSON_THROW_ON_ERROR));
    }
}
