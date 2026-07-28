"use strict";
const common_vendor = require("../common/vendor.js");
const api_cleaningApi = require("../api/cleaningApi.js");
const types_mappers = require("../types/mappers.js");
const stores_boardState = require("./boardState.js");
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  return "";
}
function buildTaskFallbackDetail(task) {
  if (!task) {
    return null;
  }
  return {
    id: task.id,
    room_id: task.roomId,
    carport_id: task.roomId,
    room_name: task.roomName,
    carport_name: task.roomName,
    category_name: task.categoryName,
    status_text: task.statusText,
    room_state_text: task.roomStatusText,
    reminder_text: task.reminderText,
    duration_text: task.durationText,
    updated_at: task.lastActionAt,
    light_on: task.lightOn ? 1 : 0,
    door_open: task.doorOpen ? 1 : 0
  };
}
const useCleaningStateStore = common_vendor.defineStore("merchant-cleaning-state", {
  state: () => ({
    storeId: "",
    tasks: [],
    selectedTaskDetail: null,
    loading: false,
    actionLoading: false,
    error: ""
  }),
  getters: {
    pendingTasks(state) {
      return state.tasks.filter((item) => item.taskActions.some((action) => action.key === "start-cleaning" && !action.disabled));
    },
    activeTasks(state) {
      return state.tasks.filter((item) => item.taskActions.some((action) => action.key === "finish-cleaning" && !action.disabled));
    },
    completedLikeTasks(state) {
      return state.tasks.filter(
        (item) => !item.taskActions.some((action) => action.key === "start-cleaning" && !action.disabled) && !item.taskActions.some((action) => action.key === "finish-cleaning" && !action.disabled)
      );
    }
  },
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
    },
    async loadTasks() {
      if (!this.storeId) {
        this.tasks = [];
        return;
      }
      this.loading = true;
      this.error = "";
      try {
        const payload = await api_cleaningApi.cleaningApi.listTasks({ store_id: this.storeId }, { storeId: this.storeId });
        this.tasks = types_mappers.toCleaningTaskCards(payload.items);
      } catch (error) {
        this.error = error instanceof Error ? error.message : "保洁任务加载失败";
      } finally {
        this.loading = false;
      }
    },
    async loadTaskDetail(taskId) {
      if (!taskId) {
        this.selectedTaskDetail = null;
        return;
      }
      const task = this.tasks.find((item) => item.id === taskId) || null;
      const fallbackDetail = buildTaskFallbackDetail(task);
      try {
        const payload = await api_cleaningApi.cleaningApi.getTaskDetail(
          {
            id: taskId,
            carport_id: (task == null ? void 0 : task.roomId) || taskId,
            store_id: this.storeId
          },
          { storeId: this.storeId || void 0 }
        );
        const detailItem = payload.items.find((item) => {
          const detailId = stringifyId(item.id ?? item.room_id ?? item.carport_id);
          return detailId === taskId || detailId === (task == null ? void 0 : task.roomId);
        }) || payload.items[0] || null;
        if (!detailItem) {
          this.selectedTaskDetail = fallbackDetail;
          return;
        }
        this.selectedTaskDetail = {
          ...fallbackDetail,
          ...detailItem,
          id: stringifyId(detailItem.id ?? taskId) || taskId,
          room_id: stringifyId(detailItem.room_id ?? detailItem.carport_id ?? (task == null ? void 0 : task.roomId)) || taskId,
          carport_id: stringifyId(detailItem.carport_id ?? detailItem.room_id ?? (task == null ? void 0 : task.roomId)) || taskId,
          room_name: detailItem.room_name ?? detailItem.carport_name ?? (task == null ? void 0 : task.roomName) ?? "",
          carport_name: detailItem.carport_name ?? detailItem.room_name ?? (task == null ? void 0 : task.roomName) ?? "",
          category_name: detailItem.category_name ?? detailItem.carport_cate_name ?? (task == null ? void 0 : task.categoryName) ?? "",
          status_text: detailItem.status_text ?? detailItem.room_state_text ?? detailItem.status ?? (task == null ? void 0 : task.statusText) ?? "",
          reminder_text: detailItem.reminder_text ?? detailItem.remark ?? detailItem.note ?? (task == null ? void 0 : task.reminderText) ?? "",
          duration_text: detailItem.duration_text ?? (fallbackDetail == null ? void 0 : fallbackDetail.duration_text) ?? "",
          updated_at: detailItem.updated_at ?? detailItem.update_time ?? (fallbackDetail == null ? void 0 : fallbackDetail.updated_at) ?? ""
        };
      } catch {
        this.selectedTaskDetail = fallbackDetail;
      }
    },
    async startTask(taskId) {
      this.actionLoading = true;
      try {
        await api_cleaningApi.cleaningApi.startTask({ carport_id: taskId, store_id: this.storeId }, { storeId: this.storeId });
        await this.loadTasks();
        await this.loadTaskDetail(taskId);
        const boardStore = stores_boardState.useBoardStateStore();
        boardStore.setStoreId(this.storeId);
        await boardStore.loadRooms(this.storeId);
      } finally {
        this.actionLoading = false;
      }
    },
    async finishTask(taskId) {
      this.actionLoading = true;
      try {
        await api_cleaningApi.cleaningApi.finishTask({ carport_id: taskId, store_id: this.storeId }, { storeId: this.storeId });
        await this.loadTasks();
        await this.loadTaskDetail(taskId);
        const boardStore = stores_boardState.useBoardStateStore();
        boardStore.setStoreId(this.storeId);
        await boardStore.loadRooms(this.storeId);
      } finally {
        this.actionLoading = false;
      }
    },
    async runDeviceAction(action) {
      this.actionLoading = true;
      try {
        await api_cleaningApi.cleaningApi.turnDevice(
          {
            ...action.payload || {},
            store_id: this.storeId
          },
          { storeId: this.storeId }
        );
      } finally {
        this.actionLoading = false;
      }
    }
  }
});
exports.useCleaningStateStore = useCleaningStateStore;
