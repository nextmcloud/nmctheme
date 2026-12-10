import { getFileActions, registerFileAction, FileAction, Node, Permission, View, getNavigation } from '@nextcloud/files'
import { subscribe } from '@nextcloud/event-bus'
import { loadState } from '@nextcloud/initial-state'
import { getLanguage, translate as t } from '@nextcloud/l10n'
import { sidebarAction } from './utils/sidebar.js'

const Navigation = getNavigation()

const sharinginView = Navigation.views.find(view => view.id === 'sharingin')

if (sharinginView) {
	sharinginView.order = 3
	Navigation.remove('sharingin')
	Navigation.register(sharinginView)
}

const filesView = Navigation.views.find(view => view.id === 'files')

if (filesView) {
	filesView.order = 10
	Navigation.remove('files')
	Navigation.register(filesView)
}

type FilesNavigation = {
	active: View | null
	addEventListener(type: 'updateActive', listener: (event: CustomEvent<View | null>) => void): void
}

const syncFilesViewAttribute = (view: View | null) => {
	if (view) {
		document.body.dataset.nmcFilesView = view.id
	}
}

// The bundled @nextcloud/files v3 getNavigation() is not the instance NC33 uses
const setupFilesViewAttribute = () => {
	const navigation = (window as unknown as { _nc_files_scope?: { v4_0?: { navigation?: FilesNavigation } } })
		._nc_files_scope?.v4_0?.navigation
	if (!navigation) return

	syncFilesViewAttribute(navigation.active)
	navigation.addEventListener('updateActive', (event) => syncFilesViewAttribute(event.detail))
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupFilesViewAttribute)
} else {
	setupFilesViewAttribute()
}

const handleCancel = async () => {
	return true
}

const fileAction = new FileAction({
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
	async execBatch(nodes: Node[]) {
		const result = handleCancel()
		return Promise.all(nodes.map(() => result))
	},
	async exec(): Promise<boolean|null> {
		const result = handleCancel()
		return result
	},
})

registerFileAction(fileAction)

const FileActions = getFileActions()

const renameAction = FileActions.find(action => action.id === 'rename')

if (renameAction?.enabled) {
	const originalEnabled = renameAction.enabled

	// Relies on `_action` being a plain field on FileAction (@nextcloud/files
	// internal detail) - re-verify on @nextcloud/files upgrades.
	;(renameAction as unknown as { _action: { enabled: typeof originalEnabled } })._action.enabled = (nodes: Node[], view: View) => {
		if (view.id !== 'favorites') {
			return originalEnabled(nodes, view)
		}

		return nodes.every(node =>
			Boolean(node.permissions & Permission.DELETE)
			&& Boolean(node.permissions & Permission.UPDATE),
		)
	}
}

const sharingStatusAction = FileActions.find(action => action.id === 'sharing-status')

if (sharingStatusAction) {

	const sharingStatusMenuAction = new FileAction({
		id: 'sharing-status-menu',
		order: -100,
		iconSvgInline() {
			return ''
		},
		displayName() {
			return t('files_sharing', 'Sharing')
		},
		enabled() {
			return true
		},
		async exec(node: Node, view: View, dir: string) {
			if ((node.permissions & Permission.READ) !== 0) {
				window.OCA?.Files?.Sidebar?.setActiveTab?.('sharing')
				return sidebarAction(node, view, dir)
			}
			return null
		},
	})

	registerFileAction(sharingStatusMenuAction)

}

/**
 * NC33 labels the upload button "New"; production calls it "Add".
 */
function fixUploadButton(container: Element): void {
	const buttonText = container.querySelector('.button-vue__text')

	if (buttonText && buttonText.textContent !== t('nmctheme', 'Add')) {
		buttonText.textContent = t('nmctheme', 'Add')
	}
}

function relocateRefreshIcon(): void {
	document.querySelectorAll('.files-list__header').forEach(header => {
		const picker = header.querySelector('[data-cy-upload-picker].files-list__header-upload-button')
			?? document.querySelector('[data-cy-upload-picker].files-list__header-upload-button--narrow')
		const icon = header.querySelector('.files-list__refresh-icon')
			?? picker?.querySelector('.files-list__refresh-icon')
		const buttonWrapper = picker?.querySelector(':scope > .action-item')
		const progress = picker?.querySelector(':scope > .upload-picker__progress')

		if (!icon || !buttonWrapper || !progress) return
		if (buttonWrapper.nextElementSibling === icon && icon.nextElementSibling === progress) return

		progress.before(icon)
	})
}

