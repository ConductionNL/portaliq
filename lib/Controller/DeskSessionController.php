<?php

/**
 * Portaliq Desk Session Controller
 *
 * "Inloggen met werkaccount": an employee in the portal's desk group turns
 * their Nextcloud session into a portal session for filling one kind of form
 * in for a resident or a company.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\OnBehalfFillingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;

/**
 * Nextcloud checks the password; this only checks the desk group and the form.
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- the count includes the route attributes
 *   (NoAdminRequired, NoCSRFRequired, ...) a controller declares.
 */
class DeskSessionController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                           $request      The request.
	 * @param IUserSession                       $userSession  The caller's Nextcloud session.
	 * @param IURLGenerator                      $urlGenerator Builds the login and return addresses.
	 * @param PortalResolverInterface            $portals      Resolves the portal.
	 * @param PortalFormBindingResolverInterface $bindings     Resolves the form.
	 * @param PortalSessionServiceInterface      $session      Mints the portal session.
	 * @param OnBehalfFillingInterface           $onBehalf     The desk group and form checks.
	 */
	public function __construct(
		IRequest $request,
		private readonly IUserSession $userSession,
		private readonly IURLGenerator $urlGenerator,
		private readonly PortalResolverInterface $portals,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly PortalSessionServiceInterface $session,
		private readonly OnBehalfFillingInterface $onBehalf,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Start a desk session for one form.
	 *
	 * Not signed in to Nextcloud: 302 to Nextcloud's own login form, back here
	 * afterwards. A portal or form that does not exist, or a form that does
	 * not allow staff: 404. A user outside the portal's desk group: 403
	 * `not_desk_staff`. Otherwise 302 to `returnTo` (a path on this instance)
	 * or the portal's site, with the bearer in the URL fragment.
	 *
	 * The session's trust is `low`, like every Nextcloud sign-in; the intake
	 * accepts it only for a form that allows staff and only while the user is
	 * still in the desk group.
	 *
	 * @param string $portal   The portal's slug.
	 * @param string $route    The form page.
	 * @param string $returnTo Where to send the browser afterwards: a path on this instance.
	 *
	 * @return Response
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-an-employee-can-fill-in-a-form-for-a-resident-or-company-req-rif-005
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function start(string $portal = '', string $route = '', string $returnTo = ''): Response {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return $this->loginRedirect();
		}

		return $this->deskSession(user: $user, asked: compact('portal', 'route', 'returnTo'));
	}//end start()

	/**
	 * Resolve the portal and the form for a signed-in user and open their desk session.
	 *
	 * @param IUser                $user  The signed-in user.
	 * @param array<string, string> $asked The requested portal, route and return address.
	 *
	 * @return Response The redirect into the portal, or a refusal.
	 */
	private function deskSession(IUser $user, array $asked): Response {
		$slug = null;
		if ($asked['portal'] !== '') {
			$slug = $asked['portal'];
		}

		$site = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $asked['route']);
		if ($binding === null || $this->onBehalf->offered(binding: $binding) === false) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		return $this->issueDeskSession(user: $user, site: $site, binding: $binding, returnTo: $asked['returnTo']);
	}//end deskSession()

	/**
	 * Open the desk session of a desk employee on a portal's form and send them to it.
	 *
	 * @param IUser                $user     The signed-in user.
	 * @param array<string, mixed> $site     The resolved portal.
	 * @param array<string, mixed> $binding  The form binding.
	 * @param string               $returnTo The requested return address.
	 *
	 * @return Response The redirect into the portal, or a refusal.
	 */
	private function issueDeskSession(IUser $user, array $site, array $binding, string $returnTo): Response {
		$employee = $this->onBehalf->employee(site: $site, binding: $binding, uid: $user->getUID());
		if ($employee === null) {
			return new JSONResponse(['error' => 'not_desk_staff'], Http::STATUS_FORBIDDEN);
		}

		$issued = $this->issueFor(employee: $employee, site: $site);
		if ($issued === null) {
			return new JSONResponse(['error' => 'not_configured'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		// The bearer travels in the fragment, which never reaches a server or a log.
		return new RedirectResponse(
			$this->urlGenerator->getAbsoluteURL($this->landingPath(site: $site, returnTo: $returnTo)) . '#token=' . rawurlencode((string)$issued['token']),
			Http::STATUS_FOUND
		);
	}//end issueDeskSession()

	/**
	 * Issue the low-trust desk session of an employee, scoped to this portal only.
	 *
	 * @param array<string, mixed> $employee The desk employee.
	 * @param array<string, mixed> $site     The resolved portal.
	 *
	 * @return array<string, mixed>|null The issued session, or null when none could be issued.
	 */
	private function issueFor(array $employee, array $site): ?array {
		return $this->session->issueSession(
			subjectRef: $employee['uid'],
			audience: OnBehalfFillingInterface::AUDIENCE,
			organisation: (string)($site['organisation'] ?? ''),
			trust: 'low',
			roles: [OnBehalfFillingInterface::AUDIENCE . ':fill'],
			provider: OnBehalfFillingInterface::PROVIDER,
			// The desk session works on this portal only (portal-scoping-and-auth Task 4).
			portal: (string)($site['slug'] ?? '')
		);
	}//end issueFor()

	/**
	 * Send a signed-out visitor to the login form, back to this request afterwards.
	 *
	 * @return RedirectResponse
	 */
	private function loginRedirect(): RedirectResponse {
		return new RedirectResponse(
			$this->urlGenerator->linkToRoute('core.login.showLoginForm', ['redirect_url' => $this->request->getRequestUri()]),
			Http::STATUS_FOUND
		);
	}//end loginRedirect()

	/**
	 * Where the desk session lands: the local return address, else the portal's site.
	 *
	 * @param array<string, mixed> $site The resolved portal.
	 * @param string $returnTo The requested return address.
	 *
	 * @return string
	 */
	private function landingPath(array $site, string $returnTo): string {
		if (self::isLocalPath(path: $returnTo) === true) {
			return $returnTo;
		}

		return '/apps/portaliq/site?portal=' . rawurlencode((string)($site['slug'] ?? ''));
	}//end landingPath()

	/**
	 * Whether a return address is a path on this instance, not another host.
	 *
	 * @param string $path The requested return address.
	 *
	 * @return bool
	 */
	private static function isLocalPath(string $path): bool {
		return str_starts_with($path, '/') === true
			&& str_starts_with($path, '//') === false
			&& str_contains($path, '\\') === false
			&& preg_match('/[\x00-\x1F]/', $path) !== 1;
	}//end isLocalPath()
}//end class
