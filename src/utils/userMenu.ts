/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

export interface UserMenuItem {
	id: string
	name: string
	url: string
	target: '_self' | '_blank'
	section: 'main' | 'footer'
}

export interface UserMenuIdentity {
	displayName: string
	email: string
}

/**
 * Create or update the non-interactive identity header.
 *
 * @param menu - The native account menu list.
 * @param identity - The current user's display information.
 */
function updateIdentityHeader(
	menu: HTMLUListElement,
	identity: UserMenuIdentity,
): HTMLLIElement | null {
	const existing = menu.querySelector<HTMLLIElement>(
		':scope > li[data-nmc-menu-header]',
	)

	const labels = [
		{
			className: 'menu-header__name',
			value: identity.displayName.trim(),
		},
		{
			className: 'menu-header__email',
			value: identity.email.trim(),
		},
	].filter((label) => label.value !== '')

	if (labels.length === 0) {
		existing?.remove()
		return null
	}

	const header = existing ?? menu.ownerDocument.createElement('li')

	if (!existing) {
		header.className = 'menu-header'
		header.dataset.nmcMenuHeader = 'true'
	}

	const children = Array.from(header.children)

	const unchanged = children.length === labels.length
		&& labels.every((label, index) => children[index].className === label.className
			&& children[index].textContent === label.value)

	if (!unchanged) {
		const spans = labels.map((label) => {
			const span = menu.ownerDocument.createElement('span')
			span.className = label.className
			span.textContent = label.value
			return span
		})

		header.replaceChildren(...spans)
	}

	return header
}

/**
 * Create a custom MagentaCLOUD menu entry.
 *
 * @param menu - The native account menu list.
 * @param item - The menu entry configuration.
 * @param opensInNewTabLabel - The accessible external-link description.
 * @param firstFooter - Whether this is the first footer entry.
 */
function createMenuEntry(
	menu: HTMLUListElement,
	item: UserMenuItem,
	opensInNewTabLabel: string,
	firstFooter: boolean,
): HTMLLIElement {
	const entry = menu.ownerDocument.createElement('li')

	entry.id = `nmc-user-menu-${item.id}`
	entry.className = 'menu-entry'
	entry.dataset.nmcMenuEntry = item.id

	if (item.section === 'footer') {
		entry.classList.add('menu-entry--footer')
		entry.classList.toggle('menu-entry--footer-start', firstFooter)
	}

	const link = menu.ownerDocument.createElement('a')
	link.href = item.url
	link.target = item.target

	if (item.target === '_blank') {
		link.rel = 'noopener noreferrer'
		link.setAttribute(
			'aria-label',
			`${item.name}, ${opensInNewTabLabel}`,
		)
	}

	const label = menu.ownerDocument.createElement('span')
	label.textContent = item.name

	link.appendChild(label)
	entry.appendChild(link)

	return entry
}

/**
 * Insert the MagentaCLOUD user menu entries without replacing or
 * reordering native Nextcloud menu elements.
 *
 * Repeated calls are safe and restore missing custom entries.
 *
 * @param menu - The native account menu list.
 * @param items - The custom menu configuration.
 * @param identity - The current user's display information.
 * @param opensInNewTabLabel - The accessible external-link description.
 */
export function enhanceUserMenu(
	menu: HTMLUListElement,
	items: readonly UserMenuItem[],
	identity: UserMenuIdentity,
	opensInNewTabLabel: string,
): void {
	const header = updateIdentityHeader(menu, identity)

	const mainEntries: HTMLLIElement[] = []
	const footerEntries: HTMLLIElement[] = []

	if (header) {
		mainEntries.push(header)
	}

	for (const item of items) {
		const existing = Array.from(menu.children).find(
			(child): child is HTMLLIElement => child instanceof HTMLLIElement
				&& child.dataset.nmcMenuEntry === item.id,
		)

		const entry = existing ?? createMenuEntry(
			menu,
			item,
			opensInNewTabLabel,
			item.section === 'footer' && footerEntries.length === 0,
		)

		if (item.section === 'footer') {
			footerEntries.push(entry)
		} else {
			mainEntries.push(entry)
		}
	}

	const mainInPlace = mainEntries.every(
		(entry, index) => menu.children[index] === entry,
	)

	if (!mainInPlace) {
		menu.prepend(...mainEntries)
	}

	const footerOffset = menu.children.length - footerEntries.length

	const footerInPlace = footerEntries.every(
		(entry, index) => menu.children[footerOffset + index] === entry,
	)

	if (!footerInPlace) {
		menu.append(...footerEntries)
	}
}
