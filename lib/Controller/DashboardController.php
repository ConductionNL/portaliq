<?php

/**
 * Portaliq Dashboard Controller
 *
 * Controller for the main Portaliq dashboard page.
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AdminMenuAccessInterface;
use OCA\Portaliq\Kernel\Contracts\NextcloudRegistrationDoorInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Controller for the main Portaliq dashboard page.
 *
 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
 */
class DashboardController extends Controller {
	/**
	 * The walkthrough's `completionConfigKey` in `src/manifest.json`; its progress is this key plus `-progress`.
	 */
	public const WALKTHROUGH_KEY = 'walkthrough_completed_version';

	/**
	 * Constructor for the DashboardController.
	 *
	 * @param IRequest             $request      The request object
	 * @param AdminMenuAccessInterface|null $access       Which pages the signed-in user may use.
	 * @param IInitialState|null   $initialState Hands those flags to the app.
	 * @param NextcloudRegistrationDoorInterface|null $residents Which portal a resident belongs to (REQ-NCL-006).
	 * @param IUserSession|null    $userSession  The signed-in user.
	 * @param IURLGenerator|null   $urls         Builds the portal's account route.
	 * @param PreferencesController|null $preferences Reads the walkthrough preferences the page carries.
	 * @param SetupController|null $setup        Answers the setup status an administrator's page carries.
	 * @param IGroupManager|null   $groups       Tells whether the signed-in user is an administrator.
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly ?AdminMenuAccessInterface $access=null,
		private readonly ?IInitialState $initialState=null,
		private readonly ?NextcloudRegistrationDoorInterface $residents=null,
		private readonly ?IUserSession $userSession=null,
		private readonly ?IURLGenerator $urls=null,
		private readonly ?PreferencesController $preferences=null,
		private readonly ?SetupController $setup=null,
		private readonly ?IGroupManager $groups=null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Render the main dashboard page.
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 *
	 * @return Response The app, or a resident's way back to their portal.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-a-resident-who-opens-the-workplace-is-sent-back-to-their-portal-req-ncl-006
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	public function page(): Response {
		// A resident is not a workplace user. Nextcloud's registration app
		// ends on the instance's default page, which the tenant points here;
		// a member of a portal's resident group goes on to that portal's
		// account route, which signs them in to the portal
		// (nextcloud-account-registration REQ-NCL-006).
		$back = $this->residentWayBack();
		if ($back !== null) {
			return $back;
		}

		// The app is staff's workplace. A signed-in account that is neither a
		// resident nor staff (a self-registered account outside the resident
		// group, an account in no group) is refused rather than shown the
		// staff dashboard. Without the access service nobody can be shown to
		// be staff, so the page fails closed (close-portaliq-register-to-staff).
		if ($this->access === null || $this->access->isStaff() === false) {
			return $this->refusal();
		}

		// The app menu shows only the pages this user's role may use
		// (admin-menu-follows-roles). Without the flags the app shows the
		// pages every signed-in user may use, never more.
		if ($this->initialState !== null) {
			$this->initialState->provideInitialState('access', $this->access->forCurrentUser());
			// The two walkthrough preferences the shell reads on every page
			// travel with it, so that boot burst loses two requests.
			$this->initialState->provideLazyInitialState('walkthrough_preferences', fn (): ?array => $this->walkthroughPreferences());
			// Every stored preference (the saved-view menu, list columns) and an
			// administrator's setup status travel with it too: nextcloud-vue reads
			// `user_preferences` and `setup_status` before it asks
			// `GET /api/preferences/{key}` and `GET /api/setup/status`.
			$this->initialState->provideLazyInitialState('user_preferences', fn (): ?array => $this->preferences?->allPreferences());
			$this->initialState->provideLazyInitialState('setup_status', fn (): ?array => $this->setupStatus());
		}

		return new TemplateResponse(AppIdentity::APP_ID, 'index');
	}//end page()

	/**
	 * Serve the SPA for deep links (Vue history mode). Delegates to {@see page()}.
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 *
	 * @return Response
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-002
	 */
	public function catchAll(): Response {
		return $this->page();
	}//end catchAll()

