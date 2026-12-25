<?php

declare(strict_types=1);

// Define that we're running PHPUnit.
define('PHPUNIT_RUN', 1);

// Include Composer's autoloader and register the OCP namespace for standalone runs.
$autoloader = require __DIR__ . '/../vendor/autoload.php';
if (is_dir(__DIR__ . '/../vendor/nextcloud/ocp/OCP')) {
	$autoloader->addPsr4('OCP\\', __DIR__ . '/../vendor/nextcloud/ocp/OCP/');
	$autoloader->addPsr4('NCU\\', __DIR__ . '/../vendor/nextcloud/ocp/NCU/');
}

/**
 * Tell whether a Nextcloud root is an INSTALLED instance, not just a source tree.
 *
 * `lib/base.php` from a source tree that was never installed still declares
 * `OC` and builds `\OC::$server` before it throws "Not installed". That server
 * cannot be undone (`OC::$server` is a typed static), so from then on every
 * `\OC::$server->get()` in the code under test hits a container that knows
 * none of this app's registrations and autowires from scratch; constructor
 * cycles then recurse until memory runs out (19 GB on one openregister test,
 * 2026-09-08). So the decision has to be made BEFORE base.php is loaded, and
 * the only cheap signal is the `installed` flag in config/config.php.
 *
 * @param string $ncRoot Candidate Nextcloud root.
 *
 * @return bool True when config/config.php declares `installed => true`.
 */
function portaliq_nc_root_is_installed(string $ncRoot): bool
{
	$configFile = $ncRoot . '/config/config.php';
	if (is_file($configFile) === false || filesize($configFile) === 0) {
		return false;
	}

	// The config file is a plain `$CONFIG = [...]` script; including it in a
	// closure keeps `$CONFIG` out of the global scope.
	$config = (static function () use ($configFile): array {
		$CONFIG = [];
		try {
			include $configFile;
		} catch (\Throwable) {
			return [];
		}

		if (is_array($CONFIG) === false) {
			return [];
		}

		return $CONFIG;
	})();

	return ($config['installed'] ?? false) === true;
}

// The Nextcloud root this checkout sits under (apps-extra/portaliq/), or null
// when there is none or it is only a bare source tree. Decided ONCE, up here,
// so that lib/base.php is never loaded from a tree that cannot finish booting.
$portaliqNcRoot = null;
$portaliqNcCandidate = dirname(__DIR__, 3);
if (is_file($portaliqNcCandidate . '/lib/base.php') === true) {
	if (portaliq_nc_root_is_installed($portaliqNcCandidate) === true) {
		$portaliqNcRoot = $portaliqNcCandidate;
	} else {
		fwrite(
			STDERR,
			sprintf(
				"[portaliq/tests/bootstrap-unit] Nextcloud tree at %s is not installed (config/config.php lacks installed => true); "
				. "skipping lib/base.php and running in pure-unit mode.\n",
				$portaliqNcCandidate
			)
		);
	}
}

// Bootstrap Nextcloud only when an INSTALLED instance is present. The old
// version caught whatever base.php threw and carried on "in standalone mode",
// which is exactly the half-booted state the helper above exists to prevent.
if ($portaliqNcRoot !== null) {
	try {
		require_once $portaliqNcRoot . '/lib/base.php';
	} catch (\Throwable $e) {
		// The tree IS installed, so the dangerous case this guard exists for
		// (loading a bare source tree) did not happen. base.php still failed
		// part-way.
		//
		// This does NOT abort. `OC::$server` is a typed static, so a half-built
		// container cannot be unset, and aborting was tried: it turned all six
		// PHPUnit legs red on a suite that passes (humaniq, 2026-09-08). The
		// runaway this guard exists for needs an autowiring lookup to reach the
		// poisoned container, this app has none in lib, and phpunit.xml's 2G cap
		// bounds one anyway.
		//
		// So: say plainly that the container is unreliable, and let the pure unit
		// tests run. A container-bound test failing loudly is the intended outcome.
		fwrite(
			STDERR,
			sprintf(
				"[portaliq/tests/bootstrap-unit] Nextcloud at %s could not finish booting (%s).\n"
				. "  \\OC::\$server now holds a HALF-BUILT container and cannot be unset. Pure unit tests\n"
				. "  continue; anything resolving a service from that container is UNVERIFIED by this run.\n",
				$portaliqNcRoot,
				$e->getMessage()
			)
		);
	}
}

