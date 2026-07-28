import { defineStore } from 'pinia';
import { priceRuleApi, roomApi, storeApi, type PackagePricePlan, type PriceRule, type Room, type RoomCategory, type Store } from '@/api';
import type { PriceRuleSummaryCard, StoreProfileView, StoreRoomListItem } from '@/types';
import { toPriceRuleSummaryCards, toSegmentRuleSummaryCards, toStoreProfileView, toStoreRoomListItem } from '@/types';

interface StoreConfigState {
  storeId: string;
  profile: StoreProfileView | null;
  rawStore: Store | null;
  rooms: StoreRoomListItem[];
  rawRooms: Room[];
  roomCategories: RoomCategory[];
  pricingCards: PriceRuleSummaryCard[];
  rawPricePlans: PackagePricePlan[];
  rawSegmentRules: PriceRule[];
  businessHours: Record<string, unknown> | null;
  loading: boolean;
  saving: boolean;
  error: string;
}

function stringifyId(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === 'string' && value.trim() !== '') {
    return value.trim();
  }
  return '';
}

export const useStoreConfigStateStore = defineStore('merchant-store-config-state', {
  state: (): StoreConfigState => ({
    storeId: '',
    profile: null,
    rawStore: null,
    rooms: [],
    rawRooms: [],
    roomCategories: [],
    pricingCards: [],
    rawPricePlans: [],
    rawSegmentRules: [],
    businessHours: null,
    loading: false,
    saving: false,
    error: '',
  }),
  getters: {
    packagePricingCards: (state): PriceRuleSummaryCard[] => state.pricingCards.filter((item) => item.kind === 'package'),
    segmentPricingCards: (state): PriceRuleSummaryCard[] => state.pricingCards.filter((item) => item.kind === 'segment'),
    pricingCategoryCount: (state): number => {
      const categoryKeys = new Set<string>();
      state.pricingCards.forEach((item) => {
        if (item.kind !== 'segment') {
          return;
        }

        const categoryKey = item.categoryId || item.categoryName;
        if (categoryKey) {
          categoryKeys.add(categoryKey);
        }
      });

      return categoryKeys.size;
    },
  },
  actions: {
    setStoreId(storeId: string) {
      this.storeId = storeId;
    },
    async loadStoreBundle(storeId: string): Promise<void> {
      this.storeId = storeId;
      this.loading = true;
      this.error = '';

      try {
        const [store, rooms, plans, businessHours] = await Promise.all([
          storeApi.detail(storeId, { storeId }),
          roomApi.list(storeId, {}, { storeId }),
          priceRuleApi.listPackagePricePlans(storeId, {}, { storeId }),
          storeApi.businessHours(storeId, { storeId }),
        ]);
        const categoryItems = await roomApi.categories(storeId, {}, { storeId });
        const segmentRuleResults = await Promise.allSettled(
          categoryItems.items.map((item) => {
            const categoryId = item.categoryId ?? item.category_id ?? item.id;
            return categoryId ? priceRuleApi.listSegmentRules(categoryId, { storeId }) : Promise.resolve(null);
          }),
        );
        const segmentRules = segmentRuleResults
          .filter((result): result is PromiseFulfilledResult<PriceRule | null> => result.status === 'fulfilled')
          .map((result) => result.value)
          .filter((item): item is PriceRule => Boolean(item));

        this.rawStore = store;
        this.profile = toStoreProfileView(store);
        this.rawRooms = rooms.items;
        this.rooms = rooms.items.map((item) => toStoreRoomListItem(item));
        this.roomCategories = categoryItems.items;
        this.rawPricePlans = plans.items;
        this.rawSegmentRules = segmentRules;
        this.pricingCards = [
          ...toPriceRuleSummaryCards(plans.items),
          ...toSegmentRuleSummaryCards(segmentRules, categoryItems.items),
        ];
        this.businessHours = businessHours;
      } catch (error) {
        this.error = error instanceof Error ? error.message : '门店配置加载失败';
      } finally {
        this.loading = false;
      }
    },
    async updateProfile(payload: Record<string, unknown>): Promise<void> {
      if (!this.storeId) {
        return;
      }

      this.saving = true;
      try {
        const store = await storeApi.update(this.storeId, payload, { storeId: this.storeId });
        this.rawStore = store;
        this.profile = toStoreProfileView(store);
      } finally {
        this.saving = false;
      }
    },
    async updateStoreMedia(payload: Record<string, unknown>): Promise<void> {
      if (!this.storeId) {
        return;
      }

      this.saving = true;
      try {
        await storeApi.updateMedia(this.storeId, payload, { storeId: this.storeId });
        const store = await storeApi.detail(this.storeId, { storeId: this.storeId });
        this.rawStore = store;
        this.profile = toStoreProfileView(store);
      } finally {
        this.saving = false;
      }
    },
    async updateBusinessHours(payload: Record<string, unknown>): Promise<void> {
      if (!this.storeId) {
        return;
      }

      this.saving = true;
      try {
        this.businessHours = await storeApi.updateBusinessHours(this.storeId, payload, { storeId: this.storeId });
      } finally {
        this.saving = false;
      }
    },
    async reloadRooms(): Promise<void> {
      if (!this.storeId) {
        return;
      }

      const rooms = await roomApi.list(this.storeId, {}, { storeId: this.storeId });
      this.rawRooms = rooms.items;
      this.rooms = rooms.items.map((item) => toStoreRoomListItem(item));
    },
    roomCountText(): string {
      return String(this.rooms.length);
    },
    selectedRoom(roomId: string): StoreRoomListItem | null {
      return this.rooms.find((item) => stringifyId(item.roomId) === stringifyId(roomId)) || null;
    },
  },
});
