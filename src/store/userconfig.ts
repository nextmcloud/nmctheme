import { emit, subscribe } from '@nextcloud/event-bus'
import { loadState } from '@nextcloud/initial-state'
import { defineStore } from 'pinia'
import { updateDisplaySettings } from '../components/filesSettings.utils'

export interface UserConfig {
	[key: string]: boolean
}

const defaults: UserConfig = {
	show_hidden: false,
	crop_image_previews: false,
}

const userConfig = loadState(
	'files',
	'config',
	defaults,
) as UserConfig

const useStore = defineStore('userconfig', {
	state: (): UserConfig => ({
		...defaults,
		...userConfig,
		show_folder_info: loadState('text', 'workspace_enabled', false),
		_initialized: false,
	}),

	actions: {
		onUpdate(key: string, value: boolean) {
			this.$state[key] = value
		},

		async update(key: string, value: boolean) {
			if (await updateDisplaySettings(key, value)) {
				emit('files:config:updated', { key, value })
			}
		},
	},
})

/**
 *
 * @param args - Arguments passed to the Pinia store factory.
 */
export function useUserConfigStore(...args: Parameters<typeof useStore>) {
	const store = useStore(...args)

	if (!store._initialized) {
		subscribe('files:config:updated', (params) => {
			const { key, value } = params as {
				key: string
				value: boolean
			}

			if (
				key !== '_initialized'
				&& Object.hasOwn(store.$state, key)
				&& typeof value === 'boolean'
			) {
				store.onUpdate(key, value)
			}
		})

		store.onUpdate('_initialized', true)
	}

	return store
}
