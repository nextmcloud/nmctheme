import { createApp } from 'vue'
import SkipActions from '../components/SkipActions.vue'

/**
 *
 */
function mountSkipActions() {
	const container = document.getElementById('skip-actions')

	if (!container || container.classList.contains('vue-skip-actions')) {
		return
	}

	container.classList.add('vue-skip-actions')

	createApp(SkipActions).mount(container)
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', mountSkipActions, { once: true })
} else {
	mountSkipActions()
}
