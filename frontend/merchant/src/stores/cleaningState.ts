import { defineStore } from 'pinia';
import { cleaningApi } from '@/api';
import type { CleaningTaskCard, DeviceActionItem } from '@/types';
import { toCleaningTaskCards } from '@/types';
import { useBoardStateStore } from './boardState';

interface CleaningState {
  storeId: string;
  tasks: CleaningTaskCard[];
  selectedTaskDetail: Record<string, unknown> | null;
  loading: boolean;
  actionLoading: boolean;
  error: string;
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

function buildTaskFallbackDetail(task: CleaningTaskCard | null): Record<string, unknown> | null {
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
    door_open: task.doorOpen ? 1 : 0,
  };
}

export const useCleaningStateStore = defineStore('merchant-cleaning-state', {
  state: (): CleaningState => ({
    storeId: '',
    tasks: [],
    selectedTaskDetail: null,
    loading: false,
    actionLoading: false,
    error: '',
  }),
  getters: {
    pendingTasks(state): CleaningTaskCard[] {
      return state.tasks.filter((item) => item.taskActions.some((action) => action.key === 'start-cleaning' && !action.disabled));
    },
    activeTasks(state): CleaningTaskCard[] {
      return state.tasks.filter((item) => item.taskActions.some((action) => action.key === 'finish-cleaning' && !action.disabled));
    },
    completedLikeTasks(state): CleaningTaskCard[] {
      return state.tasks.filter((item) =>
        !item.taskActions.some((action) => action.key === 'start-cleaning' && !action.disabled)
        && !item.taskActions.some((action) => action.key === 'finish-cleaning' && !action.disabled),
      );
    },
  },
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
    },
    async loadTasks(): Promise<void> {
      if (!this.storeId) {
        this.tasks = [];
        return;
      }

      this.loading = true;
      this.error = '';
      try {
        const payload = await cleaningApi.listTasks({ store_id: this.storeId }, { storeId: this.storeId });
        this.tasks = toCleaningTaskCards(payload.items);
      } catch (error) {
        this.error = error instanceof Error ? error.message : '保洁任务加载失败';
      } finally {
        this.loading = false;
      }
    },
    async loadTaskDetail(taskId: string): Promise<void> {
      if (!taskId) {
        this.selectedTaskDetail = null;
        return;
      }

      const task = this.tasks.find((item) => item.id === taskId) || null;
      const fallbackDetail = buildTaskFallbackDetail(task);

      try {
        const payload = await cleaningApi.getTaskDetail(
          {
            id: taskId,
            carport_id: task?.roomId || taskId,
            store_id: this.storeId,
          },
          { storeId: this.storeId || undefined },
        );

        const detailItem =
          payload.items.find((item) => {
            const detailId = stringifyId(item.id ?? item.room_id ?? item.carport_id);
            return detailId === taskId || detailId === task?.roomId;
          })
          || payload.items[0]
          || null;

        if (!detailItem) {
          this.selectedTaskDetail = fallbackDetail;
          return;
        }

        this.selectedTaskDetail = {
          ...fallbackDetail,
          ...detailItem,
          id: stringifyId(detailItem.id ?? taskId) || taskId,
          room_id: stringifyId(detailItem.room_id ?? detailItem.carport_id ?? task?.roomId) || taskId,
          carport_id: stringifyId(detailItem.carport_id ?? detailItem.room_id ?? task?.roomId) || taskId,
          room_name: detailItem.room_name ?? detailItem.carport_name ?? task?.roomName ?? '',
          carport_name: detailItem.carport_name ?? detailItem.room_name ?? task?.roomName ?? '',
          category_name: detailItem.category_name ?? detailItem.carport_cate_name ?? task?.categoryName ?? '',
          status_text: detailItem.status_text ?? detailItem.room_state_text ?? detailItem.status ?? task?.statusText ?? '',
          reminder_text: detailItem.reminder_text ?? detailItem.remark ?? detailItem.note ?? task?.reminderText ?? '',
          duration_text: detailItem.duration_text ?? fallbackDetail?.duration_text ?? '',
          updated_at: detailItem.updated_at ?? detailItem.update_time ?? fallbackDetail?.updated_at ?? '',
        };
      } catch {
        this.selectedTaskDetail = fallbackDetail;
      }
    },
    async startTask(taskId: string): Promise<void> {
      this.actionLoading = true;
      try {
        await cleaningApi.startTask({ id: taskId, room_id: taskId, carport_id: taskId, store_id: this.storeId }, { storeId: this.storeId });
        await this.loadTasks();
        await this.loadTaskDetail(taskId);
        const boardStore = useBoardStateStore();
        boardStore.setStoreId(this.storeId);
        await boardStore.loadRooms(this.storeId);
      } finally {
        this.actionLoading = false;
      }
    },
    async finishTask(taskId: string): Promise<void> {
      this.actionLoading = true;
      try {
        await cleaningApi.finishTask({ id: taskId, room_id: taskId, carport_id: taskId, store_id: this.storeId }, { storeId: this.storeId });
        await this.loadTasks();
        await this.loadTaskDetail(taskId);
        const boardStore = useBoardStateStore();
        boardStore.setStoreId(this.storeId);
        await boardStore.loadRooms(this.storeId);
      } finally {
        this.actionLoading = false;
      }
    },
    async runDeviceAction(action: DeviceActionItem): Promise<void> {
      this.actionLoading = true;
      try {
        await cleaningApi.turnDevice(
          {
            id: this.selectedTaskDetail?.id ?? this.selectedTaskDetail?.room_id ?? this.selectedTaskDetail?.carport_id,
            ...(action.payload || {}),
            store_id: this.storeId,
          },
          { storeId: this.storeId },
        );
      } finally {
        this.actionLoading = false;
      }
    },
  },
});
