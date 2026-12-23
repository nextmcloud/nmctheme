/**
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { beforeEach, describe, expect, it } from 'vitest'
import { enhanceUserMenu } from '../../src/utils/userMenu.ts'

const items = [
	{
		id: 'settings',
		name: 'Account settings',
		url: '/settings/user/account',
		target: '_self',
		section: 'main',
	},
	{
		id: 'help',
		name: 'Help',
		url: 'https://example.test/help',
		target: '_blank',
		section: 'main',
	},
	{
		id: 'privacy',
		name: 'Privacy',
		url: 'https://example.test/privacy',
		target: '_blank',
		section: 'footer',
	},
	{
		id: 'imprint',
		name: 'Imprint',
		url: 'https://example.test/imprint',
		target: '_blank',
		section: 'footer',
	},
]

const identity = {
	displayName: 'Test User',
	email: 'user@example.test',
}

describe('enhanceUserMenu', () => {
	let menu

	beforeEach(() => {
		document.body.innerHTML = `
			<ul class="account-menu__list">
				<li id="native-profile"><a href="/profile">Profile</a></li>
				<li id="native-help"><a id="help" href="/help">Help</a></li>
				<li id="native-logout"><a id="logout" href="/logout">Logout</a></li>
			</ul>
		`

		menu = document.querySelector('ul')
	})

	it('places custom entries before native items and legal links after them', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(Array.from(menu.children).map((child) => child.id)).toEqual([
			'',
			'nmc-user-menu-settings',
			'nmc-user-menu-help',
			'native-profile',
			'native-help',
			'native-logout',
			'nmc-user-menu-privacy',
			'nmc-user-menu-imprint',
		])

		expect(menu.firstElementChild.className).toBe('menu-header')
	})

	it('displays the current user identity', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(menu.querySelector('.menu-header__name').textContent)
			.toBe(identity.displayName)

		expect(menu.querySelector('.menu-header__email').textContent)
			.toBe(identity.email)
	})

	it('does not render an empty email or an empty identity header', () => {
		enhanceUserMenu(
			menu,
			items,
			{ displayName: 'Test User', email: '' },
			'opens in new tab',
		)

		expect(menu.querySelector('.menu-header__email')).toBeNull()

		enhanceUserMenu(
			menu,
			items,
			{ displayName: '', email: '' },
			'opens in new tab',
		)

		expect(menu.querySelector('.menu-header')).toBeNull()
	})

	it('inserts user information as text instead of HTML', () => {
		const displayName = '<strong>Test User</strong>'

		enhanceUserMenu(
			menu,
			items,
			{ displayName, email: '' },
			'opens in new tab',
		)

		expect(menu.querySelector('.menu-header__name').textContent)
			.toBe(displayName)

		expect(menu.querySelector('.menu-header strong')).toBeNull()
	})

	it('uses unique ids and protects external links', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(menu.querySelectorAll('#help')).toHaveLength(1)

		const link = menu.querySelector('#nmc-user-menu-help a')

		expect(link.target).toBe('_blank')
		expect(link.rel).toBe('noopener noreferrer')
		expect(link.getAttribute('aria-label'))
			.toBe('Help, opens in new tab')
	})

	it('marks the first legal footer entry', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(menu.querySelectorAll('.menu-entry--footer')).toHaveLength(2)
		expect(menu.querySelectorAll('.menu-entry--footer-start')).toHaveLength(1)
		expect(menu.querySelector('.menu-entry--footer-start').id)
			.toBe('nmc-user-menu-privacy')
	})

	it('is idempotent and does not replace native nodes', () => {
		const logout = menu.querySelector('#native-logout')

		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		const originalNodes = Array.from(menu.children)

		const observer = new MutationObserver(() => {})

		observer.observe(menu, {
			childList: true,
			subtree: true,
		})

		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(Array.from(menu.children)).toEqual(originalNodes)
		expect(menu.querySelector('#native-logout')).toBe(logout)
		expect(observer.takeRecords()).toHaveLength(0)

		observer.disconnect()
	})

	it('restores missing custom elements after a menu update', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		menu.querySelector('#nmc-user-menu-settings').remove()

		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(menu.querySelectorAll('#nmc-user-menu-settings'))
			.toHaveLength(1)

		expect(menu.children[1].id).toBe('nmc-user-menu-settings')
	})

	it('updates the displayed identity without duplicating menu entries', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		enhanceUserMenu(
			menu,
			items,
			{ ...identity, displayName: 'Updated User' },
			'opens in new tab',
		)

		expect(menu.querySelector('.menu-header__name').textContent)
			.toBe('Updated User')

		expect(menu.querySelectorAll('[data-nmc-menu-entry]'))
			.toHaveLength(items.length)
	})

	it('keeps legal links after dynamically added native entries', () => {
		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		const nativeEntry = document.createElement('li')
		nativeEntry.id = 'native-dynamic'
		menu.appendChild(nativeEntry)

		const originalFooter = menu.querySelector(
			'#nmc-user-menu-privacy',
		)

		enhanceUserMenu(menu, items, identity, 'opens in new tab')

		expect(Array.from(menu.children).slice(-3).map((child) => child.id))
			.toEqual([
				'native-dynamic',
				'nmc-user-menu-privacy',
				'nmc-user-menu-imprint',
			])

		expect(menu.querySelector('#native-dynamic')).toBe(nativeEntry)
		expect(menu.querySelector('#nmc-user-menu-privacy')).toBe(originalFooter)
	})
})
