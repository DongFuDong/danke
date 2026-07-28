import { http } from '@/api/http';

type UnknownRecord = Record<string, unknown>;

export interface AdminDeviceListFilter {
  store_id?: number | string;
  room_id?: number | string;
  device_type_code?: string;
  online_status?: string;
  status?: string;
}

export interface AdminDeviceBinding {
  id?: number | null;
  device_id?: number | null;
  binding_type?: string | null;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  public_area_code?: string | null;
  active_flag?: boolean | null;
  bound_at?: string | null;
  unbound_at?: string | null;
  metadata?: UnknownRecord | null;
}

export interface AdminDeviceProtocol {
  id?: number | null;
  protocol_no?: string | null;
  name?: string | null;
  protocol_type?: string | null;
  protocol_profile_code?: string | null;
  gateway_type_code?: string | null;
  enabled_flag?: boolean | null;
  config?: UnknownRecord | null;
  metadata?: UnknownRecord | null;
}

export interface AdminDeviceListItem {
  id: number;
  device_no: string;
  name: string;
  store_id?: number | null;
  store_name?: string | null;
  device_kind?: string | null;
  device_type?: string | null;
  device_type_code?: string | null;
  status?: string | null;
  online_status?: string | null;
  serial_no?: string | null;
  external_device_id?: string | null;
  gateway_id?: number | null;
  gateway_device_id?: number | null;
  current_room_id?: number | null;
  current_room_name?: string | null;
  current_binding?: AdminDeviceBinding | null;
  protocol?: AdminDeviceProtocol | null;
  metadata?: UnknownRecord | null;
}

export interface AdminDeviceLogItem {
  id?: number | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  order_id?: number | null;
  order_no?: string | null;
  alert_work_item_id?: number | null;
  media_record_id?: number | null;
  access_record_id?: number | null;
  log_type?: string | null;
  source_type?: string | null;
  source_id?: string | null;
  status_code?: string | null;
  message?: string | null;
  projection_key?: string | null;
  payload?: UnknownRecord | null;
  occurred_at?: string | null;
}

export interface AdminDeviceOperationLogItem {
  id?: number | null;
  operator_type?: string | null;
  operator_id?: number | null;
  operator_name?: string | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  command_no?: string | null;
  action_code?: string | null;
  target_type?: string | null;
  target_id?: number | null;
  status?: string | null;
  note?: string | null;
  payload_json?: UnknownRecord | null;
  occurred_at?: string | null;
}

export interface AdminDeviceAlertWorkbenchItem {
  id?: number | null;
  device_alert_id?: number | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  alert_code?: string | null;
  alert_level?: string | null;
  status?: string | null;
  summary?: string | null;
  assigned_to?: number | null;
  assigned_name?: string | null;
  ignored_reason?: string | null;
  closed_note?: string | null;
  resolved_at?: string | null;
  last_seen_at?: string | null;
  payload_json?: UnknownRecord | null;
}

export interface AdminDeviceMediaRecord {
  id?: number | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  log_id?: number | null;
  alert_work_item_id?: number | null;
  record_type?: string | null;
  record_url?: string | null;
  cover_url?: string | null;
  vendor_record_no?: string | null;
  start_at?: string | null;
  end_at?: string | null;
  metadata_json?: UnknownRecord | null;
}

export interface AdminDeviceAccessRecord {
  id?: number | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  order_id?: number | null;
  order_no?: string | null;
  result_code?: string | null;
  result_status?: string | null;
  person_name?: string | null;
  credential_type?: string | null;
  credential_value?: string | null;
  captured_media_id?: number | null;
  abnormal_reason?: string | null;
  payload_json?: UnknownRecord | null;
  occurred_at?: string | null;
}

export interface AdminDeviceStateLogItem {
  id?: number | null;
  device_id?: number | null;
  store_id?: number | null;
  room_id?: number | null;
  online_status?: string | null;
  source_type?: string | null;
  event_code?: string | null;
  message?: string | null;
  payload?: UnknownRecord | null;
  metadata?: UnknownRecord | null;
  occurred_at?: string | null;
}

export interface AdminDeviceListResponse {
  items: AdminDeviceListItem[];
  total: number;
  filters?: UnknownRecord;
}

