/*!
 * SPDX-FileCopyrightText: 2023 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { readonly, ref } from 'vue'

/** The minimal width of the viewport for a desktop screen */
const MOBILE_BREAKPOINT = 1024

const isLessThanBreakpoint = (breakpoint) => document.documentElement.clientWidth < breakpoint

// Store the state of the viewport size in a module-scope to reuse between module's users
const isMobile = ref(isLessThanBreakpoint(MOBILE_BREAKPOINT))

window.addEventListener('resize', () => {
	isMobile.value = isLessThanBreakpoint(MOBILE_BREAKPOINT)
}, { passive: true })

/**
 * Use global isMobile state
 *
 * @return {import('vue').DeepReadonly<import('vue').Ref<boolean>>} Reactive flag for MOBILE_BREAKPOINT
 */
export function useIsMobile() {
	return readonly(isMobile)
}
