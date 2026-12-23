import fs from 'fs'
import process from 'node:process'
import { addRgbTokens } from './utils/odsRgbTokens.mjs'

const SRC = 'node_modules/@telekom-ods/design-tokens/dist/design-tokens.css'
const DEST = 'css/telekom-design-tokens.ods.css'

let css = fs.readFileSync(SRC, 'utf8')

// Ersetzungen durchführen
css = css.replace(/:root,\[data-scheme="neutral"\]/g, '[data-scheme="neutral"]')
css = css.replace(/\[data-scheme="macaw"\]/g, ':root,[data-scheme="macaw"]')
css = css.replace(/\[data-mode=/g, '[data-themes*=')

// Generate RGB channel tokens for Nextcloud theming compatibility.
css = addRgbTokens(css, [
	'--mode-basic-background',
	'--colours-functional-destructive-subtle',
	'--colours-functional-informational-subtle',
	'--colours-functional-success-subtle',
	'--colours-functional-warning-subtle',
])

fs.mkdirSync('css', { recursive: true })
fs.writeFileSync(DEST, css)

process.stdout.write('✔ ODS tokens fixed\n')
