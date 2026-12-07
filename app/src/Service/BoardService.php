<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Board;
use App\Model\BoardColumn;
use App\Response\RequestResponse;

final class BoardService
{
    public function execute(
        string $action,
        int $userId,
        array $input
    ): RequestResponse {
        if ($action === 'boards') {
            $boards = Board::query()
                ->where('owner_user_id', $userId)
                ->orderBy('board_id')
                ->get()
                ->toArray();

            return RequestResponse::ok('OK', [
                'boards' => $boards,
            ]);
        }

        if ($action === 'createBoard') {
            $board = Board::query()->create([
                'title' => trim($input['title']),
                'owner_user_id' => $userId,
                'is_public' => $input['is_public'] ?? false,
            ]);

            return RequestResponse::ok('Доска создана', [
                'board' => $board->toArray(),
            ]);
        }

        // Блокируем доску на время операции с колонками.
        // Это не позволяет двум запросам одновременно
        // изменить порядок колонок одной доски.
        return (new Board())->getConnection()->transaction(
            function () use ($action, $userId, $input) {
                $board = Board::query()
                    ->where('board_id', $input['board_id'])
                    ->where('owner_user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($board === null) {
                    return RequestResponse::fail(
                        'Доска не найдена',
                        ['board_id' => 'Доска недоступна']
                    );
                }

                switch ($action) {
                    case 'editBoard':
                        $board->title = trim($input['title']);

                        if (array_key_exists('is_public', $input)) {
                            $board->is_public = $input['is_public'];
                        }

                        $board->save();

                        return RequestResponse::ok(
                            'Доска изменена',
                            ['board' => $board->toArray()]
                        );

                    case 'deleteBoard':
                        $board->delete();

                        return RequestResponse::ok('Доска удалена');

                    case 'columns':
                        return RequestResponse::ok('OK', [
                            'board_columns' => $board->columns()
                                ->orderBy('column_id')
                                ->get()
                                ->toArray(),
                        ]);

                    case 'createColumn':
                        $this->normalizePositions($board);

                        $position = (int) $board->columns()->count();

                        $column = BoardColumn::query()->create([
                            'board_id' => $board->board_id,
                            'title' => trim($input['title']),
                            'ordinal_position' => $position,
                            'color' => $input['color'] ?? null,
                        ]);

                        return RequestResponse::ok(
                            'Колонка создана',
                            ['board_column' => $column->toArray()]
                        );
                }

                $column = $board->columns()
                    ->where('column_id', $input['column_id'])
                    ->first();

                if ($column === null) {
                    return RequestResponse::fail(
                        'Колонка не найдена',
                        ['column_id' => 'Колонка недоступна']
                    );
                }

                switch ($action) {
                    case 'editColumn':
                        $column->title = trim($input['title']);

                        if (array_key_exists('color', $input)) {
                            $column->color = $input['color'];
                        }

                        $column->save();

                        return RequestResponse::ok(
                            'Колонка изменена',
                            ['board_column' => $column->toArray()]
                        );

                    case 'deleteColumn':
                        $column->delete();

                        $this->normalizePositions($board);

                        return RequestResponse::ok(
                            'Колонка удалена'
                        );

                    case 'moveColumn':
                        $this->normalizePositions($board);
                        $column->refresh();

                        $currentPosition =
                            (int) $column->ordinal_position;

                        $targetPosition = $currentPosition
                            + ($input['direction'] === 'left' ? -1 : 1);

                        $neighbor = $board->columns()
                            ->where('ordinal_position', $targetPosition)
                            ->first();

                        if ($neighbor === null) {
                            return RequestResponse::fail(
                                'Колонку нельзя переместить дальше'
                            );
                        }

                        $neighbor->ordinal_position = $currentPosition;
                        $neighbor->save();

                        $column->ordinal_position = $targetPosition;
                        $column->save();

                        return RequestResponse::ok(
                            'Колонка перемещена'
                        );

                    default:
                        return RequestResponse::fail(
                            'Неизвестная операция'
                        );
                }
            }
        );
    }

    private function normalizePositions(Board $board): void
    {
        $columns = $board->columns()
            ->orderBy('ordinal_position')
            ->orderBy('column_id')
        ->get();

        foreach ($columns as $position => $column) {
            $column->ordinal_position = $position;
            $column->save();
        }
    }
}