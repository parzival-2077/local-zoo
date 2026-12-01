import { request } from './api'

export type Board = {
  board_id: number
  title: string
  owner_user_id: number
  is_public: boolean
}

export type BoardColumn = {
  column_id: number
  board_id: number
  title: string
  ordinal_position: number
  color: string | null
}

const base = '/api/frontend'

export async function getBoards() {
  const data = await request<{ boards: Board[] }>(
    `${base}/boards`,
  )

  return data.boards
}

export async function createBoard(title: string) {
  const data = await request<{ board: Board }>(
    `${base}/createBoard`,
    {
      method: 'POST',
      body: { title, is_public: false },
    },
  )

  return data.board
}

export async function editBoard(
  board_id: number,
  title: string,
) {
  const data = await request<{ board: Board }>(
    `${base}/editBoard`,
    {
      method: 'POST',
      body: { board_id, title },
    },
  )

  return data.board
}

export async function deleteBoard(board_id: number) {
  await request(`${base}/deleteBoard`, {
    method: 'POST',
    body: { board_id },
  })
}

export async function getColumns(board_id: number) {
  const data = await request<{
    board_columns: BoardColumn[]
  }>(`${base}/boardColumns?board_id=${board_id}`)

  return data.board_columns
}

export async function createColumn(
  board_id: number,
  title: string,
) {
  const data = await request<{
    board_column: BoardColumn
  }>(`${base}/createBoardColumn`, {
    method: 'POST',
    body: {
      board_id,
      title,
      color: 'E2E8F0',
    },
  })

  return data.board_column
}

export async function editColumn(
  board_id: number,
  column_id: number,
  title: string,
  color?: string,
) {
  await request(`${base}/editBoardColumn`, {
    method: 'POST',
    body: {
      board_id,
      column_id,
      title,
      color,
    },
  })
}

export async function deleteColumn(
  board_id: number,
  column_id: number,
) {
  await request(`${base}/deleteBoardColumn`, {
    method: 'POST',
    body: { board_id, column_id },
  })
}

export async function moveColumn(
  board_id: number,
  column_id: number,
  direction: 'left' | 'right',
) {
  await request(`${base}/moveBoardColumn`, {
    method: 'POST',
    body: {
      board_id,
      column_id,
      direction,
    },
  })
}
