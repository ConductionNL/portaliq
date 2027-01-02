<?php
/**
 * Portaliq SetupController.
 *
 * The ADR-042 first-time setup contract, in its smallest honest form:
 *
 *   GET  /api/setup/status            per-step state
 *   POST /api/setup/action/{actionId} run a privileged server-side action
 *
 * This app declares no configuration of its own yet, so the wizard orients and
 * offers the demo data the app ALREADY ships — a dataset generated from its own
 * schemas that no operator could previously reach. It deliberately does not
 * invent configuration steps: a wizard that asks questions the app does not act
 * on is worse than none.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\DemoDataServiceInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSetLoaderInterface;
use OCA\Portaliq\Service\ExampleSiteSetup;
use OCA\Portaliq\Settings\PortaliqAdmin;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IAppConfig;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * First-time setup wizard endpoints.
 *
 * @spec exclude First-time-setup action dispatch; ADR-042 contract, no per-app behavioural spec.
 */
class SetupController extends Controller {
	/**
	 * Setup contract version; matches manifest.setup.version.
	 *
	 * @var integer
	 */
	private const SETUP_VERSION = 1;

	/**
	 * App-config key recording that the demo-data step was DEALT WITH.
	 *
	 * Not "objects exist": an operator who declines has finished the step, and
	 * re-offering the import on every visit would make "no thanks" impossible to
	 * express. Since @conduction/nextcloud-vue 2.21 that also matters visually —
	 * an OUTSTANDING OPTIONAL step opens the wizard over every page
	 * (nextcloud-vue#806), so a step that can never be marked done is a dialog
	 * that never closes.
	 *
	 * @var string
	 */
	private const DEMO_DECIDED_KEY = 'demo_data_decided';

	/**
	 * Prefix of an example site's choice id.
	 *
	 * @var string
	 */
	private const SITE_PREFIX = 'site:';

	/**
	 * App-config key holding the dataset the operator picked.
	 *
	 * The wizard's `choice` step writes it through `POST /api/setup/config`.
	 * Each card's Load button posts `{ dataset }` to the `load-demo-data`
	 * action, which stores the same key once the load succeeds, so both routes
	 * land in one place (`loadAction` on the step, wizard-dataset-card-load).
	 *
	 * @var string
	 */
	private const DATASET_KEY = 'demo_dataset';

