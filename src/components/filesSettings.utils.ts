import axios from '@nextcloud/axios'
import { emit } from '@nextcloud/event-bus'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'

/**
 *
 */
export async function fetchStorageStats() {
	const response = await axios.get(
		generateUrl('/apps/files/api/v1/stats'),
	)

	if (!response?.data?.data) {
		throw new Error('Invalid storage stats')
	}

	return response.data.data
}

/**
 *
 */
export async function loadStats() {
	const browserState = loadState('files', 'storageStats', null)

	if (browserState) {
		return browserState
	}

	try {
		return await fetchStorageStats()
	} catch {
		return null
	}
}

/**
 *
 * @param key - The user setting to persist.
 * @param value - The new setting value.
 */
export async function updateDisplaySettings(key: string, value: boolean): Promise<boolean> {
	try {
		if (key === 'show_folder_info') {
			await axios.post(generateUrl('/apps/text/settings'), {
				key: 'workspace_enabled',
				value: value ? '1' : '0',
			})

			emit(
				value ? 'Text::showRichWorkspace' : 'Text::hideRichWorkspace',
				{ autofocus: true },
			)

			return true
		}

		await axios.put(
			generateUrl('/apps/files/api/v1/config/' + key),
			{ value },
		)

		return true
	} catch {
		return false
	}
}
