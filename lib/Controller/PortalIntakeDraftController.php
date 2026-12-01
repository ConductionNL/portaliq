<?php

/**
 * Portaliq Portal Intake Draft Controller
 *
 * "Save and continue later" on a bound form: save the answers so far, find
 * the signed-in resident's own saved answers, and resume an anonymous
 * visitor's answers by the code they were given (REQ-ICQ-005). The answers
 * live in an OpenRegister journey run (FormRunDrafts); saving creates no case.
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\FormRunDraftsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use OCP\IRequest;

/**
 * The three draft routes of a bound form. The subject is read from the
 * bearer here, never from the request body: an anonymous request saves an
 * anonymous run, and only a signed-in request reads a run without a code.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class PortalIntakeDraftController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest                           $request  The request.
	 * @param PortalResolverInterface            $portals  Resolves the portal being visited.
	 * @param PortalFormBindingResolverInterface $bindings Resolves the form and what it renders to.
	 * @param PortalSessionServiceInterface      $session  Resolves the signed-in subject from the bearer.
	 * @param FormRunDraftsInterface             $drafts   Saves and reads the journey run.
	 * @param IL10N                              $l10n     Translates what the visitor reads.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly PortalSessionServiceInterface $session,
		private readonly FormRunDraftsInterface $drafts,
		private readonly IL10N $l10n,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Save the answers so far. Creates no case.
	 *
	 * @param string               $route   The form page.
	 * @param array<string, mixed> $answers The answers so far, by field name.
	 * @param string               $code    An anonymous visitor's code from an earlier save, or ''.
	 * @param string               $portal  The portal's slug; empty resolves it from the host.
	 *
	 * @return JSONResponse `{saved: true, savedAt, keptUntil, code?}`; 404 for no such form,
	 *                      409 for a form that keeps no drafts, the run's refusal, or 503.
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function save(string $route = '', array $answers = [], string $code = '', string $portal = ''): JSONResponse {
		$bound = $this->bound(route: $route, portal: $portal);
		if ($bound === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		[$binding, $render] = $bound;
		$saved = $this->drafts->save(binding: $binding, render: $render, answers: $answers, subjectRef: $this->subjectRef(), code: $code);
		if ($saved['ok'] === false) {
			return new JSONResponse(['error' => (string)($saved['error'] ?? 'draft_refused')], (int)$saved['status']);
		}

		$body = ['saved' => true, 'savedAt' => $saved['savedAt'] ?? null, 'keptUntil' => $saved['keptUntil'] ?? null];
		if (isset($saved['code']) === true) {
			$body['code'] = $saved['code'];
		}

		return new JSONResponse($body);
	}//end save()

	/**
	 * The signed-in resident's own saved answers for the form, or none.
	 *
	 * @param string $route  The form page.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 *
	 * @return JSONResponse `{draft: {answers, savedAt, keptUntil}|null}`; 401 without a session, 404 for no such form.
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function own(string $route = '', string $portal = ''): JSONResponse {
		$subjectRef = $this->subjectRef();
		if ($subjectRef === '') {
			return new JSONResponse(['error' => 'unauthenticated'], Http::STATUS_UNAUTHORIZED);
		}

		$bound = $this->bound(route: $route, portal: $portal);
		if ($bound === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		[$binding, $render] = $bound;

		return new JSONResponse(['draft' => $this->drafts->own(binding: $binding, render: $render, subjectRef: $subjectRef)]);
	}//end own()

	/**
	 * Resume by code. A wrong code, a code of another run and a code of
	 * another form answer the same 404 with the same words.
	 *
	 * @param string $route  The form page.
	 * @param string $code   The code the visitor kept.
	 * @param string $portal The portal's slug; empty resolves it from the host.
	 *
	 * @return JSONResponse `{draft: {answers, savedAt, keptUntil}}`, or 404.
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	public function resume(string $route = '', string $code = '', string $portal = ''): JSONResponse {
		$bound = $this->bound(route: $route, portal: $portal);
		$draft = null;
		if ($bound !== null) {
			[$binding, $render] = $bound;
			$draft = $this->drafts->resume(binding: $binding, render: $render, code: $code);
		}

		if ($draft === null) {
			return new JSONResponse(
				['error' => 'draft_not_found', 'message' => $this->l10n->t('We could not find answers for this code.')],
				Http::STATUS_NOT_FOUND
			);
		}

		return new JSONResponse(['draft' => $draft]);
	}//end resume()

	/**
	 * The form on the visited portal and what it renders to, or null.
	 *
	 * @param string $route  The form page.
	 * @param string $portal The portal's slug, or '' for the host's portal.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>}|null
	 */
	private function bound(string $route, string $portal): ?array {
		$slug = null;
		if ($portal !== '') {
			$slug = $portal;
		}

		$site = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		if ($site === null || $route === '') {
			return null;
		}

		$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		if ($binding === null) {
			return null;
		}

		return [$binding, $this->bindings->render(binding: $binding)];
	}//end bound()

	/**
	 * The signed-in subject's reference from the bearer, or ''.
	 *
	 * @return string
	 */
	private function subjectRef(): string {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));

		return (string)($subject['subjectRef'] ?? '');
	}//end subjectRef()
}//end class