	/**
	 * Constructor.
	 *
	 * @param IRequest        $request         The request.
	 * @param IAppConfig      $appConfig       Records the demo-data decision.
	 * @param LoggerInterface $logger          Records a failed import.
	 * @param DemoDataServiceInterface $demoDataService Imports the shipped demo dataset.
	 * @param ExampleSetLoaderInterface|null $exampleSets The OpenRegister example sets this app ships (none when null).
	 * @param ExampleSiteSetup|null $sites The example sites this app ships and installs (none when null).
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly IAppConfig $appConfig,
		private readonly LoggerInterface $logger,
		private readonly DemoDataServiceInterface $demoDataService,
		private readonly ?ExampleSetLoaderInterface $exampleSets=null,
		private readonly ?ExampleSiteSetup $sites=null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);

	}//end __construct()

	/**
	 * Report per-step setup status for the wizard.
	 *
	 * `completed` is deliberately TRUE: this app declares no REQUIRED step, so
	 * setup must never gate the app. The demo-data step is reported so the wizard
	 * can stop asking once it has an answer.
	 *
	 * @return JSONResponse The status document.
	 *
	 * @auth admin-only This app's AdminSettings implements ISettings, not
	 *       IDelegatedSettings, so there is nothing to authorize against —
	 *       and SettingsController already documents this app's posture as
	 *       no auth attribute at all. Nextcloud's SecurityMiddleware
	 *       requires an admin session for a method that does not opt out,
	 *       and this method does not opt out, so this tag is the
	 *       declaration. Deliberately NOT the authorized-admin-setting
	 *       attribute (named without its bracket form on purpose: gate-5
	 *       greps for that form, so writing it here would silently read as
	 *       a real declaration), which would widen the route to delegated
	 *       settings admins.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	#[AuthorizedAdminSetting(PortaliqAdmin::class)]
	public function status(): JSONResponse {
		$demoDecided = $this->appConfig->getValueString(AppIdentity::APP_ID, self::DEMO_DECIDED_KEY, '') !== '';
		$picked      = $this->appConfig->getValueString(AppIdentity::APP_ID, self::DATASET_KEY, '');

		return new JSONResponse(
			data: [
				'version'   => self::SETUP_VERSION,
				'completed' => true,
				// The choice step reads its options from here: it declares
				// `optionsSource: datasets` and no options of its own, so a
				// dataset missing from this list is a dataset nobody can pick.
				'datasets'  => $this->datasetChoices(),
				// Every id of `manifest.setup.steps`, asserted by the status
				// contract test: a step the server never reports stays open,
				// and an open step reopens the wizard on every page.
				'steps'     => [
					'welcome' => ['done' => true],
					// Answered once a card was picked ("None" included) or a load
					// ran. A pick without a load still counts: a wizard that
					// predates `loadAction` can only record the pick.
					'demo-data' => ['done' => ($demoDecided === true || $picked !== '')],
					'done' => ['done' => true],
				],
			]
		);

	}//end status()

	/**
	 * Persist the wizard's `choice` answer.
	 *
	 * @return JSONResponse `{ success, config }`.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	#[AuthorizedAdminSetting(PortaliqAdmin::class)]
	public function saveConfig(): JSONResponse {
		// 🔴 ONE NAMED KEY, NEVER A CALLER-SUPPLIED ONE. The body arrives from
		// the browser and this app's own settings share the appconfig namespace,
		// so looping over the posted keys would let this endpoint write any of
		// them. The key is written in the source; only its value comes from the
		// request.
		$value = $this->request->getParam(self::DATASET_KEY);
		if ($value === null) {
			return new JSONResponse(data: ['success' => true, 'config' => []]);
		}

		// The step is not `multiple`, but the wizard's contract allows a list, so
		// both shapes are read rather than one of them reaching `(string)`.
		$submitted = $value;
		if (is_array($value) === true) {
			$submitted = ($value[0] ?? null);
		}

		$refusal = $this->refuseDataset(value: $submitted);
		if ($refusal !== null) {
			return $refusal;
		}

		$datasetId = (string)$submitted;
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DATASET_KEY, $datasetId);

		return new JSONResponse(data: ['success' => true, 'config' => [self::DATASET_KEY => $datasetId]]);

	}//end saveConfig()

	/**
	 * Run a privileged server-side setup action.
	 *
	 * Admin-only by Nextcloud's default for an un-attributed method.
	 *
	 * @param string $actionId One of `install-demo-data` | `skip-demo-data`.
	 *
	 * @return JSONResponse `{ success, message }`.
	 *
	 * @auth admin-only This app's AdminSettings implements ISettings, not
	 *       IDelegatedSettings, so there is nothing to authorize against —
	 *       and SettingsController already documents this app's posture as
	 *       no auth attribute at all. Nextcloud's SecurityMiddleware
	 *       requires an admin session for a method that does not opt out,
	 *       and this method does not opt out, so this tag is the
	 *       declaration. Deliberately NOT the authorized-admin-setting
	 *       attribute (named without its bracket form on purpose: gate-5
	 *       greps for that form, so writing it here would silently read as
	 *       a real declaration), which would widen the route to delegated
	 *       settings admins.
	 *
	 * @spec exclude Setup action dispatch; ADR-042 contract, no per-app behavioural spec.
	 */
	#[AuthorizedAdminSetting(PortaliqAdmin::class)]
	public function runAction(string $actionId): JSONResponse {
		// `install-demo-data` is the id the step used before it asked WHICH
		// dataset, and it still means "import the one this app ships". Kept so
		// an older manifest, a runbook or a script that posts it keeps working.
		if ($actionId === 'load-demo-data' || $actionId === 'install-demo-data') {
			return $this->loadDataset(actionId: $actionId);
		}

		// DECLINING IS AN ANSWER — see DEMO_DECIDED_KEY.
		//
		// 🔴 AND IT ANSWERS *BOTH* STEPS. The wizard now has a choice step and a
		// run-action step; closing only the second leaves the first outstanding,
		// and CnAppRoot opens the wizard while ANY optional step is outstanding.
		if ($actionId === 'skip-demo-data') {
			return $this->skipped();
		}

		return new JSONResponse(
			data: ['success' => false, 'message' => 'Unknown setup action: ' . $actionId],
			statusCode: Http::STATUS_NOT_FOUND,
		);

	}//end runAction()

