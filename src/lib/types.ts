export type BookStatus = 'nhap' | 'cho_duyet' | 'da_duyet' | 'da_xuat_ban'
export type QuestionStatus = 'nhap' | 'cho_duyet' | 'da_duyet'
export type SourceType = 'nguon' | 'hop_nhat'
export type MediaType = 'image' | 'video' | 'audio'
export type UserRole = 'admin' | 'bien_tap' | 'kiem_duyet'

export interface Profile {
  id: string
  full_name: string
  role: UserRole
  created_at: string
}

export interface Grade {
  id: number
  name: string
}

export interface Topic {
  id: string
  title: string
  slug: string
  description: string | null
}

export interface Book {
  id: string
  title: string
  source_type: SourceType
  source_ref: string | null
  grade_id: number | null
  topic_id: string | null
  cover_image: string | null
  description: string | null
  status: BookStatus
  created_by: string | null
  created_at: string
  updated_at: string
  grades?: Grade
  topics?: Topic
  page_count?: number
}

export interface PageBlock {
  type: 'paragraph' | 'heading' | 'callout' | 'image' | 'quote' | 'list'
  text?: string
  level?: number
  url?: string
  caption?: string
  items?: string[]
}

export interface BookPage {
  id: string
  book_id: string
  page_no: number
  title: string | null
  content: PageBlock[] | null
  status: BookStatus
  needs_review: boolean
}

export interface MediaItem {
  id: string
  book_id: string | null
  page_id: string | null
  type: MediaType
  url: string
  caption: string | null
  source: string | null
  is_original: boolean
  created_at: string
}

export interface Place {
  id: string
  name: string
  lat: number
  lng: number
  address: string | null
  aliases: string | null
  verified: boolean
  description: string | null
}

export interface Question {
  id: string
  book_id: string | null
  page_id: string | null
  question: string
  answer: string
  explanation: string | null
  source: string | null
  status: QuestionStatus
  created_at: string
  books?: Pick<Book, 'id' | 'title'>
}

export interface HomeSection {
  id: string
  type: string
  title: string | null
  subtitle: string | null
  body: Record<string, unknown> | null
  image: string | null
  video_url: string | null
  link_url: string | null
  link_text: string | null
  sort_no: number
  visible: boolean
}

export interface AuditLogEntry {
  id: string
  user_id: string | null
  action: string
  entity: string
  entity_id: string | null
  detail: string | null
  created_at: string
  profiles?: Pick<Profile, 'full_name'> | Pick<Profile, 'full_name'>[] | null
}

export interface BookVersion {
  id: string
  book_id: string
  snapshot: Record<string, unknown>
  note: string | null
  created_by: string | null
  created_at: string
}

export const STATUS_LABELS: Record<string, string> = {
  nhap: 'Nháp',
  cho_duyet: 'Chờ duyệt',
  da_duyet: 'Đã duyệt',
  da_xuat_ban: 'Đã xuất bản',
}

export const ROLE_LABELS: Record<UserRole, string> = {
  admin: 'Quản trị',
  bien_tap: 'Biên tập',
  kiem_duyet: 'Kiểm duyệt',
}
