import { defineStore } from 'pinia';
import { deviceApi, roomApi } from '@/api';
import type { DeviceActionItem, DeviceBindingCard, DeviceDebugRoomCard, DeviceStatusCard, MonitorStreamView } from '@/types';
import { toDeviceBindingCards, toDeviceDebugRoomCards, toDeviceStatusCards, toMonitorStreamView } from '@/types';

function readAccessTokenValue(value: unknown): string {
  return typeof value === 'string' && value.trim() !== '' ? value.trim() : '';
}

export function resolveMonitorAccessToken(payload: unknown): string {
  if (typeof payload !== 'object' || payload === null) {
    return '';
  }

  const record = payload as Record<string, unknown>;
  const directToken = readAccessTokenValue(record.accessToken) || readAccessTokenValue(record.access_token) || readAccessTokenValue(record.token);
  if (directToken) {
    return directToken;
  }

  const nestedData = record.data;
  if (typeof nestedData === 'object' && nestedData !== null) {
    return resolveMonitorAccessToken(nestedData);
  }

  return readAccessTokenValue(nestedData);
}

interface DeviceState {
  storeId: string;
  roomId: string;
  deviceCards: DeviceBindingCard[];
  debugRoomCards: DeviceDebugRoomCard[];
  roomDeviceCards: DeviceStatusCard[];
  monitorStreams: MonitorStreamView[];
  selectedStream: MonitorStreamView | null;
  loading: boolean;
  actionLoading: boolean;
  error: string;
}

export const useDeviceStateStore = defineStore('merchant-device-state', {
  state: (): DeviceState => ({
    storeId: '',
    roomId: '',
    deviceCards: [],
    debugRoomCards: [],
    roomDeviceCards: [],
    monitorStreams: [],
    selectedStream: null,
    loading: false,
    actionLoading: false,
    error: '',
  }),
  actions: {
    setContext(storeId: string, roomId = '') {
      this.storeId = storeId;
      this.roomId = roomId;
    },
    async loadDebugRooms(): Promise<void> {
      if (!this.storeId) {
        this.debugRoomCards = [];
        return;
      }

      const payload = await roomApi.list(this.storeId, { page_size: 200 }, { storeId: this.storeId });
      this.debugRoomCards = toDeviceDebugRoomCards(payload.items, this.deviceCards);
    },
    async loadStoreDevices(): Promise<void> {
      if (!this.storeId) {
        this.deviceCards = [];
        this.debugRoomCards = [];
        return;
      }

      this.loading = true;
      this.error = '';
      try {
        const [devices, monitors] = await Promise.all([
          deviceApi.listStoreDevices({ store_id: this.storeId }, { storeId: this.storeId }),
          deviceApi.listDevices({ store_id: this.storeId, type: 'video' }, { storeId: this.storeId }),
        ]);
        this.deviceCards = toDeviceBindingCards(devices.items);
        this.monitorStreams = monitors.items.map((item, index) => toMonitorStreamView(item, `monitor_${index}`));
        await this.loadDebugRooms().catch(() => {
          this.debugRoomCards = [];
        });
      } catch (error) {
        this.error = error instanceof Error ? error.message : '设备列表加载失败';
      } finally {
        this.loading = false;
      }
    },
    async loadRoomDevices(roomId?: string): Promise<void> {
      const targetRoomId = roomId || this.roomId;
      if (!this.storeId || !targetRoomId) {
        this.roomDeviceCards = [];
        return;
      }

      this.roomId = targetRoomId;
      this.loading = true;
      this.error = '';
      try {
        const [devicesByRoom, statusByRoom] = await Promise.all([
          deviceApi.getDevicesByRoom({ carport_id: targetRoomId, store_id: this.storeId }, { storeId: this.storeId }),
          deviceApi.getDeviceStatusByRoom({ carport_id: targetRoomId, store_id: this.storeId }, { storeId: this.storeId }),
        ]);
        this.roomDeviceCards = toDeviceStatusCards(devicesByRoom.items, statusByRoom.items, targetRoomId);
        if (this.debugRoomCards.length === 0) {
          await this.loadDebugRooms().catch(() => {
            this.debugRoomCards = [];
          });
        }
      } catch (error) {
        this.error = error instanceof Error ? error.message : '房间设备加载失败';
      } finally {
        this.loading = false;
      }
    },
    async playMonitor(payload: Record<string, unknown>): Promise<MonitorStreamView | null> {
      this.actionLoading = true;
      try {
        const [playInfo, tokenInfo] = await Promise.all([
          deviceApi.getMonitorPlayUrl(payload, { storeId: this.storeId || undefined }),
          deviceApi.getMonitorStreamToken({}, { storeId: this.storeId || undefined }),
        ]);
        const accessToken = resolveMonitorAccessToken(tokenInfo) || resolveMonitorAccessToken(playInfo);
        const stream = toMonitorStreamView(
          {
            ...playInfo,
            accessToken,
          },
          String(payload.id || payload.monitor_id || 'monitor_stream'),
        );
        this.selectedStream = stream;
        return stream;
      } finally {
        this.actionLoading = false;
      }
    },
    async runAction(action: DeviceActionItem, overrides: Record<string, unknown> = {}): Promise<void> {
      this.actionLoading = true;
      try {
        const payload = {
          ...(action.payload || {}),
          ...overrides,
          store_id: this.storeId || undefined,
        };

        switch (action.key) {
          case 'open-door':
            await deviceApi.openDoor(payload, { storeId: this.storeId || undefined });
            break;
          case 'reboot-door':
            await deviceApi.rebootDoor(payload, { storeId: this.storeId || undefined });
            break;
          case 'turn-device':
            await deviceApi.turnDevice(payload, { storeId: this.storeId || undefined });
            break;
          case 'turn-device-by-room':
            await deviceApi.turnDeviceByRoom(payload, { storeId: this.storeId || undefined });
            break;
          case 'turn-device-by-store':
            await deviceApi.turnDeviceByStore(payload, { storeId: this.storeId || undefined });
            break;
          case 'projector-command':
            await deviceApi.sendProjectorCommand(payload, { storeId: this.storeId || undefined });
            break;
          default:
            break;
        }
      } finally {
        this.actionLoading = false;
      }
    },
    async runRoomBatchAction(roomId: string, turn: 0 | 1): Promise<void> {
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
          await deviceApi.turnDeviceByRoom(
            {
              carport_id: roomId,
              room_id: roomId,
              device_id: item.id,
              turn,
              store_id: this.storeId,
            },
            { storeId: this.storeId || undefined },
          );
        }
      } finally {
        this.actionLoading = false;
      }
    },
    async openRoomDoor(roomId: string, deviceId?: string): Promise<void> {
      if (!this.storeId || !roomId) {
        return;
      }

      this.actionLoading = true;
      try {
        await deviceApi.openDoor(
          {
            carport_id: roomId,
            room_id: roomId,
            device_id: deviceId || undefined,
            store_id: this.storeId,
          },
          { storeId: this.storeId || undefined },
        );
      } finally {
        this.actionLoading = false;
      }
    },
  },
});