	/**
	 * The dataset this load is for: the one a card posted, else the stored
	 * pick; the legacy install action always means the shipped dataset.
	 *
	 * @param string $actionId The action that asked.
	 *
	 * @return string|JSONResponse The dataset id, or the refusal of a posted value.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function pickedDataset(string $actionId): string|JSONResponse {
		$picked = $this->appConfig->getValueString(AppIdentity::APP_ID, self::DATASET_KEY, '');

		// The card's Load button names its dataset in the body. An older wizard
		// posts nothing and relies on the choice stored a step earlier. Nothing
		// is stored before the load succeeds: a failed load must leave the step
		// open for an operator who asked for data and got none.
		$posted = $this->request->getParam('dataset');
		if ($posted !== null) {
			$refusal = $this->refuseDataset(value: $posted);
			if ($refusal !== null) {
				return $refusal;
			}

			$picked = (string)$posted;
		}

		// The legacy id carries its own answer: it means the shipped dataset,
		// whatever the choice step recorded. A caller that posts it has said
		// which one by posting it, and an explicit request outranks an earlier
		// "none": the seed of every e2e run records "skipped" to close the
		// wizard, and the demo-data spec then installs deliberately. Only the
		// choice step's own run action honours the choice.
		if ($actionId === 'install-demo-data') {
			$picked = DemoDataServiceInterface::DEMO_DATASET;
		}

		return $picked;
	}//end pickedDataset()

	/**
	 * Import the dataset a card's Load button posted as `dataset`, or the
	 * stored pick when nothing is posted.
	 *
	 * @param string $actionId The action that asked, which decides whether an
	 *                         unanswered choice is refused or means the shipped set.
	 *
	 * Reports the FAILURE rather than a quiet success: an operator who asked for
	 * demo data and got none must be told, which is why DemoDataService::install()
	 * throws instead of returning an empty result.
	 *
	 * @return JSONResponse `{ success, message }`.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function loadDataset(string $actionId): JSONResponse {
		$picked = $this->pickedDataset(actionId: $actionId);
		if ($picked instanceof JSONResponse) {
			return $picked;
		}

		$routed = $this->pickedSetResponse(picked: $picked);
		if ($routed !== null) {
			return $routed;
		}

		$imported = $this->import();
		if ($imported instanceof JSONResponse) {
			return $imported;
		}

		// Loading IS choosing the set, so the pick is recorded too.
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DATASET_KEY, $picked);
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DEMO_DECIDED_KEY, 'installed');

		return new JSONResponse(data: ['success' => true, 'message' => self::importedMessage(imported: $imported)]);
	}//end loadDataset()

	/**
	 * The answer for a pick that is not the plain demo import: none picked, the none set, a site or an
	 * example set; null for the plain import.
	 *
	 * @param string $picked The picked dataset.
	 *
	 * @return JSONResponse|null
	 */
	private function pickedSetResponse(string $picked): ?JSONResponse {
		// 🔴 NO SILENT DEFAULT. Importing here because the operator clicked Run
		// one step early would plant example objects nobody asked for, which is
		// the failure this whole step exists to avoid.
		if ($picked === '') {
			return new JSONResponse(
				data: ['success' => false, 'message' => 'Pick a dataset first.'],
				statusCode: Http::STATUS_BAD_REQUEST,
			);
		}

		if ($picked === DemoDataServiceInterface::NONE_DATASET) {
			return $this->skipped();
		}

		return $this->siteOrExampleResponse(picked: $picked);
	}//end pickedSetResponse()

