import { useEffect, useState } from 'react'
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

export function MainPage() {
  const { user } = useAuth()

  const [boards, setBoards] = useState<Board[]>([])
  const [columns, setColumns] = useState<BoardColumn[]>([])
  const [selectedId, setSelectedId] = useState<number | null>(null)

  const [boardTitle, setBoardTitle] = useState('')
  const [columnTitle, setColumnTitle] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const selectedBoard = boards.find(
    board => board.board_id === selectedId,
  )

  const refreshBoards = async () => {
    setBoards(await getBoards())
  }

  const refreshColumns = async (boardId: number) => {
    setColumns(await getColumns(boardId))
  }

  const run = async (action: () => Promise<void>) => {
    setBusy(true)
    setError('')

    try {
      await action()
    } catch (e) {
      setError(
        e instanceof Error
          ? e.message
          : 'Не удалось выполнить операцию',
      )
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    void getBoards()
      .then(setBoards)
      .catch(e => setError(e.message))
  }, [])

  useEffect(() => {
    let active = true

    setColumns([])

    if (selectedId !== null) {
      void getColumns(selectedId)
        .then(data => {
          if (active) setColumns(data)
        })
        .catch(e => {
          if (active) setError(e.message)
        })
    }

    return () => {
      active = false
    }
  }, [selectedId])

  const addBoard = () => run(async () => {
    if (!boardTitle.trim()) return

    const board = await createBoard(boardTitle.trim())

    setBoardTitle('')

    await refreshBoards()

    setSelectedId(board.board_id)
  })

  const renameBoard = (board: Board) => {
    const title = window.prompt(
      'Новое название доски',
      board.title,
    )

    if (!title?.trim()) return

    void run(async () => {
      await editBoard(board.board_id, title.trim())
      await refreshBoards()
    })
  }

  const removeBoard = (board: Board) => {
    if (!window.confirm(
      `Удалить доску «${board.title}»?`,
    )) return

    void run(async () => {
      await deleteBoard(board.board_id)

      if (selectedId === board.board_id) {
        setSelectedId(null)
        setColumns([])
      }

      await refreshBoards()
    })
  }

  const addColumn = () => run(async () => {
    if (selectedId === null || !columnTitle.trim()) return

    await createColumn(
      selectedId,
      columnTitle.trim(),
    )

    setColumnTitle('')

    await refreshColumns(selectedId)
  })

  const renameColumn = (column: BoardColumn) => {
    const title = window.prompt(
      'Новое название колонки',
      column.title,
    )

    if (!title?.trim()) return

    void run(async () => {
      await editColumn(
        column.board_id,
        column.column_id,
        title.trim(),
      )

      await refreshColumns(column.board_id)
    })
  }

  const removeColumn = (column: BoardColumn) => {
    if (!window.confirm(
      `Удалить колонку «${column.title}»?`,
    )) return

    void run(async () => {
      await deleteColumn(
        column.board_id,
        column.column_id,
      )

      await refreshColumns(column.board_id)
    })
  }

  const changePosition = (
    column: BoardColumn,
    direction: 'left' | 'right',
  ) => run(async () => {
    await moveColumn(
      column.board_id,
      column.column_id,
      direction,
    )

    await refreshColumns(column.board_id)
  })

  const changeColor = (
    column: BoardColumn,
    color: string,
  ) => run(async () => {
    await editColumn(
      column.board_id,
      column.column_id,
      column.title,
      color.replace('#', ''),
    )

    await refreshColumns(column.board_id)
  })

  const button =
    'rounded-md border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-100 disabled:opacity-40'

  const input =
    'min-w-0 rounded-md border border-slate-300 bg-white px-3 py-2 outline-none focus:border-indigo-500'

  return (
    <div className="flex flex-col gap-6">

      <div>
        <h1 className="text-2xl font-semibold text-slate-900">
          Здравствуйте, {user?.name}
        </h1>

        <p className="mt-1 text-slate-600">
          Управляйте своими досками и колонками
        </p>
      </div>

      {error && (
        <div className="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
          {error}
        </div>
      )}

      <div className="flex flex-col gap-5 md:flex-row">

        {/* Список досок */}
        <aside className="w-full shrink-0 rounded-xl border border-slate-200 bg-white p-4 md:w-64">

          <h2 className="mb-4 font-semibold">
            Мои доски
          </h2>

          <form
            className="mb-4 flex flex-col gap-2"
            onSubmit={e => {
              e.preventDefault()
              void addBoard()
            }}
          >
            <input
              className={input}
              value={boardTitle}
              onChange={e => setBoardTitle(e.target.value)}
              placeholder="Название доски"
              maxLength={255}
              required
            />

            <button
              disabled={busy}
              className="rounded-md bg-indigo-600 px-3 py-2 text-white hover:bg-indigo-700 disabled:opacity-40"
            >
              + Создать доску
            </button>
          </form>

          <div className="flex flex-col gap-2">

            {boards.map(board => (
              <div
                key={board.board_id}
                className={`rounded-lg border p-3 ${
                  selectedId === board.board_id
                    ? 'border-indigo-400 bg-indigo-50'
                    : 'border-slate-200'
                }`}
              >
                <button
                  disabled={busy}
                  className="w-full break-words text-left font-medium"
                  onClick={() => {
                    setSelectedId(board.board_id)
                    setError('')
                  }}
                >
                  {board.title}
                </button>

                <div className="mt-3 flex flex-wrap gap-2">

                  <button
                    className={button}
                    disabled={busy}
                    onClick={() => renameBoard(board)}
                  >
                    Изменить
                  </button>

                  <button
                    className="text-sm text-red-600"
                    disabled={busy}
                    onClick={() => removeBoard(board)}
                  >
                    Удалить
                  </button>

                </div>
              </div>
            ))}

            {boards.length === 0 && (
              <p className="text-sm text-slate-500">
                Пока нет досок
              </p>
            )}

          </div>
        </aside>

        {/* Рабочая область */}
        <section className="min-w-0 flex-1">

          {selectedBoard ? (
            <div className="flex flex-col gap-4">

              <h2 className="text-xl font-semibold">
                {selectedBoard.title}
              </h2>

              <form
                className="flex flex-wrap gap-2"
                onSubmit={e => {
                  e.preventDefault()
                  void addColumn()
                }}
              >
                <input
                  className={input}
                  value={columnTitle}
                  onChange={e => setColumnTitle(e.target.value)}
                  placeholder="Название колонки"
                  maxLength={255}
                  required
                />

                <button
                  disabled={busy}
                  className="rounded-md bg-indigo-600 px-4 py-2 text-white disabled:opacity-40"
                >
                  + Колонка
                </button>
              </form>

              <div className="flex gap-4 overflow-x-auto pb-4">

                {columns.map((column, index) => (
                  <div
                    key={column.column_id}
                    className="w-64 shrink-0 rounded-xl border border-slate-200 p-4"
                    style={{
                      backgroundColor:
                        `#${column.color ?? 'E2E8F0'}`,
                    }}
                  >
                    <h3 className="break-words font-semibold">
                      {column.title}
                    </h3>

                    <p className="mt-1 text-xs text-slate-600">
                      Позиция: {column.ordinal_position + 1}
                    </p>

                    <div className="mt-4 flex gap-2">

                      <button
                        className={button}
                        disabled={busy || index === 0}
                        onClick={() => {
                          void changePosition(column, 'left')
                        }}
                      >
                        ←
                      </button>

                      <button
                        className={button}
                        disabled={
                          busy || index === columns.length - 1
                        }
                        onClick={() => {
                          void changePosition(column, 'right')
                        }}
                      >
                        →
                      </button>

                      <input
                        type="color"
                        title="Цвет колонки"
                        disabled={busy}
                        value={`#${column.color ?? 'E2E8F0'}`}
                        onChange={e => {
                          void changeColor(column, e.target.value)
                        }}
                        className="h-9 w-10 cursor-pointer"
                      />

                    </div>

                    <div className="mt-3 flex flex-wrap gap-2">

                      <button
                        className={button}
                        disabled={busy}
                        onClick={() => renameColumn(column)}
                      >
                        Изменить
                      </button>

                      <button
                        className="text-sm text-red-600"
                        disabled={busy}
                        onClick={() => removeColumn(column)}
                      >
                        Удалить
                      </button>

                    </div>

                    <div className="mt-4 rounded-lg border border-dashed border-slate-400/50 p-5 text-center text-sm text-slate-500">
                      Нет карточек
                    </div>
                  </div>
                ))}

                {columns.length === 0 && (
                  <div className="w-full rounded-xl border border-dashed border-slate-300 p-8 text-center text-slate-500">
                    Создайте первую колонку
                  </div>
                )}

              </div>
            </div>
          ) : (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-500">
              Выберите или создайте доску
            </div>
          )}

        </section>
      </div>
    </div>
  )
}
