import axios from '@nextcloud/axios'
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
