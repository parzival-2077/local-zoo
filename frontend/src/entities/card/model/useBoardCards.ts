import { useEffect, useState } from 'react'

import {
  getCards,
  createCard,
  editCard,
  deleteCard,
  moveCard,
} from '../api'

import type { Card, CardPayload } from '../api'

export function useBoardCards(boardId: number) {
  const [cards, setCards] = useState<Card[]>([])
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    let active = true

    setCards([])
    setError('')

    getCards(boardId)
      .then(data => {
        if (active) setCards(data)
      })
      .catch(error => {
        if (active) setError(error.message)
      })

    return () => {
      active = false
    }
  }, [boardId])

  async function refresh() {
    setCards(await getCards(boardId))
  }

  async function run(action: () => Promise<void>) {
    setBusy(true)
    setError('')

    try {
      await action()
    } catch (error) {
      setError(
        error instanceof Error
          ? error.message
          : 'Ошибка операции',
      )
    } finally {
      setBusy(false)
    }
  }

  async function add(
    columnId: number,
    payload: CardPayload,
  ) {
    await run(async () => {
      await createCard(boardId, columnId, payload)
      await refresh()
    })
  }

  async function edit(
    cardId: number,
    payload: CardPayload,
  ) {
    await run(async () => {
      await editCard(boardId, cardId, payload)
      await refresh()
    })
  }

  async function remove(cardId: number) {
    await run(async () => {
      await deleteCard(boardId, cardId)
      await refresh()
    })
  }

  async function move(
    cardId: number,
    columnId: number,
    position: number,
  ) {
    if (busy) return

    const snapshot = cards

    const current = cards.find(
      card => card.card_id === cardId,
    )

    if (!current) return

    const remaining = cards.filter(
      card => card.card_id !== cardId,
    )

    const target = remaining
      .filter(card => card.column_id === columnId)
      .sort((a, b) => a.sort_index - b.sort_index)

    target.splice(position, 0, {
      ...current,
      column_id: columnId,
    })

    const source = current.column_id === columnId
      ? []
      : remaining
          .filter(card => card.column_id === current.column_id)
          .sort((a, b) => a.sort_index - b.sort_index)

    const other = remaining.filter(
      card =>
        card.column_id !== columnId &&
        card.column_id !== current.column_id,
    )

    setCards([
      ...other,
      ...source.map((card, index) => ({
        ...card,
        sort_index: index,
      })),
      ...target.map((card, index) => ({
        ...card,
        sort_index: index,
      })),
    ])

    await run(async () => {
      try {
        await moveCard(
          boardId,
          cardId,
          columnId,
          position,
        )
      } catch (error) {
        setCards(snapshot)
        throw error
      }
    })
  }

  return {
    cards,
    error,
    busy,
    add,
    edit,
    remove,
    move,
    refresh,
  }
}
