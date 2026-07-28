"use strict";
const common_vendor = require("../common/vendor.js");
const utils_storage = require("../utils/storage.js");
const STORE_CONTEXT_STORAGE_KEY = "supereggshell-merchant-store-context";
const LEGACY_STORE_ID_KEY = "store_id";
const defaultState = {
  currentStoreId: "",
  currentStoreName: "",
  recentStoreIds: [],
  currentStore: null,
  visibleStores: []
};
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  return "";
}
const useMerchantStoreContextStore = common_vendor.defineStore("merchant-store-context", {
  state: () => ({
    ...defaultState
  }),
  actions: {
    hydrate() {
      const persisted = utils_storage.readStorage(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: "",
        currentStoreName: "",
        recentStoreIds: []
      });
      const legacyStoreId = utils_storage.readStorage(LEGACY_STORE_ID_KEY, "");
      this.currentStoreId = persisted.currentStoreId || legacyStoreId;
      this.currentStoreName = persisted.currentStoreName || "";
      this.recentStoreIds = Array.isArray(persisted.recentStoreIds) ? persisted.recentStoreIds : [];
    },
    setVisibleStores(stores) {
      this.visibleStores = Array.isArray(stores) ? stores : [];
      if (!this.currentStore && this.visibleStores.length > 0) {
        this.setCurrentStore(this.visibleStores[0]);
      }
    },
    setCurrentStore(store) {
      this.currentStore = store;
      this.currentStoreId = stringifyId((store == null ? void 0 : store.storeId) ?? (store == null ? void 0 : store.store_id) ?? (store == null ? void 0 : store.id));
      this.currentStoreName = (store == null ? void 0 : store.storeName) || (store == null ? void 0 : store.store_name) || "";
      this.recentStoreIds = [this.currentStoreId, ...this.recentStoreIds.filter((item) => item !== this.currentStoreId)].filter(Boolean).slice(0, 10);
      this.persist();
    },
    persist() {
      utils_storage.writeStorage(STORE_CONTEXT_STORAGE_KEY, {
        currentStoreId: this.currentStoreId,
        currentStoreName: this.currentStoreName,
        recentStoreIds: this.recentStoreIds
      });
      utils_storage.writeStorage(LEGACY_STORE_ID_KEY, this.currentStoreId);
    },
    clear() {
      Object.assign(this, defaultState);
      this.persist();
    }
  }
});
exports.useMerchantStoreContextStore = useMerchantStoreContextStore;
