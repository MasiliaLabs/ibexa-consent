<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Snapshot;

/**
 * A short identity of a document: two documents that say the same thing have the same one, whatever the order of their keys.
 *
 * @internal
 */
final class DocumentFingerprint
{
    /** @param array<string, mixed> $document */
    public static function of(array $document): string
    {
        return hash('sha256', json_encode(self::canonical($document), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map(self::canonical(...), $value);
        if (!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