export interface AdminDeviceDetailResponse {
  module?: string;
  surface?: string;
  device: AdminDeviceListItem & {
    bindings?: AdminDeviceBinding[];
    snapshot?: UnknownRecord | null;
  };
  recent_logs: AdminDeviceLogItem[];
  recent_status_logs: AdminDeviceStateLogItem[];
  recent_operation_logs: AdminDeviceOperationLogItem[];
  recent_access_records: AdminDeviceAccessRecord[];
  metrics?: UnknownRecord;
}

export interface AdminDeviceLogSearchResponse {
  items: AdminDeviceLogItem[];
  summary?: UnknownRecord;
}

export interface AdminDeviceAlertWorkbenchResponse {
  items: AdminDeviceAlertWorkbenchItem[];
  summary?: {
    total?: number;
    pending?: number;
    processing?: number;
    recovered?: number;
    ignored?: number;
  };
}

export interface AdminDeviceHealthDashboardResponse {
  scope?: UnknownRecord;
  summary?: {
    total_devices?: number;
    online_devices?: number;
    offline_devices?: number;
    open_alerts?: number;
    online_rate?: number;
  };
}

export interface AdminDeviceHealthReportResponse {
  generated_at?: string;
  filters?: UnknownRecord;
  hourly: UnknownRecord[];
  daily: UnknownRecord[];
}

export interface AdminDeviceLinkTimelineItem {
  kind?: string | null;
  occurred_at?: string | null;
  title?: string | null;
  message?: string | null;
  status?: string | null;
  payload?: UnknownRecord | null;
}

export interface AdminDeviceLinkDetailResponse {
  query?: UnknownRecord;
  command_no?: string | null;
  device_id?: number | null;
  logs: AdminDeviceLogSearchResponse;
  operation_logs: AdminDeviceOperationLogItem[];
  access_records: AdminDeviceAccessRecord[];
  alert_workbench: AdminDeviceAlertWorkbenchResponse;
  media_records: AdminDeviceMediaRecord[];
  timeline: AdminDeviceLinkTimelineItem[];
  summary?: UnknownRecord;
}

export interface AdminDeviceEvidenceResponse {
  stream?: UnknownRecord;
  media_records: AdminDeviceMediaRecord[];
  access_records: AdminDeviceAccessRecord[];
  snapshot?: AdminDeviceMediaRecord | null;
  playback?: AdminDeviceMediaRecord | null;
  highlight?: AdminDeviceMediaRecord | null;
  summary?: UnknownRecord;
}

function isRecord(value: unknown): value is UnknownRecord {
  return typeof value === 'object' && value !== null;
}

function asArray<T>(value: unknown): T[] {
  return Array.isArray(value) ? (value as T[]) : [];
}

function asRecord(value: unknown): UnknownRecord | undefined {
  return isRecord(value) ? value : undefined;
}

function normalizeDeviceListItem(item: unknown): AdminDeviceListItem {
  const record = asRecord(item) ?? {};
  const currentBindingRecord = asRecord(record.current_binding);

  return {
    id: Number(record.id ?? 0),
    device_no: String(record.device_no ?? ''),
    name: String(record.name ?? ''),
    store_id: typeof record.store_id === 'number' ? record.store_id : Number(record.store_id ?? 0) || null,
    store_name: typeof record.store_name === 'string' ? record.store_name : null,
    device_kind: typeof record.device_kind === 'string' ? record.device_kind : null,
    device_type: typeof record.device_type === 'string' ? record.device_type : null,
    device_type_code: typeof record.device_type_code === 'string' ? record.device_type_code : null,
    status: typeof record.status === 'string' ? record.status : null,
    online_status: typeof record.online_status === 'string' ? record.online_status : null,
    serial_no: typeof record.serial_no === 'string' ? record.serial_no : null,
    external_device_id: typeof record.external_device_id === 'string' ? record.external_device_id : null,
    gateway_id: typeof record.gateway_id === 'number' ? record.gateway_id : Number(record.gateway_id ?? 0) || null,
    gateway_device_id: typeof record.gateway_device_id === 'number' ? record.gateway_device_id : Number(record.gateway_device_id ?? 0) || null,
    current_room_id: typeof record.current_room_id === 'number' ? record.current_room_id : Number(record.current_room_id ?? 0) || null,
    current_room_name:
      typeof record.current_room_name === 'string'
        ? record.current_room_name
        : typeof currentBindingRecord?.room_name === 'string'
          ? currentBindingRecord.room_name
          : null,
    current_binding: currentBindingRecord as AdminDeviceBinding | null,
    protocol: asRecord(record.protocol) as AdminDeviceProtocol | null,
    metadata: asRecord(record.metadata) ?? null,
  };
}