/**
 * Vue still owns the loader and expects it in the header. Switching between the narrow
 * and wide layouts re-creates the upload picker and would destroy the loader inside it,
 * so hand it back to the header before it gets relocated into the new picker.
 */
function rescueRefreshIcon(mutations: MutationRecord[]): void {
	const header = document.querySelector('.files-list__header')
	if (!header) return

	mutations.forEach(({ removedNodes }) => {
		removedNodes.forEach(node => {
			if (!(node instanceof Element) || node.matches('.files-list__header') || node.querySelector('.files-list__header')) return

			const picker = node.matches('[data-cy-upload-picker]') ? node : node.querySelector('[data-cy-upload-picker]')
			const icon = picker?.querySelector(':scope > .files-list__refresh-icon')
			if (!icon) return

			const breadcrumbs = header.querySelector('.files-list__breadcrumbs')
			if (breadcrumbs) {
				breadcrumbs.after(icon)
			} else {
				header.append(icon)
			}
		})
	})
}

/**
 * Watches the document because Vue re-renders the button on navigation.
 */
function setupUploadButtonFix(): void {
	const apply = (): void => {
		document.querySelectorAll('.files-list__header-upload-button').forEach(fixUploadButton)
		relocateRefreshIcon()
	}

	apply()

	const observer = new MutationObserver((mutations: MutationRecord[]) => {
		rescueRefreshIcon(mutations)
		apply()
	})
	observer.observe(document.body, { childList: true, subtree: true })
}

/**
 * Move Files settings from the fixed footer into the main navigation list.
 */
function setupFilesSettingsNavigationPosition(): void {
	const move = (): void => {
		const settingsItem = document.querySelector<HTMLElement>('[data-cy-files-navigation-settings-button]')
		const deletedFilesItem = document.querySelector<HTMLElement>('[data-cy-files-navigation-item="trashbin"]')
		const navigationList = deletedFilesItem?.closest('ul.app-navigation-list')

		if (!settingsItem || !deletedFilesItem || !navigationList) return
		if (settingsItem.parentElement === navigationList && deletedFilesItem.nextElementSibling === settingsItem) return

		deletedFilesItem.after(settingsItem)
	}

	move()

	const observer = new MutationObserver(move)
	observer.observe(document.body, { childList: true, subtree: true })
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupUploadButtonFix)
} else {
	setupUploadButtonFix()
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupFilesSettingsNavigationPosition)
} else {
	setupFilesSettingsNavigationPosition()
}

/**
 * Move the text editor link bubble tooltip to document.body to escape
 * the CSS stacking context and appear above the app navigation.
 *
 * Bubbles inside a modal (e.g. the viewer) must stay there: outside of the
 * modal's focus trap the URL input cannot get the focus and is not editable.
 */
function setupLinkBubbleFix(): void {
	const observer = new MutationObserver((mutations: MutationRecord[]) => {
		for (const mutation of mutations) {
			for (const node of Array.from(mutation.addedNodes)) {
				if (!(node instanceof Element)) continue
				const candidates = node.matches('[data-tippy-root]')
					? [node]
					: Array.from(node.querySelectorAll('[data-tippy-root]'))
				for (const root of candidates) {
					if (
						root.parentNode !== document.body
						&& !root.closest('.modal-mask, [role="dialog"]')
						&& root.querySelector('.link-view-bubble')
					) {
						document.body.appendChild(root)
					}
				}
			}
		}
	})
	observer.observe(document.body, { childList: true, subtree: true })
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupLinkBubbleFix)
} else {
	setupLinkBubbleFix()
}

const PENDING_SHARES_BODY_CLASS = 'nmc-pendingshares-view'

function isPendingSharesPage(): boolean {
	return window.location.pathname.includes('/pendingshares')
}

function syncPendingSharesBodyClass(): void {
	document.body.classList.toggle(PENDING_SHARES_BODY_CLASS, isPendingSharesPage())
}

