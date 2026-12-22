import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { createApp } from 'vue'
import NmcAppMenu from './components/NmcAppMenu.vue'

const app = 'nmctheme'

const menuItems = [{
	id: 'settings',
	name: t(app, 'Account settings'),
	url: generateUrl('/settings/user/account'),
	target: '_self',
}, {
	id: 'help',
	name: t(app, 'Faq'),
	url: 'https://cloud.telekom-dienste.de/hilfe',
	target: '_blank',
}, {
	id: 'customer_center',
	name: t(app, 'Customer center'),
	url: 'https://www.telekom.de/mein-kundencenter',
	target: '_blank',
}, {
	id: 'open_source',
	name: t(app, 'Open Source information'),
	url: 'https://static.magentacloud.de/licences/webui.htm',
	target: '_blank',
}, {
	id: 'data_privacy',
	name: t(app, 'Data privacy'),
	url: 'https://static.magentacloud.de/Datenschutz',
	target: '_blank',
}, {
	id: 'imprint',
	name: t(app, 'Imprint'),
	url: 'https://www.telekom.de/impressum',
	target: '_blank',
}]

/**
 *
 * @param userMenu - The user menu containing the custom entries.
 */
function addUserMenuItems(userMenu: Element) {
	if (userMenu.querySelector('[data-nmc-menu-entry]')) {
		return
	}

	const fragment = document.createDocumentFragment()

	for (const item of menuItems) {
		const entry = document.createElement('li')
		entry.id = item.id
		entry.className = 'menu-entry'
		entry.dataset.nmcMenuEntry = 'true'

		const link = document.createElement('a')
		link.href = item.url
		link.target = item.target

		if (item.target === '_blank') {
			link.rel = 'noopener noreferrer'
			link.setAttribute(
				'aria-label',
				item.name + ', ' + t(app, 'opens in new tab'),
			)
		}

		const label = document.createElement('span')
		label.textContent = item.name

		link.appendChild(label)
		entry.appendChild(link)
		fragment.appendChild(entry)
	}

	userMenu.prepend(fragment)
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
		const user = head.getAttribute('data-user-displayname')
		const menuButton = document.querySelector('#user-menu > button')
		if (menuButton !== null && user !== null) {
			const username = document.createElement('span')
			username.className = 'button-vue__label'
			username.innerText = user
			menuButton.appendChild(username)
		}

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

		const userMenu = document.querySelector('#header-menu-user-menu .header-menu__content ul')

		if (userMenu !== null) {
			addUserMenuItems(userMenu)
		}
	}
})
