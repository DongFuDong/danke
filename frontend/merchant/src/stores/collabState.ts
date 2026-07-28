import { defineStore } from 'pinia';
import { collabApi } from '@/api';
import type { PaginationMeta } from '@/api';
import type { EmployeeAccountCard, ReminderSettingCard, VisitorCard, VisitorLogItem } from '@/types';
import { toEmployeeAccountCards, toReminderSettingCards, toVisitorCards, toVisitorLogItems } from '@/types';
import { stringifyId } from '@/utils/formatters';

interface StaffFilters {
  keyword: string;
  status: 'all' | '1' | '2';
}

interface VisitorFilters {
  keyword: string;
  scope: 'all' | 'blacklist' | 'prompt';
}

interface CollabState {
  storeId: string;
  staffCards: EmployeeAccountCard[];
  visitorCards: VisitorCard[];
  visitorLogs: VisitorLogItem[];
  reminderItems: ReminderSettingCard[];
  selectedReminderRoomId: string;
  selectedStaffDetail: Record<string, unknown> | null;
  selectedVisitorDetail: VisitorCard | null;
  loading: boolean;
  saving: boolean;
  loadingMoreVisitors: boolean;
  loadingMoreVisitorLogs: boolean;
  error: string;
  staffFilters: StaffFilters;
  visitorFilters: VisitorFilters;
  visitorMeta: PaginationMeta;
  visitorPage: number;
  visitorPageSize: number;
  visitorLogMeta: PaginationMeta;
  visitorLogPage: number;
  visitorLogPageSize: number;
}

function matchesStaffStatus(item: EmployeeAccountCard, status: StaffFilters['status']): boolean {
  if (status === 'all') {
    return true;
  }

  if (status === '1') {
    return !item.statusText.includes('冻结');
  }

  return item.statusText.includes('冻结');
}

function matchesVisitorScope(item: VisitorCard, scope: VisitorFilters['scope']): boolean {
  if (scope === 'blacklist') {
    return item.isBlacklist;
  }

  if (scope === 'prompt') {
    return item.isVisitPrompt;
  }

  return true;
}

function buildVisitorQueryPayload(
  storeId: string,
  filters: VisitorFilters,
  page: number,
  pageSize: number,
): Record<string, unknown> {
  return {
    page,
    page_size: pageSize,
    store_id: storeId,
    search_word: filters.keyword.trim() || undefined,
    is_black: filters.scope === 'blacklist' ? 1 : undefined,
  };
}