/**
 * Prevent row clicks, sidebar opening, and right-click context menu on pending share rows.
 */
function blockPendingShareRowClick(row: HTMLElement): void {
	if (row.dataset.pendingShareBlocked === 'true') return

	row.addEventListener('click', (event: MouseEvent) => {
		const target = event.target as HTMLElement
		if (!target.closest('.files-list__row-checkbox') && !target.closest('.files-list__row-actions')) {
			event.preventDefault()
			event.stopPropagation()
		}
	}, true)

	row.addEventListener('contextmenu', (event: MouseEvent) => {
		event.preventDefault()
		event.stopPropagation()
	}, true)

	row.dataset.pendingShareBlocked = 'true'
}

/**
 * Filter menu to show only Accept/Reject share if it belongs to a pending share row.
 */
function filterPendingSharePopper(popper: Element): void {
	const menu = popper.querySelector<HTMLElement>('ul[role="menu"]')
	if (!menu || !menu.querySelector('.files-list__row-action-accept-share')) return

	menu.querySelectorAll<HTMLElement>('li.action, li.action-separator').forEach(item => {
		const keep = item.classList.contains('files-list__row-action-accept-share')
			|| item.classList.contains('files-list__row-action-reject-share')
		item.style.display = keep ? '' : 'none'
	})
}

/**
 * Patch history.pushState and history.replaceState to dispatch a custom
 * 'locationchange' event, enabling detection of SPA navigation.
 */
function patchHistoryForNavigation(): void {
	const dispatch = () => window.dispatchEvent(new Event('locationchange'))
	const originalPush = history.pushState.bind(history)
	const originalReplace = history.replaceState.bind(history)
	history.pushState = (...args) => { originalPush(...args); dispatch() }
	history.replaceState = (...args) => { originalReplace(...args); dispatch() }
}

/**
 * Set up all pending share behaviours: row click blocking and popper menu filtering.
 * A single MutationObserver handles both DOM concerns.
 */
function setupPendingShare(): void {
	// Sync body class on init and on SPA navigation (pushState + popstate)
	patchHistoryForNavigation()
	syncPendingSharesBodyClass()
	window.addEventListener('popstate', syncPendingSharesBodyClass)
	window.addEventListener('locationchange', syncPendingSharesBodyClass)

	// Handle rows already in the DOM on init
	if (isPendingSharesPage()) {
		document.querySelectorAll<HTMLElement>('tr[data-cy-files-list-row]').forEach(row => {
			blockPendingShareRowClick(row)
		})
	}

	// Single observer: watches for new rows (childList) and popper visibility changes (attributes)
	const observer = new MutationObserver((mutations: MutationRecord[]) => {
		for (const mutation of mutations) {
			if (mutation.type === 'childList') {
				if (!isPendingSharesPage()) continue
				for (const node of Array.from(mutation.addedNodes)) {
					if (!(node instanceof Element)) continue
					const rows = node.matches('tr[data-cy-files-list-row]')
						? [node as HTMLElement]
						: Array.from(node.querySelectorAll<HTMLElement>('tr[data-cy-files-list-row]'))
					for (const row of rows) {
						blockPendingShareRowClick(row)
					}
				}
			} else if (
				mutation.type === 'attributes'
				&& mutation.target instanceof Element
				&& mutation.target.classList.contains('v-popper__popper')
				&& mutation.target.classList.contains('v-popper__popper--shown')
			) {
				requestAnimationFrame(() => filterPendingSharePopper(mutation.target as Element))
			}
		}
	})
	observer.observe(document.body, {
		childList: true,
		subtree: true,
		attributes: true,
		attributeFilter: ['class'],
	})

	// Click capture: retry across frames until the popper is open
	document.addEventListener('click', (event: MouseEvent) => {
		if (!(event.target as Element).closest('button.action-item__menutoggle')) return

		const tryFilter = (remaining: number): void => {
			const popper = document.querySelector('.v-popper__popper.v-popper__popper--shown')
			if (popper) { filterPendingSharePopper(popper); return }
			if (remaining > 0) requestAnimationFrame(() => tryFilter(remaining - 1))
		}
		requestAnimationFrame(() => tryFilter(10))
	}, true)
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupPendingShare)
} else {
	setupPendingShare()
}

