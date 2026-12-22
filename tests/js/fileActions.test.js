import {
	getFileActions,
	getFilesRegistry,
	getSidebar,
	Permission,
	registerFileAction,
} from '@nextcloud/files'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { registerNmcFileActions } from '../../src/utils/fileActions.ts'

vi.mock('@nextcloud/files', () => ({
	getFileActions: vi.fn(),
	getFilesRegistry: vi.fn(),
	getSidebar: vi.fn(),
	registerFileAction: vi.fn(),
	Permission: {
		READ: 1,
		UPDATE: 2,
		DELETE: 8,
	},
}))

vi.mock('@nextcloud/l10n', () => ({
	translate: vi.fn((_app, text) => text),
}))

let actions
let registry
let sidebar

beforeEach(() => {
	vi.resetAllMocks()

	actions = []
	registry = new EventTarget()

	sidebar = {
		available: true,
		open: vi.fn().mockResolvedValue(undefined),
	}

	getFileActions.mockImplementation(() => [...actions])
	getFilesRegistry.mockReturnValue(registry)
	getSidebar.mockReturnValue(sidebar)

	registerFileAction.mockImplementation((action) => {
		actions.push(action)
		registry.dispatchEvent(new Event('register:action'))
	})
})

describe('MagentaCLOUD file actions', () => {
	it('registers the cancel selection action', async () => {
		registerNmcFileActions()

		const action = actions.find(
			(action) => action.id === 'cancel_select',
		)

		expect(action).toBeDefined()
		expect(action.enabled()).toBe(true)
		expect(action.displayName()).toBe('Cancel')
		expect(action.iconSvgInline()).toBe('')
		expect(await action.exec()).toBe(true)

		expect(await action.execBatch({
			nodes: [{}, {}],
		})).toEqual([true, true])
	})

	it('does not register duplicate actions', () => {
		registerNmcFileActions()
		registerNmcFileActions()

		expect(actions.filter(
			(action) => action.id === 'cancel_select',
		)).toHaveLength(1)
	})

	it('preserves the original rename check outside favorites', () => {
		const originalEnabled = vi.fn().mockReturnValue(false)

		const rename = {
			id: 'rename',
			enabled: originalEnabled,
		}

		actions.push(rename)

		registerNmcFileActions()

		const context = {
			nodes: [],
			view: { id: 'files' },
		}

		expect(rename.enabled(context)).toBe(false)
		expect(originalEnabled).toHaveBeenCalledWith(context)
	})

	it('requires update and delete permissions in favorites', () => {
		const rename = {
			id: 'rename',
			enabled: vi.fn().mockReturnValue(true),
		}

		actions.push(rename)

		registerNmcFileActions()

		const view = { id: 'favorites' }

		expect(rename.enabled({
			view,
			nodes: [{
				permissions: Permission.UPDATE
					| Permission.DELETE,
			}],
		})).toBe(true)

		expect(rename.enabled({
			view,
			nodes: [{
				permissions: Permission.UPDATE,
			}],
		})).toBe(false)

		expect(rename.enabled({
			view,
			nodes: [],
		})).toBe(false)

		expect(rename.enabled({
			view,
			nodes: [
				{
					permissions: Permission.UPDATE
						| Permission.DELETE,
				},
				{ permissions: Permission.DELETE },
			],
		})).toBe(false)
	})

	it('supports late registration of the native rename action', () => {
		registerNmcFileActions()

		const rename = {
			id: 'rename',
			enabled: vi.fn().mockReturnValue(true),
		}

		registerFileAction(rename)

		expect(rename.enabled({
			view: { id: 'favorites' },
			nodes: [{ permissions: Permission.UPDATE }],
		})).toBe(false)
	})

	it('does not wrap the rename action repeatedly', () => {
		const rename = {
			id: 'rename',
			enabled: vi.fn().mockReturnValue(true),
		}

		actions.push(rename)

		registerNmcFileActions()

		const wrapped = rename.enabled

		registry.dispatchEvent(new Event('register:action'))

		expect(rename.enabled).toBe(wrapped)
	})

	it('registers the sharing menu action only when supported', () => {
		registerNmcFileActions()

		expect(actions.some(
			(action) => action.id === 'sharing-status-menu',
		)).toBe(false)

		registerFileAction({
			id: 'sharing-status',
		})

		expect(actions.filter(
			(action) => action.id === 'sharing-status-menu',
		)).toHaveLength(1)
	})

	it('checks selection, read permissions and sidebar availability', () => {
		actions.push({ id: 'sharing-status' })

		registerNmcFileActions()

		const action = actions.find(
			(action) => action.id === 'sharing-status-menu',
		)

		const node = {
			permissions: Permission.READ,
		}

		expect(action.displayName()).toBe('Sharing')
		expect(action.iconSvgInline()).toBe('')

		expect(action.enabled({
			nodes: [node],
		})).toBe(true)

		expect(action.enabled({
			nodes: [node, node],
		})).toBe(false)

		expect(action.enabled({
			nodes: [{ permissions: 0 }],
		})).toBe(false)

		sidebar.available = false

		expect(action.enabled({
			nodes: [node],
		})).toBe(false)
	})

	it('opens the sharing sidebar using the public API', async () => {
		actions.push({ id: 'sharing-status' })

		registerNmcFileActions()

		const action = actions.find(
			(action) => action.id === 'sharing-status-menu',
		)

		const node = {
			permissions: Permission.READ,
		}

		expect(await action.exec({
			nodes: [node],
		})).toBeNull()

		expect(sidebar.open).toHaveBeenCalledWith(
			node,
			'sharing',
		)
	})

	it('does not open the sidebar without read permission', async () => {
		actions.push({ id: 'sharing-status' })

		registerNmcFileActions()

		const action = actions.find(
			(action) => action.id === 'sharing-status-menu',
		)

		expect(await action.exec({
			nodes: [{ permissions: 0 }],
		})).toBeNull()

		expect(sidebar.open).not.toHaveBeenCalled()
	})

	it('handles sidebar errors', async () => {
		actions.push({ id: 'sharing-status' })

		registerNmcFileActions()

		sidebar.open.mockRejectedValue(new Error('Sidebar error'))

		const action = actions.find(
			(action) => action.id === 'sharing-status-menu',
		)

		expect(await action.exec({
			nodes: [{
				permissions: Permission.READ,
			}],
		})).toBe(false)
	})
})
