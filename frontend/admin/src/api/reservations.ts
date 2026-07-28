import { http } from '@/api/http';

export interface AdminReservationFilter {
  page?: number;
  page_size?: number;
  store_id?: number | string;
  room_id?: number | string;
  status?: string;
  keyword?: string;
  date_from?: string;
  date_to?: string;
}

export interface AdminReservationSummary {
  id: number;
  reservation_no: string;
  member_id?: number | null;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  origin_room_id?: number | null;
  status: string;
  status_text?: string | null;
  order_type?: string | null;
  pay_type?: string | null;
  start_at?: string | null;
  end_at?: string | null;
  original_end_at?: string | null;
  paid_at?: string | null;
  converted_at?: string | null;
  price_snapshot?: Record<string, unknown> | null;
  payment_snapshot?: Record<string, unknown> | null;
  active_price_rule_snapshot?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
  created_at?: string | null;
  updated_at?: string | null;
  future_marker?: {
    is_future_reservation: boolean;
    source?: string | null;
  } | null;
}

export interface AdminReservationListResponse {
  items: AdminReservationSummary[];
  meta: {
    total?: number;
    page?: number;
    page_size?: number;
  };
  summary?: Record<string, number>;
  supported_filters?: Array<{ key: string; label: string }>;
  scope_guard?: Record<string, unknown>;
  blocked_reason?: string | null;
}

export interface AdminReservationSlotItem {
  id: number;
  room_id?: number | null;
  status: string;
  start_at?: string | null;
  end_at?: string | null;
  duration_seconds?: number | null;
  amount_snapshot?: Record<string, unknown> | null;
  meta?: Record<string, unknown> | null;
}

export interface AdminReservationTimelineItem {
  type: string;
  title: string;
  occurred_at?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface AdminReservationOccupancySource {
  source: string;
  status: string;
  room_id?: number | null;
  start_at?: string | null;
  end_at?: string | null;
  meta?: Record<string, unknown> | null;
}

export interface AdminReservationDetailResponse {
  detail: AdminReservationSummary;
  slots: AdminReservationSlotItem[];
  event_logs: AdminReservationTimelineItem[];
  payment_refund_logs: Array<Record<string, unknown>>;
  reschedule_records: Array<Record<string, unknown>>;
  device_command_records: Array<Record<string, unknown>>;
  occupancy_sources: AdminReservationOccupancySource[];
  scope_guard?: Record<string, unknown>;
  concept_note?: string | null;
}

export interface AdminReservationRule {
  id?: number;
  store_id?: number | null;
  room_id?: number | null;
  rule_key: string;
  rule_scope?: 'platform' | 'store' | 'room' | string;
  rule_value?: unknown;
  enabled_flag?: boolean;
  effective_start_at?: string | null;
  effective_end_at?: string | null;
  source?: string | null;
  meta?: Record<string, unknown> | null;
  updated_at?: string | null;
}

export interface AdminReservationRulesResponse {
  items: AdminReservationRule[];
  total: number;
  filters?: Record<string, unknown>;
  supported_rule_keys?: string[];
  rule_groups?: Record<string, string[]>;
  blocked_reason?: string | null;
}

export interface AdminReservationAvailabilityProbePayload {
  store_id: number;
  room_id: number;
  start_at: string;
  end_at: string;
}

export interface AdminReservationAvailabilityProbeResponse {
  status: 'available' | 'blocked' | string;
  available: boolean;
  store_id: number;
  room_id: number;
  start_at: string;
  end_at: string;
  unavailable_reason?: string | null;
  conflict_rules?: Record<string, boolean>;
  blocking_sources?: AdminReservationOccupancySource[];
  room_state?: string | null;
  future_reservation_is_not_room_state?: boolean;
  concept_note?: string | null;
  rule_snapshot?: Record<string, unknown>;
  availability?: Record<string, unknown>;
  checked_at?: string | null;
}

export interface AdminReservationAvailabilityAlert {
  code: string;
  level: 'critical' | 'warning' | string;
  title: string;
  room_id?: number | null;
  store_id?: number | null;
  reservation_no?: string | null;
  source_no?: string | null;
  lock_no?: string | null;
  state?: string | null;
  time_range?: [string, string] | string[] | null;
  suggestion?: string | null;
}

export interface AdminReservationAvailabilityAlertsResponse {
  items: AdminReservationAvailabilityAlert[];
  total: number;
  summary?: {
    critical?: number;
    warning?: number;
  };
  filters?: Record<string, unknown>;
  checked_at?: string | null;
  watch_items?: string[];
}

export interface AdminReservationActionResponse {
  action: string;
  status: string;
  reservation_no: string;
  message?: string | null;
  released_occupancy?: boolean;
}

function normalizeListPayload(payload: unknown): AdminReservationListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], meta: {} };
  }

  const record = payload as Record<string, unknown>;
  return {
    items: Array.isArray(record.items) ? (record.items as AdminReservationSummary[]) : [],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as AdminReservationListResponse['meta']) : {},
    summary: typeof record.summary === 'object' && record.summary !== null ? (record.summary as Record<string, number>) : undefined,
    supported_filters: Array.isArray(record.supported_filters) ? (record.supported_filters as Array<{ key: string; label: string }>) : undefined,
    scope_guard: typeof record.scope_guard === 'object' && record.scope_guard !== null ? (record.scope_guard as Record<string, unknown>) : undefined,
    blocked_reason: typeof record.blocked_reason === 'string' ? record.blocked_reason : null,
  };
}

