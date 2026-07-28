import { defineStore } from 'pinia';
import {
  createMerchantOrderListPageState,
  merchantOrderApi,
  merchantReservationApi,
  type CompatibleMerchantOrder,
  type MerchantOrderFilterModel,
  type MerchantOrderResource,
  type OrderDetailResource,
  type PaginationMeta,
} from '@/api';
import type { MerchantOrderCard, MerchantOrderDetailView } from '@/types';
import { toMerchantOrderCard, toMerchantOrderDetailView } from '@/types';

interface MerchantOrderState {
  storeId: string;
  filters: MerchantOrderFilterModel;
  keyword: string;
  status: string;
  items: MerchantOrderCard[];
  rawItems: Array<CompatibleMerchantOrder<MerchantOrderResource>>;
  meta: PaginationMeta;
  pendingCount: number;
  selectedOrderNo: string;
  selectedOrderDetail: MerchantOrderDetailView | null;
  selectedOrderRaw: OrderDetailResource | null;
  loading: boolean;
  detailLoading: boolean;
  actionLoading: boolean;
  error: string;
  detailError: string;
  lastLoadedAt: string;
}

function nowIso(): string {
  return new Date().toISOString();
}

function today(): string {
  const current = new Date();
  const year = current.getFullYear();
  const month = `${current.getMonth() + 1}`.padStart(2, '0');
  const day = `${current.getDate()}`.padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function findPendingCount(items: MerchantOrderCard[]): number {
  return items.filter((item) => ['待支付', '待使用'].includes(item.statusText)).length;
}

function buildRenewPayload(durationMinutes: number, roomId?: string) {
  return {
    duration_minutes: durationMinutes,
    duration_seconds: durationMinutes * 60,
    play_time: durationMinutes * 60,
    room_id: roomId || undefined,
    remark: 'merchant_order_renew',
  };
}

function buildChangeRoomPayload(targetRoomId: string) {
  return {
    room_id: targetRoomId,
    target_room_id: targetRoomId,
    targetRoomId: targetRoomId,
    remark: 'merchant_order_change_room',
  };
}

export const useMerchantOrderStateStore = defineStore('merchant-order-state', {
  state: (): MerchantOrderState => ({
    storeId: '',
    filters: createMerchantOrderListPageState().filters,
    keyword: '',
    status: '',
    items: [],
    rawItems: [],
    meta: {},
    pendingCount: 0,
    selectedOrderNo: '',
    selectedOrderDetail: null,
    selectedOrderRaw: null,
    loading: false,
    detailLoading: false,
    actionLoading: false,
    error: '',
    detailError: '',
    lastLoadedAt: '',
  }),
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
      this.filters.store_id = storeId || null;
    },
    setStatus(status: string) {
      this.status = status;
      this.filters.order_status = status || null;
      this.filters.page = 1;
    },
    setKeyword(keyword: string) {
      this.keyword = keyword;
      this.filters.keyword = keyword || undefined;
      this.filters.page = 1;
    },
    setPage(page: number) {
      this.filters.page = page;
    },
    resetFilters() {
      this.filters = createMerchantOrderListPageState({
        store_id: this.storeId || null,
      }).filters;
      this.keyword = '';
      this.status = '';
    },
    async loadOrders(storeId: string): Promise<void> {
      const previousStoreId = this.storeId;
      const shouldKeepPreviousItems = previousStoreId === storeId && this.items.length > 0;
      this.storeId = storeId;
      this.filters.store_id = storeId || null;
      this.loading = true;
      this.error = '';

      try {
        const payload = await merchantOrderApi.list({
          ...this.filters,
          store_id: storeId,
        });

        this.rawItems = payload.items;
        this.items = payload.items.map((item) => toMerchantOrderCard(item));
        this.meta = payload.meta;
        this.pendingCount = findPendingCount(this.items);
        this.lastLoadedAt = nowIso();
      } catch (error) {
        this.error = error instanceof Error ? error.message : '订单加载失败';
        if (!shouldKeepPreviousItems) {
          this.items = [];
          this.rawItems = [];
          this.meta = {};
          this.pendingCount = 0;
        }
      } finally {
        this.loading = false;
      }
    },
    async loadTodayPendingCount(storeId: string): Promise<number> {
      const payload = await merchantOrderApi.list({
        store_id: storeId,
        order_status: 'PENDING_PAYMENT',
        page: 1,
        page_size: 100,
        date_from: today(),
        date_to: today(),
      });

      return payload.meta.total || payload.items.length;
    },
    async loadTodayOrderCount(storeId: string): Promise<number> {
      const payload = await merchantOrderApi.list({
        store_id: storeId,
        page: 1,
        page_size: 100,
        date_from: today(),
        date_to: today(),
      });

      return payload.meta.total || payload.items.length;
    },
    async loadOrderDetail(orderNo: string): Promise<void> {
      const previousOrderNo = this.selectedOrderNo;
      const shouldKeepPreviousDetail = previousOrderNo === orderNo && Boolean(this.selectedOrderDetail);
      this.selectedOrderNo = orderNo;
      this.detailLoading = true;
      this.detailError = '';

      try {
        const detail = await merchantOrderApi.detail(orderNo, {
          storeId: this.storeId || undefined,
        });
        this.selectedOrderRaw = detail;
        this.selectedOrderDetail = toMerchantOrderDetailView(detail);
      } catch (error) {
        this.detailError = error instanceof Error ? error.message : '订单详情加载失败';
        if (!shouldKeepPreviousDetail) {
          this.selectedOrderRaw = null;
          this.selectedOrderDetail = null;
        }
      } finally {
        this.detailLoading = false;
      }
    },
    async renewOrder(orderNo: string, durationMinutes: number, roomId?: string): Promise<void> {
      this.actionLoading = true;

      try {
        await merchantOrderApi.renew(orderNo, buildRenewPayload(durationMinutes, roomId), {
          storeId: this.storeId || undefined,
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve(),
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async changeRoom(orderNo: string, targetRoomId: string): Promise<void> {
      this.actionLoading = true;

      try {
        await merchantOrderApi.changeRoom(orderNo, buildChangeRoomPayload(targetRoomId), {
          storeId: this.storeId || undefined,
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve(),
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async finishOrder(orderNo: string): Promise<void> {
      this.actionLoading = true;

      try {
        await merchantOrderApi.finish(
          orderNo,
          {
            com_close: 1,
            remark: 'merchant_order_finish',
          },
          {
            storeId: this.storeId || undefined,
          },
        );
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo === orderNo ? this.loadOrderDetail(orderNo) : Promise.resolve(),
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
    async cancelReservation(orderNoOrReservationNo: string): Promise<void> {
      this.actionLoading = true;

      try {
        const payload: Record<string, unknown> = {};
        if (this.selectedOrderRaw?.basic_info?.reservation_no) {
          payload.reservation_no = this.selectedOrderRaw.basic_info.reservation_no;
        }
        if (this.selectedOrderRaw?.basic_info?.prebook_id) {
          payload.prebook_id = this.selectedOrderRaw.basic_info.prebook_id;
        }

        await merchantReservationApi.cancelReservation(orderNoOrReservationNo, payload, {
          storeId: this.storeId || undefined,
        });
        await Promise.all([
          this.loadOrders(this.storeId),
          this.selectedOrderNo ? this.loadOrderDetail(this.selectedOrderNo) : Promise.resolve(),
        ]);
      } finally {
        this.actionLoading = false;
      }
    },
  },
});
