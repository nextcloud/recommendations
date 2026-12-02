/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { onBeforeUnmount, watch } from 'vue'

/**
 * Make the children cut off by the container's overflow inert, so they can
 * neither be focused nor read out while they are not visible.
 *
 * @param {import('vue').Ref<HTMLElement | null>} container The clipping container
 * @return {{ update: () => void }} Re-check the children, e.g. after they changed
 */
export function useClippedItems(container) {
	const observer = new ResizeObserver(() => update())

	/**
	 * Mark the children below the container's visible area as inert
	 */
	function update() {
		const element = container.value
		if (!element) {
			return
		}
		// The last row may lose a few pixels to the max-height and still be readable
		const bottom = element.getBoundingClientRect().bottom
		for (const child of element.children) {
			const { top, height } = child.getBoundingClientRect()
			child.inert = top + height / 2 > bottom
		}
	}

	watch(container, (element, previous) => {
		if (previous) {
			observer.unobserve(previous)
		}
		if (element) {
			observer.observe(element)
			update()
		}
	}, { flush: 'post' })

	onBeforeUnmount(() => observer.disconnect())

	return { update }
}
