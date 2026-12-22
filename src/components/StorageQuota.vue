<template>
	<div class="storage-quota">
		<div class="storage-quota__header">
			<div class="storage-quota__title" @click.stop.prevent="debounceUpdateStorageStats">
				<!-- eslint-disable-next-line vue/no-v-html -->
				<p v-html="storageStatsTitle" />
			</div>
			<div v-if="storageStats?.quota >= 0" class="storage-quota__total">
				{{ formattedStats.quotaByte }}
			</div>
		</div>
		<ProgressBar :percentage="memoryUsed" />
		<a
			class="storage-quota__link"
			target="_blank"
			rel="noopener"
			href="https://cloud.telekom-dienste.de/tarife"
			:aria-label="t('nmctheme', 'Expand storage, opens in new tab')">
			<NcIconSvgWrapper :svg="cloudIconSvg" class="storage-quota__link-icon" aria-hidden="true" />
			{{ t('nmctheme', 'Expand storage') }}
		</a>
	</div>
</template>

<script>
import { subscribe, unsubscribe } from '@nextcloud/event-bus'
import { formatFileSize } from '@nextcloud/files'
import { translate } from '@nextcloud/l10n'
import { debounce, throttle } from 'throttle-debounce'
import NcIconSvgWrapper from '@nextcloud/vue/components/NcIconSvgWrapper'
import ProgressBar from './ProgressBar.vue'
import cloudIconSvg from '../../img/actions/cloud.svg?raw'
import { fetchStorageStats, loadStats } from './filesSettings.utils.ts'

export default {
	components: {
		ProgressBar,
		NcIconSvgWrapper,
	},

	data() {
		return {
			loadingStorageStats: false,
			storageStatsInterval: null,
			storageStats: {},
		}
	},

	computed: {
		formattedStats() {
			const usedQuotaByte = formatFileSize(this.storageStats?.used ?? 0, false, true).replace(/iB/g, 'B')
			const quotaByte = formatFileSize(this.storageStats?.quota ?? 0, false, true).replace(/iB/g, 'B')
			return { usedQuotaByte, quotaByte }
		},

		storageStatsTitle() {
			const { usedQuotaByte } = this.formattedStats

			if (this.storageStats?.quota < 0) {
				return `<b>${usedQuotaByte}</b> ` + translate('nmctheme', 'used')
			}

			const usedQuotaPercent = translate('nmctheme', 'Storage at {percentage}% used', { percentage: Math.round(this.memoryUsed) })

			return `${usedQuotaByte} <span class="storage-percentage">(${usedQuotaPercent})</span>`
		},

		memoryUsed() {
			const used = Number(this.storageStats?.used ?? 0)
			const quota = Number(this.storageStats?.quota ?? 0)

			if (quota <= 0 || !Number.isFinite(used) || !Number.isFinite(quota)) {
				return 0
			}

			return Math.max(0, Math.round(used / quota * 10000) / 100)
		},

		cloudIconSvg() {
			return cloudIconSvg
		},
	},

	beforeMount() {
		this.loadStorageStats()
		/**
		 * Update storage stats every minute
		 * TODO: remove when all views are migrated to Vue
		 */
		this.storageStatsInterval = setInterval(this.throttleUpdateStorageStats, 60 * 1000)

		subscribe('files:node:created', this.throttleUpdateStorageStats)
		subscribe('files:node:deleted', this.throttleUpdateStorageStats)
		subscribe('files:node:moved', this.throttleUpdateStorageStats)
		subscribe('files:node:updated', this.throttleUpdateStorageStats)
	},

	beforeUnmount() {
		clearInterval(this.storageStatsInterval)

		unsubscribe('files:node:created', this.throttleUpdateStorageStats)
		unsubscribe('files:node:deleted', this.throttleUpdateStorageStats)
		unsubscribe('files:node:moved', this.throttleUpdateStorageStats)
		unsubscribe('files:node:updated', this.throttleUpdateStorageStats)
	},

	methods: {
		debounceUpdateStorageStats: debounce(200, function() {
			this.updateStorageStats()
		}),

		throttleUpdateStorageStats: throttle(1000, function() {
			this.updateStorageStats()
		}),

		async loadStorageStats() {
			this.storageStats = await loadStats()
		},

		async updateStorageStats() {
			if (this.loadingStorageStats) {
				return
			}

			this.loadingStorageStats = true
			try {
				this.storageStats = await fetchStorageStats()
			} catch {
				// log
			} finally {
				this.loadingStorageStats = false
			}
		},

		t: translate,
	},
}
</script>

<style lang="scss">
.storage-quota {
	display: flex;
	flex-direction: column;
	padding: 0 1rem;

	&__header {
		display: flex;
		justify-content: space-between;
		align-items: baseline;
	}

	&__title {
		p {
			font-size: var(--font-size-small);
			color: var(--nmc-ods-blue);
			margin: 0;
		}

		.storage-percentage {
			font-weight: normal;
		}
	}

	&__total {
		font-size: var(--font-size-small);
		color: var(--nmc-ods-blue);
		font-weight: 500;
	}

	&__link {
		color: var(--nmc-color-text-and-icon-black);
		width: fit-content;
		padding: 0.625rem 1.2rem;
		display: flex;
		align-items: center;
		gap: 0.5rem;
		font: var(--default-font-style);
		font-weight: bold;
		background-color: var(--nmc-ods-blue-primary);;
		border-radius: 9999px;
		margin-top: 0.5rem;

		&-icon {
			width: 20px;
			height: 20px;
			min-width: 20px !important;
			min-height: 20px !important;

			:deep(svg) {
				fill: currentColor;
				color: var(--nmc-color-text-and-icon-black);
			}
		}

		&:hover {
			background-color: var(--nmc-ods-blue-hover);;
		}
	}
}
</style>