export const useCollabStateStore = defineStore('merchant-collab-state', {
  state: (): CollabState => ({
    storeId: '',
    staffCards: [],
    visitorCards: [],
    visitorLogs: [],
    reminderItems: [],
    selectedReminderRoomId: '',
    selectedStaffDetail: null,
    selectedVisitorDetail: null,
    loading: false,
    saving: false,
    loadingMoreVisitors: false,
    loadingMoreVisitorLogs: false,
    error: '',
    staffFilters: {
      keyword: '',
      status: 'all',
    },
    visitorFilters: {
      keyword: '',
      scope: 'all',
    },
    visitorMeta: {},
    visitorPage: 1,
    visitorPageSize: 15,
    visitorLogMeta: {},
    visitorLogPage: 1,
    visitorLogPageSize: 10,
  }),
  getters: {
    filteredStaffCards(state): EmployeeAccountCard[] {
      const keyword = state.staffFilters.keyword.trim().toLowerCase();

      return state.staffCards.filter((item) => {
        const matchesKeyword = keyword === ''
          || item.name.toLowerCase().includes(keyword)
          || item.accountName.toLowerCase().includes(keyword)
          || item.mobile.toLowerCase().includes(keyword);

        return matchesKeyword && matchesStaffStatus(item, state.staffFilters.status);
      });
    },
    filteredVisitorCards(state): VisitorCard[] {
      const keyword = state.visitorFilters.keyword.trim().toLowerCase();

      return state.visitorCards.filter((item) => {
        const matchesKeyword = keyword === ''
          || item.name.toLowerCase().includes(keyword)
          || item.mobile.toLowerCase().includes(keyword)
          || item.note.toLowerCase().includes(keyword)
          || item.doorName.toLowerCase().includes(keyword);

        return matchesKeyword && matchesVisitorScope(item, state.visitorFilters.scope);
      });
    },
    selectedVisitor(state): VisitorCard | null {
      return state.selectedVisitorDetail;
    },
    selectedReminder(state): ReminderSettingCard | null {
      if (state.reminderItems.length === 0) {
        return null;
      }

      return state.reminderItems.find((item) => item.roomId === state.selectedReminderRoomId) || state.reminderItems[0] || null;
    },
  },
  actions: {
    setStoreId(storeId: string) {
      if (this.storeId !== storeId) {
        this.reminderItems = [];
        this.selectedReminderRoomId = '';
      }
      this.storeId = storeId;
    },
    clearReminderSelection() {
      this.selectedReminderRoomId = '';
    },
    selectReminder(roomId: string) {
      this.selectedReminderRoomId = stringifyId(roomId);
    },
    syncReminderSelection(preferredRoomId = this.selectedReminderRoomId): ReminderSettingCard | null {
      const normalizedRoomId = stringifyId(preferredRoomId);

      if (this.reminderItems.length === 0) {
        this.selectedReminderRoomId = '';
        return null;
      }

      const selectedReminder = this.reminderItems.find((item) => item.roomId === normalizedRoomId) || this.reminderItems[0] || null;
      this.selectedReminderRoomId = selectedReminder?.roomId || '';

      return selectedReminder;
    },
    clearSelectedVisitorDetail() {
      this.selectedVisitorDetail = null;
      this.visitorLogs = [];
      this.visitorLogMeta = {};
      this.visitorLogPage = 1;
    },
    setStaffKeyword(keyword: string) {
      this.staffFilters.keyword = keyword;
    },
    setStaffStatus(status: StaffFilters['status']) {
      this.staffFilters.status = status;
    },
    setVisitorKeyword(keyword: string) {
      this.visitorFilters.keyword = keyword;
    },
    setVisitorScope(scope: VisitorFilters['scope']) {
      this.visitorFilters.scope = scope;
    },
    setVisitorPage(page: number) {
      this.visitorPage = page;
    },
    resetVisitorPages() {
      this.visitorPage = 1;
    },
    resetVisitorLogPages() {
      this.visitorLogPage = 1;
    },
    async loadStaff(): Promise<void> {
      if (!this.storeId) {
        this.staffCards = [];
        return;
      }

      const payload = await collabApi.listCleaningStaff({ store_id: this.storeId }, { storeId: this.storeId });
      this.staffCards = toEmployeeAccountCards(payload);
    },
    async loadStaffDetail(id: string): Promise<void> {
      if (!id) {
        this.selectedStaffDetail = null;
        return;
      }

      this.selectedStaffDetail = await collabApi.getCleaningStaffDetail({ id, store_id: this.storeId }, { storeId: this.storeId });
    },
    async saveStaff(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.saveCleaningStaff(payload, { storeId: this.storeId || undefined });
        await this.loadStaff();
        const targetId = String(payload.id || payload.cleaning_id || '');
        if (targetId) {
          await this.loadStaffDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async loadVisitors(): Promise<void> {
      if (!this.storeId) {
        this.visitorCards = [];
        this.clearSelectedVisitorDetail();
        this.visitorMeta = {};
        return;
      }

      this.loading = true;
      this.error = '';
      try {
        this.resetVisitorPages();
        const result = await collabApi.listVisitors(buildVisitorQueryPayload(this.storeId, this.visitorFilters, 1, this.visitorPageSize), {
          storeId: this.storeId,
        });
        this.visitorPage = 1;
        this.visitorMeta = result.meta || {};
        this.visitorCards = toVisitorCards(result.items);
        this.clearSelectedVisitorDetail();
      } catch (error) {
        this.error = error instanceof Error ? error.message : '访客列表加载失败';
      } finally {
        this.loading = false;
      }
    },
    async loadMoreVisitors(): Promise<void> {
      const nextPage = Number(this.visitorMeta.current_page || this.visitorPage || 1) + 1;
      const totalPages = Number(this.visitorMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }

      this.loadingMoreVisitors = true;
      try {
        const result = await collabApi.listVisitors(
          buildVisitorQueryPayload(this.storeId, this.visitorFilters, nextPage, this.visitorPageSize),
          { storeId: this.storeId },
        );
        this.visitorPage = nextPage;
        this.visitorMeta = result.meta || {};
        this.visitorCards = [...this.visitorCards, ...toVisitorCards(result.items)];
      } finally {
        this.loadingMoreVisitors = false;
      }
    },
    async loadVisitorDetail(visitorId: string): Promise<void> {
      if (!visitorId) {
        this.clearSelectedVisitorDetail();
        return;
      }

      const result = await collabApi.getVisitorDetail(
        {
          visitor_id: visitorId,
          store_id: this.storeId,
          page: 1,
          page_size: this.visitorLogPageSize,
        },
        { storeId: this.storeId },
      );

      const detailCards = toVisitorCards([result.info]);
      const existing = this.visitorCards.find((item) => item.id === visitorId) || null;
      this.selectedVisitorDetail = detailCards[0] || existing || null;
      this.visitorLogs = toVisitorLogItems(result.items);
      this.visitorLogMeta = result.meta || {};
      this.visitorLogPage = Number(result.meta.current_page || 1);
    },
    async loadVisitorLogs(visitorId: string): Promise<void> {
      this.resetVisitorLogPages();
      const payload = await collabApi.getVisitorDetail(
        {
          visitor_id: visitorId,
          store_id: this.storeId,
          page: 1,
          page_size: this.visitorLogPageSize,
        },
        { storeId: this.storeId },
      );
      const detailCards = toVisitorCards([payload.info]);
      if (detailCards[0]) {
        this.selectedVisitorDetail = detailCards[0];
      }
      this.visitorLogs = toVisitorLogItems(payload.items);
      this.visitorLogMeta = payload.meta || {};
      this.visitorLogPage = Number(payload.meta.current_page || 1);
    },
    async loadMoreVisitorLogs(visitorId: string): Promise<void> {
      const nextPage = Number(this.visitorLogMeta.current_page || this.visitorLogPage || 1) + 1;
      const totalPages = Number(this.visitorLogMeta.total_pages || 0);
      if (totalPages > 0 && nextPage > totalPages) {
        return;
      }

      this.loadingMoreVisitorLogs = true;
      try {
        const payload = await collabApi.getVisitorDetail(
          {
            visitor_id: visitorId,
            store_id: this.storeId,
            page: nextPage,
            page_size: this.visitorLogPageSize,
          },
          { storeId: this.storeId },
        );
        this.visitorLogs = [...this.visitorLogs, ...toVisitorLogItems(payload.items)];
        this.visitorLogMeta = payload.meta || {};
        this.visitorLogPage = Number(payload.meta.current_page || nextPage);
      } finally {
        this.loadingMoreVisitorLogs = false;
      }
    },
    async loadReminderItems(): Promise<void> {
      if (!this.storeId) {
        this.reminderItems = [];
        this.selectedReminderRoomId = '';
        return;
      }

      const previousRoomId = this.selectedReminderRoomId;
      const payload = await collabApi.getReminderStoreList({ storeId: this.storeId || undefined });
      this.reminderItems = toReminderSettingCards(payload);
      this.syncReminderSelection(previousRoomId);
    },
    async loadBundle(): Promise<void> {
      this.loading = true;
      this.error = '';
      try {
        await Promise.all([this.loadStaff(), this.loadVisitors(), this.loadReminderItems()]);
      } catch (error) {
        this.error = error instanceof Error ? error.message : '协同信息加载失败';
      } finally {
        this.loading = false;
      }
    },
    async saveVisitor(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.saveVisitor(payload, { storeId: this.storeId || undefined });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || '');
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateVisitorAdmin(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.updateVisitorAdmin(payload, { storeId: this.storeId || undefined });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || '');
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateVisitorRemark(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.updateVisitorRemark(payload, { storeId: this.storeId || undefined });
        await this.loadVisitors();
        const targetId = String(payload.visitor_id || payload.id || '');
        if (targetId) {
          await this.loadVisitorDetail(targetId);
        }
      } finally {
        this.saving = false;
      }
    },
    async updateReminderSetting(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.updateReminderSetting(payload, { storeId: this.storeId || undefined });
        await this.loadReminderItems();
      } finally {
        this.saving = false;
      }
    },
    async resetReminderUsage(payload: Record<string, unknown>): Promise<void> {
      this.saving = true;
      try {
        await collabApi.updateReminderSetting(payload, { storeId: this.storeId || undefined });
        await this.loadReminderItems();
      } finally {
        this.saving = false;
      }
    },
    async saveReminderSetting(payload: {
      roomId: string;
      enabled: boolean;
      thresholdHours: number;
    }): Promise<void> {
      const roomId = stringifyId(payload.roomId);
      if (!roomId) {
        return;
      }

      const thresholdSeconds = Math.max(0, Math.floor(payload.thresholdHours * 3600));

      this.saving = true;
      try {
        await collabApi.updateReminderSetting(
          {
            id: roomId,
            carport_id: roomId,
            store_id: this.storeId,
            remind_enabled: payload.enabled ? '1' : '0',
            datas: [
              { field: 'tn_time_long', value: thresholdSeconds },
              { field: 'tn_remind_flag', value: payload.enabled ? 1 : 0 },
            ],
          },
          { storeId: this.storeId || undefined },
        );
        await this.loadReminderItems();
        this.syncReminderSelection(roomId);
      } finally {
        this.saving = false;
      }
    },
    async resetReminderUsageByRoomId(roomId: string): Promise<void> {
      const normalizedRoomId = stringifyId(roomId);
      if (!normalizedRoomId) {
        return;
      }

      this.saving = true;
      try {
        await collabApi.updateReminderSetting(
          {
            id: normalizedRoomId,
            carport_id: normalizedRoomId,
            store_id: this.storeId,
            datas: [
              { field: 'tn_use_time_long', value: 0 },
              { field: 'tn_remind_flag', value: 0 },
            ],
          },
          { storeId: this.storeId || undefined },
        );
        await this.loadReminderItems();
        this.syncReminderSelection(normalizedRoomId);
      } finally {
        this.saving = false;
      }
    },
  },
});