// OpenRegister outside the container, as in tests/bootstrap.php. Listener tests
// build OpenRegister's REAL event and entity classes; point
// PORTALIQ_OPENREGISTER_LIB at an openregister checkout's lib/ and they
// autoload from there instead of skipping. The loader goes FIRST, so the stubs
// composer's dev autoload maps under OCA\OpenRegister\ stay only the fallback
// for classes the checkout does not have.
$portaliqOrLib = getenv('PORTALIQ_OPENREGISTER_LIB');
if (is_string($portaliqOrLib) === true && $portaliqOrLib !== '' && is_dir($portaliqOrLib) === true) {
	spl_autoload_register(
		callback: static function (string $class) use ($portaliqOrLib): void {
			if (str_starts_with($class, 'OCA\\OpenRegister\\') === false) {
				return;
			}

			$file = rtrim($portaliqOrLib, '/') . '/' . str_replace('\\', '/', substr($class, strlen('OCA\\OpenRegister\\'))) . '.php';
			if (is_file($file) === true) {
				require_once $file;
			}
		},
		throw: true,
		prepend: true
	);
}

unset($portaliqOrLib);

// Register Test\ namespace for NC test classes.
$serverTestsLib = __DIR__ . '/../../../tests/lib/';
if (is_dir($serverTestsLib)) {
	$loader = new \Composer\Autoload\ClassLoader();
	$loader->addPsr4('Test\\', $serverTestsLib);
	$loader->register(true);
}

// Load the IMcpToolProvider stub when OpenRegister is not installed, so the one
// governed provider (lib/Mcp/PortaliqToolProvider.php, hermiq-ai-tooling) can
// be unit-tested standalone. Reads stay derived from the x-openregister-mcp
// dialect in lib/Settings/portaliq_register.json (portaliq-mcp-adoption).
if (interface_exists(\OCA\OpenRegister\Mcp\IMcpToolProvider::class) === false) {
	require_once __DIR__ . '/Stubs/Mcp/IMcpToolProvider.php';
}

// Integriq's connection-registry events (adopt-connection-registry).
// ConnectionReporter sends them by string class name behind class_exists
// (ADR-041), so portaliq stays installable without integriq. The stubs mirror
// hydra connection-registry design D6 and integriq's own classes on
// `development`, and load only when the real classes are absent. Without OCP on
// the autoload path their parent class is missing, so they are skipped then.
// OpenRegister's leaf contract (change-proposal-queue): verbatim copies under
// tests/Stubs/OpenRegister, used only when OpenRegister itself is not loadable,
// so the leaf tests run in CI where no sibling checkout exists.
foreach ([
	'Exception\\NotImplementedException' => 'Exception/NotImplementedException.php',
	// What OpenRegister throws when an owning app's hook stops a write (the-owning-apps-refusal-reads-as-no-longer-possible).
	'Exception\\HookStoppedException' => 'Exception/HookStoppedException.php',
	'Service\\Integration\\IntegrationProvider' => 'Service/Integration/IntegrationProvider.php',
	// The object-scoped CRUD half of the contract and the refs it takes (openregister main, 25 Nov 2026).
	'Kernel\\Contracts\\RegisterSchemaRef' => 'Kernel/Contracts/RegisterSchemaRef.php',
	'Kernel\\Contracts\\ObjectRef' => 'Kernel/Contracts/ObjectRef.php',
	'Service\\Integration\\RefIntegrationProvider' => 'Service/Integration/RefIntegrationProvider.php',
	'Service\\Integration\\LeafIdentity' => 'Service/Integration/LeafIdentity.php',
	'Service\\Integration\\LeafAvailability' => 'Service/Integration/LeafAvailability.php',
	'Service\\Integration\\LeafRendering' => 'Service/Integration/LeafRendering.php',
	'Service\\Integration\\LeafDescriptor' => 'Service/Integration/LeafDescriptor.php',
	'Event\\RegisterLeafProvidersEvent' => 'Event/RegisterLeafProvidersEvent.php',
	// The form submit and draft value objects (openregister #7788, #7964):
	// DraftOwner first, the others name it.
	// The audit-trail lookup PageHistory reads a page's versions with (openregister main, 28 Nov 2026).
	'Db\\AuditTrail\\ActionLookupOptions' => 'Db/AuditTrail/ActionLookupOptions.php',
	'Service\\Object\\DraftOwner' => 'Service/Object/DraftOwner.php',
	'Service\\Object\\DiscardDraftRequest' => 'Service/Object/DiscardDraftRequest.php',
	'Service\\Form\\FormSubmitter' => 'Service/Form/FormSubmitter.php',
	'Service\\Form\\FormSubmission' => 'Service/Form/FormSubmission.php',
	// What JourneyRunService::answer()/save()/resume() take (openregister main, 13 Dec 2026).
	'Service\\Form\\JourneyStepInput' => 'Service/Form/JourneyStepInput.php',
	'Service\\Form\\JourneyRunLookup' => 'Service/Form/JourneyRunLookup.php',
	// What FormDestinationValidator::validate() takes (openregister main, 25 Nov 2026).
	'Service\\Form\\FormDestination' => 'Service/Form/FormDestination.php',
	// The concept register's reader (portal-identity-from-the-admin 3.1).
	'Service\\Vocabulary\\ConceptRepository' => 'Service/Vocabulary/ConceptRepository.php',
	// What ObjectService::saveObjects() takes (openregister #9108): the defaults first.
	'Kernel\\Contracts\\Value\\BulkBatchDefaults' => 'Kernel/Contracts/Value/BulkBatchDefaults.php',
	'Kernel\\Contracts\\Value\\BulkSaveOptions' => 'Kernel/Contracts/Value/BulkSaveOptions.php',
] as $orStubClass => $orStubFile) {
	if (class_exists('\\OCP\\EventDispatcher\\Event') === true
		&& class_exists('\\OCA\\OpenRegister\\' . $orStubClass) === false
		&& interface_exists('\\OCA\\OpenRegister\\' . $orStubClass) === false
	) {
		require_once __DIR__ . '/Stubs/OpenRegister/' . $orStubFile;
	}
}

