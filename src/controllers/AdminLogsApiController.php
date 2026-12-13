<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\LogEntry;
use App\Repository\LogRepository;
use App\Service\LogFilterFactory;

final class AdminLogsApiController extends AppController
{
    private const PER_PAGE = 50;

    private const PER_PAGE_LITE = 25;

    public function index(): void
    {
        $user = $this->requireLoginJson();

        if ($user->getRole() !== 'admin') {
            $this->jsonError(403, 'forbidden', [], 'admin');
        }

        $filter = LogFilterFactory::fromQuery($_GET);

        $pdo = (new Database())->connect();
        $repository = new LogRepository($pdo);

        $perPage = $this->liteMode() ? self::PER_PAGE_LITE : self::PER_PAGE;
        $total = $repository->count($filter);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $page = LogFilterFactory::page($_GET['page'] ?? null, $pageCount);
        $offset = ($page - 1) * $perPage;
        $logs = $repository->search($filter, $perPage, $offset);

        $items = array_map(
            static fn (LogEntry $log): array => [
                'id' => $log->getId(),
                'level' => $log->getLevel(),
                'message' => $log->getMessage(),
                'username' => $log->getUsername(),
                'user_id' => $log->getUserId(),
                'created_at' => $log->getCreatedAt()->format(DATE_ATOM),
                'created_at_display' => format_datetime($log->getCreatedAt()),
                'created_at_title' => format_datetime($log->getCreatedAt(), true),
                'time_label' => $log->getCreatedAt()->format('H:i'),
                'day' => $log->getCreatedAt()->format('Y-m-d'),
                'day_label' => format_date($log->getCreatedAt()),
                'context_json' => self::contextJson($log->getContext()),
            ],
            $logs
        );

        $this->json(200, [
            'ok' => true,
            'data' => [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'page_count' => $pageCount,
                'has_more' => $page < $pageCount,
                'next_page' => $page < $pageCount ? $page + 1 : null,
            ],
        ]);
    }

    private static function contextJson(?array $context): string
    {
        $encoded = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? 'null' : $encoded;
    }
}
