<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2019 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Recommendations\Controller;

use Exception;
use NCU\Files\NodeAttributes\INodeSerializer;
use NCU\Files\NodeAttributes\NodeAttributeContext;
use OCA\Recommendations\AppInfo\Application;
use OCA\Recommendations\Service\IRecommendation;
use OCA\Recommendations\Service\RecommendationService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\Config\IUserConfig;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use ResponseDefinitions;

/**
 * @psalm-import-type RecommendationsRecommendation from ResponseDefinitions
 */
class RecommendationController extends OCSController {
	public function __construct(
		IRequest $request,
		private readonly IUserSession $userSession,
		private readonly RecommendationService $recommendationService,
		private readonly IUserConfig $config,
		private readonly INodeSerializer $nodeSerializer,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Get recommendations, but only if enabled
	 *
	 * @return DataResponse<Http::STATUS_OK, array{enabled: bool, recommendations?: list<RecommendationsRecommendation>}, array{}>
	 *
	 * 200: Recommendations returned
	 */
	#[NoAdminRequired]
	public function index(): DataResponse {
		$user = $this->userSession->getUser();
		if (is_null($user)) {
			throw new Exception('Not logged in');
		}
		$response = [];
		$response['enabled'] = $this->config->getValueBool($user->getUID(), Application::APP_ID, 'enabled', true);
		if ($response['enabled']) {
			$response['recommendations'] = $this->getRecommendations($user);
		}
		return new DataResponse(
			$response
		);
	}

	/**
	 * Get recommendations
	 *
	 * @return DataResponse<Http::STATUS_OK, array{enabled: bool, recommendations: list<RecommendationsRecommendation>}, array{}>
	 *
	 * 200: Recommendations returned
	 */
	#[NoAdminRequired]
	public function always(): DataResponse {
		$user = $this->userSession->getUser();
		if (is_null($user)) {
			throw new Exception('Not logged in');
		}
		$response = [
			'enabled' => $this->config->getValueBool($user->getUID(), Application::APP_ID, 'enabled', true),
			'recommendations' => $this->getRecommendations($user),
		];
		return new DataResponse(
			$response
		);
	}

	/**
	 * The recommendations of a user, with their file as WebDAV gives it
	 *
	 * @return list<RecommendationsRecommendation>
	 */
	private function getRecommendations(IUser $user): array {
		$recommendations = $this->recommendationService->getRecommendations($user);
		// With all the registered attributes, like a files list listing
		$nodes = $this->nodeSerializer->serialize(
			NodeAttributeContext::forUser($user),
			array_map(static fn (IRecommendation $recommendation) => $recommendation->getNode(), $recommendations),
		);
		// Nodes outside of the user folder are skipped
		$nodesById = array_column($nodes, null, 'id');

		$result = [];
		foreach ($recommendations as $recommendation) {
			$node = $nodesById[$recommendation->getNode()->getId()] ?? null;
			if ($node === null) {
				continue;
			}
			$result[] = [
				'timestamp' => $recommendation->getTimestamp(),
				'reason' => $recommendation->getReason(),
				'node' => $node,
			];
		}
		return $result;
	}
}
