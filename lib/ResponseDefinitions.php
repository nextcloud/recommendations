<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/**
 * The data the `@nextcloud/files` library builds its nodes from,
 * as the node serializer of the server gives it
 *
 * @psalm-type RecommendationsNode = array{
 *     id: int,
 *     source: string,
 *     root: string,
 *     owner: ?string,
 *     mime: string,
 *     mtime: int,
 *     crtime: ?int,
 *     size: int|float,
 *     permissions: int,
 *     displayname: string,
 *     type: 'file'|'folder',
 *     attributes: array<string, mixed>,
 * }
 *
 * @psalm-type RecommendationsRecommendation = array{
 *     timestamp: int,
 *     reason: string,
 *     node: RecommendationsNode,
 * }
 *
 * @psalm-suppress UnusedClass
 */
class ResponseDefinitions {
}