export const adminReservationApi = {
  list(params: AdminReservationFilter = {}) {
    return http.get<unknown>('/reservations', { params }).then(normalizeListPayload);
  },

  stats(params: Record<string, unknown> = {}) {
    return http.get<Record<string, unknown>>('/reservations/stats', { params });
  },

  detail(reservationNo: string) {
    return http.get<AdminReservationDetailResponse>(`/reservations/${encodeURIComponent(reservationNo)}`);
  },

  transferLogs(params: Record<string, unknown> = {}) {
    return http.get<{ items: Array<Record<string, unknown>>; total: number }>('/reservations/transfer-logs', { params });
  },

  refundStatus(reservationNo: string) {
    return http.get<Record<string, unknown>>(`/reservations/${encodeURIComponent(reservationNo)}/refund-status`);
  },

  cancel(reservationNo: string, payload: { reason?: string; operator?: string } = {}) {
    return http.post<AdminReservationActionResponse>(`/reservations/${encodeURIComponent(reservationNo)}/cancel`, payload);
  },

  rescheduleRecords(reservationNo: string) {
    return http.get<{ reservation_no: string; items: Array<Record<string, unknown>> }>(`/reservations/${encodeURIComponent(reservationNo)}/reschedule-records`);
  },

  deviceCommandRecords(reservationNo: string) {
    return http.get<{ reservation_no: string; items: Array<Record<string, unknown>> }>(`/reservations/${encodeURIComponent(reservationNo)}/device-command-records`);
  },

  rules(params: Record<string, unknown> = {}) {
    return http.get<AdminReservationRulesResponse>('/reservations/availability/rules', { params });
  },

  createRule(payload: AdminReservationRule) {
    return http.post<AdminReservationRule>('/reservations/availability/rules', payload);
  },

  updateRule(ruleId: number | string, payload: AdminReservationRule) {
    return http.put<AdminReservationRule>(`/reservations/availability/rules/${encodeURIComponent(String(ruleId))}`, payload);
  },

  probeAvailability(payload: AdminReservationAvailabilityProbePayload) {
    return http.post<AdminReservationAvailabilityProbeResponse>('/reservations/availability/probe', payload);
  },

  availabilityAlerts(params: Record<string, unknown> = {}) {
    return http.get<AdminReservationAvailabilityAlertsResponse>('/reservations/availability/alerts', { params });
  },
};

export default adminReservationApi;
