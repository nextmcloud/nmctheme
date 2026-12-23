import type { UserMenuItem } from './utils/userMenu.ts'

import { subscribe } from '@nextcloud/event-bus'
import { loadState } from '@nextcloud/initial-state'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { createApp } from 'vue'
import NmcAppMenu from './components/NmcAppMenu.vue'
import { enhanceUserMenu } from './utils/userMenu.ts'

const app = 'nmctheme'

const menuItems: UserMenuItem[] = [{
	id: 'settings',
	section: 'main',
	name: t(app, 'Account settings'),
	url: generateUrl('/settings/user/account'),
	target: '_self',
}, {
	id: 'help',
	section: 'main',
	name: t(app, 'Faq'),
	url: 'https://cloud.telekom-dienste.de/hilfe',
	target: '_blank',
}, {
	id: 'customer_center',
	section: 'main',
	name: t(app, 'Customer center'),
	url: 'https://www.telekom.de/mein-kundencenter',
	target: '_blank',
}, {
	id: 'open_source',
	section: 'footer',
	name: t(app, 'Open Source information'),
	url: 'https://static.magentacloud.de/licences/webui.htm',
	target: '_blank',
}, {
	id: 'data_privacy',
	section: 'footer',
	name: t(app, 'Data privacy'),
	url: 'https://static.magentacloud.de/Datenschutz',
	target: '_blank',
}, {
	id: 'imprint',
	section: 'footer',
	name: t(app, 'Imprint'),
	url: 'https://www.telekom.de/impressum',
	target: '_blank',
}]

/**
 * Enhance the native Nextcloud account menu.
 *
 * @param head - The document head containing the current user information.
 */
function initializeUserMenu(head: HTMLHeadElement) {
	const headerEnd = document.querySelector('#header .header-end')
	const initialDisplayName = head.getAttribute('data-user-displayname')

	if (headerEnd === null || initialDisplayName === null) {
		return
	}

	let displayName = initialDisplayName
	const email = loadState<string>(app, 'userEmail', '')
	const opensInNewTabLabel = t(app, 'opens in new tab')

	const updateMenu = () => {
		const root = document.querySelector('#user-menu')
		const button = root?.querySelector(':scope > button')

		if (button) {
			let label = button.querySelector<HTMLElement>('[data-nmc-user-label]')

			if (label === null) {
				label = document.createElement('span')
				label.className = 'button-vue__label'
				label.dataset.nmcUserLabel = 'true'
				button.appendChild(label)
			}

			if (label.textContent !== displayName) {
				label.textContent = displayName
			}
		}

		const menu = document.querySelector<HTMLUListElement>(
			'#header-menu-user-menu ul.account-menu__list',
		) ?? root?.querySelector<HTMLUListElement>('ul.account-menu__list')

		if (menu) {
			enhanceUserMenu(
				menu,
				menuItems,
				{ displayName, email },
				opensInNewTabLabel,
			)
		}
	}

	updateMenu()

	const observer = new MutationObserver(updateMenu)
	observer.observe(headerEnd, {
		childList: true,
		subtree: true,
	})

	subscribe('core:user-menu:mounted', updateMenu)

	subscribe('settings:display-name:updated', (name: unknown) => {
		if (typeof name === 'string' && name !== displayName) {
			displayName = name
			updateMenu()
		}
	})
}

/**
 *
 */
function updateNotificationsLabel() {
	const textEl = document
		.querySelector('#notifications button')
		?.querySelector('.button-vue__text')

	if (textEl) {
		textEl.textContent = t(app, 'Notifications')
		return true
	}
	return false
}

/**
 *
 */
function updateSearchLabel() {
	const labelEl = document.querySelector('#header .header-center .unified-search-input__label')
	const inputEl = document.querySelector<HTMLInputElement>('#header .header-center .unified-search-input__input')

	if (labelEl && inputEl) {
		labelEl.textContent = t(app, 'Search')
		inputEl.placeholder = inputEl.getAttribute('aria-label') ?? ''
		return true
	}
	return false
}

// NC 34+ shows results only once typing starts; open them right away in the NC 33 search dialog
/**
 *
 * @param headerCenter - The central header container.
 */
function openSearchAsDialog(headerCenter: HTMLElement) {
	const title = document.createElement('h2')
	title.className = 'nmc-unified-search-title'
	title.setAttribute('aria-hidden', 'true')
	title.textContent = t(app, 'Search')
	headerCenter.appendChild(title)

	// read by the empty-query dog in search.scss
	headerCenter.style.setProperty('--nmc-search-start-typing-text', JSON.stringify(t('core', 'Start typing to search')))

	// core's filter button opens the results with the filter row, as the NC 33 dialog did
	const openDialog = () => {
		if (headerCenter.querySelector('.unified-search-modal-root') === null) {
			headerCenter.querySelector<HTMLButtonElement>('.unified-search-input__filter')?.click()
		}
	}

	headerCenter.addEventListener('click', (event) => {
		if ((event.target as Element).closest('.unified-search-input__field') !== null) {
			openDialog()
		}
	})

	headerCenter.addEventListener('keydown', (event) => {
		const target = event.target as HTMLInputElement
		if ((event as KeyboardEvent).key === 'Enter' && target.matches('.unified-search-input__input') && target.value === '') {
			openDialog()
		}
	})
}

// NC 34+ layout: the search moved into .header-center and the app list became a waffle popover
/**
 *
 * @param headerCenter - The central header container.
 */
function adaptHeaderSince34(headerCenter: HTMLElement) {
	const headerStart = document.querySelector('#header .header-start')
	if (headerStart !== null) {
		const appMenu = document.createElement('div')
		headerStart.appendChild(appMenu)
		appMenu.style.display = 'contents'
		createApp(NmcAppMenu).mount(appMenu)
	}

	openSearchAsDialog(headerCenter)

	if (!updateSearchLabel()) {
		const observer = new MutationObserver(() => {
			if (updateSearchLabel()) {
				observer.disconnect()
			}
		})
		observer.observe(headerCenter, { childList: true, subtree: true })
	}
}

window.addEventListener('DOMContentLoaded', function() {
	const headerCenter = document.querySelector<HTMLElement>('#header .header-center')
	if (headerCenter !== null) {
		adaptHeaderSince34(headerCenter)
	}

	const head = document.querySelector('head')
	if (head !== null) {
		initializeUserMenu(head)

		const searchButton = document.querySelector('#unified-search > button')
		if (searchButton !== null) {
			const searchlabel = document.createElement('span')
			searchlabel.className = 'button-vue__label'
			searchlabel.innerText = t(app, 'Search')
			searchButton.appendChild(searchlabel)
		}

		const target = document.getElementById('notifications')

		if (target) {
			const observer = new MutationObserver(() => {
				if (updateNotificationsLabel()) {
					observer.disconnect()
				}
			})

			observer.observe(target, {
				childList: true,
				subtree: true,
			})
		}
	}
})
