import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import logger from '../../src/logger.js'

vi.mock('@nextcloud/router', () => ({
	generateUrl: vi.fn((path) => '/index.php' + path),
}))

vi.mock('../../src/logger.js', () => ({
	default: {
		warn: vi.fn(),
	},
}))

beforeEach(() => {
	vi.resetModules()
	vi.clearAllMocks()

	vi.spyOn(document, 'readyState', 'get')
		.mockReturnValue('complete')

	vi.stubGlobal('OC', {
		MimeType: {
			getIconUrl: vi.fn(),
			existingFunction: vi.fn(),
		},
		MimeTypeList: {
			aliases: {},
		},
	})

	vi.stubGlobal('OCA', {})
})

afterEach(() => {
	vi.restoreAllMocks()
	vi.unstubAllGlobals()
})

async function installOverride() {
	await import('../../src/js/mimetypes.js')
}

describe('MIME type overrides', () => {
	it('overrides icon URLs while preserving existing exports', async () => {
		const existing = window.OC.MimeType.existingFunction

		window.OCA.Theming = {
			cacheBuster: '12345',
		}

		await installOverride()

		expect(window.OC.MimeType.existingFunction).toBe(existing)

		expect(window.OC.MimeType.getIconUrl('text/plain'))
			.toBe('/index.php/apps/nmctheme/mime/img/text-plain.svg?v=12345')
	})

	it('maps directory MIME types to the theme folder icons', async () => {
		await installOverride()

		expect(window.OC.MimeType.getIconUrl('dir'))
			.toBe('/index.php/apps/nmctheme/mime/img/folder.svg')

		expect(window.OC.MimeType.getIconUrl('dir-shared'))
			.toBe('/index.php/apps/nmctheme/mime/img/folder-shared.svg')
	})

	it('returns undefined for missing MIME types', async () => {
		await installOverride()

		expect(window.OC.MimeType.getIconUrl(undefined))
			.toBeUndefined()

		expect(window.OC.MimeType.getIconUrl(null))
			.toBeUndefined()
	})

	it('resolves chained MIME type aliases', async () => {
		window.OC.MimeTypeList.aliases = {
			'application/custom': 'application/document',
			'application/document': 'text/plain',
		}

		await installOverride()

		expect(window.OC.MimeType.getIconUrl('application/custom'))
			.toBe('/index.php/apps/nmctheme/mime/img/text-plain.svg')
	})

	it('protects against cyclic MIME type aliases', async () => {
		window.OC.MimeTypeList.aliases = {
			'application/first': 'application/second',
			'application/second': 'application/first',
		}

		await installOverride()

		expect(window.OC.MimeType.getIconUrl('application/first'))
			.toBe('/index.php/apps/nmctheme/mime/img/application-first.svg')
	})

	it('ignores inherited alias properties', async () => {
		window.OC.MimeTypeList.aliases = Object.create({
			'text/plain': 'image/jpeg',
		})

		await installOverride()

		expect(window.OC.MimeType.getIconUrl('text/plain'))
			.toBe('/index.php/apps/nmctheme/mime/img/text-plain.svg')
	})

	it('replaces configurable read-only data properties', async () => {
		const original = window.OC.MimeType

		Object.defineProperty(window.OC, 'MimeType', {
			value: original,
			configurable: true,
			writable: false,
			enumerable: true,
		})

		await installOverride()

		expect(window.OC.MimeType).not.toBe(original)

		expect(window.OC.MimeType.getIconUrl('text/plain'))
			.toBe('/index.php/apps/nmctheme/mime/img/text-plain.svg')
	})

	it('replaces configurable getter-only properties', async () => {
		const original = window.OC.MimeType

		Object.defineProperty(window.OC, 'MimeType', {
			get: () => original,
			configurable: true,
			enumerable: true,
		})

		await installOverride()

		expect(window.OC.MimeType).not.toBe(original)

		expect(window.OC.MimeType.getIconUrl('text/plain'))
			.toBe('/index.php/apps/nmctheme/mime/img/text-plain.svg')
	})

	it('reports non-configurable read-only properties', async () => {
		const original = window.OC.MimeType

		Object.defineProperty(window.OC, 'MimeType', {
			value: original,
			configurable: false,
			writable: false,
		})

		await installOverride()

		expect(window.OC.MimeType).toBe(original)

		expect(logger.warn).toHaveBeenCalledWith(
			'Unable to override OC.MimeType because the property is read-only',
		)
	})

	it('does nothing when the legacy MIME type API is unavailable', async () => {
		vi.stubGlobal('OC', {})

		await installOverride()

		expect(window.OC.MimeType).toBeUndefined()
		expect(logger.warn).not.toHaveBeenCalled()
	})

	it('waits for DOMContentLoaded when the page is still loading', async () => {
		vi.spyOn(document, 'readyState', 'get')
			.mockReturnValue('loading')

		const original = window.OC.MimeType

		await installOverride()

		expect(window.OC.MimeType).toBe(original)

		window.dispatchEvent(new Event('DOMContentLoaded'))

		expect(window.OC.MimeType).not.toBe(original)
	})
})
