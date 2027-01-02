<?php

/**
 * Portaliq Portal Embed Controller
 *
 * A portal intake form framed on somebody else's website: the frame route, and
 * the submission that comes back from it.
 *
 * Three things are deliberate here and each one is a rule in the spec. The
 * origin list is checked before the form is resolved, so a disallowed origin
 * never causes a schema read. The frame carries no session: it reads no bearer
 * and offers no login, so a visitor signed in to the portal in another tab is
 * anonymous inside it. And the submission takes the ordinary anonymous intake
 * path, so a case app needs no change for an embedded case to arrive.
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
 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmbedGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalEmbedThrottleInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormValidatorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCA\Portaliq\Kernel\DestinationRefusal;

/**
 * Serves the framed form and takes its submissions.
 *
 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one dependency per step:
 * resolve the portal, the binding, the origin guard, the throttle, the
 * validator and the destination submit.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)  -- see above.
 */
class PortalEmbedController extends Controller {

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalResolverInterface $portals Resolves the portal being framed.
	 * @param PortalFormBindingResolverInterface $bindings Resolves the binding.
	 * @param PortalEmbedGuardInterface $guard Decides who may frame this form.
	 * @param PortalEmbedThrottleInterface $throttle Counts frame traffic per origin.
	 * @param PortalFormValidatorInterface $validator Validates a submission.
	 * @param DestinationIntakeInterface $intake Submits into the binding's destination (decision 179).
	 * @param IURLGenerator $urls Builds the follow link.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalResolverInterface $portals,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly PortalEmbedGuardInterface $guard,
		private readonly PortalEmbedThrottleInterface $throttle,
		private readonly PortalFormValidatorInterface $validator,
		private readonly DestinationIntakeInterface $intake,
		private readonly IURLGenerator $urls,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The framed form, or a plain message.
	 *
	 * @param string $route The in-portal route of the form page.
	 *
	 * @return TemplateResponse The frame, always with `frame-ancestors` built
	 *                          from this form's own origin list.
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 120, period: 60)]
	public function frame(string $route): TemplateResponse {
		$site = $this->portals->resolve(request: $this->request);
		$binding = $this->frameBinding(site: $site, route: $route);
		if ($binding === null) {
			return $this->refusal(binding: [], reason: 'form_not_found');
		}

		$render = $this->frameRender(binding: $binding, site: $site, route: $route);
		if ($render instanceof TemplateResponse) {
			return $render;
		}

		return $this->framed(binding: $binding, payload: $this->framePayload(route: $route, render: $render));
	}//end frame()

	/**
	 * The binding of the portal's form page, or null without a portal or binding.
	 *
	 * @param array<string, mixed>|null $site  The resolved portal.
	 * @param string                    $route The in-portal route of the form page.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	private function frameBinding(array|null $site, string $route): array|null {
		$binding = null;
		if ($site !== null) {
			$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		}

		return $binding;
	}//end frameBinding()

	/**
	 * What the binding renders to, or the refusal the frame shows instead.
	 *
	 * @param array<string, mixed>      $binding The binding.
	 * @param array<string, mixed>|null $site    The resolved portal.
	 * @param string                    $route   The in-portal route of the form page.
	 *
	 * @return TemplateResponse|array<string, mixed>
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	private function frameRender(array $binding, array|null $site, string $route): TemplateResponse|array {
		// The origin list is checked BEFORE the form is resolved. A disallowed
		// origin therefore causes no schema read and consults no contribution
		// provider: it gets a message and nothing else.
		if ($this->guard->allows(binding: $binding, origin: $this->framingOrigin()) === false) {
			return $this->refusal(binding: $binding, reason: 'origin_not_allowed');
		}

		$render = $this->bindings->render(binding: $binding);
		if (($render['resolvesToNoForm'] ?? false) === true) {
			return $this->refusal(binding: $binding, reason: 'form_not_published');
		}

		if ($this->bindings->requiredTrust(site: (array)$site, binding: $binding, render: $render) !== null) {
			return $this->identifiedRefusal(binding: $binding, route: $route);
		}

		return $render;
	}//end frameRender()

	/**
	 * The refusal for a form that needs a sign-in, pointing at the portal's own page.
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param string               $route   The in-portal route of the form page.
	 *
	 * @return TemplateResponse
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	private function identifiedRefusal(array $binding, string $route): TemplateResponse {
		// An identified intake is not something a frame can do: it would
		// mean a login inside somebody else's page. That holds for a
		// portal that requires it for every form and for one form that
		// requires DigiD or eHerkenning (portaliq#725). The visitor is
		// offered the portal's own page instead, and the frame renders no
		// field.
		return $this->refusal(
			binding: $binding,
			reason: 'identified_intake',
			extra: ['portalUrl' => $this->urls->linkToRouteAbsolute('portaliq.portalPage.site') . '?route=' . rawurlencode($route)]
		);
	}//end identifiedRefusal()

	/**
	 * The frame's payload: the route, the form's fields and settings, no prefill.
	 *
	 * @param string               $route  The in-portal route of the form page.
	 * @param array<string, mixed> $render What the binding renders to.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	private function framePayload(string $route, array $render): array {
		return [
			'route' => $route,
			'fields' => (array)($render['fields'] ?? []),
			'settings' => (array)($render['settings'] ?? []),
			// No prefill, ever: the frame reads no session, so there is
			// nobody to prefill from.
			'prefill' => [],
		];
	}//end framePayload()

	/**
	 * A submission from the frame.
	 *
	 * @param string $route The form page submitted.
	 * @param array<string, mixed> $answers What the visitor answered.
	 * @param string $_hp The honeypot: a field the frame keeps hidden and empty.
	 *
	 * @return JSONResponse The reference and its follow link, or a refusal.
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.2
	 *
	 * @SuppressWarnings(PHPMD.CamelCaseParameterName) -- `_hp` is the honeypot's
	 * name on the wire, the one OpenRegister's own form submit reads too.
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function submit(string $route, array $answers = [], string $_hp = ''): JSONResponse {
		$found = $this->submitBinding(route: $route);
		if ($found instanceof JSONResponse) {
			return $found;
		}

		$origin = $this->framingOrigin();
		$refusal = $this->gateRefusal(binding: $found['binding'], origin: $origin, honeypot: $_hp);
		if ($refusal !== null) {
			return $refusal;
		}

		return $this->validatedSend(site: $found['site'], binding: $found['binding'], answers: $answers, origin: $origin);
	}//end submit()

	/**
	 * The origin of the page that frames or submits the form.
	 *
	 * The `Origin` header when the request carries one. A browser sends no
	 * `Origin` on an iframe's document GET, only a `Referer`, so without one
	 * the origin of the `Referer` stands in for it (decision 25 Nov 2026
	 * 15:15 CET). The same allow-list judges either, and a request with
	 * neither header has no origin, which no list allows.
	 *
	 * @return string `scheme://host[:port]`, or '' when the request names no origin.
	 *
	 * @spec openspec/changes/archive/2026-11-28-embed-frame-reads-the-referer-origin/specs/embedded-intake-form/spec.md
	 */
	private function framingOrigin(): string {
		$origin = trim((string)$this->request->getHeader('Origin'));
		if ($origin !== '') {
			return $origin;
		}

		$referer = parse_url(trim((string)$this->request->getHeader('Referer')));
		if (is_array($referer) === false || isset($referer['scheme'], $referer['host']) === false) {
			return '';
		}

		$port = '';
		if (isset($referer['port']) === true) {
			$port = ':' . (int)$referer['port'];
		}

		return strtolower((string)$referer['scheme']) . '://' . strtolower((string)$referer['host']) . $port;
	}//end framingOrigin()

	/**
	 * The portal and the binding of its form page, or the 404.
	 *
	 * @param string $route The form page submitted.
	 *
	 * @return JSONResponse|array{site: array<string, mixed>, binding: array<string, mixed>}
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.2
	 */
	private function submitBinding(string $route): JSONResponse|array {
		$site = $this->portals->resolve(request: $this->request);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		$binding = $this->bindings->bindingFor(portal: (string)($site['slug'] ?? ''), route: $route);
		if ($binding === null) {
			return new JSONResponse(['error' => 'form_not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['site' => $site, 'binding' => $binding];
	}//end submitBinding()

	/**
	 * The refusal of a disallowed origin or too many requests, the bot's 202
	 * for a filled honeypot, or null to go on.
	 *
	 * @param array<string, mixed> $binding  The binding.
	 * @param string               $origin   The framing origin.
	 * @param string               $honeypot The honeypot field.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.2
	 */
	private function gateRefusal(array $binding, string $origin, string $honeypot): JSONResponse|null {
		if ($this->guard->allows(binding: $binding, origin: $origin) === false) {
			return new JSONResponse(['error' => 'origin_not_allowed'], Http::STATUS_FORBIDDEN);
		}

		// The honeypot first: it costs nothing, and a filled one is a bot. It
		// gets the same 202 a person would see, and nothing is sent anywhere.
		if (trim($honeypot) !== '') {
			return new JSONResponse(['state' => 'accepted'], Http::STATUS_ACCEPTED);
		}

		if ($this->throttle->allow(origin: $origin, address: (string)$this->request->getRemoteAddress()) === false) {
			return new JSONResponse(['error' => 'too_many_requests'], Http::STATUS_TOO_MANY_REQUESTS);
		}

		return null;
	}//end gateRefusal()

	/**
	 * Validate the answers and send them, unless the form needs a sign-in.
	 *
	 * @param array<string, mixed> $site    The portal.
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $answers What the visitor answered.
	 * @param string               $origin  The framing origin.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.2
	 */
	private function validatedSend(array $site, array $binding, array $answers, string $origin): JSONResponse {
		$render = $this->bindings->render(binding: $binding);
		if ($this->bindings->requiredTrust(site: $site, binding: $binding, render: $render) !== null) {
			// The frame refuses a form that needs a sign-in, and so must its
			// submit: the refusal may not depend on the frame being used,
			// because anybody can POST here directly with an allowed Origin
			// (portaliq#725). This route reads no session, so no submission
			// to such a form is ever accepted here.
			return new JSONResponse(['error' => 'identified_intake'], Http::STATUS_FORBIDDEN);
		}

		$validated = $this->validator->validate(fields: (array)($render['fields'] ?? []), answers: $answers);
		if ($validated['valid'] === false) {
			return new JSONResponse(['errors' => $validated['errors']], Http::STATUS_BAD_REQUEST);
		}

		return $this->send(
			target: ['site' => $site, 'origin' => $origin],
			submission: ['binding' => $binding, 'render' => $render, 'answers' => $validated['answers']]
		);
	}//end validatedSend()

	/**
	 * Submit the frame's validated answers into the binding's destination.
	 *
	 * `$submission` holds the binding, what it renders to and the answers the portal's checks accepted.
	 *
	 * @param array{site: array<string, mixed>, origin: string} $target     The portal and the framing origin.
	 * @param array<string, array<string, mixed>>               $submission Its `binding`, `render` and `answers`.
	 *
	 * @return JSONResponse The reference, its moments and follow link, or the refusal.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.2
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) -- DestinationIntake::refusal is the one
	 * refusal shape the intake and the embed submit share.
	 */
	private function send(array $target, array $submission): JSONResponse {
		['binding' => $binding, 'render' => $render, 'answers' => $answers] = $submission;
		// Nothing here reads a bearer: a submission from the frame is
		// anonymous even when the visitor is signed in elsewhere.
		$submitted = $this->intake->submit(
			binding: $binding,
			render: $render,
			answers: $answers,
			server: ['portal' => (string)($target['site']['slug'] ?? ''), 'origin' => $target['origin']],
			idempotencyKey: (string)$this->request->getHeader('Idempotency-Key')
		);
		if ($submitted['ok'] === false) {
			$refusal = (new DestinationRefusal())->forSubmission(submitted: $submitted);
			return new JSONResponse($refusal['body'], $refusal['status']);
		}

		return new JSONResponse($this->registered(answer: $submitted['answer'], confirmationText: (string)($render['settings']['confirmationText'] ?? '')));
	}//end send()

	/**
	 * The body answering a registered submission: its confirmation, reference and a link to follow it.
	 *
	 * @param array<string, mixed> $answer           What the intake answered.
	 * @param string               $confirmationText The form's own confirmation text.
	 *
	 * @return array<string, mixed>
	 */
	private function registered(array $answer, string $confirmationText): array {
		$reference = (string)($answer['reference'] ?? '');

		return array_merge(
			(array)($answer['confirmation'] ?? []),
			[
				'reference' => $reference,
				'receivedAt' => (string)($answer['receivedAt'] ?? ''),
				'state' => 'registered',
				'confirmationText' => $confirmationText,
				// Something to come back with, on the portal's own page
				// rather than inside the frame.
				'followUrl' => $this->urls->linkToRouteAbsolute('portaliq.portalPage.site') . '?reference=' . rawurlencode($reference),
			]
		);
	}//end registered()

	/**
	 * The frame, with this form's own `frame-ancestors`.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $payload What the frame renders.
	 *
	 * @return TemplateResponse
	 */
	private function framed(array $binding, array $payload): TemplateResponse {
		$response = new TemplateResponse(
			AppIdentity::APP_ID,
			'embed',
			['embed' => $payload, 'minHeight' => PortalEmbedGuardInterface::MINIMUM_HEIGHT],
			TemplateResponse::RENDER_AS_BLANK
		);

		$csp = new ContentSecurityPolicy();
		// The 'self' default is cleared first: without that, a form with no
		// allowed origins would still allow same-origin framing instead of
		// none at all.
		$csp->disallowFrameAncestorDomain('\'self\'');
		foreach ($this->guard->allowedOrigins(binding: $binding) as $origin) {
			$csp->addAllowedFrameAncestorDomain($origin);
		}

		$response->setContentSecurityPolicy($csp);

		return $response;
	}//end framed()

	/**
	 * A frame that renders a message and no form.
	 *
	 * @param array<string, mixed> $binding The binding, or [] when there is none.
	 * @param string $reason Why nothing is rendered.
	 * @param array<string, mixed> $extra Anything the message needs.
	 *
	 * @return TemplateResponse
	 */
	private function refusal(array $binding, string $reason, array $extra = []): TemplateResponse {
		return $this->framed(
			binding: $binding,
			payload: array_merge(['refused' => $reason, 'fields' => [], 'prefill' => []], $extra)
		);
	}//end refusal()
}//end class
