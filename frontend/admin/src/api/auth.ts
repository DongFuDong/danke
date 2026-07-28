import { http } from './http';
import type { AdminUser } from '../stores/auth';

export interface AdminLoginPayload {
  username: string;
  password: string;
}

export interface AdminLoginResponse {
  token: string;
  account?: {
    id?: number;
    username?: string;
    display_name?: string;
    displayName?: string;
  };
  role?: {
    code?: string;
    name?: string;
  };
  permission_summary?: {
    permissions?: string[];
    menu_permissions?: string[];
    page_permissions?: string[];
    action_permissions?: string[];
  };
  data_scope?: {
    level?: string;
    level_label?: string;
    franchisee_ids?: Array<number | string>;
    store_ids?: Array<number | string>;
  };
  user?: AdminUser;
}

export type CurrentAdminResponse = Omit<AdminLoginResponse, 'token'>;

export function login(payload: AdminLoginPayload) {
  return http.post<AdminLoginResponse>('/auth/login', payload);
}

export function getCurrentAdmin() {
  return http.get<CurrentAdminResponse>('/me');
}
