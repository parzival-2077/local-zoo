import {
  DragDropContext,
  Droppable,
  Draggable,
} from '@hello-pangea/dnd'

import { Pencil, Trash2, Plus } from 'lucide-react'

import { useBoardCards } from '../../entities/card'

type Column = {
  column_id: number
  title: string
  color: string | null
  ordinal_position: number
}

type Props = {
  boardId: number
  columns: Column[]
}

export function BoardCards({
  boardId,
  columns,
}: Props) {
  const {
    cards,
    error,
    busy,
    add,
    edit,
    remove,
    move,
  } = useBoardCards(boardId)

  return (
    <DragDropContext
      onDragEnd={result => {
        if (!result.destination) return

        void move(
          Number(result.draggableId),
          Number(result.destination.droppableId),
          result.destination.index,
        )
      }}
    >
      {error && (
        <p className="mb-3 text-red-600">{error}</p>
      )}

      <div className="flex gap-4 overflow-x-auto">
        {columns.map(column => (
          <div
            key={column.column_id}
            className="w-64 shrink-0 rounded-xl bg-slate-100 p-3"
          >
            <h3 className="mb-3 font-semibold">
              {column.title}
            </h3>

            <Droppable
              droppableId={String(column.column_id)}
              isDropDisabled={busy}
            >
              {provided => (
                <div
                  ref={provided.innerRef}
                  {...provided.droppableProps}
                  className="flex min-h-24 flex-col gap-2"
                >
                  {cards
                    .filter(
                      card =>
                        card.column_id === column.column_id,
                    )
                    .sort(
                      (a, b) => a.sort_index - b.sort_index,
                    )
                    .map((card, index) => (
                      <Draggable
                        key={card.card_id}
                        draggableId={String(card.card_id)}
                        index={index}
                        isDragDisabled={busy}
                      >
                        {provided => (
                          <div
                            ref={provided.innerRef}
                            {...provided.draggableProps}
                            {...provided.dragHandleProps}
                            className="rounded-lg border border-slate-200 bg-white p-3 shadow-sm"
                          >
                            <div className="flex items-start justify-between gap-2">
                              <span className="break-words font-medium">
                                {card.title}
                              </span>

                              <div className="flex gap-2">
                                <button
                                  aria-label="Редактировать"
                                  disabled={busy}
                                  onClick={() => {
                                    const title = prompt(
                                      'Название',
                                      card.title,
                                    )

                                    if (!title?.trim()) return

                                    const content = prompt(
                                      'Описание',
                                      card.content ?? '',
                                    )

                                    if (content === null) return

                                    void edit(card.card_id, {
                                      title: title.trim(),
                                      content,
                                    })
                                  }}
                                >
                                  <Pencil size={14} />
                                </button>

                                <button
                                  aria-label="Удалить"
                                  disabled={busy}
                                  onClick={() => {
                                    if (confirm('Удалить карточку?')) {
                                      void remove(card.card_id)
                                    }
                                  }}
                                >
                                  <Trash2 size={14} />
                                </button>
                              </div>
                            </div>

                            {card.content && (
                              <p className="mt-2 text-sm text-slate-500">
                                {card.content}
                              </p>
                            )}
                          </div>
                        )}
                      </Draggable>
                    ))}

                  {provided.placeholder}
                </div>
              )}
            </Droppable>

            <button
              disabled={busy}
              className="mt-3 flex items-center gap-2 text-sm text-slate-600"
              onClick={() => {
                const title = prompt('Название карточки')

                if (!title?.trim()) return

                const content = prompt('Описание карточки')

                if (content === null) return

                void add(column.column_id, {
                  title: title.trim(),
                  content,
                })
              }}
            >
              <Plus size={16} />
              Добавить карточку
            </button>
          </div>
        ))}
      </div>
    </DragDropContext>
  )
}
