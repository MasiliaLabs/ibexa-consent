<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

/**
 * What a list of operations did to a document: the new document, a line per change for the person who approves it, and what stopped it.
 *
 * @internal
 */
final readonly class PolicyPatchResult
{
    /**
     * @param array<string, mixed>              $document
     * @param list<array{0: string, 1: string}> $changes  (label, value) lines, in the order of the operations; an operation that changes nothing has none
     * @param list<string>                      $problems "operations[2] add_service: …": the document is not to be saved while there is one
     */
    public function __construct(
        public array $document,
        public array $changes,
        public array $problems,
    ) {
    }

    public function ok(): bool
    {
        return $this->problems === [];
    }
}