/** Fixes empty file list when switching between grid and list view. */
function setupGridViewScrollFix(): void {
	let filesListEl: Element | null = null
	let classObserver: MutationObserver | null = null

	const domObserver = new MutationObserver(() => {
		const el = document.querySelector('.files-list')
		if (!el || el === filesListEl) return
		filesListEl = el

		let prevIsGrid = el.classList.contains('files-list--grid')
		classObserver?.disconnect()
		classObserver = new MutationObserver(() => {
			const isGrid = el.classList.contains('files-list--grid')
			if (isGrid === prevIsGrid) return
			prevIsGrid = isGrid
			setTimeout(() => el.dispatchEvent(new Event('scroll', { bubbles: true })), 0)
		})
		classObserver.observe(el, { attributes: true, attributeFilter: ['class'] })
	})

	domObserver.observe(document.body, { childList: true, subtree: true })
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupGridViewScrollFix)
} else {
	setupGridViewScrollFix()
}

/**
 * NC33 renders the Type/Modified filters inline in the header; move them into the
 * .files-list__filters row below. Re-runs on Vue re-renders that re-insert them.
 */
function setupFilterRelocation(): void {
	const relocate = (): void => {
		const target = document.querySelector<HTMLElement>('.files-list__filters')
		if (!target) return

		const headerFilters = document.querySelector<HTMLElement>(
			'.files-list__header [data-test-id="files-list-filters"]',
		)
		if (!headerFilters) return

		// Drop any stale copy before moving, in case Vue recreated the element.
		target.querySelectorAll('[data-test-id="files-list-filters"]').forEach(el => el.remove())
		target.appendChild(headerFilters)
	}

	relocate()

	const observer = new MutationObserver(() => relocate())
	observer.observe(document.body, { childList: true, subtree: true })
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupFilterRelocation)
} else {
	setupFilterRelocation()
}

/**
 * NC33's "Custom range" calendar is appended to <body>, where it paints below the filter
 * popover and every click in it reads as "outside", closing the menu. Adopt it instead.
 */
