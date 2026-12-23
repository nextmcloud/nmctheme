<template>
	<div class="nmc-user-menu">
		<li class="menu-header">
			<span class="menu-header__name">{{ displayName }}</span>
			<span v-if="email" class="menu-header__email">{{ email }}</span>
		</li>
		<li v-for="(item, index) in items"
			:id="item.id"
			:key="item.id"
			class="menu-entry"
			:class="{
				'menu-entry--footer': item.footer,
				'menu-entry--footer-start': item.footer && index === firstFooterIndex,
			}">
			<a :href="item.url"
				:target="item.target"
				:aria-label="item.target === '_blank' ? t('nmcsettings', item.name) + ', ' + t('nmctheme', 'opens in new tab') : null">
				<span>{{ t('nmcsettings', item.name) }}</span>
			</a>
		</li>
	</div>
</template>

<script>
import { translate } from '@nextcloud/l10n'

export default {
	props: {
		displayName: {
			type: String,
			default: '',
		},
		email: {
			type: String,
			default: '',
		},
		menuItems: {
			type: Array,
			required: true,
		},
	},
	data() {
		return {
			items: this.menuItems,
		}
	},
	computed: {
		firstFooterIndex() {
			return this.items.findIndex((item) => item.footer)
		},
	},
	methods: {
		t: translate,
	},
}
</script>
