import type { IFileAction } from '@nextcloud/files'

import {
	getFileActions,
	getFilesRegistry,
	getSidebar,
	Permission,
	registerFileAction,
} from '@nextcloud/files'
import { translate as t } from '@nextcloud/l10n'

const cancelSelectionAction: IFileAction = {
	id: 'cancel_select',
	order: 10000000,

	iconSvgInline() {
		return ''
	},

	displayName() {
		return t('files', 'Cancel')
	},

	enabled() {
		return true
	},

	async execBatch({ nodes }) {
		return nodes.map(() => true)
	},

	async exec() {
		return true
	},
}

const sharingStatusMenuAction: IFileAction = {
	id: 'sharing-status-menu',
	order: -100,

	iconSvgInline() {
		return ''
	},

	displayName() {
		return t('files_sharing', 'Sharing')
	},

	enabled({ nodes }) {
		return nodes.length === 1
			&& Boolean(nodes[0].permissions & Permission.READ)
			&& getSidebar().available
	},

	async exec({ nodes }) {
		const [node] = nodes

		if (!(node.permissions & Permission.READ)) {
			return null
		}

		try {
			await getSidebar().open(node, 'sharing')
			return null
		} catch {
			return false
		}
	},
}

const configuredRenameActions = new WeakSet<IFileAction>()

/**
 *
 */
function configureFileActions() {
	const actions = getFileActions()

	const renameAction = actions.find((action) => action.id === 'rename')

	if (renameAction?.enabled && !configuredRenameActions.has(renameAction)) {
		const originalEnabled = renameAction.enabled

		configuredRenameActions.add(renameAction)

		renameAction.enabled = (context) => {
			const { nodes, view } = context

			if (view.id !== 'favorites') {
				return originalEnabled.call(renameAction, context)
			}

			return nodes.length > 0 && nodes.every((node) => Boolean(node.permissions & Permission.DELETE)
				&& Boolean(node.permissions & Permission.UPDATE))
		}
	}

	const hasSharingStatusAction = actions.some(
		(action) => action.id === 'sharing-status',
	)

	const hasSharingStatusMenuAction = actions.some(
		(action) => action.id === 'sharing-status-menu',
	)

	if (hasSharingStatusAction && !hasSharingStatusMenuAction) {
		registerFileAction(sharingStatusMenuAction)
	}
}

/**
 * Register the MagentaCLOUD-specific file actions.
 */
export function registerNmcFileActions() {
	if (!getFileActions().some((action) => action.id === cancelSelectionAction.id)) {
		registerFileAction(cancelSelectionAction)
	}

	getFilesRegistry().addEventListener('register:action', configureFileActions)

	configureFileActions()
}