function setupModifiedFilterCalendar(): void {
	const MIN_CALENDAR_POPOVER_HEIGHT = 200
	const ISO_DATE = /\d{4}-\d{2}-\d{2}/g

	const language = getLanguage() ?? ''
	const [dateSeparator, rangeSeparator] = /^de/i.test(language) ? ['.', ' – '] : /^en/i.test(language) ? ['-', ' ~ '] : []

	const startOfToday = (): number => new Date().setHours(0, 0, 0, 0)

	const toDisplayRange = (value: string): string | null => {
		const match = dateSeparator && value.match(/^(\d{4})-(\d\d)-(\d\d) ~ (\d{4})-(\d\d)-(\d\d)$/)
		if (!match) return null
		const [, y1, m1, d1, y2, m2, d2] = match
		return [d1, m1, y1].join(dateSeparator) + rangeSeparator + [d2, m2, y2].join(dateSeparator)
	}

	const toIsoRange = (value: string): string | null => {
		const match = dateSeparator && value.match(/^(\d\d)\D(\d\d)\D(\d{4})\D+(\d\d)\D(\d\d)\D(\d{4})$/)
		if (!match) return null
		const [, d1, m1, y1, d2, m2, y2] = match
		return `${y1}-${m1}-${d1} ~ ${y2}-${m2}-${d2}`
	}

	// Local midnight; `new Date(iso)` would parse "YYYY-MM-DD" as UTC.
	const parseIsoDate = (iso: string): number => {
		const [year, month, day] = iso.split('-').map(Number)
		return new Date(year, month - 1, day).getTime()
	}

	// A data attribute, not a class: Vue overwrites the cells' class on re-render.
	const markFutureCells = (panel: HTMLElement): void => {
		const today = startOfToday()
		panel.querySelectorAll<HTMLElement>('td.cell[title]').forEach(cell => {
			const future = parseIsoDate(cell.title) > today
			cell.toggleAttribute('data-nmc-future', future)
			if (future) {
				cell.setAttribute('aria-disabled', 'true')
			} else {
				cell.removeAttribute('aria-disabled')
			}
		})
	}

	let cellObserver: MutationObserver | null = null

	const watchCells = (panel: HTMLElement): void => {
		cellObserver?.disconnect()
		markFutureCells(panel)

		// Month navigation patches cells in place, so childList alone would miss it;
		// filtering to class also stops our own writes re-triggering this.
		cellObserver = new MutationObserver(() => markFutureCells(panel))
		cellObserver.observe(panel, {
			childList: true,
			subtree: true,
			characterData: true,
			attributes: true,
			attributeFilter: ['class'],
		})
	}

	const adopt = (panel: HTMLElement): void => {
		const target = document.querySelector<HTMLElement>(
			'.v-popper__popper--shown:has(files-file-list-filter-modified) .v-popper__inner',
		)
		if (!target || panel.parentElement === target) return

		target.appendChild(panel)
		watchCells(panel)

		// Shrink before measuring: an oversized popper is already shifted up, so its
		// position would over-report the room left below the trigger.
		target.style.maxHeight = `${MIN_CALENDAR_POPOVER_HEIGHT}px`

		requestAnimationFrame(() => {
			const popper = target.closest<HTMLElement>('.v-popper__popper')
			if (popper) {
				const bounds = document.getElementById('app-content-vue')?.getBoundingClientRect()
				const bottom = Math.min(bounds?.bottom ?? window.innerHeight, window.innerHeight)
				const room = bottom - popper.getBoundingClientRect().top - 16
				target.style.maxHeight = `${Math.max(MIN_CALENDAR_POPOVER_HEIGHT, room)}px`
			}
			requestAnimationFrame(() => { target.scrollTop = target.scrollHeight })
		})
	}

	const observer = new MutationObserver((mutations: MutationRecord[]) => {
		for (const mutation of mutations) {
			for (const node of Array.from(mutation.addedNodes)) {
				if (node instanceof HTMLElement && node.classList.contains('mx-datepicker-main')) {
					adopt(node)
				}
			}
		}
	})
	observer.observe(document.body, { childList: true })

	// The field is typable, so it needs its own guard. Capture on document runs
	// before vue2-datepicker's own listeners on the input.
	let lastCommitted = ''

	const isRangeInput = (el: unknown): el is HTMLInputElement =>
		el instanceof HTMLInputElement && el.matches('.mx-input') && !!el.closest('.v-popper__popper:has(files-file-list-filter-modified)')

	const rangeInput = (event: Event): HTMLInputElement | null => isRangeInput(event.target) ? event.target : null

	// The picker only understands ISO and Vue re-assigns the ISO text on every render, so the
	// field is localized by a `value` setter on the input itself (also while focused); typed
	// text is turned back into ISO when committed.
	const nativeValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')!
	const reapply = (input: HTMLInputElement): void => {
		const { value } = input
		input.value = value
	}

	const localized = new WeakSet<HTMLInputElement>()
	const localizeInputs = (): void => {
		if (!dateSeparator) return
		document.querySelectorAll<HTMLInputElement>('.mx-input').forEach((input) => {
			if (localized.has(input) || !isRangeInput(input)) return
			localized.add(input)
			Object.defineProperty(input, 'value', {
				configurable: true,
				get: () => nativeValue.get!.call(input),
				set: (value: string) => nativeValue.set!.call(input, toDisplayRange(value) ?? value),
			})
			reapply(input)
		})
	}

	new MutationObserver(localizeInputs).observe(document.body, { childList: true, subtree: true })
	localizeInputs()

	// Resync vue2-datepicker's own draft, or its next render restores the previous text.
	const setDraft = (input: HTMLInputElement, iso: string): void => {
		nativeValue.set!.call(input, iso)
		input.dispatchEvent(new Event('input', { bubbles: true }))
	}

	const commitInput = (event: Event): void => {
		const input = rangeInput(event)
		if (!input) return

		const typedIso = toIsoRange(input.value)
		if (typedIso) setDraft(input, typedIso)

		if ((input.value.match(ISO_DATE) ?? []).some(iso => parseIsoDate(iso) > startOfToday())) {
			event.stopPropagation()
			event.preventDefault()
			setDraft(input, lastCommitted)
		}

		// The picker keeps the ISO text when it rejects the input.
		setTimeout(() => reapply(input))
	}

	document.addEventListener('focus', (event: Event) => {
		const input = rangeInput(event)
		if (input) lastCommitted = toIsoRange(input.value) ?? input.value
	}, true)

	document.addEventListener('change', commitInput, true)
	document.addEventListener('keydown', (event: KeyboardEvent) => {
		if (event.key === 'Enter') commitInput(event)
	}, true)
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupModifiedFilterCalendar)
} else {
	setupModifiedFilterCalendar()
}

