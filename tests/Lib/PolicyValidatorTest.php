<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Provider\CustomServiceProvider;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use PHPUnit\Framework\TestCase;

final class PolicyValidatorTest extends TestCase
{
    /** @return array<string, mixed> */
    private function valid(): array
    {
        $texts = ['title' => 'T', 'text' => 'X', 'accept' => 'A', 'reject' => 'R'];

        return [
            'policy' => ['retentionDays' => 180, 'cookieName' => 'masilia_consent', 'style' => ['position' => 'bottom', 'layout' => 'card']],
            'texts' => ['en' => $texts],
            'categories' => [
                ['identifier' => 'necessary', 'required' => true, 'texts' => ['en' => ['name' => 'Necessary']]],
                ['identifier' => 'analytics', 'required' => false, 'texts' => ['en' => ['name' => 'Analytics']]],
            ],
            'services' => [['provider' => 'ga4', 'category' => 'analytics', 'settings' => ['id' => 'G-ABC123'], 'enabled' => true]],
            'cookies' => [['pattern' => '_pref_*', 'category' => 'analytics']],
        ];
    }

    private function validator(): PolicyValidator
    {
        return new PolicyValidator(new ConsentGate([new Ga4Provider(), new CustomServiceProvider()]));
    }

    /** @param array<string, mixed> $body @return list<string> */
    private function paths(array $body): array
    {
        return array_column($this->validator()->validate($body), 'path');
    }

    public function testAValidDocumentHasNoProblem(): void
    {
        self::assertSame([], $this->validator()->validate($this->valid()));
    }

    public function testTheNecessaryCategoryCannotBeSwitchedOffOrRemoved(): void
    {
        $body = $this->valid();
        $body['categories'][0]['required'] = false;
        self::assertContains('categories.0.required', $this->paths($body));

        $body['categories'] = [$body['categories'][1]];
        self::assertContains('categories', $this->paths($body));
    }

    public function testAServiceWithABadSettingIsReportedOnItsField(): void
    {
        $body = $this->valid();
        $body['services'][0]['settings']['id'] = 'UA-1';

        self::assertSame(['services.0.settings'], $this->paths($body));
    }

    public function testADisabledServiceIsNotChecked(): void
    {
        $body = $this->valid();
        $body['services'][0]['settings'] = [];
        $body['services'][0]['enabled'] = false;

        self::assertSame([], $this->paths($body));
    }

    public function testTextsAreRequiredInEveryLanguageGiven(): void
    {
        $body = $this->valid();
        $body['texts']['fr'] = ['title' => 'T'];

        self::assertEqualsCanonicalizing(['texts.fr.text', 'texts.fr.accept', 'texts.fr.reject'], $this->paths($body));
    }

    public function testCategoriesCookiesAndPolicyFields(): void
    {
        $body = $this->valid();
        $body['categories'][] = ['identifier' => 'Bad Id', 'texts' => []];
        $body['cookies'][0]['category'] = 'nope';
        $body['policy']['retentionDays'] = 0;
        $body['policy']['style']['position'] = 'middle';
        $body['policy']['style']['theme'] = 'neon';
        $body['policy']['style']['accent'] = 'red; background:url(x)';

        self::assertEqualsCanonicalizing(['categories.2.identifier', 'cookies.0.category', 'policy.retentionDays', 'policy.style.position', 'policy.style.theme', 'policy.style.accent'], $this->paths($body));
    }

    public function testTheNewStyleOptionsAndThePolicyLinkAreChecked(): void
    {
        $body = $this->valid();
        $body['policy']['style'] += ['emphasis' => 'accept', 'reopen' => 'none'];
        $body['texts']['en']['policy_url'] = 'https://example.org/privacy';
        self::assertSame([], $this->validator()->validate($body));
        $body['texts']['en']['policy_url'] = '/privacy';
        self::assertSame([], $this->validator()->validate($body), 'a path of the site');
        $body['texts']['en']['policy_url'] = '';
        self::assertSame([], $this->validator()->validate($body), 'no link');

        $body['policy']['style'] = ['emphasis' => 'loud', 'reopen' => 'sometimes'] + $body['policy']['style'];
        $body['policy']['style']['emphasis'] = 'loud';
        $body['policy']['style']['reopen'] = 'sometimes';
        self::assertEqualsCanonicalizing(['policy.style.emphasis', 'policy.style.reopen'], $this->paths($body));
    }

    public function testAPolicyLinkThatCouldRunCodeIsRefused(): void
    {
        foreach (['javascript:alert(1)', 'http://example.org/p', '//evil.example.org', '/\\evil.example.org', 'data:text/html,x', 'https://a.org/"onclick="x'] as $bad) {
            $body = $this->valid();
            $body['texts']['en']['policy_url'] = $bad;
            self::assertSame(['texts.en.policy_url'], $this->paths($body), $bad);
        }
    }

    public function testAnAccentColourIsAHexValueOrEmpty(): void
    {
        $body = $this->valid();
        $body['policy']['style'] += ['theme' => 'dark', 'accent' => '#1A56DB'];
        self::assertSame([], $this->validator()->validate($body));
        $body['policy']['style']['accent'] = '';
        self::assertSame([], $this->validator()->validate($body));
    }

    public function testAProviderThatAllowsSeveralNeedsAnInstanceNameAndOthersDoNot(): void
    {
        $body = $this->valid();
        $body['services'] = [
            ['provider' => 'custom', 'instance' => 'chat', 'category' => 'analytics', 'settings' => ['src' => 'https://cdn.example.org/a.js'], 'enabled' => true],
            ['provider' => 'custom', 'instance' => 'maps', 'category' => 'analytics', 'settings' => ['src' => 'https://cdn.example.org/b.js'], 'enabled' => true],
        ];
        self::assertSame([], $this->validator()->validate($body), 'two of the same provider, each with its own name');

        $body['services'][1]['instance'] = 'chat';
        self::assertSame(['services.1.provider'], $this->paths($body), 'the same name twice');

        $body['services'][1]['instance'] = '';
        self::assertSame(['services.1.instance'], $this->paths($body), 'a provider that allows several needs a name');

        $body['services'] = [['provider' => 'ga4', 'instance' => 'second', 'category' => 'analytics', 'settings' => ['id' => 'G-ABC123'], 'enabled' => true]];
        self::assertSame(['services.0.instance'], $this->paths($body), 'a provider added once has no name');
    }

    public function testTheAddressIsTruncated(): void
    {
        self::assertSame('203.0.113.0', LogRecorder::truncate('203.0.113.77'));
        self::assertSame('2001:db8:1::', LogRecorder::truncate('2001:db8:1:2:3:4:5:6'));
        self::assertNull(LogRecorder::truncate('not an ip'));
        self::assertNull(LogRecorder::truncate(null));
    }
}
