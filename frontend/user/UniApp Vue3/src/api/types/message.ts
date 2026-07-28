import type { ListResponse, PaginationMeta } from './common';

export interface UserMessageRecord extends Record<string, unknown> {
  id?: string | number | null;
  title: string;
  content: string;
  isRead: boolean;
  is_read: number;
  createdAt?: string | null;
  created_at?: string | null;
  createdAtText?: string | null;
  created_at_text?: string | null;
}

export interface UserUnreadMessageSummary extends Record<string, unknown> {
  unreadCount: number;
  unread_count: number;
}

export type UserMessageListResponse = ListResponse<UserMessageRecord>;

export type { ListResponse, PaginationMeta };
