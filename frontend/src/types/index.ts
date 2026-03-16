export interface User {
  id: number
  name: string
  email: string
  email_verified_at: string | null
  created_at: string
}

export interface FriendRequest {
  id: number
  sender: User
  created_at: string
}

export interface Friendship {
  id: number
  friend: User
  created_at: string
}

export interface Message {
  id: number
  sender_id: number
  recipient_id: number
  body: string
  created_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}
