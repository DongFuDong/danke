import { http, type RequestOptions } from './http';

export interface MerchantCleaningTaskResource extends Record<string, unknown> {}

interface MerchantCleaningTaskListResponse {
  items: MerchantCleaningTaskResource[];
}

function normalizeListPayload(payload: unknown): MerchantCleaningTaskListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items)
    ? record.items
    : Array.isArray(record.list)
      ? record.list
      : Array.isArray(record.data)
        ? record.data
        : [];

  return {
    items: items as MerchantCleaningTaskResource[],
  };
}

export const cleaningApi = {
  listTasks(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/cleaning/tasks', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeListPayload(result));
  },

  getTaskDetail(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const taskId = String(payload.id ?? payload.room_id ?? payload.carport_id ?? '');
    return http
      .get<unknown>(`/cleaning/tasks/${encodeURIComponent(taskId)}`, {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeListPayload(result));
  },

  startTask(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const taskId = String(payload.id ?? payload.room_id ?? payload.carport_id ?? '');
    return http.post<Record<string, unknown>>(`/cleaning/tasks/${encodeURIComponent(taskId)}/start`, payload, options);
  },

  finishTask(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const taskId = String(payload.id ?? payload.room_id ?? payload.carport_id ?? '');
    return http.post<Record<string, unknown>>(`/cleaning/tasks/${encodeURIComponent(taskId)}/finish`, payload, options);
  },

  updateStatus(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const taskId = String(payload.id ?? payload.room_id ?? payload.carport_id ?? '');
    return http.post<Record<string, unknown>>(`/cleaning/tasks/${encodeURIComponent(taskId)}/finish`, payload, options);
  },

  turnDevice(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const taskId = String(payload.id ?? payload.room_id ?? payload.carport_id ?? '');
    return http.post<Record<string, unknown>>(`/cleaning/tasks/${encodeURIComponent(taskId)}/device-actions`, payload, options);
  },
};

export default cleaningApi;