const PUBLIC_NO_DOWNLOAD_BODY_CLASS = 'nmc-public-nodownload'
const WRITE_PERMISSIONS = Permission.CREATE | Permission.UPDATE | Permission.DELETE

interface ShareAttribute {
	scope: string
	key: string
	value: unknown
}

/** Mirrors the download checks of the server's `isDownloadable()`. */
function isDownloadHidden(node: Node): boolean {
	const hideDownload = node.attributes['hide-download']
	if (hideDownload === true || hideDownload === 'true') {
		return true
	}

	const shareAttributes = node.attributes['share-attributes']
	if (!shareAttributes) {
		return false
	}

	try {
		return (JSON.parse(shareAttributes) as ShareAttribute[])
			.some(({ scope, key, value }) => scope === 'permissions' && key === 'download' && value === false)
	} catch {
		return false
	}
}

/**
 * A public share that hides downloads can be left with every row action filtered out, so the
 * actions menu opens empty. Flag the page so the toggles can be hidden.
 */
function setupPublicHideDownload(): void {
	if (!loadState('files_sharing', 'isPublic', false)) {
		return
	}

	// The single-file share view registers no write actions, so only the folder view keeps a
	// usable menu when the share is writable: there Rename, Move and Delete remain.
	const isSingleFileShare = loadState<string>('files_sharing', 'view', '') === 'public-file-share'

	// Judged per row: the single-file share view emits a synthetic root folder that carries
	// neither the share attributes nor the share permissions.
	subscribe('files:list:updated', (event) => {
		const { contents } = event as { contents: Node[] }
		const menuIsEmpty = contents.length > 0 && contents.every(node =>
			isDownloadHidden(node)
			&& (isSingleFileShare || (node.permissions & WRITE_PERMISSIONS) === 0),
		)
		document.body.classList.toggle(PUBLIC_NO_DOWNLOAD_BODY_CLASS, menuIsEmpty)
	})
}

setupPublicHideDownload()

/**
 * Keep the narrow filter area looking like the wide layout while reusing the
 * mobile filter menu for the actual filter controls.
 */
