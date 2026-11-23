<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Defaults;

/** What a new site starts with: the four usual categories and the texts of the banner in English, French and Arabic. */
final class DefaultPolicy
{
    /** @var list<array{identifier: string, required: bool, defaultEnabled: bool}> */
    public const CATEGORIES = [
        ['identifier' => 'necessary', 'required' => true, 'defaultEnabled' => true],
        ['identifier' => 'preferences', 'required' => false, 'defaultEnabled' => false],
        ['identifier' => 'analytics', 'required' => false, 'defaultEnabled' => false],
        ['identifier' => 'marketing', 'required' => false, 'defaultEnabled' => false],
    ];

    /** @return array<string, array<string, string>> ISO code => texts of the banner and the panel */
    public static function policyTexts(): array
    {
        return [
            'en' => ['title' => 'We value your privacy', 'text' => 'We use cookies to make this site work and, with your consent, to measure its use and improve it.', 'accept' => 'Accept all', 'reject' => 'Reject all', 'customize' => 'Customize', 'save' => 'Save my choices', 'manage' => 'Manage cookies', 'close' => 'Close'],
            'fr' => ['title' => 'Votre vie privée compte', 'text' => 'Nous utilisons des cookies pour faire fonctionner ce site et, avec votre accord, pour mesurer son utilisation et l’améliorer.', 'accept' => 'Tout accepter', 'reject' => 'Tout refuser', 'customize' => 'Personnaliser', 'save' => 'Enregistrer mes choix', 'manage' => 'Gérer les cookies', 'close' => 'Fermer'],
            'ar' => ['title' => 'خصوصيتك تهمنا', 'text' => 'نستخدم ملفات تعريف الارتباط لتشغيل هذا الموقع، وبموافقتك لقياس استخدامه وتحسينه.', 'accept' => 'قبول الكل', 'reject' => 'رفض الكل', 'customize' => 'تخصيص', 'save' => 'حفظ اختياراتي', 'manage' => 'إدارة ملفات تعريف الارتباط', 'close' => 'إغلاق'],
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
}
