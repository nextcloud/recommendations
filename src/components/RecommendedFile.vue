<!--
  - SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<template>
	<a
		class="recommendation"
		tabindex="0"
		:aria-describedby="`recommendation-description-${node.fileid}`"
		:title="node.path"
		@click.prevent="navigate"
		@keyup.enter.prevent="navigate">
		<!-- Preview or mime icon -->
		<FolderIcon v-if="isFolder" class="thumbnail" />
		<div v-else class="thumbnail" :style="{ 'background-image': 'url(' + previewUrl + ')' }" />

		<!-- Details -->
		<div class="details">
			<div class="file-name">
				<template v-if="extension">
					<span class="name">{{ nameWithoutExtension }}</span><!--
				 --><span
v-if="extension"
						  class="extension">{{ extension }}</span>
				</template>
				<template v-else>
					<span class="name">{{ node.basename }}</span>
				</template>

			</div>
			<div v-if="description" class="description">
				{{ description }}
			</div>
			<span :id="`recommendation-description-${node.fileid}`" class="hidden-visually">{{ t('recommendations', 'Path name {path}', { path: node.path }) }}</span>
		</div>
	</a>
</template>

<script setup>
import { FileType } from '@nextcloud/files'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import { canView, getViewer } from '@nextcloud/viewer'
import { useFormatRelativeTime } from '@nextcloud/vue/composables/useFormatDateTime'
import { computed, onMounted, ref } from 'vue'
import FolderIcon from 'vue-material-design-icons/Folder.vue'

const props = defineProps({
	node: {
		type: Object,
		required: true,
	},
	reason: {
		type: String,
		required: true,
	},
	timestamp: {
		type: Number,
		required: true,
	},
})

const formattedTime = useFormatRelativeTime(computed(() => props.timestamp * 1000), {
	ignoreSeconds: true,
})

const previewUrl = ref(OC.MimeType.getIconUrl(props.node.mime))

const isFolder = computed(() => props.node.type === FileType.Folder)

const extension = computed(() => isFolder.value ? null : props.node.extension)

const nameWithoutExtension = computed(() => extension.value
	? props.node.basename.slice(0, -extension.value.length)
	: props.node.basename)

const description = computed(() => {
	if (props.reason === 'recently-edited') {
		return t('recommendations', 'Last updated {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'recently-uploaded') {
		return t('recommendations', 'Uploaded {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'recently-shared') {
		return t('recommendations', 'Shared with you {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'recently-opened') {
		return t('recommendations', 'Opened {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'frequently-opened') {
		return t('recommendations', 'Opened often, last {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'favorite') {
		return t('recommendations', 'In your favorites, updated {timeAgo}', { timeAgo: formattedTime.value })
	}
	if (props.reason === 'recently-commented') {
		return t('recommendations', 'Last commented on {timeAgo}', { timeAgo: formattedTime.value })
	}
	return null
})

onMounted(() => {
	if (props.node.attributes['has-preview'] === true) {
		const url = generateUrl('/core/preview?fileId={fileId}&x=250&y=250', {
			fileId: props.node.fileid,
		})
		const img = new Image()
		img.onload = () => {
			previewUrl.value = url
		}
		img.onerror = (err) => {
			// eslint-disable-next-line no-console
			console.error('could not load recommendation preview', err)
		}
		img.src = url
	}
})

/**
 * Navigate to the recommended file using the best available method.
 */
function navigate() {
	// Open it in the viewer when it shows this file, alone: its folder's other
	// files are not what was recommended
	if (!isFolder.value && canView(props.node)) {
		getViewer().open([props.node], props.node)
		return
	}

	// Navigate to the file if the file router is available
	if (window.OCP?.Files?.Router) {
		const dir = isFolder.value ? props.node.path : props.node.dirname
		const fileid = isFolder.value ? null : String(props.node.fileid)
		window.OCP.Files.Router.goToRoute(
			// use default route
			null,
			// recommendations is only enabled on files
			{ view: 'files', fileid },
			{ dir },
		)
		return
	}

	// Fallback to the old way of navigating to the file
	window.location = generateUrl('/f/' + props.node.fileid)
}
</script>

<style scoped lang="scss">
	.recommendation {
		display: flex;
		align-items: center;
		flex-grow: 1;
		min-width: 250px;
		padding: 5px;
		margin-inline-end: 12px;
		border-radius: var(--border-radius);

		&:hover,
		&:focus {
			background: var(--color-background-hover);
		}

		&:focus-visible {
			box-shadow: 0 0 0 2px var(--color-primary-element);
		}
	}

	.thumbnail {
		/* Align the text with the file names, which have an inline padding for their focus outline */
		margin-inline-end: calc(var(--checkbox-padding, 10px) - (32px - var(--icon-preview-size, 24px)) / 2 + 2 * var(--default-grid-baseline, 4px));
		width: 32px;
		height: 32px;
		background-size: contain;
		flex-shrink: 0;
		border-radius: var(--border-radius);
		display: flex;
		justify-content: center;
		align-items: center;
		// For the folder icon
		:deep(svg) {
			color: var(--color-primary-element);
			width: 100%;
			height: 100%;
		}
	}

	.details {
		min-width: 0;

		.file-name {
			white-space: nowrap;
			min-width: 0;
			text-overflow: ellipsis;
			overflow: hidden;

			.name {
				max-width: 170px;
				color: var(--color-main-text);
			}

			.extension {
				color: var(--color-text-maxcontrast);
			}
		}

		.description {
			white-space: nowrap;
			text-overflow: ellipsis;
			overflow: hidden;
			color: var(--color-text-maxcontrast);
		}
	}

	/* show 2 per line for screen sizes smaller that 1200px */
	@media only screen and (max-width: 1200px) {
		.recommendation {
			flex-basis: 50%;
			max-width: calc(50% - 15px);
		}
	}

	/*  GO FULL WIDTH BELOW 480 PIXELS */
	@media only screen and (max-width: 480px) {
		.recommendation {
			flex-basis: 100%;
			min-width: 100%;
		}
	}
</style>
