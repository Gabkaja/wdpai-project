<?php

declare(strict_types=1);

namespace App\Controller;

use App\Container;
use App\Model\CollectionItem;
use App\Model\Rarity;
use App\Repository\CollectionRepository;
use App\Repository\RarityRepository;
use App\Repository\UserSettingsRepository;
use App\Service\CollectionAccess;
use PDO;

final class CollectionApiController extends AppController
{
    private const LIMIT = 24;

    private const LITE_LIMIT = 12;

    private const ALLOWED_SORTS = ['rarity', 'name', 'quantity', 'recent'];

    public function collection(): void
    {
        $user = $this->requireLoginJson();

        $pdo = Container::pdo();
        $limit = $this->pageLimit($pdo, $user->getId());
        $data = $this->collectionData($pdo, $user->getId(), $limit);

        $this->json(200, [
            'ok' => true,
            'data' => $data,
        ]);
    }

    public function userCollection(int $id): void
    {
        $pdo = Container::pdo();
        $owner = Container::userRepository()->findById($id);

        if ($owner === null) {
            $this->jsonError(404, 'not_found', [], 'user');
        }

        $viewer = $this->currentUser();
        $settings = (new UserSettingsRepository($pdo))->find($id);

        if (!CollectionAccess::canView($settings->getCollectionVisibility(), $id, $viewer)) {
            $this->jsonError(403, 'forbidden');
        }

        $limit = $viewer === null ? self::LIMIT : $this->pageLimit($pdo, $viewer->getId());
        $data = $this->collectionData($pdo, $id, $limit);
        $data['owner'] = [
            'id' => $owner->getId(),
            'username' => $owner->getUsername(),
        ];

        $this->json(200, [
            'ok' => true,
            'data' => $data,
        ]);
    }

    private function pageLimit(PDO $pdo, int $userId): int
    {
        $settings = (new UserSettingsRepository($pdo))->find($userId);

        return $settings->isLiteMode() ? self::LITE_LIMIT : self::LIMIT;
    }

    private function collectionData(PDO $pdo, int $userId, int $limit): array
    {
        $fields = [];

        $sort = $_GET['sort'] ?? 'rarity';
        if (!in_array($sort, self::ALLOWED_SORTS, true)) {
            $fields['sort'] = t('api.validation.sort.invalid');
        }

        $rarity = $_GET['rarity'] ?? null;

        $query = null;
        $queryRaw = $_GET['q'] ?? null;
        if ($queryRaw !== null) {
            if (!is_string($queryRaw) || strlen($queryRaw) > 50) {
                $fields['q'] = t('api.validation.q.too_long');
            } else {
                $query = $queryRaw;
            }
        }

        $offsetRaw = $_GET['offset'] ?? '0';
        if (!is_string($offsetRaw) || preg_match('/^\d+$/', $offsetRaw) !== 1) {
            $fields['offset'] = t('api.validation.offset.invalid');
        }
        $offset = (int) $offsetRaw;

        if ($fields !== []) {
            $this->jsonError(422, 'validation_failed', $fields);
        }

        if ($rarity !== null) {
            $rarityCodes = array_map(
                fn (Rarity $r): string => $r->getCode(),
                (new RarityRepository($pdo))->all()
            );

            if (!in_array($rarity, $rarityCodes, true)) {
                $this->jsonError(422, 'validation_failed', ['rarity' => t('api.validation.rarity.not_found')], 'rarity');
            }
        }

        if ($query !== null) {
            $query = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        }

        $repository = new CollectionRepository($pdo);
        $rows = $repository->collectionPage($userId, $rarity, $query, $sort, $limit + 1, $offset);

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $items = array_map(
            fn (CollectionItem $item): array => [
                'id' => $item->getCard()->getId(),
                'name' => $item->getCard()->getName(),
                'code' => $item->getCard()->getCode(),
                'icon' => $item->getCard()->getIcon(),
                'image_url' => $item->getCard()->getImageUrl(),
                'description' => $item->getCard()->getDescription(),
                'rarity_code' => $item->getCard()->getRarityCode(),
                'rarity_name' => $item->getCard()->getRarityName(),
                'quantity' => $item->getQuantity(),
                'acquired_at' => $item->getAcquiredAt()?->format(DATE_ATOM),
                'acquired_at_label' => $item->getAcquiredAt() !== null ? format_date($item->getAcquiredAt(), 'short') : null,
            ],
            $rows
        );

        return [
            'items' => $items,
            'has_more' => $hasMore,
            'next_offset' => $offset + count($items),
            'summary' => $repository->collectionSummary($userId),
        ];
    }
}
