<template>
	<div class="vue-skip-actions__container">
		<div class="vue-skip-actions__headline">
			{{ t('core', 'Keyboard navigation help') }}
		</div>
		<div class="vue-skip-actions__buttons">
			<NcButton
				v-show="hasAppNavigation"
				variant="tertiary"
				href="#app-navigation-vue"
				@click.prevent="openAppNavigation"
				@focusin="currentFocus = 'navigation'"
				@mouseover="currentFocus = 'navigation'">
				{{ t('core', 'Skip to app navigation') }}
			</NcButton>
			<NcButton
				variant="tertiary"
				href="#app-content-vue"
				@focusin="currentFocus = 'content'"
				@mouseover="currentFocus = 'content'">
				{{ t('core', 'Skip to main content') }}
			</NcButton>
		</div>
		<NcIconSvgWrapper
			v-show="!isMobile"
			class="vue-skip-actions__image"
			:svg="currentImage"
			size="auto" />
	</div>
</template>

<script>
import { emit } from '@nextcloud/event-bus'
import { translate } from '@nextcloud/l10n'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import navigationSvg from '../svg/svg-tastatur-left-highlighted.svg?raw'
import contentSvg from '../svg/svg-tastatur-right-highlighted.svg?raw'
import { useIsMobile } from '../utils/ismobile.js'

export default {
	name: 'SkipActions',
	components: {
		NcButton,
		NcIconSvgWrapper,
	},

	setup() {
		const isMobile = useIsMobile()
		return {
			isMobile,
		}
	},

	data() {
		return {
			hasAppNavigation: true,
			currentFocus: '', // unknown
		}
	},

	computed: {
		currentImage() {
			if (this.currentFocus === 'navigation') {
				return navigationSvg
			}
			return contentSvg
		},
	},

	methods: {
		t: translate,
		openAppNavigation() {
			emit('toggle-navigation', { open: true })
			this.$nextTick(() => {
				window.location.hash = 'app-navigation-vue'
				// we need to manually focus if the window location is already set to the app-navigation then it will not focus again
				document.getElementById('app-navigation-vue')?.focus()
			})
		},

		setAppNavigation(value) {
			this.hasAppNavigation = value
			// If app navigation is available and no focus was set yet, set it to navigation as it is the first button
			if (this.currentFocus === '') {
				this.currentFocus = 'navigation'
			}
		},
	},
}
</script>

<style lang="scss">
// Remove server stylings and add a backdrop
#skip-actions.vue-skip-actions:focus-within {
    top: 0!important;
    left: 0!important;
    width: 100vw;
    height: 100vh;
    padding: var(--body-container-margin)!important;
    backdrop-filter: brightness(50%);
}
</style>

<style lang="scss" scoped>
.vue-skip-actions {
    &__container {
        background-color: var(--color-main-background);
        border-radius: var(--border-radius-large);
        padding: 22px;
    }

    &__headline {
        font-weight: bold;
        font-size: 20px;
        line-height: 30px;
        margin-bottom: 12px;
    }

    &__buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;

        > * {
            // Ensure buttons are same width on smaller screens (container wrapped)
            flex: 1 0 fit-content;
        }
    }

    &__image {
        margin-top: 12px;
    }
}

</style>
