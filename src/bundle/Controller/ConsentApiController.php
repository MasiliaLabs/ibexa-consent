<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller;

use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What the consent page of the admin asks for, as JSON. Seen with masilia_consent/view, changed with masilia_consent/manage; an editor
 * only reaches the sites of the admin siteaccess he works in (SiteScope): any other site answers 403. A write carries the CSRF token of
 * the page in the X-CSRF-Token header (see CsrfTokenSubscriber).
 */
#[Route('/api/masilia/consent')]
final class ConsentApiController extends Controller
{
    public const ROUTE_PREFIX = 'masilia.ibexa_consent.api.';

    public function __construct(
        private readonly SiteScope $scope,
        private readonly PolicyEditor $editor,
        private readonly PolicyValidator $validator,
        private readonly PolicyInitializer $initializer,
        private readonly LogRecorder $log,
    ) {
    }

    public function performAccessCheck(): void
    {
        parent::performAccessCheck();
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'view'));
    }

    #[Route('/sites', name: self::ROUTE_PREFIX . 'sites', methods: ['GET'])]
    public function sites(Request $request): JsonResponse
    {
        $sites = $this->scope->allowed($this->adminSiteaccess($request));

        return new JsonResponse([
            'canManage' => $this->isGranted(new Attribute('masilia_consent', 'manage')),
            'sites' => array_map(static fn (Site $s): array => ['identifier' => $s->identifier, 'name' => $s->name, 'status' => $s->status->value], $sites),
        ]);
    }

    #[Route('/sites/{site}', name: self::ROUTE_PREFIX . 'read', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function read(Request $request, string $site): JsonResponse
    {
        try {
            $entry = $this->scope->assert($site, $this->adminSiteaccess($request));
        } catch (SiteNotAllowed $e) {
            return $this->forbidden($e);
        }

        return new JsonResponse($this->editor->read($entry));
    }

    #[Route('/sites/{site}/init', name: self::ROUTE_PREFIX . 'init', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function init(Request $request, string $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        try {
            $entry = $this->scope->assert($site, $this->adminSiteaccess($request));
        } catch (SiteNotAllowed $e) {
            return $this->forbidden($e);
        }
        $this->initializer->initialize($entry->identifier, SiteLanguages::of($entry));

        return new JsonResponse($this->editor->read($entry));
    }

    #[Route('/sites/{site}', name: self::ROUTE_PREFIX . 'save', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['PUT'])]
    public function save(Request $request, string $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        try {
            $entry = $this->scope->assert($site, $this->adminSiteaccess($request));
        } catch (SiteNotAllowed $e) {
            return $this->forbidden($e);
        }
        $body = json_decode($request->getContent(), true);
        if (!is_array($body)) {
            return $this->error('invalid_body', 'The body must be a JSON document.', Response::HTTP_BAD_REQUEST);
        }
        $problems = $this->validator->validate($body);
        if ($problems !== []) {
            return $this->error('invalid', 'The policy has problems.', Response::HTTP_UNPROCESSABLE_ENTITY, $problems);
        }
        if (!$this->editor->read($entry)['exists']) {
            return $this->error('no_policy', 'This site has no policy yet: create it first.', Response::HTTP_CONFLICT);
        }
        $this->editor->save($entry, $body);

        return new JsonResponse($this->editor->read($entry));
    }

    #[Route('/sites/{site}/publish', name: self::ROUTE_PREFIX . 'publish', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['POST'])]
    public function publish(Request $request, string $site): JsonResponse
    {
        $this->denyAccessUnlessGranted(new Attribute('masilia_consent', 'manage'));
        try {
            $entry = $this->scope->assert($site, $this->adminSiteaccess($request));
        } catch (SiteNotAllowed $e) {
            return $this->forbidden($e);
        }
        if (!$this->editor->read($entry)['exists']) {
            return $this->error('no_policy', 'This site has no policy yet: create it first.', Response::HTTP_CONFLICT);
        }
        $this->editor->publish($entry);

        return new JsonResponse($this->editor->read($entry));
    }

    #[Route('/sites/{site}/log', name: self::ROUTE_PREFIX . 'log', requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function log(Request $request, string $site): JsonResponse
    {
        try {
            $entry = $this->scope->assert($site, $this->adminSiteaccess($request));
        } catch (SiteNotAllowed $e) {
            return $this->forbidden($e);
        }

        return new JsonResponse(['entries' => $this->log->recent($entry->identifier, $request->query->getInt('limit', 100))]);
    }

    private function adminSiteaccess(Request $request): string
    {
        $siteaccess = $request->attributes->get('siteaccess');

        return $siteaccess instanceof SiteAccess ? $siteaccess->name : '';
    }

    private function forbidden(SiteNotAllowed $e): JsonResponse
    {
        return $this->error('forbidden_site', $e->getMessage(), Response::HTTP_FORBIDDEN);
    }

    /** @param list<array{path: string, message: string}> $problems */
    private function error(string $code, string $message, int $status, array $problems = []): JsonResponse
    {
        return new JsonResponse(['error' => ['code' => $code, 'message' => $message], 'problems' => $problems], $status);
    }
}