	/**
	 * The page a signed-in account that is not staff gets: Nextcloud's 403.
	 *
	 * @return TemplateResponse The refusal, with status 403.
	 *
	 * @spec openspec/changes/close-portaliq-register-to-staff/specs/admin-ui/spec.md#requirement-only-staff-may-open-portaliqs-nextcloud-app-and-read-its-register
	 */
	private function refusal(): TemplateResponse {
		$response = new TemplateResponse('core', '403', [], TemplateResponse::RENDER_AS_GUEST);
		$response->setStatus(Http::STATUS_FORBIDDEN);

		return $response;
	}//end refusal()

	/**
	 * The redirect to a resident's portal, or null for anybody else.
	 *
	 * The address is the portal's account route, built from its route name
	 * and the portal's own slug; nothing in it comes from the request.
	 *
	 * @return RedirectResponse|null
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-a-resident-who-opens-the-workplace-is-sent-back-to-their-portal-req-ncl-006
	 */
	private function residentWayBack(): ?RedirectResponse {
		if ($this->residents === null || $this->userSession === null || $this->urls === null) {
			return null;
		}

		$user = $this->userSession->getUser();
		if ($user === null) {
			return null;
		}

		$portal = $this->residents->residentPortalOf(uid: $user->getUID());
		if ($portal === null) {
			return null;
		}

		return new RedirectResponse(
			$this->urls->linkToRoute('portaliq.session.nextcloud', ['portal' => (string)$portal['slug']]),
			Http::STATUS_FOUND
		);
	}//end residentWayBack()

	/**
	 * The two walkthrough preferences the shell reads on every page, or null when either read fails.
	 *
	 * The CnAppRoot of nextcloud-vue reads `walkthrough_preferences` (`{seen,
	 * progress}`, each the stored value or null) before it asks `GET
	 * /api/preferences/{key}` for them; carried here, those two requests leave
	 * the page's boot burst (filinq#2644, learniq#3047). Read through the
	 * preferences controller, so the key sanitising and the signed-in user are
	 * the endpoint's own. Null means the shell asks the endpoint as before.
	 *
	 * @return array{seen: string|null, progress: string|null}|null The preferences, or null.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	private function walkthroughPreferences(): ?array {
		if ($this->preferences === null) {
			return null;
		}

		$seen     = $this->preferenceValue(response: $this->preferences->getPreference(key: self::WALKTHROUGH_KEY));
		$progress = $this->preferenceValue(response: $this->preferences->getPreference(key: self::WALKTHROUGH_KEY.'-progress'));
		if ($seen === false || $progress === false) {
			return null;
		}

		return ['seen' => $seen, 'progress' => $progress];
	}//end walkthroughPreferences()

	/**
	 * The setup status for an administrator's page, or null for anybody else.
	 *
	 * `GET /api/setup/status` is admin-only, so only an administrator's page
	 * carries its answer; anybody else's page carries nothing and the shell
	 * asks the endpoint as before (a delegated administrator keeps that read).
	 *
	 * @return array|null The status document, or null.
	 *
	 * @spec openspec/changes/page-carries-the-readers-preferences/specs/dashboard-page/spec.md#requirement-the-page-carries-what-the-shell-reads-on-every-page
	 */
	private function setupStatus(): ?array {
		if ($this->setup === null || $this->groups === null || $this->userSession === null) {
			return null;
		}

		$user = $this->userSession->getUser();
		if ($user === null || $this->groups->isAdmin($user->getUID()) === false) {
			return null;
		}

		$data = $this->setup->status()->getData();

		return is_array($data) === true ? $data : null;
	}//end setupStatus()

	/**
	 * The stored value a `GET /api/preferences/{key}` answer carries, or false when it is not a plain answer.
	 *
	 * @param JSONResponse $response The preferences endpoint's answer.
	 *
	 * @return string|null|false The value (null when unset), or false on a failed read.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	private function preferenceValue(JSONResponse $response): string|null|false {
		$data = $response->getData();
		if ($response->getStatus() !== Http::STATUS_OK || is_array($data) === false || array_key_exists('value', $data) === false) {
			return false;
		}

		if (is_string($data['value']) === false) {
			return null;
		}

		return $data['value'];
	}//end preferenceValue()
}//end class
