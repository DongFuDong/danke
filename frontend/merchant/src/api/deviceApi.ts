import { http, type QueryParams, type RequestOptions } from './http';

export interface MerchantDeviceListItem extends Record<string, unknown> {}
export interface MerchantDeviceStatusItem extends Record<string, unknown> {}
export interface MerchantMonitorPlayResource extends Record<string, unknown> {}
export interface MerchantProjectorCommandPayload extends Record<string, unknown> {}
export interface MerchantDeviceEditPayload extends Record<string, unknown> {}

interface MerchantDeviceListResponse<T extends Record<string, unknown>> {
  items: T[];
  meta: Record<string, unknown>;
}

function toQueryParams(query: Record<string, unknown>): QueryParams {
  return query as QueryParams;
}

function normalizeListPayload<T extends Record<string, unknown>>(payload: unknown): MerchantDeviceListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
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
    items: items as T[],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as Record<string, unknown>) : {},
  };
}

function normalizeEnvelope<T extends Record<string, unknown>>(payload: unknown): T {
  if (typeof payload !== 'object' || payload === null) {
    return {} as T;
  }

  return payload as T;
}

export const deviceApi = {
  listDevices(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const storeId = String(query.store_id || options.storeId || '');
    return http
      .get<unknown>(`/devices/stores/${encodeURIComponent(storeId)}`, {
        ...options,
        query: toQueryParams(query),
      })
      .then((payload) => normalizeListPayload<MerchantDeviceListItem>(payload));
  },

  listStoreDevices(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const storeId = String(query.store_id || options.storeId || '');
    return http
      .get<unknown>(`/devices/stores/${encodeURIComponent(storeId)}`, {
        ...options,
        query: toQueryParams(query),
      })
      .then((payload) => normalizeListPayload<MerchantDeviceListItem>(payload));
  },

  getPublicDeviceTypes(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http.get<Record<string, unknown>>('/devices/public-types', {
      ...options,
      query: {
        ...(query as QueryParams),
        ...(options.query || {}),
      },
    });
  },

  getPublicDeviceDetail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const deviceId = String(query.id || '');
    return http
      .get<unknown>(`/devices/${encodeURIComponent(deviceId)}/detail`, {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>(payload));
  },

  savePublicDevice(payload: MerchantDeviceEditPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/public/save', payload, options);
  },

  getAccessDeviceDetail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const deviceId = String(query.id || '');
    return http
      .get<unknown>(`/devices/${encodeURIComponent(deviceId)}/detail`, {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>(payload));
  },

  saveAccessDevice(payload: MerchantDeviceEditPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/access/save', payload, options);
  },

  getVideoDeviceDetail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const deviceId = String(query.id || '');
    return http
      .get<unknown>(`/devices/${encodeURIComponent(deviceId)}/detail`, {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>(payload));
  },

  saveVideoDevice(payload: MerchantDeviceEditPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/video/save', payload, options);
  },

  getMonitorEditDetail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const deviceId = String(query.id || '');
    return http
      .get<unknown>(`/devices/${encodeURIComponent(deviceId)}/detail`, {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>(payload));
  },

  saveMonitor(payload: MerchantDeviceEditPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/monitor/save', payload, options);
  },

  getMonitorPlayUrl(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .post<unknown>('/devices/monitor/play-url', payload, {
        ...options,
        headers: {
          'Content-Type': 'application/json',
          ...(options.headers || {}),
        },
      })
      .then((result) => normalizeEnvelope<MerchantMonitorPlayResource>(result));
  },

  getMonitorStreamToken(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http.get<Record<string, unknown>>('/devices/monitor/stream-token', {
      ...options,
      query: {
        ...(query as QueryParams),
        ...(options.query || {}),
      },
    });
  },

  getDeviceStatusByRoom(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    const roomId = String(query.carport_id || query.room_id || '');
    return http
      .get<unknown>(`/devices/rooms/${encodeURIComponent(roomId)}/status`, {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((payload) => normalizeListPayload<MerchantDeviceStatusItem>(payload));
  },

  getDevicesByRoom(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const roomId = String(payload.carport_id || payload.room_id || '');
    return http
      .get<unknown>(`/devices/rooms/${encodeURIComponent(roomId)}`, {
        ...options,
        query: {
          ...(payload as QueryParams),
          ...(options.query || {}),
        },
      })
      .then((result) => normalizeListPayload<MerchantDeviceStatusItem>(result));
  },

  turnDeviceByRoom(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/switch', payload, options);
  },

  turnDeviceByStore(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/switch', payload, options);
  },

  openDoor(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/open-door', payload, options);
  },

  rebootDoor(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/api/store/rebootDoor', payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false,
    });
  },

  turnDevice(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/devices/switch', payload, options);
  },

  sendProjectorCommand(payload: MerchantProjectorCommandPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/api/alliance/irCmdByCarport', payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false,
    });
  },

  getK500List(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/api/alliance/carportK500List', {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
        successCodes: [0, 200],
        unwrapData: false,
      })
      .then((payload) => normalizeListPayload<MerchantDeviceListItem>((payload as Record<string, unknown>).data ?? payload));
  },

  getK500Detail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/api/alliance/k500Detail', {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
        successCodes: [0, 200],
        unwrapData: false,
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>((payload as Record<string, unknown>).data ?? payload));
  },

  getK500DeviceDetail(query: Record<string, unknown> = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/api/alliance/k500DeviceDetail', {
        ...options,
        query: {
          ...(query as QueryParams),
          ...(options.query || {}),
        },
        successCodes: [0, 200],
        unwrapData: false,
      })
      .then((payload) => normalizeEnvelope<MerchantDeviceListItem>((payload as Record<string, unknown>).data ?? payload));
  },

  saveK500(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/api/alliance/k500Edit', payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false,
    });
  },

  saveK500Device(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/api/alliance/deviceEdit', payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false,
    });
  },
};

export default deviceApi;
