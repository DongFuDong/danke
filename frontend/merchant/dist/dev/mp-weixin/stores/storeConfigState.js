"use strict";
const common_vendor = require("../common/vendor.js");
const api_roomApi = require("../api/roomApi.js");
const api_storeApi = require("../api/storeApi.js");
const api_priceRuleApi = require("../api/priceRuleApi.js");
const types_mappers = require("../types/mappers.js");
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value.trim();
  }
  return "";
}
const useStoreConfigStateStore = common_vendor.defineStore("merchant-store-config-state", {
  state: () => ({
    storeId: "",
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
    error: ""
  }),
  getters: {
    packagePricingCards: (state) => state.pricingCards.filter((item) => item.kind === "package"),
    segmentPricingCards: (state) => state.pricingCards.filter((item) => item.kind === "segment"),
    pricingCategoryCount: (state) => {
      const categoryKeys = /* @__PURE__ */ new Set();
      state.pricingCards.forEach((item) => {
        if (item.kind !== "segment") {
          return;
        }
        const categoryKey = item.categoryId || item.categoryName;
        if (categoryKey) {
          categoryKeys.add(categoryKey);
        }
      });
      return categoryKeys.size;
    }
  },
  actions: {
    setStoreId(storeId) {
      this.storeId = storeId;
    },
    async loadStoreBundle(storeId) {
      this.storeId = storeId;
      this.loading = true;
      this.error = "";
      try {
        const [store, rooms, plans, businessHours] = await Promise.all([
          api_storeApi.storeApi.detail(storeId, { storeId }),
          api_roomApi.roomApi.list(storeId, {}, { storeId }),
          api_priceRuleApi.priceRuleApi.listPackagePricePlans(storeId, {}, { storeId }),
          api_storeApi.storeApi.businessHours(storeId, { storeId })
        ]);
        const categoryItems = await api_roomApi.roomApi.categories(storeId, {}, { storeId });
        const segmentRuleResults = await Promise.allSettled(
          categoryItems.items.map((item) => {
            const categoryId = item.categoryId ?? item.category_id ?? item.id;
            return categoryId ? api_priceRuleApi.priceRuleApi.listSegmentRules(categoryId, { storeId }) : Promise.resolve(null);
          })
        );
        const segmentRules = segmentRuleResults.filter((result) => result.status === "fulfilled").map((result) => result.value).filter((item) => Boolean(item));
        this.rawStore = store;
        this.profile = types_mappers.toStoreProfileView(store);
        this.rawRooms = rooms.items;
        this.rooms = rooms.items.map((item) => types_mappers.toStoreRoomListItem(item));
        this.roomCategories = categoryItems.items;
        this.rawPricePlans = plans.items;
        this.rawSegmentRules = segmentRules;
        this.pricingCards = [
          ...types_mappers.toPriceRuleSummaryCards(plans.items),
          ...types_mappers.toSegmentRuleSummaryCards(segmentRules, categoryItems.items)
        ];
        this.businessHours = businessHours;
      } catch (error) {
        this.error = error instanceof Error ? error.message : "门店配置加载失败";
      } finally {
        this.loading = false;
      }
    },
    async updateProfile(payload) {
      if (!this.storeId) {
        return;
      }
      this.saving = true;
      try {
        const store = await api_storeApi.storeApi.update(this.storeId, payload, { storeId: this.storeId });
        this.rawStore = store;
        this.profile = types_mappers.toStoreProfileView(store);
      } finally {
        this.saving = false;
      }
    },
    async updateStoreMedia(payload) {
      if (!this.storeId) {
        return;
      }
      this.saving = true;
      try {
        await api_storeApi.storeApi.updateMedia(this.storeId, payload, { storeId: this.storeId });
        const store = await api_storeApi.storeApi.detail(this.storeId, { storeId: this.storeId });
        this.rawStore = store;
        this.profile = types_mappers.toStoreProfileView(store);
      } finally {
        this.saving = false;
      }
    },
    async updateBusinessHours(payload) {
      if (!this.storeId) {
        return;
      }
      this.saving = true;
      try {
        this.businessHours = await api_storeApi.storeApi.updateBusinessHours(this.storeId, payload, { storeId: this.storeId });
      } finally {
        this.saving = false;
      }
    },
    async reloadRooms() {
      if (!this.storeId) {
        return;
      }
      const rooms = await api_roomApi.roomApi.list(this.storeId, {}, { storeId: this.storeId });
      this.rawRooms = rooms.items;
      this.rooms = rooms.items.map((item) => types_mappers.toStoreRoomListItem(item));
    },
    roomCountText() {
      return String(this.rooms.length);
    },
    selectedRoom(roomId) {
      return this.rooms.find((item) => stringifyId(item.roomId) === stringifyId(roomId)) || null;
    }
  }
});
exports.useStoreConfigStateStore = useStoreConfigStateStore;
