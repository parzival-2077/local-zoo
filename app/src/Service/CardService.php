<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Board;
use App\Model\BoardColumn;
use App\Model\Card;
use App\Response\RequestResponse;

final class CardService
{
    public function execute(
        string $action,
        int $userId,
        array $input
    ): RequestResponse {
        return (new Board())->getConnection()->transaction(
            function () use ($action, $userId, $input) {

                $board = Board::query()
                    ->where('board_id', $input['board_id'])
                    ->where('owner_user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($board === null) {
                    return RequestResponse::fail(
                        'Доска недоступна'
                    );
                }

                $boardId = (int) $board->board_id;

                if ($action === 'cards') {
                    return RequestResponse::ok('OK', [
                        'cards' => Card::query()
                            ->where('board_id', $boardId)
                            ->orderBy('column_id')
                            ->orderBy('sort_index')
                            ->orderBy('card_id')
                            ->get()
                            ->toArray(),
                    ]);
                }

                if ($action === 'createCard') {
                    $columnId = (int) $input['column_id'];

                    if (!$this->columnExists($boardId, $columnId)) {
                        return RequestResponse::fail(
                            'Колонка недоступна'
                        );
                    }

                    $max = Card::query()
                        ->where('board_id', $boardId)
                        ->where('column_id', $columnId)
                        ->max('sort_index');

                    $card = Card::query()->create([
                        'board_id' => $boardId,
                        'column_id' => $columnId,
                        'title' => trim($input['title']),
                        'content' => $input['content'] ?? null,
                        'color' => $input['color'] ?? null,
                        'sort_index' => $max === null
                            ? 0
                            : (int) $max + 1,
                        'is_archived' => false,
                    ]);

                    return RequestResponse::ok(
                        'Карточка создана',
                        ['card' => $card->toArray()]
                    );
                }

                $card = Card::query()
                    ->where('board_id', $boardId)
                    ->where('card_id', $input['card_id'])
                    ->first();

                if ($card === null) {
                    return RequestResponse::fail(
                        'Карточка недоступна'
                    );
                }

                switch ($action) {
                    case 'editCard':

                        foreach ([
                            'title',
                            'content',
                            'color',
                            'is_archived',
                        ] as $field) {
                            if (array_key_exists($field, $input)) {
                                $card->{$field} = $field === 'title'
                                    ? trim($input[$field])
                                    : $input[$field];
                            }
                        }

                        $card->save();

                        return RequestResponse::ok(
                            'Карточка изменена',
                            ['card' => $card->toArray()]
                        );

                    case 'deleteCard':

                        $columnId = (int) $card->column_id;

                        $card->delete();

                        $this->normalize($boardId, $columnId);

                        return RequestResponse::ok(
                            'Карточка удалена'
                        );

                    case 'moveCard':

                        $sourceId = (int) $card->column_id;
                        $targetId = (int) $input['column_id'];

                        if (!$this->columnExists(
                            $boardId,
                            $targetId
                        )) {
                            return RequestResponse::fail(
                                'Колонка недоступна'
                            );
                        }

                        $cards = Card::query()
                            ->where('board_id', $boardId)
                            ->where('column_id', $targetId)
                            ->where('card_id', '!=', $card->card_id)
                            ->orderBy('sort_index')
                            ->orderBy('card_id')
                            ->get()
                            ->all();

                        $position = min(
                            (int) $input['sort_index'],
                            count($cards)
                        );

                        $card->column_id = $targetId;

                        array_splice(
                            $cards,
                            $position,
                            0,
                            [$card]
                        );

                        foreach ($cards as $index => $item) {
                            $item->sort_index = $index;
                            $item->save();
                        }

                        if ($sourceId !== $targetId) {
                            $this->normalize(
                                $boardId,
                                $sourceId
                            );
                        }

                        return RequestResponse::ok(
                            'Карточка перемещена'
                        );
                }

                return RequestResponse::fail(
                    'Неизвестная операция'
                );
            }
        );
    }

    private function columnExists(
        int $boardId,
        int $columnId
    ): bool {
        return BoardColumn::query()
            ->where('board_id', $boardId)
            ->where('column_id', $columnId)
            ->exists();
    }

    private function normalize(
        int $boardId,
        int $columnId
    ): void {
        $cards = Card::query()
            ->where('board_id', $boardId)
            ->where('column_id', $columnId)
            ->orderBy('sort_index')
            ->orderBy('card_id')
            ->get();

        foreach ($cards as $index => $card) {
            $card->sort_index = $index;
            $card->save();
        }
    }
}
