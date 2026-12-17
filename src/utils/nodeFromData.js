/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { File, Folder } from '@nextcloud/files'
import { markRaw } from 'vue'

/**
 * Build a node of the `@nextcloud/files` library from what the node serializer of the server gives
 *
 * @param {object} data The serialized node
 * @param {'file'|'folder'} data.type The node type
 * @param {number} data.mtime The modification time, in seconds
 * @param {number|null} data.crtime The creation time, in seconds
 */
export function nodeFromData({ type, mtime, crtime, ...data }) {
	const Node = type === 'folder' ? Folder : File
	// Not reactive: the library keeps its own state
	return markRaw(new Node({
		...data,
		mtime: new Date(mtime * 1000),
		crtime: crtime ? new Date(crtime * 1000) : undefined,
	}))
}
