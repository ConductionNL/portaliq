<?php

/**
 * Portaliq Case Page Layout
 *
 * Asks buildiq's `buildiq-page-layout` leaf what a case page shows, the way a
 * visitor asks it (competitor-parity-2026-09 task 17.3). The portal sends the
 * case's register, schema and id and the case it already holds, and nothing
 * about who is asking: buildiq resolves the audience from the caller, and a
 * portal request carries no Nextcloud account, so it gets the `portal` and
 * `everyone` layers only, never a group, team or user layer.
 *
 * Without buildiq, without a layout, or when the leaf fails, the answer is
 * null and the case page renders as it does today.
 *
 * Only names leave this class: the header's field names that the resident may
 * already see on this case, and the tabs' ids and labels. A field the case
 * projection withheld is never named, so a layout cannot put a hidden field's
 * name on the portal.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads the buildiq page layout for one case, as the visitor.
 *
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 */
class CasePageLayout {

	/**
	 * OpenRegister's integration catalogue, looked up lazily so an instance
	 * without it still serves the case.
	 */
	private const CATALOGUE = 'OCA\\OpenRegister\\Service\\Integration\\IntegrationCatalogueInterface';

	/**
	 * The leaf buildiq serves page layouts through.
	 */
	public const LEAF_ID = 'buildiq-page-layout';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For the lazy OpenRegister lookup.
	 * @param LoggerInterface    $logger    The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The layout of one case page, or null to render as today.
	 *
	 * @param array{register: string, schema: string, id: string} $target  The case's register, schema and id.
	 * @param array<string, mixed>                                $case    The case as read (the leaf evaluates its conditions on it).
	 * @param array<string, mixed>                                $visible The case as the resident sees it (projected).
	 *
	 * @return array{header: array{fields: list<string>}, tabs: list<array{id: string, label: string}>}|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
	 */
	public function forCase(array $target, array $case, array $visible): ?array {
		$item = $this->askLeaf(target: $target, case: $case);
		if ($item === null) {
			return null;
		}

		return [
			'header' => ['fields' => $this->headerFields(item: $item, visible: $visible)],
			'tabs'   => $this->tabs(item: $item),
		];
	}//end forCase()

	/**
	 * The one layout item the leaf answers, or null.
	 *
	 * No audience goes with the call: the leaf resolves it from the caller.
	 *
	 * @param array{register: string, schema: string, id: string} $target The case's register, schema and id.
	 * @param array<string, mixed>                                $case   The case as read.
	 *
	 * @return array<string, mixed>|null
	 */
	private function askLeaf(array $target, array $case): ?array {
		try {
			$leaf = $this->leaf();
			if ($leaf === null) {
				return null;
			}

			$answer = $leaf->list($target['register'], $target['schema'], $target['id'], ['object' => $case]);
		} catch (\Throwable $e) {
			$this->logger->warning('Portaliq: the case page layout could not be read; the page renders as today', ['reason' => $e->getMessage()]);
			return null;
		}

		return $this->firstItem(answer: $answer);
	}//end askLeaf()

	/**
	 * The catalogue's layout leaf, or null when the catalogue or the leaf is not there.
	 *
	 * @return object|null The leaf, or null.
	 */
	private function leaf(): ?object {
		if ($this->container->has(self::CATALOGUE) === false) {
			return null;
		}

		$leaf = $this->container->get(self::CATALOGUE)->get(self::LEAF_ID);
		if ($leaf === null || method_exists($leaf, 'list') === false) {
			return null;
		}

		return $leaf;
	}//end leaf()

	/**
	 * The first item of the leaf's answer, or null when it holds none.
	 *
	 * @param mixed $answer The leaf's answer.
	 *
	 * @return array<string, mixed>|null The item, or null.
	 */
	private function firstItem(mixed $answer): ?array {
		if (is_array($answer) === false) {
			return null;
		}

		$item = (((array)($answer['items'] ?? []))[0] ?? null);
		if (is_array($item) === false) {
			return null;
		}

		return $item;
	}//end firstItem()

	/**
	 * The header's field names the resident may already see, in the layout's order.
	 *
	 * @param array<string, mixed> $item    The layout item.
	 * @param array<string, mixed> $visible The projected case.
	 *
	 * @return list<string>
	 */
	private function headerFields(array $item, array $visible): array {
		$fields = (array)($item['header']['fields'] ?? []);
		$kept   = [];
		foreach ($fields as $field) {
			if (is_string($field) === true && array_key_exists($field, $visible) === true && in_array($field, $kept, true) === false) {
				$kept[] = $field;
			}
		}

		return $kept;
	}//end headerFields()

	/**
	 * The tabs' ids and labels; a tab without an id is left out.
	 *
	 * @param array<string, mixed> $item The layout item.
	 *
	 * @return list<array{id: string, label: string}>
	 */
	private function tabs(array $item): array {
		$tabs = [];
		foreach ((array)($item['tabs'] ?? []) as $tab) {
			if (is_array($tab) === false || is_string($tab['id'] ?? null) === false || $tab['id'] === '') {
				continue;
			}

			$label = '';
			if (is_string($tab['label'] ?? null) === true) {
				$label = $tab['label'];
			}

			$tabs[] = ['id' => $tab['id'], 'label' => $label];
		}

		return $tabs;
	}//end tabs()
}//end class
