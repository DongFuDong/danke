import type { PaginationMeta } from './franchisee';

export interface AdminAccountFilter {
  page?: number;
  page_size?: number;
  keyword?: string;
  status?: string;
  role_code?: string;
}

export interface AdminAccountSummary {
  id: number;
  username: string;
  display_name: string;
  role_code: string;
  role_name: string;
  status: 'active' | 'disabled' | 'draft' | string;
  status_text: string;
  last_login_at?: string | null;
  password_changed_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface AdminAccountListResponse {
  items: AdminAccountSummary[];
  meta: PaginationMeta;
}

export interface AdminAccountUpsertPayload {
  username: string;
  display_name: string;
  password?: string;
  role_code?: string;
  status?: 'active' | 'disabled' | 'draft';
}

export interface AdminAccountStatusPayload {
  status: 'active' | 'disabled' | 'draft';
}

export interface AdminPasswordResetPayload {
  password: string;
}
