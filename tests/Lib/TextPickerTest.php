<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Language\LanguageCodes;
use Masilia\IbexaConsent\Text\TextPicker;
use PHPUnit\Framework\TestCase;

final class TextPickerTest extends TestCase
{
    public function testTheTextsComeOutInTheFrenchOfSiteFr(): void
    {
        $picked = (new TextPicker())->pick(DefaultPolicy::policyTexts(), ['fre-FR', 'eng-GB']);

        self::assertSame('fr', $picked['language']);
        self::assertSame('ltr', $picked['dir']);
        self::assertSame('Tout accepter', $picked['texts']['accept']);
    }

    public function testArabicIsRightToLeft(): void
    {
        $picked = (new TextPicker())->pick(DefaultPolicy::policyTexts(), ['ara-SA']);

        self::assertSame('ar', $picked['language']);
        self::assertSame('rtl', $picked['dir']);
    }

    public function testTheFallbackLanguageOfTheSiteaccessIsUsed(): void
    {
        $picked = (new TextPicker())->pick(['en' => ['accept' => 'OK']], ['ger-DE', 'eng-GB']);

        self::assertSame('en', $picked['language']);
    }

    public function testAnyTranslationBeatsNone(): void
    {
        $picked = (new TextPicker())->pick(['fr' => ['accept' => 'OK']], ['ger-DE']);

        self::assertSame('fr', $picked['language']);
    }

    public function testEveryDefaultCategoryIsTranslatedInEveryLanguage(): void
    {
        foreach (DefaultPolicy::CATEGORIES as $category) {
            self::assertSame(['en', 'fr', 'ar'], array_keys(DefaultPolicy::categoryTexts()[$category['identifier']]));
        }
        self::assertSame('de', LanguageCodes::toIso('ger-DE'));
    }
}