function normalizeDeviceLogItem(item: unknown): AdminDeviceLogItem {
  return (asRecord(item) ?? {}) as AdminDeviceLogItem;
}

function normalizeOperationLogItem(item: unknown): AdminDeviceOperationLogItem {
  return (asRecord(item) ?? {}) as AdminDeviceOperationLogItem;
}

function normalizeAlertWorkbenchItem(item: unknown): AdminDeviceAlertWorkbenchItem {
  return (asRecord(item) ?? {}) as AdminDeviceAlertWorkbenchItem;
}

function normalizeMediaRecord(item: unknown): AdminDeviceMediaRecord {
  return (asRecord(item) ?? {}) as AdminDeviceMediaRecord;
}

function normalizeAccessRecord(item: unknown): AdminDeviceAccessRecord {
  return (asRecord(item) ?? {}) as AdminDeviceAccessRecord;
}

function normalizeStateLogItem(item: unknown): AdminDeviceStateLogItem {
  return (asRecord(item) ?? {}) as AdminDeviceStateLogItem;
}

function normalizeDeviceList(payload: unknown): AdminDeviceListResponse {
  const record = asRecord(payload) ?? {};

  return {
    items: asArray(record.items).map(normalizeDeviceListItem),
    total: typeof record.total === 'number' ? record.total : asArray(record.items).length,
    filters: asRecord(record.filters),
  };
}

function normalizeDeviceDetail(payload: unknown): AdminDeviceDetailResponse {
  const record = asRecord(payload) ?? {};
  const deviceRecord = asRecord(record.device) ?? {};
  const normalizedDevice = normalizeDeviceListItem(deviceRecord);

  return {
    module: typeof record.module === 'string' ? record.module : undefined,
    surface: typeof record.surface === 'string' ? record.surface : undefined,
    device: {
      ...normalizedDevice,
      bindings: asArray(deviceRecord.bindings).map((item) => (asRecord(item) ?? {}) as AdminDeviceBinding),
      snapshot: asRecord(deviceRecord.snapshot) ?? null,
    },
    recent_logs: asArray(record.recent_logs).map(normalizeDeviceLogItem),
    recent_status_logs: asArray(record.recent_status_logs).map(normalizeStateLogItem),
    recent_operation_logs: asArray(record.recent_operation_logs).map(normalizeOperationLogItem),
    recent_access_records: asArray(record.recent_access_records).map(normalizeAccessRecord),
    metrics: asRecord(record.metrics),
  };
}

function normalizeDeviceLogSearch(payload: unknown): AdminDeviceLogSearchResponse {
  const record = asRecord(payload) ?? {};

  return {
    items: asArray(record.items).map(normalizeDeviceLogItem),
    summary: asRecord(record.summary),
  };
}

function normalizeAlertWorkbench(payload: unknown): AdminDeviceAlertWorkbenchResponse {
  const record = asRecord(payload) ?? {};

  return {
    items: asArray(record.items).map(normalizeAlertWorkbenchItem),
    summary: asRecord(record.summary) as AdminDeviceAlertWorkbenchResponse['summary'],
  };
}

function normalizeHealthDashboard(payload: unknown): AdminDeviceHealthDashboardResponse {
  const record = asRecord(payload) ?? {};
  return {
    scope: asRecord(record.scope),
    summary: asRecord(record.summary) as AdminDeviceHealthDashboardResponse['summary'],
  };
}

function normalizeHealthReports(payload: unknown): AdminDeviceHealthReportResponse {
  const record = asRecord(payload) ?? {};
  return {
    generated_at: typeof record.generated_at === 'string' ? record.generated_at : undefined,
    filters: asRecord(record.filters),
    hourly: asArray<UnknownRecord>(record.hourly),
    daily: asArray<UnknownRecord>(record.daily),
  };
}

