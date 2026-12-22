import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
	fetchStorageStats,
	loadStats,
} from '../../src/components/filesSettings.utils.ts'

vi.mock('@nextcloud/axios', () => ({
	default: {
		get: vi.fn(),
	},
}))

vi.mock('@nextcloud/initial-state', () => ({
	loadState: vi.fn(),
}))

vi.mock('@nextcloud/router', () => ({
	generateUrl: vi.fn(),
}))

beforeEach(() => {
	vi.resetAllMocks()
	generateUrl.mockImplementation((path) => path)
	loadState.mockReturnValue(null)
})

describe('fetchStorageStats', () => {
	it('returns storage statistics from the current Files API', async () => {
		const stats = { used: 100, quota: 1000 }

		axios.get.mockResolvedValue({
			data: { data: stats },
		})

		expect(await fetchStorageStats()).toEqual(stats)

		expect(axios.get).toHaveBeenCalledWith(
			'/apps/files/api/v1/stats',
		)
	})

	it('rejects invalid responses', async () => {
		axios.get.mockResolvedValue({ data: {} })

		await expect(fetchStorageStats()).rejects.toThrow(
			'Invalid storage stats',
		)
	})

	it('propagates request errors', async () => {
		axios.get.mockRejectedValue(new Error('Network error'))

		await expect(fetchStorageStats()).rejects.toThrow(
			'Network error',
		)
	})
})

describe('loadStats', () => {
	it('uses the initial state when available', async () => {
		const stats = { used: 200, quota: 1000 }

		loadState.mockReturnValue(stats)

		expect(await loadStats()).toEqual(stats)
		expect(axios.get).not.toHaveBeenCalled()
	})

	it('loads statistics from the current API when initial state is missing', async () => {
		const stats = { used: 300, quota: 1000 }

		axios.get.mockResolvedValue({
			data: { data: stats },
		})

		expect(await loadStats()).toEqual(stats)

		expect(axios.get).toHaveBeenCalledWith(
			'/apps/files/api/v1/stats',
		)
	})

	it('returns null when the fallback request fails', async () => {
		axios.get.mockRejectedValue(new Error('Network error'))

		expect(await loadStats()).toBeNull()
	})
})
