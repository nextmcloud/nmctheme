<?php

declare(strict_types=1);

/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\NMCTheme\Service;

use OCP\Files\IMimeTypeDetector;

class MimeTypeAliasResolver {
	/** @var array<string, string>|null */
	private ?array $resolvedAliases = null;

	public function __construct(
		private readonly IMimeTypeDetector $mimetypeDetector,
	) {
	}

	/**
	 * @return array<string, string>
	 */
	public function getResolvedAliases(): array {
		if ($this->resolvedAliases !== null) {
			return $this->resolvedAliases;
		}

		$aliases = array_filter(
			$this->mimetypeDetector->getAllAliases(),
			static fn ($value, $key): bool
				=> is_string($key)
				&& $key !== ''
				&& !str_starts_with($key, '_')
				&& is_string($value)
				&& $value !== '',
			ARRAY_FILTER_USE_BOTH,
		);

		$resolved = [];

		foreach (array_keys($aliases) as $mime) {
			$current = $mime;
			$visited = [];

			while (isset($aliases[$current])) {
				if (isset($visited[$current])) {
					// A cyclic alias has no terminal target.
					$current = $mime;
					break;
				}

				$visited[$current] = true;
				$current = $aliases[$current];
			}

			$resolved[$mime] = $current;
		}

		ksort($resolved);

		return $this->resolvedAliases = $resolved;
	}

	public function resolve(string $mime): string {
		return $this->getResolvedAliases()[$mime] ?? $mime;
	}
}
