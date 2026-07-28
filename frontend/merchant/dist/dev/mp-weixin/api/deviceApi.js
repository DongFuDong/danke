"use strict";
const api_http = require("./http.js");
function normalizeListPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const items = Array.isArray(record.items) ? record.items : Array.isArray(record.list) ? record.list : Array.isArray(record.data) ? record.data : [];
  return {
    items,
    meta: typeof record.meta === "object" && record.meta !== null ? record.meta : {}
  };
}
function normalizeEnvelope(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {};
  }
  return payload;
}
const deviceApi = {
  listDevices(query = {}, options = {}) {
    const storeId = String(query.store_id || options.storeId || "");
    return api_http.http.get(`/devices/stores/${encodeURIComponent(storeId)}`, {
      ...options,
      query
    }).then((payload) => normalizeListPayload(payload));
  },
  listStoreDevices(query = {}, options = {}) {
    const storeId = String(query.store_id || options.storeId || "");
    return api_http.http.get(`/devices/stores/${encodeURIComponent(storeId)}`, {
      ...options,
      query
    }).then((payload) => normalizeListPayload(payload));
  },
  getPublicDeviceTypes(query = {}, options = {}) {
    return api_http.http.get("/devices/public-types", {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    });
  },
  getPublicDeviceDetail(query = {}, options = {}) {
    const deviceId = String(query.id || "");
    return api_http.http.get(`/devices/${encodeURIComponent(deviceId)}/detail`, {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    }).then((payload) => normalizeEnvelope(payload));
  },
  savePublicDevice(payload, options = {}) {
    return api_http.http.post("/devices/public/save", payload, options);
  },
  getAccessDeviceDetail(query = {}, options = {}) {
    const deviceId = String(query.id || "");
    return api_http.http.get(`/devices/${encodeURIComponent(deviceId)}/detail`, {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    }).then((payload) => normalizeEnvelope(payload));
  },
  saveAccessDevice(payload, options = {}) {
    return api_http.http.post("/devices/access/save", payload, options);
  },
  getVideoDeviceDetail(query = {}, options = {}) {
    const deviceId = String(query.id || "");
    return api_http.http.get(`/devices/${encodeURIComponent(deviceId)}/detail`, {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    }).then((payload) => normalizeEnvelope(payload));
  },
  saveVideoDevice(payload, options = {}) {
    return api_http.http.post("/devices/video/save", payload, options);
  },
  getMonitorEditDetail(query = {}, options = {}) {
    const deviceId = String(query.id || "");
    return api_http.http.get(`/devices/${encodeURIComponent(deviceId)}/detail`, {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    }).then((payload) => normalizeEnvelope(payload));
  },
  saveMonitor(payload, options = {}) {
    return api_http.http.post("/devices/monitor/save", payload, options);
  },
  getMonitorPlayUrl(payload, options = {}) {
    return api_http.http.post("/devices/monitor/play-url", payload, {
      ...options,
      headers: {
        "Content-Type": "application/json",
        ...options.headers || {}
      }
    }).then((result) => normalizeEnvelope(result));
  },
  getMonitorStreamToken(query = {}, options = {}) {
    return api_http.http.get("/devices/monitor/stream-token", {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    });
  },
  getDeviceStatusByRoom(query = {}, options = {}) {
    const roomId = String(query.carport_id || query.room_id || "");
    return api_http.http.get(`/devices/rooms/${encodeURIComponent(roomId)}/status`, {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      }
    }).then((payload) => normalizeListPayload(payload));
  },
  getDevicesByRoom(payload, options = {}) {
    const roomId = String(payload.carport_id || payload.room_id || "");
    return api_http.http.get(`/devices/rooms/${encodeURIComponent(roomId)}`, {
      ...options,
      query: {
        ...payload,
        ...options.query || {}
      }
    }).then((result) => normalizeListPayload(result));
  },
  turnDeviceByRoom(payload, options = {}) {
    return api_http.http.post("/devices/switch", payload, options);
  },
  turnDeviceByStore(payload, options = {}) {
    return api_http.http.post("/devices/switch", payload, options);
  },
  openDoor(payload, options = {}) {
    return api_http.http.post("/devices/open-door", payload, options);
  },
  rebootDoor(payload, options = {}) {
    return api_http.http.post("/api/store/rebootDoor", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  turnDevice(payload, options = {}) {
    return api_http.http.post("/devices/switch", payload, options);
  },
  sendProjectorCommand(payload, options = {}) {
    return api_http.http.post("/api/alliance/irCmdByCarport", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  getK500List(query = {}, options = {}) {
    return api_http.http.get("/api/alliance/carportK500List", {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      },
      successCodes: [0, 200],
      unwrapData: false
    }).then((payload) => normalizeListPayload(payload.data ?? payload));
  },
  getK500Detail(query = {}, options = {}) {
    return api_http.http.get("/api/alliance/k500Detail", {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      },
      successCodes: [0, 200],
      unwrapData: false
    }).then((payload) => normalizeEnvelope(payload.data ?? payload));
  },
  getK500DeviceDetail(query = {}, options = {}) {
    return api_http.http.get("/api/alliance/k500DeviceDetail", {
      ...options,
      query: {
        ...query,
        ...options.query || {}
      },
      successCodes: [0, 200],
      unwrapData: false
    }).then((payload) => normalizeEnvelope(payload.data ?? payload));
  },
  saveK500(payload, options = {}) {
    return api_http.http.post("/api/alliance/k500Edit", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  saveK500Device(payload, options = {}) {
    return api_http.http.post("/api/alliance/deviceEdit", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  }
};
exports.deviceApi = deviceApi;
