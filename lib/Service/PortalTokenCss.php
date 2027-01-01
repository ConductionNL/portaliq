<?php

/**
 * Portaliq Portal Token CSS
 *
 * A portal's own token overrides, rendered as one `:root` block after its
 * theme. A declaration is kept only when its name belongs to a themed family
 * and its value holds only the characters a token value needs. A declaration
 * that fails either rule is dropped, never escaped.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-portal-must-be-able-to-override-its-themes-tokens-safely-req-ptb-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Renders a portal's `tokens` map as safe CSS.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-portal-must-be-able-to-override-its-themes-tokens-safely-req-ptb-002
 */
class PortalTokenCss {

	/**
	 * The token families a portal may override. `thematiq` is the theme
	 * layer's own knobs, such as the hero band's colour (board
	 * frankendesk/PtStart draws a white hero on a set whose band is violet).
	 * `nl` is the NL Design System components' own tokens, such as a data
	 * badge's shape (board commonground/PtStart draws status labels as pills).
	 */
	private const FAMILIES = ['nldesign', 'utrecht', 'tilburg', 'conduction', 'ams', 'c', 'thematiq', 'nl'];

	/**
	 * Strings a value may never contain, whatever its characters.
	 */
	private const FORBIDDEN = ['url(', 'expression', 'javascript:', 'data:', '@import', '\\'];

	/**
	 * The `:root` block for a portal's tokens, or '' when none survive.
	 *
	 * @param mixed $tokens The portal's `tokens`: token name to value.
	 *
	 * @return string The CSS.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-portal-must-be-able-to-override-its-themes-tokens-safely-req-ptb-002
	 */
	public function css(mixed $tokens): string {
		$block = $this->block(tokens: $tokens);
		if ($block === null) {
			return '';
		}

		return ':root' . $block;
	}//end css()

	/**
	 * The dark-scheme blocks for a portal's `tokensDark`, or '' when none survive.
	 *
	 * The same rules as css() decide what is kept. The declarations apply when
	 * the page is set dark (`data-theme-dark` on the body), and when it follows
	 * a device that prefers dark, the same selectors a thematiq set's dark file
	 * uses. They sit on the body, so they win over the `:root` overrides for
	 * everything on the page.
	 *
	 * @param mixed $tokens The portal's `tokensDark`: token name to value.
	 *
	 * @return string The CSS.
	 *
	 * @spec openspec/changes/portal-display-scheme-dark-tokens/specs/portaliq-cms/spec.md#requirement-a-portal-may-set-its-own-dark-tokens
	 */
	public function darkCss(mixed $tokens): string {
		$block = $this->block(tokens: $tokens);
		if ($block === null) {
			return '';
		}

		return 'body[data-theme-dark]' . $block
			. '@media (prefers-color-scheme: dark){body:not([data-theme-light]):not([data-theme-dark])' . $block . '}';
	}//end darkCss()

	/**
	 * The allowed tokens as one `{name:value;...}` declaration block, or null
	 * when the input is not a map or no token survives.
	 *
	 * @param mixed $tokens The portal's tokens.
	 *
	 * @return string|null The block.
	 */
	private function block(mixed $tokens): ?string {
		if (is_array($tokens) === false) {
			return null;
		}

		$declarations = $this->declarations(tokens: $tokens);
		if ($declarations === []) {
			return null;
		}

		return '{' . implode(';', $declarations) . '}';
	}//end block()

	/**
	 * The allowed tokens as `name:value` declarations, in their declared order.
	 *
	 * @param array<mixed> $tokens The portal's tokens.
	 *
	 * @return array<int, string>
	 */
	private function declarations(array $tokens): array {
		$declarations = [];
		foreach ($tokens as $name => $value) {
			$declaration = $this->declaration(name: $name, value: $value);
			if ($declaration !== null) {
				$declarations[] = $declaration;
			}
		}

		return $declarations;
	}//end declarations()

	/**
	 * One `name:value` declaration, or null when the name or the value is not allowed.
	 *
	 * @param mixed $name  The token name.
	 * @param mixed $value The token value.
	 *
	 * @return string|null
	 */
	private function declaration(mixed $name, mixed $value): ?string {
		if (is_string($value) === false || $this->nameIsAllowed(name: $name) === false) {
			return null;
		}

		$value = trim($value);
		if ($this->valueIsAllowed(value: $value) === false) {
			return null;
		}

		return $name . ':' . $value;
	}//end declaration()

	/**
	 * Whether a token name is a custom property of a themed family.
	 *
	 * @param mixed $name The name.
	 *
	 * @return bool
	 */
	private function nameIsAllowed(mixed $name): bool {
		if (is_string($name) === false || preg_match('/^--(' . implode('|', self::FAMILIES) . ')-[a-z0-9-]+$/', $name) !== 1) {
			return false;
		}

		return true;
	}//end nameIsAllowed()

	/**
	 * Whether a value holds only what a token value needs.
	 *
	 * @param string $value The value.
	 *
	 * @return bool
	 */
	private function valueIsAllowed(string $value): bool {
		if ($value === '' || strlen($value) > 200 || preg_match('/^[A-Za-z0-9#%.,()\s\/_-]+$/', $value) !== 1) {
			return false;
		}

		return $this->holdsForbidden(value: $value) === false;
	}//end valueIsAllowed()

	/**
	 * Whether a value holds one of the forbidden strings, in any case.
	 *
	 * @param string $value The value.
	 *
	 * @return bool
	 */
	private function holdsForbidden(string $value): bool {
		$lower = strtolower($value);
		foreach (self::FORBIDDEN as $needle) {
			if (str_contains($lower, $needle) === true) {
				return true;
			}
		}

		return false;
	}//end holdsForbidden()
}//end class
