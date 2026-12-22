import postcss from 'postcss'
import { describe, expect, it } from 'vitest'
import { addRgbTokens } from '../../src/utils/odsRgbTokens.mjs'

describe('ODS RGB compatibility tokens', () => {
	it('converts six-digit hexadecimal colors to RGB channels', () => {
		const css = ':root { --color: #FFDDDB; }'

		const result = addRgbTokens(css, ['--color'])

		expect(result).toContain('--color: #FFDDDB')
		expect(result).toContain('--nmc-ods-rgb-color: 255,221,219')
	})

	it('supports three-digit hexadecimal colors', () => {
		const css = ':root { --color: #ABC; }'

		const result = addRgbTokens(css, ['--color'])

		expect(result).toContain('--nmc-ods-rgb-color: 170,187,204')
	})

	it('preserves color aliases', () => {
		const css = `
			:root {
				--base: #CCF0E1;
				--color: var(--base);
			}
		`

		const result = addRgbTokens(css, ['--color'])

		expect(result).toContain('--nmc-ods-rgb-base: 204,240,225')
		expect(result).toContain('--nmc-ods-rgb-color: var(--nmc-ods-rgb-base)')
	})

	it('resolves chained color aliases', () => {
		const css = `
			:root {
				--base: #FFFFFF;
				--intermediate: var(--base);
				--color: var(--intermediate);
			}
		`

		const result = addRgbTokens(css, ['--color'])

		expect(result).toContain('--nmc-ods-rgb-base: 255,255,255')
		expect(result).toContain('--nmc-ods-rgb-intermediate: var(--nmc-ods-rgb-base)')
		expect(result).toContain('--nmc-ods-rgb-color: var(--nmc-ods-rgb-intermediate)')
	})

	it('preserves theme-specific colors and media queries', () => {
		const css = `
			:root {
				--background: #FFFFFF;
			}

			[data-themes*="dark"] {
				--background: #000000;
			}

			@media (prefers-color-scheme: dark) {
				:root {
					--background: #000000;
				}
			}
		`

		const result = postcss.parse(
			addRgbTokens(css, ['--background']),
		)

		const values = []

		result.walkDecls('--nmc-ods-rgb-background', (decl) => {
			values.push(decl.value)
		})

		expect(values).toEqual([
			'255,255,255',
			'0,0,0',
			'0,0,0',
		])

		expect(result.toString()).toContain(
			'@media (prefers-color-scheme: dark)',
		)
	})

	it('preserves the original stylesheet', () => {
		const css = ':root{--color:#123456;--spacing:8px;color:red}'

		const result = postcss.parse(
			addRgbTokens(css, ['--color']),
		)

		result.walkDecls((decl) => {
			if (decl.prop.startsWith('--nmc-ods-rgb-')) {
				decl.remove()
			}
		})

		expect(result.toString()).toBe(css)
	})

	it('rejects missing color tokens', () => {
		expect(() => addRgbTokens(':root {}', ['--color']))
			.toThrow('Missing ODS color token: --color')
	})

	it('rejects unresolved color aliases', () => {
		const css = ':root { --color: var(--missing); }'

		expect(() => addRgbTokens(css, ['--color']))
			.toThrow('Missing ODS color token: --missing')
	})

	it('rejects unsupported color formats', () => {
		const css = ':root { --color: red; }'

		expect(() => addRgbTokens(css, ['--color']))
			.toThrow('Unsupported ODS color')
	})

	it('rejects existing RGB token names', () => {
		const css = `
			:root {
				--color: #FFFFFF;
				--nmc-ods-rgb-color: 255,255,255;
			}
		`

		expect(() => addRgbTokens(css, ['--color']))
			.toThrow('RGB token already exists')
	})
})
