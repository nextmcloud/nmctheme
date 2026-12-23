import postcss from 'postcss'

/**
 * Return the name of the generated RGB compatibility token.
 *
 * @param {string} property - The original ODS token name.
 * @return {string} The generated RGB token name.
 */
function rgbProperty(property) {
	return `--nmc-ods-rgb-${property.slice(2)}`
}

/**
 * Generate RGB channel tokens alongside their original ODS colors.
 * Preserve selectors, media queries and token references.
 *
 * @param {string} css - The original ODS stylesheet.
 * @param {string[]} properties - Color tokens requiring RGB equivalents.
 * @return {string} The extended ODS stylesheet.
 */
export function addRgbTokens(css, properties) {
	const root = postcss.parse(css)
	const declarations = new Map()
	const pending = new Set(properties)
	const additions = []

	root.walkDecls((decl) => {
		if (!decl.prop.startsWith('--')) {
			return
		}

		if (!declarations.has(decl.prop)) {
			declarations.set(decl.prop, [])
		}

		declarations.get(decl.prop).push(decl)
	})

	for (const property of pending) {
		const entries = declarations.get(property)

		if (!entries?.length) {
			throw new Error(`Missing ODS color token: ${property}`)
		}

		const target = rgbProperty(property)

		if (declarations.has(target)) {
			throw new Error(`RGB token already exists: ${target}`)
		}

		for (const decl of entries) {
			const value = decl.value.trim()
			const hex = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i)
			const alias = value.match(/^var\(\s*(--[\w-]+)\s*\)$/)

			let rgb

			if (hex) {
				let color = hex[1]

				if (color.length === 3) {
					color = [...color].map((char) => char.repeat(2)).join('')
				}

				rgb = [0, 2, 4]
					.map((index) => Number.parseInt(color.slice(index, index + 2), 16))
					.join(',')
			} else if (alias) {
				pending.add(alias[1])
				rgb = `var(${rgbProperty(alias[1])})`
			} else {
				throw new Error(`Unsupported ODS color: ${property} = ${value}`)
			}

			additions.push({ decl, prop: target, value: rgb })
		}
	}

	for (const { decl, prop, value } of additions) {
		decl.cloneAfter({ prop, value })
	}

	return root.toString()
}