function normalizeLinkDetail(payload: unknown): AdminDeviceLinkDetailResponse {
  const record = asRecord(payload) ?? {};
  return {
    query: asRecord(record.query),
    command_no: typeof record.command_no === 'string' ? record.command_no : null,
    device_id: typeof record.device_id === 'number' ? record.device_id : Number(record.device_id ?? 0) || null,
    logs: normalizeDeviceLogSearch(record.logs),
    operation_logs: asArray(record.operation_logs).map(normalizeOperationLogItem),
    access_records: asArray(record.access_records).map(normalizeAccessRecord),
    alert_workbench: normalizeAlertWorkbench(record.alert_workbench),
    media_records: asArray(record.media_records).map(normalizeMediaRecord),
    timeline: asArray(record.timeline).map((item) => (asRecord(item) ?? {}) as AdminDeviceLinkTimelineItem),
    summary: asRecord(record.summary),
  };
}

function normalizeEvidence(payload: unknown): AdminDeviceEvidenceResponse {
  const record = asRecord(payload) ?? {};
  return {
    stream: asRecord(record.stream),
    media_records: asArray(record.media_records).map(normalizeMediaRecord),
    access_records: asArray(record.access_records).map(normalizeAccessRecord),
    snapshot: asRecord(record.snapshot) as AdminDeviceMediaRecord | null,
    playback: asRecord(record.playback) as AdminDeviceMediaRecord | null,
    highlight: asRecord(record.highlight) as AdminDeviceMediaRecord | null,
    summary: asRecord(record.summary),
  };
}

export const adminDeviceApi = {
  list(params: AdminDeviceListFilter = {}) {
    return http.get<unknown>('/devices', { params }).then(normalizeDeviceList);
  },

  detail(deviceId: number | string) {
    return http.get<unknown>(`/devices/${encodeURIComponent(String(deviceId))}`).then(normalizeDeviceDetail);
  },

  logs(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/logs', { params }).then(normalizeDeviceLogSearch);
  },

  alertWorkbench(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/alerts/workbench', { params }).then(normalizeAlertWorkbench);
  },

  claimAlert(workItemId: number | string, payload: Record<string, unknown>) {
    return http.post<AdminDeviceAlertWorkbenchItem>(`/devices/alerts/${encodeURIComponent(String(workItemId))}/claim`, payload);
  },

  ignoreAlert(workItemId: number | string, payload: Record<string, unknown>) {
    return http.post<AdminDeviceAlertWorkbenchItem>(`/devices/alerts/${encodeURIComponent(String(workItemId))}/ignore`, payload);
  },

  closeAlert(workItemId: number | string, payload: Record<string, unknown>) {
    return http.post<AdminDeviceAlertWorkbenchItem>(`/devices/alerts/${encodeURIComponent(String(workItemId))}/close`, payload);
  },

  healthDashboard(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/health-dashboard', { params }).then(normalizeHealthDashboard);
  },

  healthReports(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/health-reports', { params }).then(normalizeHealthReports);
  },

  linkDetail(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/link-detail', { params }).then(normalizeLinkDetail);
  },

  evidence(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/devices/evidence', { params }).then(normalizeEvidence);
  },

  operationLogs(params: Record<string, unknown> = {}) {
    return http.get<unknown[]>('/devices/operation-logs', { params }).then((items) => asArray(items).map(normalizeOperationLogItem));
  },

  accessRecords(params: Record<string, unknown> = {}) {
    return http.get<unknown[]>('/devices/access-records', { params }).then((items) => asArray(items).map(normalizeAccessRecord));
  },

  retryCommand(commandNo: string, payload: Record<string, unknown>) {
    return http.post<UnknownRecord>(`/devices/commands/${encodeURIComponent(commandNo)}/retry`, payload);
  },

  refreshState(deviceId: number | string, payload: Record<string, unknown>) {
    return http.post<UnknownRecord>(`/devices/${encodeURIComponent(String(deviceId))}/state-refresh`, payload);
  },

  openMonitorStream(payload: Record<string, unknown>) {
    return http.post<UnknownRecord>('/devices/monitor/open-stream', payload);
  },

  openMonitorPlayback(payload: Record<string, unknown>) {
    return http.post<UnknownRecord>('/devices/monitor/open-playback', payload);
  },

  captureSnapshot(payload: Record<string, unknown>) {
    return http.post<UnknownRecord>('/devices/monitor/snapshot', payload);
  },

  createHighlight(payload: Record<string, unknown>) {
    return http.post<UnknownRecord>('/devices/monitor/highlights', payload);
  },
};

export default adminDeviceApi;
