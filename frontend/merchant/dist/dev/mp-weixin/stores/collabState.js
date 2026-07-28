"use strict";
const common_vendor = require("../common/vendor.js");
const api_collabApi = require("../api/collabApi.js");
const types_mappers = require("../types/mappers.js");
const utils_formatters = require("../utils/formatters.js");
function matchesStaffStatus(item, status) {
  if (status === "all") {
    return true;
  }
  if (status === "1") {
    return !item.statusText.includes("冻结");
  }
  return item.statusText.includes("冻结");
}
function matchesVisitorScope(item, scope) {
  if (scope === "blacklist") {
    return item.isBlacklist;
  }
  if (scope === "prompt") {
    return item.isVisitPrompt;
  }
  return true;
}
function buildVisitorQueryPayload(storeId, filters, page, pageSize) {
  return {
    page,
    page_size: pageSize,
    store_id: storeId,
    search_word: filters.keyword.trim() || void 0,
    is_black: filters.scope === "blacklist" ? 1 : void 0
  };
}
const useCollabStateStore = common_vendor.defineStore("merchant-collab-state", {
  state: () => ({
    storeId: "",
    staffCards: [],
    visitorCards: [],
    visitorLogs: [],
    reminderItems: [],
    selectedReminderRoomId: "",
    selectedStaffDetail: null,
    selectedVisitorDetail: null,
    loading: false,
    saving: false,
    loadingMoreVisitors: false,
    loadingMoreVisitorLogs: false,
    error: "",
    staffFilters: {
      keyword: "",
      status: "all"
    },
    visitorFilters: {
      keyword: "",
      scope: "all"
    },
    visitorMeta: {},
    visitorPage: 1,
    visitorPageSize: 15,
    visitorLogMeta: {},
    visitorLogPage: 1,
    visitorLogPageSize: 10
  }),
  getters: {
    filteredStaffCards(state) {
      const keyword = state.staffFilters.keyword.trim().toLowerCase();
      return state.staffCards.filter((item) => {
        const matchesKeyword = keyword === "" || item.name.toLowerCase().includes(keyword) || item.accountName.toLowerCase().includes(keyword) || item.mobile.toLowerCase().includes(keyword);
        return matchesKeyword && matchesStaffStatus(item, state.staffFilters.status);
      });
    },
    filteredVisitorCards(state) {
      const keyword = state.visitorFilters.keyword.trim().toLowerCase();
      return state.visitorCards.filter((item) => {
        const matchesKeyword = keyword === "" || item.name.toLowerCase().includes(keyword) || item.mobile.toLowerCase().includes(keyword) || item.note.toLowerCase().includes(keyword) || item.doorName.toLowerCase().includes(keyword);
        return matchesKeyword && matchesVisitorScope(item, state.visitorFilters.scope);
      });
    },
    selectedVisitor(state) {
      return state.selectedVisitorDetail;
    },
    selectedReminder(state) {
      if (state.reminderItems.length === 0) {
        return null;
      }
      return state.reminderItems.find((item) => item.roomId === state.selectedReminderRoomId) || state.reminderItems[0] || null;
    }
  },
  actions: {
    setStoreId(storeId) {
      if (this.storeId !== storeId) {
        this.reminderItems = [];
        this.selectedReminderRoomId = "";
      }
      this.storeId = storeId;
    },
    clearReminderSelection() {
      this.selectedReminderRoomId = "";
    },
    selectReminder(roomId) {
      this.selectedReminderRoomId = utils_formatters.stringifyId(roomId);
    },
    syncReminderSelection(preferredRoomId = this.selectedReminderRoomId) {
      const normalizedRoomId = utils_formatters.stringifyId(preferredRoomId);
      if (this.reminderItems.length === 0) {
        this.selectedReminderRoomId = "";
        return null;
      }
      const selectedReminder = this.reminderItems.find((item) => item.roomId === normalizedRoomId) || this.reminderItems[0] || null;
      this.selectedReminderRoomId = (selectedReminder == null ? void 0 : selectedReminder.roomId) || "";
      return selectedReminder;
    },
    clearSelectedVisitorDetail() {
      this.selectedVisitorDetail = null;
      this.visitorLogs = [];
      this.visitorLogMeta = {};
      this.visitorLogPage = 1;
    },
    setStaffKeyword(keyword) {
      this.staffFilters.keyword = keyword;
    },
    setStaffStatus(status) {
      this.staffFilters.status = status;
    },
    setVisitorKeyword(keyword) {
      this.visitorFilters.keyword = keyword;
    },
    setVisitorScope(scope) {
      this.visitorFilters.scope = scope;
    },
    setVisitorPage(page) {
      this.visitorPage = page;
    },
    resetVisitorPages() {
      this.visitorPage = 1;
    },
    resetVisitorLogPages() {
      this.visitorLogPage = 1;
    },
    async loadStaff() {
      if (!this.storeId) {
        this.staffCards = [];
        return;
      }
      const payload = await api_collabApi.collabApi.listCleaningStaff({ store_id: this.storeId }, { storeId: this.storeId });
      this.staffCards = types_mappers.toEmployeeAccountCards(payload);
    },
    async loadStaffDetail(id) {
      if (!id) {
        this.selectedStaffDetail = null;
        return;
      }
      this.selectedStaffDetail = await api_collabApi.collabApi.getCleaningStaffDetail({ id, store_id: this.storeId }, { storeId: this.storeId });
    },
    async saveStaff(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.saveCleaningStaff(payload, { storeId: this.storeId || void 0 });
        await this.loadStaff();
        const targetId = String(payload.id || payload.cleaning_id || "");
        if (targetId) {
          await this.loadStaffDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async loadVisitors() {
      if (!this.storeId) {
        this.visitorCards = [];
        this.clearSelectedVisitorDetail();
        this.visitorMeta = {};
        return;
      }
      this.loading = true;
      this.error = "";
      try {
        this.resetVisitorPages();
        const result = await api_collabApi.collabApi.listVisitors(buildVisitorQueryPayload(this.storeId, this.visitorFilters, 1, this.visitorPageSize), {
          storeId: this.storeId
        });
        this.visitorPage = 1;
        this.visitorMeta = result.meta || {};
        this.visitorCards = types_mappers.toVisitorCards(result.items);
        this.clearSelectedVisitorDetail();
      } catch (error) {
        this.error = error instanceof Error ? error.message : "访客列表加载失败";
      } finally {
        this.loading = false;
      }
    },
    async loadMoreVisitors() {
      const nextPage = Number(this.visitorMeta.current_page || this.visitorPage || 1) + 1;
      const totalPages = Number(this.visitorMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }
      this.loadingMoreVisitors = true;
      try {
        const result = await api_collabApi.collabApi.listVisitors(
          buildVisitorQueryPayload(this.storeId, this.visitorFilters, nextPage, this.visitorPageSize),
          { storeId: this.storeId }
        );
        this.visitorPage = nextPage;
        this.visitorMeta = result.meta || {};
        this.visitorCards = [...this.visitorCards, ...types_mappers.toVisitorCards(result.items)];
      } finally {
        this.loadingMoreVisitors = false;
      }
    },
    async loadVisitorDetail(visitorId) {
      if (!visitorId) {
        this.clearSelectedVisitorDetail();
        return;
      }
      const result = await api_collabApi.collabApi.getVisitorDetail(
        {
          visitor_id: visitorId,
          store_id: this.storeId,
          page: 1,
          page_size: this.visitorLogPageSize
        },
        { storeId: this.storeId }
      );
      const detailCards = types_mappers.toVisitorCards([result.info]);
      const existing = this.visitorCards.find((item) => item.id === visitorId) || null;
      this.selectedVisitorDetail = detailCards[0] || existing || null;
      this.visitorLogs = types_mappers.toVisitorLogItems(result.items);
      this.visitorLogMeta = result.meta || {};
      this.visitorLogPage = Number(result.meta.current_page || 1);
    },
    async loadVisitorLogs(visitorId) {
      this.resetVisitorLogPages();
      const payload = await api_collabApi.collabApi.getVisitorDetail(
        {
          visitor_id: visitorId,
          store_id: this.storeId,
          page: 1,
          page_size: this.visitorLogPageSize
        },
        { storeId: this.storeId }
      );
      const detailCards = types_mappers.toVisitorCards([payload.info]);
      if (detailCards[0]) {
        this.selectedVisitorDetail = detailCards[0];
      }
      this.visitorLogs = types_mappers.toVisitorLogItems(payload.items);
      this.visitorLogMeta = payload.meta || {};
      this.visitorLogPage = Number(payload.meta.current_page || 1);
    },
    async loadMoreVisitorLogs(visitorId) {
      const nextPage = Number(this.visitorLogMeta.current_page || this.visitorLogPage || 1) + 1;
      const totalPages = Number(this.visitorLogMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }
      this.loadingMoreVisitorLogs = true;
      try {
        const payload = await api_collabApi.collabApi.getVisitorDetail(
          {
            visitor_id: visitorId,
            store_id: this.storeId,
            page: nextPage,
            page_size: this.visitorLogPageSize
          },
          { storeId: this.storeId }
        );
        this.visitorLogs = [...this.visitorLogs, ...types_mappers.toVisitorLogItems(payload.items)];
        this.visitorLogMeta = payload.meta || {};
        this.visitorLogPage = Number(payload.meta.current_page || nextPage);
      } finally {
        this.loadingMoreVisitorLogs = false;
      }
    },
    async loadReminderItems() {
      if (!this.storeId) {
        this.reminderItems = [];
        this.selectedReminderRoomId = "";
        return;
      }
      const previousRoomId = this.selectedReminderRoomId;
      const payload = await api_collabApi.collabApi.getReminderStoreList({ storeId: this.storeId || void 0 });
      this.reminderItems = types_mappers.toReminderSettingCards(payload);
      this.syncReminderSelection(previousRoomId);
    },
    async loadBundle() {
      this.loading = true;
      this.error = "";
      try {
        await Promise.all([this.loadStaff(), this.loadVisitors(), this.loadReminderItems()]);
      } catch (error) {
        this.error = error instanceof Error ? error.message : "协同信息加载失败";
      } finally {
        this.loading = false;
      }
    },
    async saveVisitor(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.saveVisitor(payload, { storeId: this.storeId || void 0 });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || "");
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateVisitorAdmin(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateVisitorAdmin(payload, { storeId: this.storeId || void 0 });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || "");
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateVisitorRemark(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateVisitorRemark(payload, { storeId: this.storeId || void 0 });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || "");
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateReminderSetting(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateReminderSetting(payload, { storeId: this.storeId || void 0 });
        await this.loadReminderItems();
      } finally {
        this.saving = false;
      }
    },
    async resetReminderUsage(payload) {
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateReminderSetting(payload, { storeId: this.storeId || void 0 });
        await this.loadReminderItems();
      } finally {
        this.saving = false;
      }
    },
    async saveReminderSetting(payload) {
      const roomId = utils_formatters.stringifyId(payload.roomId);
      if (!roomId) {
        return;
      }
      const thresholdSeconds = Math.max(0, Math.floor(payload.thresholdHours * 3600));
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateReminderSetting(
          {
            id: roomId,
            carport_id: roomId,
            store_id: this.storeId,
            remind_enabled: payload.enabled ? "1" : "0",
            datas: [
              { field: "tn_time_long", value: thresholdSeconds },
              { field: "tn_remind_flag", value: payload.enabled ? 1 : 0 }
            ]
          },
          { storeId: this.storeId || void 0 }
        );
        await this.loadReminderItems();
        this.syncReminderSelection(roomId);
      } finally {
        this.saving = false;
      }
    },
    async resetReminderUsageByRoomId(roomId) {
      const normalizedRoomId = utils_formatters.stringifyId(roomId);
      if (!normalizedRoomId) {
        return;
      }
      this.saving = true;
      try {
        await api_collabApi.collabApi.updateReminderSetting(
          {
            id: normalizedRoomId,
            carport_id: normalizedRoomId,
            store_id: this.storeId,
            datas: [
              { field: "tn_use_time_long", value: 0 },
              { field: "tn_remind_flag", value: 0 }
            ]
          },
          { storeId: this.storeId || void 0 }
        );
        await this.loadReminderItems();
        this.syncReminderSelection(normalizedRoomId);
      } finally {
        this.saving = false;
      }
    }
  }
});
exports.useCollabStateStore = useCollabStateStore;
