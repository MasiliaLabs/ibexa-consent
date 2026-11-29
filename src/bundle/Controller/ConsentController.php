<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller;

use Ibexa\Contracts\AdminUi\Controller\Controller;
use Masilia\Bundle\IbexaConsent\Consent\PreviewAssets;
use Masilia\Bundle\IbexaConsent\Security\ConsentAccess;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Access\SiteScope;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The pages of the cookies in the admin: the list of the policies the roles of the user allow him to see, and the editor of one of
 * them. Each is a shell that loads a React application, which reads and writes through ConsentApiController.
 *
 * @internal
 */
final class ConsentController extends Controller
{
    public const string ROUTE_LIST = 'masilia.ibexa_consent.page';
    public const string ROUTE_EDIT = 'masilia.ibexa_consent.edit';

    public function __construct(
        private readonly PreviewAssets $previewAssets,
        private readonly SiteScope $scope,
        private readonly SiteRegistry $sites,
        private readonly ConsentAccess $access,
    ) {
    }

    public function performAccessCheck(): void
    {
        parent::performAccessCheck();
        if (!$this->access->mayEnter()) {
            throw $this->createAccessDeniedException('Your roles give you no access to the cookie policies.');
        }
    }

    #[Route('/consent', name: self::ROUTE_LIST, methods: ['GET'])]
    public function page(): Response
    {
        return $this->render('@ibexadesign/consent/page.html.twig', ['view' => 'list', 'site' => null, 'previewHead' => '']);
    }

    /** The editor of the policy of a site: a site that does not exist is a 404, one the roles of the user do not let him see a 403. */
    #[Route('/consent/{site}', name: self::ROUTE_EDIT, requirements: ['site' => '[A-Za-z0-9_\-]+'], methods: ['GET'])]
    public function edit(string $site): Response
    {
        $found = $this->sites->find($site);
        if ($found === null) {
            throw $this->createNotFoundException(sprintf('The site "%s" does not exist.', $site));
        }
        if (!$this->scope->can($found, 'view')) {
            throw $this->createAccessDeniedException(sprintf('Your roles do not allow you to see the cookie policy of the site "%s".', $site));
        }

        return $this->render('@ibexadesign/consent/page.html.twig', ['view' => 'edit', 'site' => $found, 'previewHead' => $this->previewAssets->stylesheets()]);
    }
}
