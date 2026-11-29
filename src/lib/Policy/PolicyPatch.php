<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaConsent\ServiceDefinition;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Normalizer;

/**
 * Edits the working copy of a policy as a list of operations, the way the editor of the admin edits it (the same rules as doc.ts of the
 * admin): each operation is one small change, so that a person approving the list reads it line by line. Nothing is written here: the
 * result is a new document that must still pass {@see PolicyValidator}, which stays the authority on what is valid.
 *
 * Every operation is `{op, …}`: set_text, set_style, set_policy, add_category, set_category_text, set_category_default, remove_category,
 * add_service, set_service, set_service_setting, remove_service, add_cookie, set_cookie, set_cookie_text, remove_cookie.
 *
 * @internal
 */
final readonly class PolicyPatch
{
    public const array OPERATIONS = [
        'set_text', 'set_style', 'set_policy',
        'add_category', 'set_category_text', 'set_category_default', 'remove_category',
        'add_service', 'set_service', 'set_service_setting', 'remove_service',
        'add_cookie', 'set_cookie', 'set_cookie_text', 'remove_cookie',
    ];

    /** The texts of the banner and of the panel (the same list as the form of the admin). */
    public const array TEXT_KEYS = ['title', 'text', 'accept', 'reject', 'customize', 'save', 'manage', 'close', 'policy_label', 'policy_url', 'intro', 'required', 'overview', 'cookies_used', 'col_name', 'col_provider', 'col_purpose', 'col_expiry'];

    public const array STYLE_FIELDS = ['position', 'layout', 'theme', 'accent', 'emphasis', 'reopen'];
    public const array POLICY_FIELDS = ['retentionDays', 'cookieName'];
    public const array CATEGORY_TEXT_KEYS = ['name', 'description'];

    /** What a line of the approval shows of a text: the start of it. */
    private const int SHOWN = 100;

    public function __construct(private ConsentGate $gate)
    {
    }

    /**
     * @param array<string, mixed> $document   as read by {@see PolicyDocuments}
     * @param array<mixed>         $operations what the model gave: anything, each is checked
     * @param list<string>         $languages  the languages of the site (ISO): a text is written in one of them
     */
    public function apply(array $document, array $operations, array $languages): PolicyPatchResult
    {
        $catalogue = [];
        foreach ($this->gate->catalogue() as $definition) {
            $catalogue[$definition->identifier] = $definition;
        }

        $changes = [];
        $problems = [];
        foreach (array_values($operations) as $i => $operation) {
            $name = is_array($operation) && is_string($operation['op'] ?? null) ? $operation['op'] : '';
            if (!is_array($operation) || !in_array($name, self::OPERATIONS, true)) {
                $problems[] = sprintf('operations[%d]: "op" is one of %s.', $i, implode(', ', self::OPERATIONS));
                continue;
            }
            $problem = match ($name) {
                'set_text' => $this->setText($document, $operation, $languages, $changes),
                'set_style' => $this->setStyle($document, $operation, $changes),
                'set_policy' => $this->setPolicy($document, $operation, $changes),
                'add_category' => $this->addCategory($document, $operation, $languages, $changes),
                'set_category_text' => $this->setCategoryText($document, $operation, $languages, $changes),
                'set_category_default' => $this->setCategoryDefault($document, $operation, $changes),
                'remove_category' => $this->removeCategory($document, $operation, $changes),
                'add_service' => $this->addService($document, $operation, $catalogue, $changes),
                'set_service' => $this->setService($document, $operation, $changes),
                'set_service_setting' => $this->setServiceSetting($document, $operation, $catalogue, $changes),
                'remove_service' => $this->removeService($document, $operation, $changes),
                'add_cookie' => $this->addCookie($document, $operation, $changes),
                'set_cookie' => $this->setCookie($document, $operation, $changes),
                'set_cookie_text' => $this->setCookieText($document, $operation, $languages, $changes),
                'remove_cookie' => $this->removeCookie($document, $operation, $changes),
            };
            if ($problem !== null) {
                $problems[] = sprintf('operations[%d] %s: %s', $i, $name, $problem);
            }
        }

        return new PolicyPatchResult($document, $changes, $problems);
    }

    /**
     * The items joined for a message, or what to say when there are none.
     *
     * @param array<array-key, int|string> $items
     */
    private static function listOr(array $items, string $none): string
    {
        return $items === [] ? $none : implode(', ', $items);
    }

    /** The identifier a name gives to a category or an instance: lower case, letters and digits, "_" between (the rule of the admin). */
    public static function slug(string $name): string
    {
        $text = mb_strtolower($name);
        if (class_exists(Normalizer::class)) {
            $text = (string) preg_replace('/\p{Mn}+/u', '', (string) Normalizer::normalize($text, Normalizer::FORM_D));
        }

        return mb_substr(trim((string) preg_replace('/[^a-z0-9]+/', '_', $text), '_'), 0, 60);
    }

    // ---- the banner, the style, the settings

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<string>                      $languages
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setText(array &$document, array $op, array $languages, array &$changes): ?string
    {
        $key = $op['key'] ?? null;
        if (!is_string($key) || !in_array($key, self::TEXT_KEYS, true)) {
            return sprintf('"key" is one of %s.', implode(', ', self::TEXT_KEYS));
        }
        if (!is_string($op['value'] ?? null)) {
            return '"value" is the text.';
        }
        if (($problem = self::languageProblem($op['language'] ?? null, $languages)) !== null) {
            return $problem;
        }
        $language = (string) $op['language'];
        $before = (string) ($document['texts'][$language][$key] ?? '');
        if ($before !== $op['value']) {
            $document['texts'][$language][$key] = $op['value'];
            $changes[] = [sprintf('%s · %s', $language, $key), self::arrow($before, $op['value'])];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setStyle(array &$document, array $op, array &$changes): ?string
    {
        $field = $op['field'] ?? null;
        if (!is_string($field) || !in_array($field, self::STYLE_FIELDS, true)) {
            return sprintf('"field" is one of %s.', implode(', ', self::STYLE_FIELDS));
        }
        if (!is_string($op['value'] ?? null)) {
            return '"value" is the setting (an empty accent colour gives the default).';
        }
        $before = (string) ($document['policy']['style'][$field] ?? '');
        if ($before !== $op['value']) {
            $document['policy']['style'][$field] = $op['value'];
            $changes[] = [sprintf('style · %s', $field), self::arrow($before, $op['value'])];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setPolicy(array &$document, array $op, array &$changes): ?string
    {
        $field = $op['field'] ?? null;
        if (!is_string($field) || !in_array($field, self::POLICY_FIELDS, true)) {
            return sprintf('"field" is one of %s.', implode(', ', self::POLICY_FIELDS));
        }
        $value = $op['value'] ?? null;
        if ($field === 'retentionDays') {
            if (!is_int($value) && !(is_string($value) && preg_match('/^\d{1,4}$/', trim($value)) === 1)) {
                return '"value" is a number of days.';
            }
            $value = (int) $value;
        } elseif (!is_string($value)) {
            return '"value" is the name of the cookie.';
        }
        $before = $document['policy'][$field] ?? null;
        if ($before !== $value) {
            $document['policy'][$field] = $value;
            $changes[] = [sprintf('policy · %s', $field), self::arrow((string) $before, (string) $value)];
        }

        return null;
    }

    // ---- the categories

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<string>                      $languages
     * @param list<array{0: string, 1: string}> $changes
     */
    private function addCategory(array &$document, array $op, array $languages, array &$changes): ?string
    {
        if (($problem = self::languageProblem($op['language'] ?? null, $languages)) !== null) {
            return $problem;
        }
        $name = is_string($op['name'] ?? null) ? trim($op['name']) : '';
        if ($name === '') {
            return '"name" is the name of the category, in the language given.';
        }
        $identifier = self::slug($name);
        if (preg_match('/^[a-z][a-z0-9_]{1,59}$/', $identifier) !== 1) {
            return sprintf('the name gives the identifier "%s", which must start with a letter and have two characters at least: use a name written in letters.', $identifier);
        }
        if (self::categoryIndex($document, $identifier) !== null) {
            return sprintf('there is a category "%s" already.', $identifier);
        }
        $document['categories'][] = ['identifier' => $identifier, 'required' => false, 'defaultEnabled' => false, 'texts' => [(string) $op['language'] => ['name' => $name, 'description' => '']]];
        $changes[] = ['category · add', sprintf('«%s» as "%s", off by default', $name, $identifier)];

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<string>                      $languages
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setCategoryText(array &$document, array $op, array $languages, array &$changes): ?string
    {
        $index = self::categoryIndex($document, (string) ($op['identifier'] ?? ''));
        if ($index === null) {
            return self::noCategory($document, $op['identifier'] ?? null);
        }
        $key = $op['key'] ?? null;
        if (!is_string($key) || !in_array($key, self::CATEGORY_TEXT_KEYS, true)) {
            return sprintf('"key" is one of %s.', implode(', ', self::CATEGORY_TEXT_KEYS));
        }
        if (!is_string($op['value'] ?? null)) {
            return '"value" is the text.';
        }
        if (($problem = self::languageProblem($op['language'] ?? null, $languages)) !== null) {
            return $problem;
        }
        $language = (string) $op['language'];
        $before = (string) ($document['categories'][$index]['texts'][$language][$key] ?? '');
        if ($before !== $op['value']) {
            $document['categories'][$index]['texts'][$language][$key] = $op['value'];
            $changes[] = [sprintf('category %s · %s · %s', $op['identifier'], $language, $key), self::arrow($before, $op['value'])];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setCategoryDefault(array &$document, array $op, array &$changes): ?string
    {
        $index = self::categoryIndex($document, (string) ($op['identifier'] ?? ''));
        if ($index === null) {
            return self::noCategory($document, $op['identifier'] ?? null);
        }
        if (!is_bool($op['enabled'] ?? null)) {
            return '"enabled" is true or false: whether the category is on before the visitor chooses.';
        }
        if (($document['categories'][$index]['required'] ?? false) === true) {
            return sprintf('the category "%s" is required: it is always on.', $op['identifier']);
        }
        $before = ($document['categories'][$index]['defaultEnabled'] ?? false) === true;
        if ($before !== $op['enabled']) {
            $document['categories'][$index]['defaultEnabled'] = $op['enabled'];
            $changes[] = [sprintf('category %s · on by default', $op['identifier']), self::arrow($before ? 'yes' : 'no', $op['enabled'] ? 'yes' : 'no')];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function removeCategory(array &$document, array $op, array &$changes): ?string
    {
        $identifier = (string) ($op['identifier'] ?? '');
        $index = self::categoryIndex($document, $identifier);
        if ($index === null) {
            return self::noCategory($document, $op['identifier'] ?? null);
        }
        if ($identifier === 'necessary') {
            return 'the category "necessary" cannot be removed.';
        }
        $using = [];
        foreach ((array) ($document['services'] ?? []) as $service) {
            if (($service['category'] ?? null) === $identifier) {
                $using[] = 'service '.self::serviceLabel($service);
            }
        }
        foreach ((array) ($document['cookies'] ?? []) as $cookie) {
            if (($cookie['category'] ?? null) === $identifier) {
                $using[] = 'cookie '.($cookie['pattern'] ?? '?');
            }
        }
        if ($using !== []) {
            return sprintf('the category "%s" is still used by %s: move or remove them first.', $identifier, implode(', ', $using));
        }
        array_splice($document['categories'], $index, 1);
        $changes[] = ['category · remove', $identifier];

        return null;
    }

    // ---- the services

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param array<string, ServiceDefinition>  $catalogue
     * @param list<array{0: string, 1: string}> $changes
     */
    private function addService(array &$document, array $op, array $catalogue, array &$changes): ?string
    {
        $provider = (string) ($op['provider'] ?? '');
        $definition = $catalogue[$provider] ?? null;
        if ($definition === null) {
            return sprintf('there is no service "%s" (consent.catalogue lists them: %s).', $provider, implode(', ', array_keys($catalogue)));
        }
        $given = is_string($op['instance'] ?? null) ? trim($op['instance']) : '';
        if ($definition->multiple) {
            $instance = mb_substr(self::slug($given), 0, 40);
            if ($instance === '') {
                return sprintf('"%s" can be added several times: give "instance", a short name for this one.', $provider);
            }
        } elseif ($given !== '') {
            return sprintf('"%s" is added once: leave "instance" out.', $provider);
        } else {
            $instance = '';
        }
        if (self::serviceIndex($document, $provider, $instance) !== null) {
            return sprintf('the service %s is on the policy already.', self::serviceLabel(['provider' => $provider, 'instance' => $instance]));
        }

        // The category of the provider when the site has it; else the first one a visitor can refuse (never "necessary": it is always on, so
        // the service would run without consent).
        $category = $op['category'] ?? null;
        if ($category !== null) {
            if (!is_string($category) || self::categoryIndex($document, $category) === null) {
                return self::noCategory($document, $category);
            }
        } elseif (self::categoryIndex($document, $definition->category) !== null) {
            $category = $definition->category;
        } else {
            $category = $definition->category;
            foreach ((array) ($document['categories'] ?? []) as $candidate) {
                if (($candidate['required'] ?? false) !== true) {
                    $category = (string) $candidate['identifier'];
                    break;
                }
            }
        }

        $settings = array_fill_keys($definition->requiredSettings, '');
        foreach ((array) ($op['settings'] ?? []) as $name => $value) {
            if (!is_string($name) || !in_array($name, $definition->requiredSettings, true) || !is_scalar($value)) {
                return sprintf('"%s" has no setting "%s" (its settings: %s).', $provider, (string) $name, self::listOr($definition->requiredSettings, 'none'));
            }
            $settings[$name] = (string) $value;
        }

        $document['services'][] = ['provider' => $provider, 'instance' => $instance, 'category' => $category, 'settings' => $settings, 'enabled' => true];
        $shown = [];
        foreach ($settings as $name => $value) {
            $shown[] = sprintf('%s=%s', $name, $value === '' ? '(to fill)' : $value);
        }
        $changes[] = [sprintf('service · add %s', self::serviceLabel(['provider' => $provider, 'instance' => $instance])), trim(sprintf('in "%s"%s', $category, $shown === [] ? '' : ', '.implode(', ', $shown)))];

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setService(array &$document, array $op, array &$changes): ?string
    {
        $index = self::serviceIndex($document, (string) ($op['provider'] ?? ''), (string) ($op['instance'] ?? ''));
        if ($index === null) {
            return self::noService($document, $op);
        }
        if (!array_key_exists('enabled', $op) && !array_key_exists('category', $op)) {
            return 'give "enabled" (on or off) or "category".';
        }
        $label = self::serviceLabel($document['services'][$index]);
        if (array_key_exists('enabled', $op)) {
            if (!is_bool($op['enabled'])) {
                return '"enabled" is true or false.';
            }
            $before = ($document['services'][$index]['enabled'] ?? true) === true;
            if ($before !== $op['enabled']) {
                $document['services'][$index]['enabled'] = $op['enabled'];
                $changes[] = [sprintf('service %s · enabled', $label), self::arrow($before ? 'yes' : 'no', $op['enabled'] ? 'yes' : 'no')];
            }
        }
        if (array_key_exists('category', $op)) {
            if (!is_string($op['category']) || self::categoryIndex($document, $op['category']) === null) {
                return self::noCategory($document, $op['category']);
            }
            $before = (string) ($document['services'][$index]['category'] ?? '');
            if ($before !== $op['category']) {
                $document['services'][$index]['category'] = $op['category'];
                $changes[] = [sprintf('service %s · category', $label), self::arrow($before, $op['category'])];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param array<string, ServiceDefinition>  $catalogue
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setServiceSetting(array &$document, array $op, array $catalogue, array &$changes): ?string
    {
        $index = self::serviceIndex($document, (string) ($op['provider'] ?? ''), (string) ($op['instance'] ?? ''));
        if ($index === null) {
            return self::noService($document, $op);
        }
        $name = $op['name'] ?? null;
        $known = array_unique([...array_keys((array) ($document['services'][$index]['settings'] ?? [])), ...($catalogue[$document['services'][$index]['provider']]->requiredSettings ?? [])]);
        if (!is_string($name) || !in_array($name, $known, true)) {
            return sprintf('"name" is one of the settings of this service: %s.', self::listOr($known, 'it has none'));
        }
        if (!is_string($op['value'] ?? null)) {
            return '"value" is the text of the setting.';
        }
        $before = (string) ($document['services'][$index]['settings'][$name] ?? '');
        if ($before !== $op['value']) {
            $document['services'][$index]['settings'][$name] = $op['value'];
            $changes[] = [sprintf('service %s · %s', self::serviceLabel($document['services'][$index]), $name), self::arrow($before, $op['value'])];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function removeService(array &$document, array $op, array &$changes): ?string
    {
        $index = self::serviceIndex($document, (string) ($op['provider'] ?? ''), (string) ($op['instance'] ?? ''));
        if ($index === null) {
            return self::noService($document, $op);
        }
        $label = self::serviceLabel($document['services'][$index]);
        array_splice($document['services'], $index, 1);
        $changes[] = ['service · remove', $label];

        return null;
    }

    // ---- the cookies

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function addCookie(array &$document, array $op, array &$changes): ?string
    {
        $pattern = is_string($op['pattern'] ?? null) ? trim($op['pattern']) : '';
        if ($pattern === '') {
            return '"pattern" is the name of the cookie ("*" allowed at the end: "_ga_*").';
        }
        if (self::cookieIndex($document, $pattern) !== null) {
            return sprintf('the cookie "%s" is declared already.', $pattern);
        }
        // The category is asked for, not guessed: a cookie put in "necessary" by default would run before any consent.
        $category = $op['category'] ?? null;
        if (!is_string($category) || self::categoryIndex($document, $category) === null) {
            return '"category" is needed: '.self::noCategory($document, $category);
        }
        $document['cookies'][] = ['pattern' => $pattern, 'category' => $category, 'provider' => null, 'lifetime' => null, 'texts' => []];
        $changes[] = ['cookie · add', sprintf('%s in "%s"', $pattern, $category)];

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setCookie(array &$document, array $op, array &$changes): ?string
    {
        $index = self::cookieIndex($document, (string) ($op['pattern'] ?? ''));
        if ($index === null) {
            return self::noCookie($document, $op['pattern'] ?? null);
        }
        if (!array_key_exists('category', $op) && !array_key_exists('vendor', $op) && !array_key_exists('lifetime', $op)) {
            return 'give "category", "vendor" (who sets the cookie) or "lifetime" (how long it lasts, as a text: "1 year").';
        }
        $pattern = (string) $op['pattern'];
        if (array_key_exists('category', $op)) {
            if (!is_string($op['category']) || self::categoryIndex($document, $op['category']) === null) {
                return self::noCategory($document, $op['category']);
            }
            $before = (string) ($document['cookies'][$index]['category'] ?? '');
            if ($before !== $op['category']) {
                $document['cookies'][$index]['category'] = $op['category'];
                $changes[] = [sprintf('cookie %s · category', $pattern), self::arrow($before, $op['category'])];
            }
        }
        foreach (['vendor' => 'provider', 'lifetime' => 'lifetime'] as $given => $field) {
            if (!array_key_exists($given, $op)) {
                continue;
            }
            if (!is_string($op[$given])) {
                return sprintf('"%s" is a text.', $given);
            }
            $after = trim($op[$given]) === '' ? null : trim($op[$given]);
            $before = $document['cookies'][$index][$field] ?? null;
            if ($before !== $after) {
                $document['cookies'][$index][$field] = $after;
                $changes[] = [sprintf('cookie %s · %s', $pattern, $given), self::arrow((string) $before, (string) $after)];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<string>                      $languages
     * @param list<array{0: string, 1: string}> $changes
     */
    private function setCookieText(array &$document, array $op, array $languages, array &$changes): ?string
    {
        $index = self::cookieIndex($document, (string) ($op['pattern'] ?? ''));
        if ($index === null) {
            return self::noCookie($document, $op['pattern'] ?? null);
        }
        if (!is_string($op['value'] ?? null)) {
            return '"value" is what the cookie is for, in the language given.';
        }
        if (($problem = self::languageProblem($op['language'] ?? null, $languages)) !== null) {
            return $problem;
        }
        $language = (string) $op['language'];
        $before = (string) ($document['cookies'][$index]['texts'][$language]['description'] ?? '');
        if ($before !== $op['value']) {
            $document['cookies'][$index]['texts'][$language]['description'] = $op['value'];
            $changes[] = [sprintf('cookie %s · %s', $op['pattern'], $language), self::arrow($before, $op['value'])];
        }

        return null;
    }

    /**
     * @param array<string, mixed>              $document
     * @param array<string, mixed>              $op
     * @param list<array{0: string, 1: string}> $changes
     */
    private function removeCookie(array &$document, array $op, array &$changes): ?string
    {
        $index = self::cookieIndex($document, (string) ($op['pattern'] ?? ''));
        if ($index === null) {
            return self::noCookie($document, $op['pattern'] ?? null);
        }
        array_splice($document['cookies'], $index, 1);
        $changes[] = ['cookie · remove', (string) $op['pattern']];

        return null;
    }

    // ---- lookups and words

    /** @param array<string, mixed> $document */
    private static function categoryIndex(array $document, string $identifier): ?int
    {
        foreach ((array) ($document['categories'] ?? []) as $i => $category) {
            if (($category['identifier'] ?? null) === $identifier) {
                return (int) $i;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $document */
    private static function serviceIndex(array $document, string $provider, string $instance): ?int
    {
        foreach ((array) ($document['services'] ?? []) as $i => $service) {
            if (($service['provider'] ?? null) === $provider && (string) ($service['instance'] ?? '') === $instance) {
                return (int) $i;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $document */
    private static function cookieIndex(array $document, string $pattern): ?int
    {
        foreach ((array) ($document['cookies'] ?? []) as $i => $cookie) {
            if (($cookie['pattern'] ?? null) === $pattern) {
                return (int) $i;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $service */
    private static function serviceLabel(array $service): string
    {
        $instance = (string) ($service['instance'] ?? '');

        return (string) ($service['provider'] ?? '?').($instance === '' ? '' : ' · '.$instance);
    }

    /** @param array<string, mixed> $document */
    private static function noCategory(array $document, mixed $identifier): string
    {
        $known = array_map(static fn (array $c): string => (string) $c['identifier'], array_values((array) ($document['categories'] ?? [])));
        if (!is_scalar($identifier)) {
            return sprintf('give the identifier of a category (the categories: %s).', self::listOr($known, 'none'));
        }

        return sprintf('there is no category "%s" (the categories: %s).', (string) $identifier, self::listOr($known, 'none'));
    }

    /**
     * @param array<string, mixed> $document
     * @param array<string, mixed> $op
     */
    private static function noService(array $document, array $op): string
    {
        $known = array_map(self::serviceLabel(...), array_values((array) ($document['services'] ?? [])));

        return sprintf('the policy has no service %s (its services: %s).', self::serviceLabel($op), self::listOr($known, 'none'));
    }

    /** @param array<string, mixed> $document */
    private static function noCookie(array $document, mixed $pattern): string
    {
        $known = array_map(static fn (array $c): string => (string) $c['pattern'], array_values((array) ($document['cookies'] ?? [])));

        return sprintf('there is no cookie "%s" (the cookies: %s).', is_scalar($pattern) ? (string) $pattern : '?', self::listOr($known, 'none'));
    }

    /** @param list<string> $languages */
    private static function languageProblem(mixed $language, array $languages): ?string
    {
        if (is_string($language) && in_array($language, $languages, true)) {
            return null;
        }

        return sprintf('"language" is one of the languages of the site: %s.', self::listOr($languages, 'none'));
    }

    /** "before → after", each shortened: what a line of the approval shows. */
    private static function arrow(string $before, string $after): string
    {
        return sprintf('%s → %s', self::quote($before), self::quote($after));
    }

    private static function quote(string $text): string
    {
        $one = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($one === '') {
            return '(empty)';
        }

        return '«'.(mb_strlen($one) > self::SHOWN ? mb_substr($one, 0, self::SHOWN).'…' : $one).'»';
    }
}
