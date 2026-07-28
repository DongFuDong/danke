export interface AdminUserMemberListFilter {
  page?: number;
  page_size?: number;
  keyword?: string;
  status?: string;
  member_status?: string;
  store_id?: number | string;
}

export interface AdminUserMemberListItem {
  id: number;
  name: string;
  mobile?: string | null;
  nickname?: string | null;
  real_name?: string | null;
  avatar_url?: string | null;
  status: string;
  status_text: string;
  legacy_member_id?: number | null;
  member_level_name?: string | null;
  member_status?: string | null;
  paid_amount_total: string;
  order_count_total: number;
  available_points: number;
  time_long_total: number;
}

export interface AdminStoreMemberProfile {
  store_id: number;
  store_name?: string | null;
  nick_name?: string | null;
  admin_remark?: string | null;
  last_service_note?: string | null;
  meta?: Record<string, unknown> | null;
  updated_at?: string | null;
}

export interface AdminMemberAccessRestriction {
  id: number;
  store_id?: number | null;
  store_name?: string | null;
  restriction_type: string;
  status: string;
  reason?: string | null;
  operator_id?: number | null;
  starts_at?: string | null;
  ends_at?: string | null;
  meta?: Record<string, unknown> | null;
  updated_at?: string | null;
}

export interface AdminUserMemberDetailResponse {
  basic_info: {
    id: number;
    name: string;
    mobile?: string | null;
    nickname?: string | null;
    real_name?: string | null;
    avatar_url?: string | null;
    openid?: string | null;
    unionid?: string | null;
    legacy_member_id?: number | null;
    legacy_store_id?: number | null;
    legacy_franchisee_id?: number | null;
    status: string;
    status_text: string;
    created_at?: string | null;
    updated_at?: string | null;
    profile_meta?: Record<string, unknown> | null;
  };
  member_profile: {
    member_profile_id?: number | null;
    member_level_id?: number | null;
    member_level_name?: string | null;
    member_status?: string | null;
    paid_amount_total: string;
    order_count_total: number;
    available_points: number;
    time_long_total: number;
    meta?: Record<string, unknown> | null;
  };
  wallet_summary: Record<string, string | number>;
  points_summary: Record<string, string | number>;
  benefit_summary: Record<string, string | number>;
  order_summary: Record<string, string | number>;
  recent_orders: Array<Record<string, unknown>>;
  wallet_transactions: Array<Record<string, unknown>>;
  points_transactions: Array<Record<string, unknown>>;
  benefit_usage_logs: Array<Record<string, unknown>>;
  store_profiles: AdminStoreMemberProfile[];
  access_restrictions: AdminMemberAccessRestriction[];
  adjustment_entries: Array<Record<string, unknown>>;
}

export interface AdminUserListResponse {
  items: AdminUserMemberListItem[];
  meta: {
    page?: number;
    page_size?: number;
    total?: number;
    page_count?: number;
  };
}
