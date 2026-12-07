
import { useEffect, useState } from 'react'

import {
  DragDropContext,
  Droppable,
  Draggable,
} from '@hello-pangea/dnd'

import {
  Plus,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
  LayoutDashboard,
  Columns3,
  GripVertical,
  LoaderCircle,
} from 'lucide-react'

import { useAuth } from '../../shared/lib/auth'

import {
  getBoards,
  createBoard,
  editBoard,
  deleteBoard,
  getColumns,
  createColumn,
  editColumn,
  deleteColumn,
  moveColumn,
} from '../../shared/lib/api/boards'

import type {
  Board,
  BoardColumn,
} from '../../shared/lib/api/boards'

import { useBoardCards } from '../../entities/card'
import type { Card } from '../../entities/card'

// Общие стили
const buttonClass =
  'inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40'

const primaryButtonClass =
  'inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-40'

const iconButtonClass =
  'inline-flex h-8 w-8 items-center justify-center rounded-md transition hover:bg-black/5 disabled:cursor-not-allowed disabled:opacity-30'

const inputClass =
  'min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100'

function getErrorMessage(error: unknown): string {
  return error instanceof Error
    ? error.message
    : 'Не удалось выполнить операцию'
}

function sortColumns(columns: BoardColumn[]): BoardColumn[] {
  return [...columns].sort(
    (a, b) =>
      a.ordinal_position - b.ordinal_position ||
      a.column_id - b.column_id,
  )
}

function getColor(color: string | null): string {
  if (color && /^[0-9a-fA-F]{6}$/.test(color)) {
    return `#${color}`
  }

  return '#E2E8F0'
}

// ========================================
// ГЛАВНАЯ СТРАНИЦА
// ========================================