unset($orStubClass, $orStubFile);

// Thematiq's contrast arithmetic (nldesign-theme-integration): a verbatim copy,
// used only when thematiq itself is not loadable.
if (class_exists('\\OCA\\Thematiq\\Service\\ContrastService') === false) {
	require_once __DIR__ . '/Stubs/Thematiq/Service/ContrastService.php';
}

// And its custom token set validator (nldesign-theme-integration 4.2): a
// verbatim copy, plus the one converter constant it reads.
if (class_exists('\\OCA\\Thematiq\\Service\\TokenSetConverterService') === false) {
	require_once __DIR__ . '/Stubs/Thematiq/Service/TokenSetConverterService.php';
}

if (class_exists('\\OCA\\Thematiq\\Service\\CustomTokenSetValidator') === false) {
	require_once __DIR__ . '/Stubs/Thematiq/Service/CustomTokenSetValidator.php';
}

foreach (['ConnectionStatusReportedEvent', 'ConnectionRefreshRequestedEvent', 'DigitalPostSendRequestedEvent', 'DigitalPostDeliveredEvent'] as $integriqStubEvent) {
	if (class_exists('\\OCP\\EventDispatcher\\Event') === true
		&& class_exists('\\OCA\\Integriq\\Event\\' . $integriqStubEvent) === false
	) {
		require_once __DIR__ . '/Stubs/Integriq/Event/' . $integriqStubEvent . '.php';
	}
}

unset($integriqStubEvent);

foreach (['ClientContactsRequestedEvent', 'PortalHandoverNoticeEvent'] as $keepiqStubEvent) {
	if (class_exists('\\OCP\\EventDispatcher\\Event') === true
		&& class_exists('\\OCA\\Keepiq\\Event\\Handover\\' . $keepiqStubEvent) === false
	) {
		require_once __DIR__ . '/Stubs/Keepiq/Event/Handover/' . $keepiqStubEvent . '.php';
	}
}

unset($keepiqStubEvent);

// OpenRegister's tree request and find options (PartyTreeSource builds them by
// class name, so portaliq stays installable without OpenRegister). The stubs
// mirror openregister's constructors on `main` and load only when absent.
if (class_exists('\\OCA\\OpenRegister\\Service\\Relation\\ObjectTreeQuery') === false) {
	require_once __DIR__ . '/Stubs/OpenRegister/Service/Relation/ObjectTreeQuery.php';
}

if (class_exists('\\OCA\\OpenRegister\\Kernel\\Contracts\\Value\\ObjectFindOptions') === false) {
	require_once __DIR__ . '/Stubs/OpenRegister/Kernel/Contracts/Value/ObjectFindOptions.php';
}
// Nextcloud runtime doubles (OC, Doctrine DBAL constants) for a run without Nextcloud.
require_once __DIR__ . '/Stubs/Nextcloud/runtime.php';

// Pass-through shadows of PHP functions, so a test can reach an I/O-failure branch.
require_once __DIR__ . '/Unit/Support/FunctionShadow.php';
require_once __DIR__ . '/Unit/Support/function-shadows.php';
