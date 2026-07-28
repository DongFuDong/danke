import { http, type RequestOptions } from './http';

export interface UserRoomDevice extends Record<string, unknown> {
  id: number | string;
  device_id?: number | string;
  name?: string | null;
  device_name?: string | null;
  device_no?: string | null;
  type?: string | null;
  type_name?: string | null;
  device_type_code?: string | null;
  status?: string | null;
  status_text?: string | null;
  room_id?: number | string | null;
  store_id?: number | string | null;
  category_code?: string | null;
  detail_text?: string | null;
}

export interface UserRoomDeviceListResponse {
  items: UserRoomDevice[];
  meta: Record<string, unknown>;
}

export interface UserDeviceSwitchPayload extends Record<string, unknown> {
  store_id?: string | number;
  room_id?: string | number;
  device_id?: string | number;
  turn?: 0 | 1;
}

function normalizeDeviceList(payload: unknown): UserRoomDeviceListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items) ? record.items : [];

  return {
    items: items as UserRoomDevice[],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as Record<string, unknown>) : {},
  };
}

export const deviceApi = {
  listRoomDevices(roomId: string | number, query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>(`/devices/rooms/${encodeURIComponent(String(roomId))}`, {
        ...options,
        query: {
          room_id: roomId,
          carport_id: roomId,
          store_id: query.store_id as string | number | undefined,
          ...query,
          ...options.query,
        },
      })
      .then(normalizeDeviceList);
  },

  switchDevice(payload: UserDeviceSwitchPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/switch', payload, options);
  },
};

export default deviceApi;
