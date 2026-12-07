import { request } from '../../shared/lib/api'

export type Card = {
  card_id: number
  board_id: number
  column_id: number
  sort_index: number
  title: string
  content: string | null
  color: string | null
  is_archived: boolean
}

export type CardPayload = {
  title: string
  content?: string | null
  color?: string | null
  is_archived?: boolean
}

const base = '/api/frontend'

export async function getCards(board_id: number) {
  const result = await request<{ cards: Card[] }>(
    `${base}/cards?board_id=${board_id}`,
  )

  return result.cards
}

export async function createCard(
  board_id: number,
  column_id: number,
  payload: CardPayload,
) {
  const result = await request<{ card: Card }>(
    `${base}/create-card`,
    {
      method: 'POST',
      body: { ...payload, board_id, column_id },
    },
  )

  return result.card
}

export async function editCard(
  board_id: number,
  card_id: number,
  payload: CardPayload,
) {
  const result = await request<{ card: Card }>(
    `${base}/edit-card`,
    {
      method: 'POST',
      body: { ...payload, board_id, card_id },
    },
  )

  return result.card
}

export async function deleteCard(
  board_id: number,
  card_id: number,
) {
  await request(`${base}/delete-card`, {
    method: 'POST',
    body: { board_id, card_id },
  })
}

export async function moveCard(
  board_id: number,
  card_id: number,
  column_id: number,
  sort_index: number,
) {
  await request(`${base}/move-card`, {
    method: 'POST',
    body: {
      board_id,
      card_id,
      column_id,
      sort_index,
    },
  })
}
