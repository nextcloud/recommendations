<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Recommendations\Tests\Unit\Controller;

use NCU\Files\NodeAttributes\INodeSerializer;
use NCU\Files\NodeAttributes\NodeAttributeContext;
use OCA\Recommendations\Controller\RecommendationController;
use OCA\Recommendations\Service\RecommendationService;
use OCA\Recommendations\Service\RecommendedFile;
use OCP\Config\IUserConfig;
use OCP\Files\File;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RecommendationControllerTest extends TestCase {
	private IUser&MockObject $user;
	private RecommendationService&MockObject $recommendationService;
	private INodeSerializer&MockObject $nodeSerializer;
	private RecommendationController $controller;

	protected function setUp(): void {
		parent::setUp();

		$this->user = $this->createMock(IUser::class);
		$this->user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($this->user);
		$this->recommendationService = $this->createMock(RecommendationService::class);
		$this->nodeSerializer = $this->createMock(INodeSerializer::class);

		$this->controller = new RecommendationController(
			$this->createMock(IRequest::class),
			$userSession,
			$this->recommendationService,
			$this->createMock(IUserConfig::class),
			$this->nodeSerializer,
		);
	}

	private function recommendation(int $id, string $reason): RecommendedFile {
		$node = $this->createMock(File::class);
		$node->method('getId')->willReturn($id);
		return new RecommendedFile('/', $node, 1760000000 + $id, $reason);
	}

	/**
	 * @return array{id: int, displayname: string}
	 */
	private function nodeData(int $id): array {
		return ['id' => $id, 'displayname' => "file-$id.md"];
	}

	// The serializer skips nodes it cannot serve, the others keep their recommendation
	public function testPairsTheRecommendationsWithTheirSerializedNode(): void {
		$this->recommendationService->method('getRecommendations')->willReturn([
			$this->recommendation(11, 'recently-edited'),
			$this->recommendation(12, 'recently-shared'),
			$this->recommendation(13, 'favorite'),
		]);
		$this->nodeSerializer->expects($this->once())
			->method('serialize')
			->with(
				$this->callback(fn (NodeAttributeContext $context) => $context->getUser() === $this->user),
				$this->callback(fn (array $nodes) => array_map(static fn (File $node) => $node->getId(), $nodes) === [11, 12, 13]),
				null,
			)
			->willReturn([$this->nodeData(13), $this->nodeData(11)]);

		$recommendations = $this->controller->always()->getData()['recommendations'];

		$this->assertSame([
			['timestamp' => 1760000011, 'reason' => 'recently-edited', 'node' => $this->nodeData(11)],
			['timestamp' => 1760000013, 'reason' => 'favorite', 'node' => $this->nodeData(13)],
		], $recommendations);
	}
}
