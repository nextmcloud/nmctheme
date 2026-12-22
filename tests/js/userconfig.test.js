import { emit, subscribe } from '@nextcloud/event-bus'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { updateDisplaySettings } from '../../src/components/filesSettings.utils.ts'
import { useUserConfigStore } from '../../src/store/userconfig.ts'

vi.mock('@nextcloud/initial-state', () => ({
	loadState: vi.fn((_app, _key, fallback) => fallback),
}))

vi.mock('@nextcloud/event-bus', () => ({
	emit: vi.fn(),
	subscribe: vi.fn(),
}))

vi.mock('../../src/components/filesSettings.utils.ts', () => ({
	updateDisplaySettings: vi.fn(),
}))

beforeEach(() => {
	vi.clearAllMocks()
	updateDisplaySettings.mockReset()
	setActivePinia(createPinia())
})

describe('user configuration store', () => {
	it('initializes the default display settings', () => {
		const store = useUserConfigStore()

		expect(store.show_hidden).toBe(false)
		expect(store.crop_image_previews).toBe(false)
		expect(store.show_folder_info).toBe(false)
		expect(store._initialized).toBe(true)
	})

	it('registers the event listener only once', () => {
		const first = useUserConfigStore()
		const second = useUserConfigStore()

		expect(first).toBe(second)
		expect(subscribe).toHaveBeenCalledTimes(1)
		expect(subscribe).toHaveBeenCalledWith(
			'files:config:updated',
			expect.any(Function),
		)
	})

	it('updates the state when a configuration event is received', () => {
		const store = useUserConfigStore()
		const callback = subscribe.mock.calls[0][1]

		callback({
			key: 'show_hidden',
			value: true,
		})

		expect(store.show_hidden).toBe(true)
	})

	it('ignores unknown configuration keys', () => {
		const store = useUserConfigStore()
		const callback = subscribe.mock.calls[0][1]

		callback({
			key: 'unknown_setting',
			value: true,
		})

		expect(store.$state).not.toHaveProperty('unknown_setting')
	})

	it('ignores non-boolean configuration values', () => {
		const store = useUserConfigStore()
		const callback = subscribe.mock.calls[0][1]

		callback({
			key: 'show_hidden',
			value: 'true',
		})

		expect(store.show_hidden).toBe(false)
	})

	it('protects the internal initialization flag', () => {
		const store = useUserConfigStore()
		const callback = subscribe.mock.calls[0][1]

		callback({
			key: '_initialized',
			value: false,
		})

		expect(store._initialized).toBe(true)
	})

	it('publishes the configuration change after successful persistence', async () => {
		const store = useUserConfigStore()

		updateDisplaySettings.mockResolvedValue(true)

		await store.update('show_hidden', true)

		expect(updateDisplaySettings).toHaveBeenCalledWith(
			'show_hidden',
			true,
		)

		expect(emit).toHaveBeenCalledWith(
			'files:config:updated',
			{
				key: 'show_hidden',
				value: true,
			},
		)
	})

	it('does not publish the configuration change when persistence fails', async () => {
		const store = useUserConfigStore()

		updateDisplaySettings.mockResolvedValue(false)

		await store.update('show_hidden', true)

		expect(emit).not.toHaveBeenCalled()
	})
})
