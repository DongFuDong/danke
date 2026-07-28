import { http } from '@/api/http';

export interface AdminRoomListFilter {
  store_id?: number | string;
  room_type_id?: number | string;
  current_state?: string;
  enabled_flag?: boolean | string;
}

export interface AdminRoomTypeItem {
  id: number;
  store_id: number;
  name: string;
  code?: string | null;
  business_type?: string | null;
  size_type?: string | null;
  description?: string | null;
  sort?: number;
  enabled_flag?: boolean;
  display_meta?: Record<string, unknown> | null;
}

export interface AdminRoomTagItem {
  id: number;
  code: string;
  name: string;
  tag_group: string;
  enabled_flag: boolean;
  sort?: number;
}

export interface AdminRoomState {
  status?: string | null;
  state_version?: number | null;
  current_order_id?: number | null;
  last_action?: string | null;
  last_changed_at?: string | null;
}

export interface AdminRoomImageItem {
  id?: number | null;
  room_id?: number;
  image_type: string;
  image_url: string;
  sort_order: number;
  is_primary: boolean;
  meta?: Record<string, unknown> | null;
}

export interface AdminRoomDeviceBindingItem {
  binding_id: number;
  device_id: number;
  binding_type: string;
  store_id?: number | null;
  room_id?: number | null;
  public_area_code?: string | null;
  bound_at?: string | null;
  metadata?: Record<string, unknown> | null;
  device_no: string;
  name: string;
  device_kind?: string | null;
  device_type?: string | null;
  device_type_code?: string | null;
  status?: string | null;
  online_status?: string | null;
}

export interface AdminRoomDeviceBindingSummary {
  room_id: number;
  total: number;
  online_count: number;
  offline_count: number;
  items: AdminRoomDeviceBindingItem[];
}

export interface AdminRoomFutureReservationSummary {
  source_table?: string | null;
  future_count: number;
  has_future_reservation: boolean;
  next_item?: Record<string, unknown> | null;
}

export interface AdminRoomInspectionItem {
  room_id: number;
  store_id: number;
  room_name: string;
  current_state: string;
  device_count: number;
  offline_device_count: number;
  issue_codes: string[];
  level: 'normal' | 'warning' | string;
}

export interface AdminRoomInspectionResponse {
  items: AdminRoomInspectionItem[];
  total: number;
  checked_at?: string | null;
  filters?: Record<string, unknown>;
}

export interface AdminRoomBindingCheckResponse {
  room_id: number;
  status: 'pass' | 'warning' | string;
  items: Array<{
    code: string;
    level: string;
    message: string;
  }>;
  checked_at?: string | null;
}

export interface AdminRoomListItem {
  id: number;
  store_id: number;
  room_type?: AdminRoomTypeItem | null;
  name: string;
  code: string;
  capacity?: number;
  status?: string | null;
  enabled_flag: boolean;
  sort?: number;
  current_state?: AdminRoomState | null;
}

export interface AdminRoomDetail extends AdminRoomListItem {
  legacy_carport_id?: number | null;
  display_meta?: Record<string, unknown> | null;
  decision_meta?: Record<string, unknown> | null;
  tags: AdminRoomTagItem[];
  images: AdminRoomImageItem[];
  future_reservation_summary: AdminRoomFutureReservationSummary;
  device_binding_summary: AdminRoomDeviceBindingSummary;
  space_summary?: Record<string, unknown> | null;
  inspection_summary: AdminRoomInspectionResponse;
  recent_state_logs: Array<Record<string, unknown>>;
}

export interface AdminRoomListResponse {
  items: AdminRoomListItem[];
  total: number;
  filters?: Record<string, unknown>;
}

export interface AdminRoomUpsertPayload {
  id?: number;
  store_id: number;
  room_type_id: number;
  name: string;
  code: string;
  capacity?: number;
  status?: string;
  sort?: number;
  enabled_flag?: boolean;
  legacy_carport_id?: number | null;
  display_meta?: Record<string, unknown> | null;
  decision_meta?: Record<string, unknown> | null;
  tag_ids?: number[];
}

function normalizeRoomList(payload: unknown): AdminRoomListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], total: 0 };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as AdminRoomListItem[]) : [],
    total: typeof record.total === 'number' ? record.total : 0,
    filters: typeof record.filters === 'object' && record.filters !== null
      ? (record.filters as Record<string, unknown>)
      : undefined,
  };
}

function roomPath(roomId: number | string, suffix = ''): string {
  const base = `/rooms/${encodeURIComponent(String(roomId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminRoomApi = {
  list(params: AdminRoomListFilter = {}) {
    return http
      .get<unknown>('/rooms', {
        params,
      })
      .then(normalizeRoomList);
  },

  detail(roomId: number | string) {
    return http.get<AdminRoomDetail>(roomPath(roomId));
  },

  create(payload: AdminRoomUpsertPayload) {
    return http.post<AdminRoomDetail>('/rooms', payload);
  },

  update(roomId: number | string, payload: AdminRoomUpsertPayload) {
    return http.put<AdminRoomDetail>(roomPath(roomId), payload);
  },

  roomTypes(params: { store_id?: number | string } = {}) {
    return http.get<{ items: AdminRoomTypeItem[]; total: number }>('/rooms/room-types', { params });
  },

  tags(params: { tag_group?: string } = {}) {
    return http.get<{ items: AdminRoomTagItem[]; total: number }>('/rooms/tags', { params });
  },

  updateImages(roomId: number | string, images: AdminRoomImageItem[]) {
    return http.put<AdminRoomImageItem[]>(roomPath(roomId, 'images'), { images });
  },

  deviceBindings(roomId: number | string) {
    return http.get<AdminRoomDeviceBindingSummary>(roomPath(roomId, 'device-bindings'));
  },

  bindDevice(roomId: number | string, payload: { device_id: number; metadata?: Record<string, unknown> }) {
    return http.post<AdminRoomDeviceBindingSummary>(roomPath(roomId, 'device-bindings'), payload);
  },

  unbindDevice(roomId: number | string, deviceId: number | string) {
    return http.delete<AdminRoomDeviceBindingSummary>(`${roomPath(roomId, 'device-bindings')}/${encodeURIComponent(String(deviceId))}`);
  },

  bindingCheck(roomId: number | string) {
    return http.post<AdminRoomBindingCheckResponse>(roomPath(roomId, 'binding-check'));
  },

  inspection(params: { store_id?: number | string; room_id?: number | string } = {}) {
    return http.get<AdminRoomInspectionResponse>('/rooms/inspection', { params });
  },
};

export default adminRoomApi;