export function MainPage() {
  const { user } = useAuth()

  const [boards, setBoards] = useState<Board[]>([])
  const [selectedId, setSelectedId] = useState<number | null>(null)

  const [boardTitle, setBoardTitle] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [loading, setLoading] = useState(true)

  const selectedBoard = boards.find(
    board => board.board_id === selectedId,
  )

  // Получение списка досок
  useEffect(() => {
    let active = true

    getBoards()
      .then(data => {
        if (!active) return

        setBoards(data)

        if (data.length > 0) {
          setSelectedId(data[0].board_id)
        }
      })
      .catch(error => {
        if (active) {
          setError(getErrorMessage(error))
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [])

  async function refreshBoards() {
    setBoards(await getBoards())
  }

  async function run(action: () => Promise<void>) {
    if (busy) return

    setBusy(true)
    setError('')

    try {
      await action()
    } catch (error) {
      setError(getErrorMessage(error))
    } finally {
      setBusy(false)
    }
  }

  // Создание доски
  function addBoard() {
    const title = boardTitle.trim()

    if (!title) return

    void run(async () => {
      const board = await createBoard(title)

      setBoardTitle('')

      await refreshBoards()

      setSelectedId(board.board_id)
    })
  }

  // Редактирование доски
  function renameBoard(board: Board) {
    const title = window.prompt(
      'Новое название доски',
      board.title,
    )

    if (!title?.trim()) return

    void run(async () => {
      await editBoard(
        board.board_id,
        title.trim(),
      )

      await refreshBoards()
    })
  }

  // Удаление доски
  function removeBoard(board: Board) {
    const confirmed = window.confirm(
      `Удалить доску «${board.title}» вместе со всеми колонками и карточками?`,
    )

    if (!confirmed) return

    void run(async () => {
      await deleteBoard(board.board_id)

      const updated = await getBoards()

      setBoards(updated)

      if (selectedId === board.board_id) {
        setSelectedId(
          updated[0]?.board_id ?? null,
        )
      }
    })
  }

  return (
    <div className="flex min-w-0 flex-col gap-6">

      {/* Заголовок */}
      <div>
        <h1 className="text-2xl font-semibold text-slate-900">
          Здравствуйте, {user?.name}
        </h1>

        <p className="mt-1 text-sm text-slate-500">
          Управляйте своими проектами, досками и задачами
        </p>
      </div>

      {/* Ошибки */}
      {error && (
        <div
          role="alert"
          className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {error}
        </div>
      )}

      <div className="flex min-w-0 flex-col gap-5 md:flex-row">

        {/* Боковая панель досок */}
        <aside className="w-full shrink-0 self-start rounded-2xl border border-slate-200 bg-white p-4 md:w-64">

          <div className="mb-4 flex items-center gap-2">
            <LayoutDashboard
              size={18}
              className="text-indigo-600"
            />

            <h2 className="font-semibold text-slate-900">
              Мои доски
            </h2>

            <span className="ml-auto rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-500">
              {boards.length}
            </span>
          </div>

          {/* Создание доски */}
          <form
            className="mb-5 flex flex-col gap-2"
            onSubmit={event => {
              event.preventDefault()
              addBoard()
            }}
          >
            <input
              className={inputClass}
              value={boardTitle}
              onChange={event =>
                setBoardTitle(event.target.value)
              }
              placeholder="Название доски"
              maxLength={255}
              disabled={busy}
              required
            />

            <button
              type="submit"
              className={primaryButtonClass}
              disabled={busy || !boardTitle.trim()}
            >
              <Plus size={16} />
              Создать доску
            </button>
          </form>

          {/* Список досок */}
          <div className="flex flex-col gap-2">

            {loading && (
              <div className="flex items-center justify-center gap-2 py-6 text-sm text-slate-500">
                <LoaderCircle
                  size={16}
                  className="animate-spin"
                />
                Загрузка
              </div>
            )}

            {boards.map(board => (
              <div
                key={board.board_id}
                className={`rounded-xl border p-3 transition ${
                  selectedId === board.board_id
                    ? 'border-indigo-300 bg-indigo-50'
                    : 'border-slate-200 bg-white hover:bg-slate-50'
                }`}
              >
                <button
                  type="button"
                  disabled={busy}
                  onClick={() => {
                    setSelectedId(board.board_id)
                    setError('')
                  }}
                  className="flex w-full items-center gap-2 text-left text-sm font-medium text-slate-800"
                >
                  <LayoutDashboard
                    size={16}
                    className="shrink-0"
                  />

                  <span className="min-w-0 break-words">
                    {board.title}
                  </span>
                </button>

                <div className="mt-3 flex items-center gap-2">

                  <button
                    type="button"
                    disabled={busy}
                    className={buttonClass}
                    onClick={() => renameBoard(board)}
                  >
                    <Pencil size={13} />
                    Изменить
                  </button>

                  <button
                    type="button"
                    disabled={busy}
                    title="Удалить доску"
                    aria-label="Удалить доску"
                    className={`${iconButtonClass} text-red-600`}
                    onClick={() => removeBoard(board)}
                  >
                    <Trash2 size={16} />
                  </button>

                </div>
              </div>
            ))}

            {!loading && boards.length === 0 && (
              <div className="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">
                Пока нет досок.
                Создайте свою первую доску.
              </div>
            )}

          </div>
        </aside>

        {/* Рабочая область */}
        <section className="min-w-0 flex-1">

          {selectedBoard ? (
            <BoardWorkspace
              key={selectedBoard.board_id}
              board={selectedBoard}
            />
          ) : (
            <div className="flex min-h-72 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">

              <LayoutDashboard
                size={40}
                className="text-slate-300"
              />

              <h2 className="font-medium text-slate-700">
                Выберите или создайте доску
              </h2>

              <p className="text-sm text-slate-500">
                Здесь будут ваши колонки и задачи
              </p>

            </div>
          )}

        </section>
      </div>
    </div>
  )
}

// ========================================
// РАБОЧЕЕ ПРОСТРАНСТВО ДОСКИ
// ========================================

type BoardWorkspaceProps = {
  board: Board
}

function BoardWorkspace({
  board,
}: BoardWorkspaceProps) {
  const boardId = board.board_id

  const [columns, setColumns] = useState<BoardColumn[]>([])
  const [columnTitle, setColumnTitle] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  // Используем механизм карточек,
  // созданный на предыдущем этапе
  const {
    cards,
    error: cardsError,
    busy: cardsBusy,
    add: addCard,
    edit: editCard,
    remove: removeCard,
    move: moveCard,
    refresh: refreshCards,
  } = useBoardCards(boardId)

  const isBusy = busy || cardsBusy || loading

  // Загрузка колонок
  useEffect(() => {
    let active = true

    getColumns(boardId)
      .then(data => {
        if (active) {
          setColumns(sortColumns(data))
        }
      })
      .catch(error => {
        if (active) {
          setError(getErrorMessage(error))
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [boardId])

  async function refreshColumns() {
    const data = await getColumns(boardId)

    setColumns(sortColumns(data))
  }

  async function run(action: () => Promise<void>) {
    if (isBusy) return

    setBusy(true)
    setError('')

    try {
      await action()
    } catch (error) {
      setError(getErrorMessage(error))
    } finally {
      setBusy(false)
    }
  }

  // Создание колонки
  function addColumn() {
    const title = columnTitle.trim()

    if (!title) return

    void run(async () => {
      await createColumn(boardId, title)

      setColumnTitle('')

      await refreshColumns()
    })
  }

  // Редактирование колонки
  function renameColumn(column: BoardColumn) {
    const title = window.prompt(
      'Новое название колонки',
      column.title,
    )

    if (!title?.trim()) return

    void run(async () => {
      await editColumn(
        boardId,
        column.column_id,
        title.trim(),
      )

      await refreshColumns()
    })
  }

  // Удаление колонки
  function removeColumn(column: BoardColumn) {
    const confirmed = window.confirm(
      `Удалить колонку «${column.title}» и все её карточки?`,
    )

    if (!confirmed) return

    void run(async () => {
      await deleteColumn(
        boardId,
        column.column_id,
      )

      await refreshColumns()
      await refreshCards()
    })
  }

  // Изменение цвета колонки
  function changeColor(
    column: BoardColumn,
    color: string,
  ) {
    void run(async () => {
      await editColumn(
        boardId,
        column.column_id,
        column.title,
        color.replace('#', ''),
      )

      await refreshColumns()
    })
  }

  // Перемещение колонки
  // с оптимистичным обновлением
  function changePosition(
    column: BoardColumn,
    direction: 'left' | 'right',
  ) {
    if (isBusy) return

    const snapshot = columns

    const currentIndex = columns.findIndex(
      item => item.column_id === column.column_id,
    )

    if (currentIndex === -1) return

    const targetIndex =
      currentIndex + (direction === 'left' ? -1 : 1)

    if (
      targetIndex < 0 ||
      targetIndex >= columns.length
    ) {
      return
    }

    const updated = [...columns]

    const neighbor = updated[targetIndex]

    updated[targetIndex] = updated[currentIndex]
    updated[currentIndex] = neighbor

    const optimistic = updated.map(
      (item, index) => ({
        ...item,
        ordinal_position: index,
      }),
    )

    void run(async () => {
      setColumns(optimistic)

      try {
        await moveColumn(
          boardId,
          column.column_id,
          direction,
        )
      } catch (error) {
        setColumns(snapshot)

        throw error
      }

      await refreshColumns()
    })
  }

  // Создание карточки
  function handleAddCard(columnId: number) {
    if (isBusy) return

    const title = window.prompt(
      'Название карточки',
    )

    if (!title?.trim()) return

    const content = window.prompt(
      'Описание карточки',
      '',
    )

    if (content === null) return

    void addCard(columnId, {
      title: title.trim(),
      content: content.trim() || null,
      color: null,
    })
  }

  // Редактирование карточки
  function handleEditCard(card: Card) {
    if (isBusy) return

    const title = window.prompt(
      'Название карточки',
      card.title,
    )

    if (!title?.trim()) return

    const content = window.prompt(
      'Описание карточки',
      card.content ?? '',
    )

    if (content === null) return

    void editCard(card.card_id, {
      title: title.trim(),
      content: content.trim() || null,
    })
  }

  // Удаление карточки
  function handleDeleteCard(card: Card) {
    if (isBusy) return

    if (
      !window.confirm(
        `Удалить карточку «${card.title}»?`,
      )
    ) {
      return
    }

    void removeCard(card.card_id)
  }

  return (
    <div className="flex min-w-0 flex-col gap-5">

      {/* Заголовок доски */}
      <div className="flex flex-wrap items-center justify-between gap-3">

        <div>
          <h2 className="break-words text-xl font-semibold text-slate-900">
            {board.title}
          </h2>

          <div className="mt-1 flex gap-3 text-sm text-slate-500">
            <span>
              Колонки: {columns.length}
            </span>

            <span>
              Карточки: {cards.length}
            </span>
          </div>
        </div>

        {(busy || cardsBusy) && (
          <div className="flex items-center gap-2 text-sm text-slate-500">
            <LoaderCircle
              size={16}
              className="animate-spin"
            />

            Сохранение
          </div>
        )}

      </div>

      {/* Ошибки */}
      {(error || cardsError) && (
        <div
          role="alert"
          className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {error || cardsError}
        </div>
      )}

      {/* Создание колонки */}
      <form
        className="flex flex-wrap gap-2"
        onSubmit={event => {
          event.preventDefault()
          addColumn()
        }}
      >
        <input
          className={`${inputClass} flex-1 sm:flex-none`}
          value={columnTitle}
          onChange={event =>
            setColumnTitle(event.target.value)
          }
          placeholder="Название колонки"
          maxLength={255}
          disabled={isBusy}
          required
        />

        <button
          type="submit"
          className={primaryButtonClass}
          disabled={isBusy || !columnTitle.trim()}
        >
          <Plus size={16} />
          Добавить колонку
        </button>
      </form>

      {/* Загрузка */}
      {loading && (
        <div className="flex items-center justify-center gap-2 rounded-xl bg-white p-10 text-sm text-slate-500">

          <LoaderCircle
            size={20}
            className="animate-spin"
          />

          Загрузка колонок
        </div>
      )}

      {/* Колонки с карточками */}
      <DragDropContext
        onDragEnd={result => {
          const { source, destination } = result

          if (!destination || isBusy) return

          if (
            source.droppableId === destination.droppableId &&
            source.index === destination.index
          ) {
            return
          }

          void moveCard(
            Number(result.draggableId),
            Number(destination.droppableId),
            destination.index,
          )
        }}
      >

        <div className="flex min-w-0 items-start gap-4 overflow-x-auto pb-5">

          {columns.map((column, columnIndex) => {
            const columnCards = cards
              .filter(
                card =>
                  card.column_id === column.column_id,
              )
              .sort(
                (a, b) =>
                  a.sort_index - b.sort_index ||
                  a.card_id - b.card_id,
              )

            return (
              <div
                key={column.column_id}
                className="w-72 shrink-0 rounded-xl border border-slate-200 p-3"
                style={{
                  backgroundColor: getColor(column.color),
                }}
              >

                {/* Заголовок колонки */}
                <div className="mb-3 flex items-center gap-2">

                  <h3 className="min-w-0 flex-1 break-words text-sm font-semibold text-slate-800">
                    {column.title}
                  </h3>

                  <span className="rounded-full bg-white/60 px-2 py-1 text-xs font-medium text-slate-600">
                    {columnCards.length}
                  </span>

                  <button
                    type="button"
                    title="Редактировать колонку"
                    aria-label="Редактировать колонку"
                    className={iconButtonClass}
                    disabled={isBusy}
                    onClick={() =>
                      renameColumn(column)
                    }
                  >
                    <Pencil size={15} />
                  </button>

                  <button
                    type="button"
                    title="Удалить колонку"
                    aria-label="Удалить колонку"
                    className={`${iconButtonClass} text-red-600`}
                    disabled={isBusy}
                    onClick={() =>
                      removeColumn(column)
                    }
                  >
                    <Trash2 size={15} />
                  </button>

                </div>

                {/* Управление колонкой */}
                <div className="mb-3 flex items-center gap-1 rounded-lg bg-white/50 p-1">

                  <button
                    type="button"
                    title="Переместить влево"
                    aria-label="Переместить влево"
                    className={iconButtonClass}
                    disabled={
                      isBusy || columnIndex === 0
                    }
                    onClick={() =>
                      changePosition(column, 'left')
                    }
                  >
                    <ChevronLeft size={18} />
                  </button>

                  <button
                    type="button"
                    title="Переместить вправо"
                    aria-label="Переместить вправо"
                    className={iconButtonClass}
                    disabled={
                      isBusy ||
                      columnIndex === columns.length - 1
                    }
                    onClick={() =>
                      changePosition(column, 'right')
                    }
                  >
                    <ChevronRight size={18} />
                  </button>

                  <span className="text-xs text-slate-600">
                    {columnIndex + 1} из {columns.length}
                  </span>

                  <input
                    type="color"
                    title="Цвет колонки"
                    aria-label="Цвет колонки"
                    disabled={isBusy}
                    value={getColor(column.color)}
                    onChange={event =>
                      changeColor(
                        column,
                        event.target.value,
                      )
                    }
                    className="ml-auto h-7 w-8 cursor-pointer rounded border-0"
                  />

                </div>

                {/* Область перетаскивания */}
                <Droppable
                  droppableId={String(column.column_id)}
                  isDropDisabled={isBusy}
                >
                  {(provided, snapshot) => (
                    <div
                      ref={provided.innerRef}
                      {...provided.droppableProps}
                      className={`flex min-h-24 flex-col gap-2 rounded-lg p-1 transition ${
                        snapshot.isDraggingOver
                          ? 'bg-indigo-200/60'
                          : 'bg-transparent'
                      }`}
                    >

                      {columnCards.map(
                        (card, cardIndex) => (
                          <Draggable
                            key={card.card_id}
                            draggableId={String(card.card_id)}
                            index={cardIndex}
                            isDragDisabled={isBusy}
                          >
                            {(
                              provided,
                              snapshot,
                            ) => (
                              <div
                                ref={provided.innerRef}
                                {...provided.draggableProps}
                                className={`rounded-lg border border-slate-200 bg-white p-3 ${
                                  snapshot.isDragging
                                    ? 'shadow-xl'
                                    : 'shadow-sm'
                                }`}
                              >

                                <div className="flex items-start gap-2">

                                  {/* Ручка перетаскивания */}
                                  <div
                                    {...provided.dragHandleProps}
                                    className="cursor-grab pt-0.5 text-slate-400 active:cursor-grabbing"
                                  >
                                    <GripVertical size={16} />
                                  </div>

                                  {/* Название карточки */}
                                  <span className="min-w-0 flex-1 break-words text-sm font-medium text-slate-800">
                                    {card.title}
                                  </span>

                                  <button
                                    type="button"
                                    aria-label="Редактировать карточку"
                                    title="Редактировать карточку"
                                    disabled={isBusy}
                                    className={iconButtonClass}
                                    onClick={() =>
                                      handleEditCard(card)
                                    }
                                  >
                                    <Pencil size={14} />
                                  </button>

                                  <button
                                    type="button"
                                    aria-label="Удалить карточку"
                                    title="Удалить карточку"
                                    disabled={isBusy}
                                    className={`${iconButtonClass} text-red-600`}
                                    onClick={() =>
                                      handleDeleteCard(card)
                                    }
                                  >
                                    <Trash2 size={14} />
                                  </button>

                                </div>

                                {/* Описание карточки */}
                                {card.content && (
                                  <p className="mt-2 whitespace-pre-wrap break-words text-sm text-slate-500">
                                    {card.content}
                                  </p>
                                )}

                              </div>
                            )}
                          </Draggable>
                        ),
                      )}

                      {provided.placeholder}

                      {columnCards.length === 0 &&
                        !snapshot.isDraggingOver && (
                          <div className="rounded-lg border border-dashed border-slate-400/40 p-5 text-center text-xs text-slate-500">
                            Нет карточек
                          </div>
                        )}

                    </div>
                  )}
                </Droppable>

                {/* Создание карточки */}
                <button
                  type="button"
                  disabled={isBusy}
                  onClick={() =>
                    handleAddCard(column.column_id)
                  }
                  className="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-white/50 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-white disabled:opacity-40"
                >
                  <Plus size={16} />

                  Добавить карточку
                </button>

              </div>
            )
          })}

          {!loading && columns.length === 0 && (
            <div className="flex w-full flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">

              <Columns3
                size={36}
                className="text-slate-300"
              />

              <h3 className="font-medium text-slate-700">
                Создайте первую колонку
              </h3>

              <p className="text-sm text-slate-500">
                Например: «Запланировано»,
                «В работе» или «Готово»
              </p>

            </div>
          )}

        </div>
      </DragDropContext>

    </div>
  )
}
