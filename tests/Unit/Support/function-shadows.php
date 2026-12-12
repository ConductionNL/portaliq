<?php

/**
 * Namespaced pass-through shadows of PHP functions portaliq calls unqualified.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * Each forwards to FunctionShadow, which answers as a test asked or calls the
 * global function. Loaded by the bootstraps before any test runs: PHP caches an
 * unqualified call's target on first use, so a shadow defined later is never seen.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Command {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function fopen(mixed ...$args): mixed {
		return FunctionShadow::call('fopen', $args);
	}
}

namespace OCA\Portaliq\Controller {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function file_get_contents(mixed ...$args): mixed {
		return FunctionShadow::call('file_get_contents', $args);
	}
}

namespace OCA\Portaliq\Kernel\Support {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function file_get_contents(mixed ...$args): mixed {
		return FunctionShadow::call('file_get_contents', $args);
	}
}

namespace OCA\Portaliq\Repair {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function file_exists(mixed ...$args): mixed {
		return FunctionShadow::call('file_exists', $args);
	}

	function file_get_contents(mixed ...$args): mixed {
		return FunctionShadow::call('file_get_contents', $args);
	}
}

namespace OCA\Portaliq\Service {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function file_get_contents(mixed ...$args): mixed {
		return FunctionShadow::call('file_get_contents', $args);
	}

	function fopen(mixed ...$args): mixed {
		return FunctionShadow::call('fopen', $args);
	}

	function random_bytes(mixed ...$args): mixed {
		return FunctionShadow::call('random_bytes', $args);
	}
}

namespace OCA\Portaliq\Service\Cms {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function class_exists(mixed ...$args): mixed {
		return FunctionShadow::call('class_exists', $args);
	}

	function dns_get_record(mixed ...$args): mixed {
		return FunctionShadow::call('dns_get_record', $args);
	}
}

namespace OCA\Portaliq\Service\ExampleResident {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function glob(mixed ...$args): mixed {
		return FunctionShadow::call('glob', $args);
	}
}

namespace OCA\Portaliq\Service\Export {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function tempnam(mixed ...$args): mixed {
		return FunctionShadow::call('tempnam', $args);
	}
}

namespace OCA\Portaliq\Service\Traffic {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function fopen(mixed ...$args): mixed {
		return FunctionShadow::call('fopen', $args);
	}

	function stream_get_contents(mixed ...$args): mixed {
		return FunctionShadow::call('stream_get_contents', $args);
	}
}

namespace OCA\Portaliq\Service\Traffic\Geo {
	use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;

	function fopen(mixed ...$args): mixed {
		return FunctionShadow::call('fopen', $args);
	}

	function gzread(mixed ...$args): mixed {
		return FunctionShadow::call('gzread', $args);
	}

	function is_writable(mixed ...$args): mixed {
		return FunctionShadow::call('is_writable', $args);
	}

	function rename(mixed ...$args): mixed {
		return FunctionShadow::call('rename', $args);
	}
}