function setupNarrowFilterChips(): void {
	const suppressLegacyFilterPopover = (): void => {
		document.querySelectorAll<HTMLElement>('.v-popper__popper').forEach(popover => {
			const legacyMenu = popover.querySelector('[role="menu"][aria-labelledby="file-list-filters-menu-trigger"]')
			if (legacyMenu) {
				popover.style.visibility = 'hidden'
			} else if (popover.querySelector('[class*="popoverFilterView"]')) {
				popover.style.visibility = 'visible'
			}
		})
	}

	const openFilter = (label: string): void => {
		const trigger = document.querySelector<HTMLElement>('#file-list-filters-menu-trigger')
		if (!trigger) return

		trigger.click()
		const filterPopover = document.querySelector<HTMLElement>('.v-popper__popper--shown')
		if (filterPopover) {
			filterPopover.style.visibility = 'hidden'
		}
		let attempts = 0
		const selectFilter = (): void => {
			const menu = document.querySelector<HTMLElement>('#file-list-filters-menu-trigger ~ [role="menu"], [role="menu"][aria-labelledby="file-list-filters-menu-trigger"]')
			const option = Array.from(menu?.querySelectorAll<HTMLElement>('button') ?? [])
				.find(button => button.textContent?.trim() === label)

			if (option) {
				option.click()
				requestAnimationFrame(() => {
					const selectedFilterPopover = document.querySelector<HTMLElement>('.v-popper__popper--shown')
					if (selectedFilterPopover) {
						selectedFilterPopover.style.visibility = 'visible'
					}
				})
			} else if (attempts++ < 10) {
				requestAnimationFrame(selectFilter)
			}
		}
		requestAnimationFrame(selectFilter)
	}

	const createChip = (label: string): HTMLButtonElement => {
		const chip = document.createElement('button')
		chip.type = 'button'
		chip.className = 'button-vue'
		chip.setAttribute('aria-label', label)
		chip.dataset.nmcFilterChip = label
		chip.innerHTML = `<span class="button-vue__wrapper"><span class="button-vue__text">${label}</span></span>`
		chip.querySelector<HTMLElement>('.button-vue__text')!.style.fontWeight = 'bold'
		chip.addEventListener('click', () => openFilter(label))
		return chip
	}

	const update = (): void => {
		const trigger = document.querySelector<HTMLElement>('#file-list-filters-menu-trigger')
		const container = trigger?.closest<HTMLElement>('[data-test-id="files-list-filters"]')
		if (!trigger || !container) {
			document.querySelectorAll('[data-nmc-filter-chip]').forEach(chip => chip.remove())
			return
		}

		trigger.style.visibility = 'hidden'
		trigger.style.position = 'absolute'
		trigger.style.pointerEvents = 'none'
		const backLabel = t('files', 'Back to filters')
		document.querySelectorAll<HTMLElement>('[role="dialog"] button').forEach(button => {
			if (button.textContent?.trim() === backLabel) {
				button.remove()
			}
		})
		for (const label of [t('files', 'Type'), t('files', 'Modified')]) {
			if (!container.querySelector(`[data-nmc-filter-chip="${label}"]`)) {
				container.appendChild(createChip(label))
			}
		}
		const backButton = document.querySelector<HTMLElement>('[class*="popoverFilterView"] > button')
		if (backButton) {
			backButton.style.display = 'none'
		}
	}

	update()
	suppressLegacyFilterPopover()

	const observer = new MutationObserver(() => {
		suppressLegacyFilterPopover()
		update()
	})
	observer.observe(document.body, {
		childList: true,
		subtree: true,
		attributes: true,
		attributeFilter: ['class'],
	})
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupNarrowFilterChips)
} else {
	setupNarrowFilterChips()
}

/**
 * Keeps the "new folder / new file" dialog above the on-screen keyboard.
 *
 * Mobile browsers only shrink the visual viewport for the keyboard, so the modal mask
 * (`height: 100%`) keeps its full height and the centered dialog, including its action
 * button, ends up behind the keyboard. While the dialog is open the visual viewport is
 * tracked and the mask and container are fitted to the visible area; the dialog content
 * scrolls on its own and the focused field is scrolled into view.
 */
const NEW_NODE_DIALOG = '[data-cy-files-new-node-dialog]'
// Smallest height loss treated as a keyboard
const KEYBOARD_MIN_HEIGHT = 120
// Above this scale the viewport shrinks because of pinch zoom, not a keyboard
const MAX_TRACKED_SCALE = 1.01

function setupNewNodeDialogKeyboardFix(): void {
	const viewport = window.visualViewport
	if (!viewport) {
		return
	}

	let mask: HTMLElement | null = null
	let frame: number | null = null

	const container = (): HTMLElement | null => mask?.querySelector('.modal-container') ?? null

	const reset = (): void => {
		mask?.style.removeProperty('top')
		mask?.style.removeProperty('height')
		container()?.style.removeProperty('max-height')
	}

	const revealFocusedField = (): void => {
		const field = document.activeElement
		if (mask && field instanceof HTMLElement && mask.contains(field) && field.matches('input, textarea, select')) {
			field.scrollIntoView({ block: 'nearest', inline: 'nearest' })
		}
	}

	const update = (): void => {
		frame = null
		if (!mask) {
			return
		}

		if (viewport.scale > MAX_TRACKED_SCALE || window.innerHeight - viewport.height < KEYBOARD_MIN_HEIGHT) {
			reset()
			return
		}

		mask.style.setProperty('top', `${Math.round(viewport.offsetTop)}px`)
		mask.style.setProperty('height', `${Math.round(viewport.height)}px`)
		container()?.style.setProperty('max-height', `${Math.round(viewport.height) - 8}px`)
		revealFocusedField()
	}

	const schedule = (): void => {
		if (frame === null) {
			frame = window.requestAnimationFrame(update)
		}
	}

	const attach = (element: HTMLElement): void => {
		mask = element
		viewport.addEventListener('resize', schedule)
		viewport.addEventListener('scroll', schedule)
		window.addEventListener('orientationchange', schedule)
		element.addEventListener('focusin', schedule)
		schedule()
	}

	const detach = (): void => {
		viewport.removeEventListener('resize', schedule)
		viewport.removeEventListener('scroll', schedule)
		window.removeEventListener('orientationchange', schedule)
		mask?.removeEventListener('focusin', schedule)
		if (frame !== null) {
			window.cancelAnimationFrame(frame)
			frame = null
		}
		mask = null
	}

	// The modal is teleported straight to <body>, so direct children are enough
	new MutationObserver(() => {
		const dialog = document.body.querySelector<HTMLElement>(`:scope > ${NEW_NODE_DIALOG}`)
		if (dialog === mask) {
			return
		}
		if (mask) {
			reset()
			detach()
		}
		if (dialog) {
			attach(dialog)
		}
	}).observe(document.body, { childList: true })
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupNewNodeDialogKeyboardFix)
} else {
	setupNewNodeDialogKeyboardFix()
}

