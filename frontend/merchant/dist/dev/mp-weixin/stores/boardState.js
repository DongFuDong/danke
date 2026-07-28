"use strict";
const common_vendor = require("../common/vendor.js");
const api_boardApi = require("../api/boardApi.js");
const api_storeApi = require("../api/storeApi.js");
const api_roomApi = require("../api/roomApi.js");
const api_roomStateApi = require("../api/roomStateApi.js");
const types_mappers = require("../types/mappers.js");
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  return "";
}
function nowIso() {
  return (/* @__PURE__ */ new Date()).toISOString();
}
const useBoardStateStore = common_vendor.defineStore("merchant-board-state", {
  state: () => ({
    storeId: "",
    dashboard: null,
    overview: null,
    categories: [],
    selectedCategoryId: "",
    selectedStatus: "",
    rooms: [],
    selectedRoomId: "",
    selectedRoomDetail: null,
    loading: false,
    detailLoading: false,
    actionLoading: false,
    error: "",
    lastLoadedAt: ""
  }),
  getters: {
    selectedRoomCard(state) {
      return state.rooms.find((item) => item.id === state.selectedRoomId) || null;
    }
  },
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
    },
    setCategory(categoryId) {
      this.selectedCategoryId = categoryId;
    },
    setStatus(status) {
      this.selectedStatus = status;
    },
    selectRoom(roomId) {
      this.selectedRoomId = roomId;
    },
    clearDetail() {
      this.selectedRoomId = "";
      this.selectedRoomDetail = null;
    },
    async loadOverview(storeId, totalStoreCount) {
      this.storeId = storeId;
      const dashboard = await api_storeApi.storeApi.dashboard(storeId);
      this.dashboard = dashboard;
      this.overview = types_mappers.toWorkbenchOverview(dashboard, totalStoreCount, dashboard.total || 0, dashboard.pendingCount || 0);
    },
    async loadCategories(storeId) {
      this.storeId = storeId;
      const payload = await api_roomApi.roomApi.categories(storeId);
      this.categories = payload.items;
    },
    async loadRooms(storeId) {
      this.storeId = storeId;
      this.loading = true;
      this.error = "";
      try {
        const payload = await api_boardApi.boardApi.rooms(storeId, {
          category_id: this.selectedCategoryId || void 0,
          room_state: this.selectedStatus || void 0
        });
        this.rooms = payload.items.map((item) => types_mappers.toBoardRoomCard(item));
        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : "房态加载失败";
        this.rooms = [];
      } finally {
        this.loading = false;
      }
    },
    async loadRoomDetail(roomId) {
      if (!roomId) {
        this.clearDetail();
        return;
      }
      this.selectedRoomId = roomId;
      this.detailLoading = true;
      try {
        this.selectedRoomDetail = await api_roomApi.roomApi.detail(roomId, {
          storeId: this.storeId || void 0
        });
      } finally {
        this.detailLoading = false;
      }
    },
    async refresh(storeId, totalStoreCount) {
      await Promise.all([
        this.loadOverview(storeId, totalStoreCount),
        this.loadCategories(storeId),
        this.loadRooms(storeId)
      ]);
      if (this.selectedRoomId) {
        await this.loadRoomDetail(this.selectedRoomId);
      }
    },
    async transitionRoom(roomId, action) {
      this.actionLoading = true;
      try {
        if (action === "lock") {
          await api_roomStateApi.roomStateApi.lock(roomId, "merchant_board_lock", { storeId: this.storeId || void 0 });
        } else if (action === "unlock") {
          await api_roomStateApi.roomStateApi.unlock(roomId, "merchant_board_unlock", { storeId: this.storeId || void 0 });
        } else if (action === "maintenance") {
          await api_roomStateApi.roomStateApi.markMaintenance(roomId, "merchant_board_maintenance", { storeId: this.storeId || void 0 });
        } else if (action === "resume") {
          await api_roomStateApi.roomStateApi.resume(roomId, "merchant_board_resume", { storeId: this.storeId || void 0 });
        } else if (action === "queue-cleaning") {
          await api_roomStateApi.roomStateApi.queueCleaning(roomId, "merchant_board_queue_cleaning", { storeId: this.storeId || void 0 });
        }
        await this.loadRooms(this.storeId);
        if (this.selectedRoomId === roomId) {
          await this.loadRoomDetail(roomId);
        }
      } finally {
        this.actionLoading = false;
      }
    },
    updateOverviewPending(pendingCount) {
      if (!this.overview) {
        return;
      }
      this.overview = {
        ...this.overview,
        pendingCountText: String(pendingCount),
        cards: this.overview.cards.map(
          (card) => card.key === "pending" ? {
            ...card,
            value: String(pendingCount),
            tone: pendingCount > 0 ? "danger" : "success"
          } : card
        )
      };
    },
    updateOrderCount(orderCount) {
      if (!this.overview) {
        return;
      }
      this.overview = {
        ...this.overview,
        orderCountText: String(orderCount),
        cards: this.overview.cards.map(
          (card) => card.key === "orders" ? {
            ...card,
            value: String(orderCount)
          } : card
        )
      };
    },
    syncRoomCount(total, inUse) {
      if (!this.overview) {
        return;
      }
      this.overview = {
        ...this.overview,
        inUseRoomCountText: String(inUse),
        cards: this.overview.cards.map(
          (card) => card.key === "rooms" ? {
            ...card,
            value: String(inUse),
            trend: `${total} 间总房间`
          } : card
        )
      };
    },
    hydrateSelectionFromDetail() {
      var _a, _b, _c;
      const roomId = stringifyId(((_a = this.selectedRoomDetail) == null ? void 0 : _a.roomId) ?? ((_b = this.selectedRoomDetail) == null ? void 0 : _b.room_id) ?? ((_c = this.selectedRoomDetail) == null ? void 0 : _c.id));
      if (roomId) {
        this.selectedRoomId = roomId;
      }
    }
  }
});
exports.useBoardStateStore = useBoardStateStore;
