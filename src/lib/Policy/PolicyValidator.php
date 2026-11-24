<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\IbexaConsent\Gate\ConsentGate;

/** What an editor may save: the problems of a document, by field, so the page can show them where they are. */
final class PolicyValidator
{
    public const POSITIONS = ['bottom', 'bottom-left', 'bottom-right', 'top'];
    public const LAYOUTS = ['card', 'bar'];
    public const THEMES = ['light', 'dark', 'auto'];
    private const REQUIRED_TEXTS = ['title', 'text', 'accept', 'reject'];

    public function __construct(private readonly ConsentGate $gate)
    {
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return list<array{path: string, message: string}>
     */
    public function validate(array $body): array
    {
        $problems = [];
        $add = static function (string $path, string $message) use (&$problems): void {
            $problems[] = ['path' => $path, 'message' => $message];
        };

        $policy = is_array($body['policy'] ?? null) ? $body['policy'] : [];
        $days = $policy['retentionDays'] ?? null;
        if (!is_int($days) || $days < 1 || $days > 730) {
            $add('policy.retentionDays', 'Between 1 and 730 days.');
        }
        if (!is_string($policy['cookieName'] ?? null) || preg_match('/^[A-Za-z0-9_-]{3,80}$/', $policy['cookieName']) !== 1) {
            $add('policy.cookieName', 'Letters, digits, "_" and "-", 3 to 80 characters.');
        }
        $style = is_array($policy['style'] ?? null) ? $policy['style'] : [];
        if (!in_array($style['position'] ?? 'bottom', self::POSITIONS, true)) {
            $add('policy.style.position', 'One of: ' . implode(', ', self::POSITIONS) . '.');
        }
        if (!in_array($style['layout'] ?? 'card', self::LAYOUTS, true)) {
            $add('policy.style.layout', 'One of: ' . implode(', ', self::LAYOUTS) . '.');
        }

        if (!in_array($style['theme'] ?? 'light', self::THEMES, true)) {
            $add('policy.style.theme', 'One of: ' . implode(', ', self::THEMES) . '.');
        }
        $accent = $style['accent'] ?? '';
        if (!is_string($accent) || ($accent !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $accent) !== 1)) {
            $add('policy.style.accent', 'A colour like #1A56DB, or empty.');
        }

        $texts = is_array($body['texts'] ?? null) ? $body['texts'] : [];
        if ($texts === []) {
            $add('texts', 'At least one language is needed.');
        }
        foreach ($texts as $language => $values) {
            if (!is_string($language) || preg_match('/^[a-z]{2,3}$/', $language) !== 1 || !is_array($values)) {
                $add('texts', 'Texts are given by language code ("en", "fr").');
                continue;
            }
            foreach (self::REQUIRED_TEXTS as $key) {
                if (!is_string($values[$key] ?? null) || trim($values[$key]) === '') {
                    $add("texts.$language.$key", 'This text is required.');
                }
            }
            foreach ($values as $key => $value) {
                if (!is_string($value) || mb_strlen($value) > 2000) {
                    $add("texts.$language.$key", 'A text of 2000 characters at most.');
                }
            }
        }

        $identifiers = [];
        $categories = is_array($body['categories'] ?? null) ? $body['categories'] : [];
        foreach ($categories as $i => $category) {
            $identifier = is_array($category) ? ($category['identifier'] ?? null) : null;
            if (!is_string($identifier) || preg_match('/^[a-z][a-z0-9_]{1,59}$/', $identifier) !== 1) {
                $add("categories.$i.identifier", 'Lower case letters, digits and "_", starting with a letter.');
                continue;
            }
            if (in_array($identifier, $identifiers, true)) {
                $add("categories.$i.identifier", 'Already used by another category.');
            }
            $identifiers[] = $identifier;
            $named = false;
            foreach (is_array($category['texts'] ?? null) ? $category['texts'] : [] as $values) {
                $named = $named || (is_array($values) && is_string($values['name'] ?? null) && trim($values['name']) !== '');
            }
            if (!$named) {
                $add("categories.$i.texts", 'A name is needed in at least one language.');
            }
            if ($identifier === 'necessary' && ($category['required'] ?? false) !== true) {
                $add("categories.$i.required", 'The category "necessary" cannot be switched off.');
            }
        }
        if (!in_array('necessary', $identifiers, true)) {
            $add('categories', 'The category "necessary" is required.');
        }

        $seen = [];
        foreach (is_array($body['services'] ?? null) ? $body['services'] : [] as $i => $service) {
            $provider = is_array($service) ? ($service['provider'] ?? null) : null;
            if (!is_string($provider)) {
                $add("services.$i.provider", 'A service is needed.');
                continue;
            }
            if (in_array($provider, $seen, true)) {
                $add("services.$i.provider", 'This service is already listed.');
            }
            $seen[] = $provider;
            if (!in_array($service['category'] ?? null, $identifiers, true)) {
                $add("services.$i.category", 'Choose one of the categories.');
            }
            $settings = is_array($service['settings'] ?? null) ? array_map('strval', array_filter($service['settings'], 'is_scalar')) : [];
            if (($service['enabled'] ?? true) === true && ($message = $this->gate->check($provider, $settings)) !== null) {
                $add("services.$i.settings", $message);
            }
        }

        foreach (is_array($body['cookies'] ?? null) ? $body['cookies'] : [] as $i => $cookie) {
            $pattern = is_array($cookie) ? ($cookie['pattern'] ?? null) : null;
            if (!is_string($pattern) || preg_match('/^[A-Za-z0-9_.\-*]{1,190}$/', $pattern) !== 1) {
                $add("cookies.$i.pattern", 'A cookie name, "*" allowed at the end ("_ga_*").');
            }
            if (!in_array($cookie['category'] ?? null, $identifiers, true)) {
                $add("cookies.$i.category", 'Choose one of the categories.');
            }
        }

        return $problems;
    }
}
