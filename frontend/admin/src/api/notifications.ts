import { http } from '@/api/http';

type UnknownRecord = Record<string, unknown>;

export interface AdminWechatNotificationLogItem {
  id: number;
  scene_code: string;
  recipient_type: string;
  recipient_ref_id?: number | null;
  member_id?: number | null;
  merchant_user_id?: number | null;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  recipient_openid?: string | null;
  recipient_unionid?: string | null;
  order_no?: string | null;
  reservation_no?: string | null;
  business_key?: string | null;
  template_id?: string | null;
  idempotency_key: string;
  status: string;
  skip_reason?: string | null;
  request_payload?: UnknownRecord | null;
  response_payload?: UnknownRecord | null;
  sent_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  member_nickname?: string | null;
  member_mobile?: string | null;
  merchant_user_name?: string | null;
}

export interface AdminWechatNotificationLogResponse {
  items: AdminWechatNotificationLogItem[];
  summary: {
    total?: number;
    sent_total?: number;
    failed_total?: number;
    skipped_total?: number;
    pending_total?: number;
  };
  meta: {
    page?: number;
    page_size?: number;
    total?: number;
  };
}

export interface AdminWechatNotificationLogFilter {
  page?: number;
  page_size?: number;
  scene_code?: string;
  status?: string;
  recipient_type?: string;
  order_no?: string;
  reservation_no?: string;
  skip_reason?: string;
  store_id?: number | string;
  member_mobile?: string;
  date_from?: string;
  date_to?: string;
}

export const adminNotificationApi = {
  logs(params: AdminWechatNotificationLogFilter) {
    return http.get<AdminWechatNotificationLogResponse>('/notifications/wechat-logs', { params });
  },
};

export default adminNotificationApi;
