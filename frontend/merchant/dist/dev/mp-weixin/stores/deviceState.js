"use strict";
const common_vendor = require("../common/vendor.js");
const api_roomApi = require("../api/roomApi.js");
const api_deviceApi = require("../api/deviceApi.js");
const types_mappers = require("../types/mappers.js");
function readAccessTokenValue(value) {
  return typeof value === "string" && value.trim() !== "" ? value.trim() : "";
}
function resolveMonitorAccessToken(payload) {
  if (typeof payload !== "object" || payload === null) {
    return "";
  }
  const record = payload;
  const directToken = readAccessTokenValue(record.accessToken) || readAccessTokenValue(record.access_token) || readAccessTokenValue(record.token);
  if (directToken) {
    return directToken;
  }
  const nestedData = record.data;
  if (typeof nestedData === "object" && nestedData !== null) {
    return resolveMonitorAccessToken(nestedData);
  }
  return readAccessTokenValue(nestedData);
}
const useDeviceStateStore = common_vendor.defineStore("merchant-device-state", {
  state: () => ({
    storeId: "",
    roomId: "",
    deviceCards: [],
    debugRoomCards: [],
    roomDeviceCards: [],
    monitorStreams: [],
    selectedStream: null,
    loading: false,
    actionLoading: false,
    error: ""
  }),
  actions: {
    setContext(storeId, roomId = "") {
      this.storeId = storeId;
      this.roomId = roomId;
    },
    async loadDebugRooms() {
      if (!this.storeId) {
        this.debugRoomCards = [];
        return;
      }
      const payload = await api_roomApi.roomApi.list(this.storeId, { page_size: 200 }, { storeId: this.storeId });
      this.debugRoomCards = types_mappers.toDeviceDebugRoomCards(payload.items, this.deviceCards);
    },
    async loadStoreDevices() {
      if (!this.storeId) {
        this.deviceCards = [];
        this.debugRoomCards = [];
        return;
      }
      this.loading = true;
      this.error = "";
      try {
        const [devices, monitors] = await Promise.all([
          api_deviceApi.deviceApi.listStoreDevices({ store_id: this.storeId }, { storeId: this.storeId }),
          api_deviceApi.deviceApi.listDevices({ store_id: this.storeId, type: "video" }, { storeId: this.storeId })
        ]);
        this.deviceCards = types_mappers.toDeviceBindingCards(devices.items);
        this.monitorStreams = monitors.items.map((item, index) => types_mappers.toMonitorStreamView(item, `monitor_${index}`));
        await this.loadDebugRooms().catch(() => {
          this.debugRoomCards = [];
        });
      } catch (error) {
        this.error = error instanceof Error ? error.message : "设备列表加载失败";
      } finally {
        this.loading = false;
      }
    },
    async loadRoomDevices(roomId) {
      const targetRoomId = roomId || this.roomId;
      if (!this.storeId || !targetRoomId) {
        this.roomDeviceCards = [];
        return;
      }
      this.roomId = targetRoomId;
      this.loading = true;
      this.error = "";
      try {
        const [devicesByRoom, statusByRoom] = await Promise.all([
          api_deviceApi.deviceApi.getDevicesByRoom({ carport_id: targetRoomId, store_id: this.storeId }, { storeId: this.storeId }),
          api_deviceApi.deviceApi.getDeviceStatusByRoom({ carport_id: targetRoomId, store_id: this.storeId }, { storeId: this.storeId })
        ]);
        this.roomDeviceCards = types_mappers.toDeviceStatusCards(devicesByRoom.items, statusByRoom.items, targetRoomId);
        if (this.debugRoomCards.length === 0) {
          await this.loadDebugRooms().catch(() => {
            this.debugRoomCards = [];
          });
        }
      } catch (error) {
        this.error = error instanceof Error ? error.message : "房间设备加载失败";
      } finally {
        this.loading = false;
      }
    },
    async playMonitor(payload) {
      this.actionLoading = true;
      try {
        const [playInfo, tokenInfo] = await Promise.all([
          api_deviceApi.deviceApi.getMonitorPlayUrl(payload, { storeId: this.storeId || void 0 }),
          api_deviceApi.deviceApi.getMonitorStreamToken({}, { storeId: this.storeId || void 0 })
        ]);
        const accessToken = resolveMonitorAccessToken(tokenInfo) || resolveMonitorAccessToken(playInfo);
        const stream = types_mappers.toMonitorStreamView(
          {
            ...playInfo,
            accessToken
          },
          String(payload.id || payload.monitor_id || "monitor_stream")
        );
        this.selectedStream = stream;
        return stream;
      } finally {
        this.actionLoading = false;
      }
    },
    async runAction(action, overrides = {}) {
      this.actionLoading = true;
      try {
        const payload = {
          ...action.payload || {},
          ...overrides,
          store_id: this.storeId || void 0
        };
        switch (action.key) {
          case "open-door":
            await api_deviceApi.deviceApi.openDoor(payload, { storeId: this.storeId || void 0 });
            break;
          case "reboot-door":
            await api_deviceApi.deviceApi.rebootDoor(payload, { storeId: this.storeId || void 0 });
            break;
          case "turn-device":
            await api_deviceApi.deviceApi.turnDevice(payload, { storeId: this.storeId || void 0 });
            break;
          case "turn-device-by-room":
            await api_deviceApi.deviceApi.turnDeviceByRoom(payload, { storeId: this.storeId || void 0 });
            break;
          case "turn-device-by-store":
            await api_deviceApi.deviceApi.turnDeviceByStore(payload, { storeId: this.storeId || void 0 });
            break;
          case "projector-command":
            await api_deviceApi.deviceApi.sendProjectorCommand(payload, { storeId: this.storeId || void 0 });
            break;
          default:
            break;
        }
      } finally {
        this.actionLoading = false;
      }
    },
    async runRoomBatchAction(roomId, turn) {
      if (!this.storeId || !roomId) {
        return;
      }
      this.actionLoading = true;
      try {
        const targetDevices = this.roomDeviceCards.filter((item) => item.roomId === roomId);
        if (targetDevices.length === 0) {
          return;
        }
        for (const item of targetDevices) {
          await api_deviceApi.deviceApi.turnDeviceByRoom(
            {
              carport_id: roomId,
              room_id: roomId,
              device_id: item.id,
              turn,
              store_id: this.storeId
            },
            { storeId: this.storeId || void 0 }
          );
        }
      } finally {
        this.actionLoading = false;
      }
    },
    async openRoomDoor(roomId, deviceId) {
      if (!this.storeId || !roomId) {
        return;
      }
      this.actionLoading = true;
      try {
        await api_deviceApi.deviceApi.openDoor(
          {
            carport_id: roomId,
            room_id: roomId,
            device_id: deviceId || void 0,
            store_id: this.storeId
          },
          { storeId: this.storeId || void 0 }
        );
      } finally {
        this.actionLoading = false;
      }
    }
  }
});
exports.useDeviceStateStore = useDeviceStateStore;