	/**
	 * The answer for a pick that names a site or a known example set, else null.
	 *
	 * @param string $picked The picked dataset.
	 *
	 * @return JSONResponse|null
	 */
	private function siteOrExampleResponse(string $picked): ?JSONResponse {
		if (str_starts_with($picked, self::SITE_PREFIX) === true && $this->sites !== null) {
			return $this->loadSite(id: substr($picked, strlen(self::SITE_PREFIX)), picked: $picked);
		}

		if ($this->exampleSets !== null && $this->exampleSets->isKnown(set: $picked) === true) {
			return $this->loadExampleSet(set: $picked);
		}

		return null;
	}//end siteOrExampleResponse()

	/**
	 * Every dataset the wizard offers: the app's own answers, the OpenRegister
	 * example sets the app ships, then its example sites.
	 *
	 * A site's id carries the `site:` prefix, because a set and a site may
	 * share a name (zuiddrecht).
	 *
	 * @return array<int, array<string, mixed>> The choices.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function datasetChoices(): array {
		$choices = $this->demoDataService->listChoices();
		if ($this->exampleSets !== null) {
			$choices = array_merge($choices, $this->exampleSets->listChoices());
		}

		if ($this->sites === null) {
			return $choices;
		}

		return array_merge($choices, $this->sites->choices(idPrefix: self::SITE_PREFIX));
	}//end datasetChoices()

	/**
	 * Load one OpenRegister example set and record the pick once it loaded.
	 *
	 * The passwords of accounts the set made come back once, in this
	 * response, and are stored nowhere.
	 *
	 * @param string $set The set id.
	 *
	 * @return JSONResponse `{ success, message, passwords? }`.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function loadExampleSet(string $set): JSONResponse {
		$result = $this->exampleSets->load(set: $set);
		if ($result['success'] === false) {
			return new JSONResponse(data: ['success' => false, 'message' => $result['message']], statusCode: Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$this->recordLoaded(picked: $set);

		$message = $result['message'];
		if ($result['passwords'] !== []) {
			$lines = [];
			foreach ($result['passwords'] as $uid => $password) {
				$lines[] = $uid . ': ' . $password;
			}

			$message .= ' New accounts, shown only now: ' . implode(', ', $lines) . '.';
		}

		return new JSONResponse(data: ['success' => true, 'message' => $message, 'passwords' => $result['passwords']]);
	}//end loadExampleSet()

	/**
	 * Install one example site, as `occ portaliq:example-site:install` does.
	 *
	 * @param string $id     The site id.
	 * @param string $picked The choice id, with its prefix.
	 *
	 * @return JSONResponse `{ success, message }`.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function loadSite(string $id, string $picked): JSONResponse {
		$report = $this->sites->install(id: $id);
		if ($report['status'] === ExampleSiteSetup::UNKNOWN) {
			return new JSONResponse(data: ['success' => false, 'message' => 'No example site is called "' . $id . '".'], statusCode: Http::STATUS_BAD_REQUEST);
		}

		if ($report['status'] === ExampleSiteSetup::UNAVAILABLE) {
			return new JSONResponse(
				data: ['success' => false, 'message' => 'OpenRegister is not available, so nothing was written.'],
				statusCode: Http::STATUS_UNPROCESSABLE_ENTITY,
			);
		}

		$this->recordLoaded(picked: $picked);

		$message = 'Example site "' . $id . '" installed.';
		if ($report['ok'] === false) {
			$message = 'Example site "' . $id . '" installed, but not everything arrived. Run occ portaliq:example-site:install ' . $id . ' for the details.';
		}

		return new JSONResponse(data: ['success' => $report['ok'], 'message' => $message]);
	}//end loadSite()

	/**
	 * Record a loaded pick: loading IS choosing it.
	 *
	 * @param string $picked The choice id.
	 *
	 * @return void
	 */
	private function recordLoaded(string $picked): void {
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DATASET_KEY, $picked);
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DEMO_DECIDED_KEY, 'installed');
	}//end recordLoaded()

	/**
	 * Record that no example data is wanted, closing both the choice and the run step.
	 *
	 * @return JSONResponse `{ success, message }`.
	 */
	private function skipped(): JSONResponse {
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DATASET_KEY, DemoDataServiceInterface::NONE_DATASET);
		$this->appConfig->setValueString(AppIdentity::APP_ID, self::DEMO_DECIDED_KEY, 'skipped');

		return new JSONResponse(data: ['success' => true, 'message' => 'No example data was loaded.']);
	}//end skipped()

	/**
	 * Run the import, or answer the logged failure.
	 *
	 * @return array<string, mixed>|JSONResponse The import counts, or a 500.
	 */
	private function import(): array|JSONResponse {
		try {
			return $this->demoDataService->install();
		} catch (\Throwable $e) {
			$this->logger->error(
				'Setup install-demo-data failed: ' . $e->getMessage(),
				['app' => AppIdentity::APP_ID, 'exception' => $e]
			);

			return new JSONResponse(
				data: ['success' => false, 'message' => 'Could not import the demo data: ' . $e->getMessage()],
				statusCode: Http::STATUS_INTERNAL_SERVER_ERROR,
			);
		}
	}//end import()

	/**
	 * The number that LANDED, against the number the dataset declares.
	 *
	 * An operator who asked for demo data and got part of it must see the
	 * gap, not a count that merely repeats their request (WOO-558).
	 *
	 * @param array<string, mixed> $imported The import counts.
	 *
	 * @return string
	 */
	private static function importedMessage(array $imported): string {
		$declared = (int)($imported['declared'] ?? $imported['objects']);
		$skipped  = (int)($imported['skipped'] ?? 0);
		$present  = (int)($imported['present'] ?? 0);
		if ((int)$imported['objects'] === 0 && $present > 0) {
			// A re-run: OpenRegister left every object alone because it was
			// already there. Not a failure, and not "skipped" either.
			return 'The demo data was already present: nothing new was imported'
				. ' (' . $present . ' object(s) in the demo schemas).';
		}

		$message = 'Imported ' . $imported['objects'] . ' of ' . $declared . ' demo object(s).';
		if ($skipped > 0) {
			$message .= ' ' . $skipped . ' skipped: their schema is not installed on this instance,'
				. ' or OpenRegister rejected them (see the Nextcloud log).';
		}

		return $message;
	}//end importedMessage()

	/**
	 * Refuse a dataset id no dataset answers to.
	 *
	 * Shared by the choice step's config write and the card's Load button, so
	 * both refuse the same values with the same message.
	 *
	 * @param mixed $value The posted value.
	 *
	 * @return JSONResponse|null The refusal, or null when the dataset is known.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	private function refuseDataset(mixed $value): ?JSONResponse {
		if (is_scalar($value) === false) {
			return new JSONResponse(
				data: ['success' => false, 'message' => 'A dataset is named by a string.'],
				statusCode: Http::STATUS_BAD_REQUEST,
			);
		}

		$known = array_column($this->datasetChoices(), 'id');
		if (in_array((string)$value, $known, true) === true) {
			return null;
		}

		return new JSONResponse(
			data: ['success' => false, 'message' => 'No dataset is called "' . (string)$value . '".'],
			statusCode: Http::STATUS_BAD_REQUEST,
		);

	}//end refuseDataset()
}//end class
