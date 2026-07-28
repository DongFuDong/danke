import { defineStore } from 'pinia';
import { boardApi, roomApi, roomStateApi, storeApi, type MerchantDashboard, type Room, type RoomCategory } from '@/api';
import type { BoardRoomCard, WorkbenchOverviewView } from '@/types';
import { toBoardRoomCard, toWorkbenchOverview } from '@/types';

interface BoardState {
  storeId: string;
  dashboard: MerchantDashboard | null;
  overview: WorkbenchOverviewView | null;
  categories: RoomCategory[];
  selectedCategoryId: string;
  selectedStatus: string;
  rooms: BoardRoomCard[];
  selectedRoomId: string;
  selectedRoomDetail: Room | null;
  loading: boolean;
  detailLoading: boolean;
  actionLoading: boolean;
  error: string;
  detailError: string;
  lastLoadedAt: string;
}

function stringifyId(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  return '';
}

function nowIso(): string {
  return new Date().toISOString();
}

export const useBoardStateStore = defineStore('merchant-board-state', {
  state: (): BoardState => ({
    storeId: '',
    dashboard: null,
    overview: null,
    categories: [],
    selectedCategoryId: '',
    selectedStatus: '',
    rooms: [],
    selectedRoomId: '',
    selectedRoomDetail: null,
    loading: false,
    detailLoading: false,
    actionLoading: false,
    error: '',
    detailError: '',
    lastLoadedAt: '',
  }),
  getters: {
    selectedRoomCard(state): BoardRoomCard | null {
      return state.rooms.find((item) => item.id === state.selectedRoomId) || null;
    },
  },
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
    },
    setCategory(categoryId: string) {
      this.selectedCategoryId = categoryId;
    },
    setStatus(status: string) {
      this.selectedStatus = status;
    },
    selectRoom(roomId: string) {
      this.selectedRoomId = roomId;
    },
    clearDetail() {
      this.selectedRoomId = '';
      this.selectedRoomDetail = null;
      this.detailError = '';
    },
    async loadOverview(storeId: string, totalStoreCount: number): Promise<void> {
      this.storeId = storeId;
      const dashboard = await storeApi.dashboard(storeId);
      this.dashboard = dashboard;
      this.overview = toWorkbenchOverview(dashboard, totalStoreCount, dashboard.total || 0, dashboard.pendingCount || 0);
    },
    async loadCategories(storeId: string): Promise<void> {
      this.storeId = storeId;
      const payload = await roomApi.categories(storeId);
      this.categories = payload.items;
    },
    async loadRooms(storeId: string): Promise<void> {
      const previousStoreId = this.storeId;
      const shouldKeepPreviousRooms = previousStoreId === storeId && this.rooms.length > 0;
      this.storeId = storeId;
      this.loading = true;
      this.error = '';

      try {
        const payload = await boardApi.rooms(storeId, {
          category_id: this.selectedCategoryId || undefined,
          room_state: this.selectedStatus || undefined,
        });
        this.rooms = payload.items.map((item) => toBoardRoomCard(item));
        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : '房态加载失败';
        if (!shouldKeepPreviousRooms) {
          this.rooms = [];
        }
      } finally {
        this.loading = false;
      }
    },
    async loadRoomDetail(roomId: string): Promise<void> {
      if (!roomId) {
        this.clearDetail();
        return;
      }

      const previousRoomId = this.selectedRoomId;
      const shouldKeepPreviousDetail = previousRoomId === roomId && Boolean(this.selectedRoomDetail);
      this.selectedRoomId = roomId;
      this.detailLoading = true;
      this.detailError = '';

      try {
        this.selectedRoomDetail = await roomApi.detail(roomId, {
          storeId: this.storeId || undefined,
        });
        this.hydrateSelectionFromDetail();
      } catch (error) {
        this.detailError = error instanceof Error ? error.message : '房间详情加载失败';
        if (!shouldKeepPreviousDetail) {
          this.selectedRoomDetail = null;
          throw error;
        }
      } finally {
        this.detailLoading = false;
      }
    },
    async refresh(storeId: string, totalStoreCount: number): Promise<void> {
      await Promise.all([
        this.loadOverview(storeId, totalStoreCount),
        this.loadCategories(storeId),
        this.loadRooms(storeId),
      ]);

      if (this.selectedRoomId) {
        await this.loadRoomDetail(this.selectedRoomId);
      }
    },
    async transitionRoom(roomId: string, action: 'lock' | 'unlock' | 'maintenance' | 'resume' | 'queue-cleaning'): Promise<void> {
      this.actionLoading = true;

      try {
        if (action === 'lock') {
          await roomStateApi.lock(roomId, 'merchant_board_lock', { storeId: this.storeId || undefined });
        } else if (action === 'unlock') {
          await roomStateApi.unlock(roomId, 'merchant_board_unlock', { storeId: this.storeId || undefined });
        } else if (action === 'maintenance') {
          await roomStateApi.markMaintenance(roomId, 'merchant_board_maintenance', { storeId: this.storeId || undefined });
        } else if (action === 'resume') {
          await roomStateApi.resume(roomId, 'merchant_board_resume', { storeId: this.storeId || undefined });
        } else if (action === 'queue-cleaning') {
          await roomStateApi.queueCleaning(roomId, 'merchant_board_queue_cleaning', { storeId: this.storeId || undefined });
        }

        await this.loadRooms(this.storeId);
        if (this.selectedRoomId === roomId) {
          await this.loadRoomDetail(roomId);
        }
      } finally {
        this.actionLoading = false;
      }
    },
    updateOverviewPending(pendingCount: number) {
      if (!this.overview) {
        return;
      }

      this.overview = {
        ...this.overview,
        pendingCountText: String(pendingCount),
        cards: this.overview.cards.map((card) =>
          card.key === 'pending'
            ? {
                ...card,
                value: String(pendingCount),
                tone: pendingCount > 0 ? 'danger' : 'success',
              }
            : card,
        ),
      };
    },
    updateOrderCount(orderCount: number) {
      if (!this.overview) {
        return;
      }

      this.overview = {
        ...this.overview,
        orderCountText: String(orderCount),
        cards: this.overview.cards.map((card) =>
          card.key === 'orders'
            ? {
                ...card,
                value: String(orderCount),
              }
            : card,
        ),
      };
    },
    syncRoomCount(total: number, inUse: number) {
      if (!this.overview) {
        return;
      }

      this.overview = {
        ...this.overview,
        inUseRoomCountText: String(inUse),
        cards: this.overview.cards.map((card) =>
          card.key === 'rooms'
            ? {
                ...card,
                value: String(inUse),
                trend: `${total} 间总房间`,
              }
            : card,
        ),
      };
    },
    hydrateSelectionFromDetail() {
      const roomId = stringifyId(this.selectedRoomDetail?.roomId ?? this.selectedRoomDetail?.room_id ?? this.selectedRoomDetail?.id);
      if (roomId) {
        this.selectedRoomId = roomId;
      }
    },
  },
});
