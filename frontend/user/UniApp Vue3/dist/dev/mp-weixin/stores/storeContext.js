"use strict";
const common_vendor = require("../common/vendor.js");
const types_userViews = require("../types/userViews.js");
const utils_storage = require("../utils/storage.js");
const STORE_CONTEXT_STORAGE_KEY = "supereggshell-user-store-context";
const LEGACY_LAST_STORE_KEY = "wx_last_store_id";
const defaultState = {
  currentStoreId: "",
  currentStoreName: "",
  recentStoreIds: [],
  currentCityCode: "",
  currentCityName: "",
  currentStore: null
};
const useStoreContextStore = common_vendor.defineStore("user-store-context", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: "",
        currentStoreName: "",
        recentStoreIds: [],
        currentCityCode: "",
        currentCityName: ""
      });
      const legacyStoreId = utils_storage.readStorage(LEGACY_LAST_STORE_KEY, "");
      this.currentStoreId = persisted.currentStoreId || legacyStoreId;
      this.currentStoreName = persisted.currentStoreName;
      this.recentStoreIds = Array.isArray(persisted.recentStoreIds) ? persisted.recentStoreIds : [];
      this.currentCityCode = persisted.currentCityCode || "";
      this.currentCityName = persisted.currentCityName || "";
    },
    setCurrentCity(payload) {
      this.currentCityCode = payload.cityCode || "";
      this.currentCityName = payload.cityName || "";
      this.persist();
    },
    setCurrentStore(store) {
      if (!store) {
        this.currentStore = null;
        this.currentStoreId = "";
        this.currentStoreName = "";
        this.persist();
        return;
      }
      const normalized = "title" in store && "businessStatusText" in store ? store : types_userViews.toStoreCard(store);
      this.currentStore = normalized;
      this.currentStoreId = normalized.id;
      this.currentStoreName = normalized.title;
      this.recentStoreIds = [normalized.id, ...this.recentStoreIds.filter((item) => item !== normalized.id)].slice(0, 10);
      this.persist();
    },
    persist() {
      const payload = {
        currentStoreId: this.currentStoreId,
        currentStoreName: this.currentStoreName,
        recentStoreIds: this.recentStoreIds,
        currentCityCode: this.currentCityCode,
        currentCityName: this.currentCityName
      };
      utils_storage.writeStorage(STORE_CONTEXT_STORAGE_KEY, payload);
      utils_storage.writeStorage(LEGACY_LAST_STORE_KEY, this.currentStoreId);
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    }
  }
});
exports.useStoreContextStore = useStoreContextStore;
