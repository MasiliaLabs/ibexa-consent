<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Defaults;

/**
 * What a new site starts with: the four usual categories and the texts of the banner in English, French and Arabic.
 *
 * @internal
 */
final class DefaultPolicy
{
    /** @var list<array{identifier: string, required: bool, defaultEnabled: bool}> */
    public const array CATEGORIES = [
        ['identifier' => 'necessary', 'required' => true, 'defaultEnabled' => true],
        ['identifier' => 'preferences', 'required' => false, 'defaultEnabled' => false],
        ['identifier' => 'analytics', 'required' => false, 'defaultEnabled' => false],
        ['identifier' => 'marketing', 'required' => false, 'defaultEnabled' => false],
    ];

    /** @return array<string, array<string, string>> ISO code => texts of the banner and the panel */
    public static function policyTexts(): array
    {
        return [
            'en' => ['title' => 'We value your privacy', 'text' => 'We use cookies to make this site work and, with your consent, to measure its use and improve it.', 'accept' => 'Accept all', 'reject' => 'Reject all', 'customize' => 'Customize', 'save' => 'Save my choices', 'manage' => 'Manage cookies', 'close' => 'Close', 'policy_label' => 'Cookie policy', 'intro' => 'We use cookies to improve your experience. Choose the categories you allow; required cookies cannot be disabled as the site needs them to work.', 'required' => 'Required', 'overview' => 'Overview', 'cookies_used' => 'Cookies used', 'col_name' => 'Name', 'col_provider' => 'Provider', 'col_purpose' => 'Purpose', 'col_expiry' => 'Expiry'],
            'fr' => ['title' => 'Votre vie privée compte', 'text' => 'Nous utilisons des cookies pour faire fonctionner ce site et, avec votre accord, pour mesurer son utilisation et l’améliorer.', 'accept' => 'Tout accepter', 'reject' => 'Tout refuser', 'customize' => 'Personnaliser', 'save' => 'Enregistrer mes choix', 'manage' => 'Gérer les cookies', 'close' => 'Fermer', 'policy_label' => 'Politique de cookies', 'intro' => 'Nous utilisons des cookies pour améliorer votre expérience. Choisissez les catégories que vous autorisez ; les cookies obligatoires ne peuvent pas être désactivés, le site en a besoin pour fonctionner.', 'required' => 'Obligatoire', 'overview' => 'Vue d’ensemble', 'cookies_used' => 'Cookies utilisés', 'col_name' => 'Nom', 'col_provider' => 'Fournisseur', 'col_purpose' => 'Usage', 'col_expiry' => 'Durée'],
            'ar' => ['title' => 'خصوصيتك تهمنا', 'text' => 'نستخدم ملفات تعريف الارتباط لتشغيل هذا الموقع، وبموافقتك لقياس استخدامه وتحسينه.', 'accept' => 'قبول الكل', 'reject' => 'رفض الكل', 'customize' => 'تخصيص', 'save' => 'حفظ اختياراتي', 'manage' => 'إدارة ملفات تعريف الارتباط', 'close' => 'إغلاق', 'policy_label' => 'سياسة ملفات تعريف الارتباط', 'intro' => 'نستخدم ملفات تعريف الارتباط لتحسين تجربتك. اختر الفئات التي تسمح بها؛ لا يمكن تعطيل الملفات الضرورية لأن الموقع يحتاجها ليعمل.', 'required' => 'إلزامي', 'overview' => 'نظرة عامة', 'cookies_used' => 'ملفات تعريف الارتباط المستخدمة', 'col_name' => 'الاسم', 'col_provider' => 'المزوّد', 'col_purpose' => 'الغرض', 'col_expiry' => 'المدة'],
        ];
    }

    /** @return array<string, array<string, array<string, string>>> category identifier => ISO code => name and description */
    public static function categoryTexts(): array
    {
        return [
            'necessary' => [
                'en' => ['name' => 'Necessary', 'description' => 'Needed for the site to work (session, security). They cannot be switched off.'],
                'fr' => ['name' => 'Nécessaires', 'description' => 'Indispensables au fonctionnement du site (session, sécurité). Ils ne peuvent pas être désactivés.'],
                'ar' => ['name' => 'ضرورية', 'description' => 'لازمة لعمل الموقع (الجلسة والأمان). لا يمكن إيقافها.'],
            ],
            'preferences' => [
                'en' => ['name' => 'Preferences', 'description' => 'Remember your choices, such as the language.'],
                'fr' => ['name' => 'Préférences', 'description' => 'Mémorisent vos choix, comme la langue.'],
                'ar' => ['name' => 'التفضيلات', 'description' => 'تتذكر اختياراتك مثل اللغة.'],
            ],
            'analytics' => [
                'en' => ['name' => 'Analytics', 'description' => 'Help us understand how the site is used, to improve it.'],
                'fr' => ['name' => 'Mesure d’audience', 'description' => 'Nous aident à comprendre l’usage du site pour l’améliorer.'],
                'ar' => ['name' => 'التحليلات', 'description' => 'تساعدنا على فهم استخدام الموقع لتحسينه.'],
            ],
            'marketing' => [
                'en' => ['name' => 'Marketing', 'description' => 'Used to show content and advertising that matter to you.'],
                'fr' => ['name' => 'Marketing', 'description' => 'Servent à afficher des contenus et publicités adaptés à vos centres d’intérêt.'],
                'ar' => ['name' => 'التسويق', 'description' => 'تُستخدم لعرض محتوى وإعلانات تهمك.'],
            ],
        ];
    }

    /**
     * The texts of the banner for the given languages: English, French and Arabic have their own, any other language gets the English.
     *
     * @param list<string> $languages ISO codes
     *
     * @return array<string, array<string, string>>
     */
    public static function policyTextsFor(array $languages): array
    {
        $all = self::policyTexts();

        return array_combine($languages, array_map(static fn (string $language): array => $all[$language] ?? $all['en'], $languages));
    }

    /**
     * The texts of each default category for the given languages, with the same fallback.
     *
     * @param list<string> $languages ISO codes
     *
     * @return array<string, array<string, array<string, string>>> category identifier => ISO code => name and description
     */
    public static function categoryTextsFor(array $languages): array
    {
        $texts = [];
        foreach (self::categoryTexts() as $category => $byLanguage) {
            foreach ($languages as $language) {
                $texts[$category][$language] = $byLanguage[$language] ?? $byLanguage['en'];
            }
        }

        return $texts;
    }
}