/**
 * Keeps the text editor's menubar popovers (e.g. "Insert link" URL input) above the
 * on-screen keyboard.
 *
 * Below 1024px the text editor moves its menubar to the bottom of the screen
 * (`column-reverse`), so popovers opened from it can end up behind the keyboard, which only
 * shrinks the visual viewport. While a field inside such a popover has focus, the popover
 * is lifted by exactly the part of the field that the keyboard covers.
 */
const MENUBAR_POPPER = '.text-menubar .v-popper__popper'
const MENUBAR_FIELD = 'input, textarea'
// Gap kept between the focused field and the keyboard
const KEYBOARD_FIELD_MARGIN = 12

function setupMenubarKeyboardFix(): void {
	const viewport = window.visualViewport
	if (!viewport) {
		return
	}

	let popper: HTMLElement | null = null
	let field: HTMLElement | null = null
	let frame: number | null = null

	const reset = (): void => {
		popper?.style.removeProperty('translate')
	}

	const update = (): void => {
		frame = null
		if (!popper || !field || !popper.isConnected || !field.isConnected) {
			reset()
			popper = null
			field = null
			return
		}

		// Measure from the untouched position, the popper may have been lifted before
		reset()

		if (viewport.scale > MAX_TRACKED_SCALE || window.innerHeight - viewport.height < KEYBOARD_MIN_HEIGHT) {
			return
		}

		const visibleTop = viewport.offsetTop
		const visibleBottom = visibleTop + viewport.height
		const overlap = field.getBoundingClientRect().bottom + KEYBOARD_FIELD_MARGIN - visibleBottom
		if (overlap <= 0) {
			return
		}

		// Never push the popover above the visible area
		const lift = Math.min(overlap, Math.max(0, popper.getBoundingClientRect().top - visibleTop))
		popper.style.setProperty('translate', `0 ${-Math.round(lift)}px`)
	}

	// Two frames: the modal is first fitted to the visible area by viewportmetrics.js, only
	// what is still covered afterwards needs lifting
	const schedule = (): void => {
		if (frame === null) {
			frame = window.requestAnimationFrame(() => {
				frame = window.requestAnimationFrame(update)
			})
		}
	}

	document.addEventListener('focusin', (event: FocusEvent) => {
		const target = event.target
		if (!(target instanceof HTMLElement) || !target.matches(MENUBAR_FIELD)) {
			return
		}
		const parent = target.closest<HTMLElement>(MENUBAR_POPPER)
		if (!parent) {
			return
		}
		if (popper && popper !== parent) {
			reset()
		}
		popper = parent
		field = target
		schedule()
	})

	document.addEventListener('focusout', (event: FocusEvent) => {
		if (event.target === field) {
			// Keep the lift while focus moves between fields of the popover
			window.setTimeout(() => {
				if (document.activeElement === field || (document.activeElement instanceof HTMLElement && document.activeElement.matches(MENUBAR_FIELD) && popper?.contains(document.activeElement))) {
					return
				}
				reset()
				popper = null
				field = null
			}, 100)
		}
	})

	viewport.addEventListener('resize', schedule)
	viewport.addEventListener('scroll', schedule)
	window.addEventListener('orientationchange', schedule)
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', setupMenubarKeyboardFix)
} else {
	setupMenubarKeyboardFix()
}
