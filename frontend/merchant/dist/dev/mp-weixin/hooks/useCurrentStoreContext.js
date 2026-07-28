"use strict";
const common_vendor = require("../common/vendor.js");
require("../stores/index.js");
const types_mappers = require("../types/mappers.js");
const stores_merchantSession = require("../stores/merchantSession.js");
const stores_storeContext = require("../stores/storeContext.js");
function useCurrentStoreContext() {
  const sessionStore = stores_merchantSession.useMerchantSessionStore();
  const storeContextStore = stores_storeContext.useMerchantStoreContextStore();
  const activeStore = common_vendor.computed(() => storeContextStore.currentStore || sessionStore.currentStore || null);
  const activeVisibleStores = common_vendor.computed(
    () => storeContextStore.visibleStores.length > 0 ? storeContextStore.visibleStores : sessionStore.visibleStores
  );
  return {
    currentStore: activeStore,
    visibleStores: activeVisibleStores,
    currentStoreSummary: common_vendor.computed(() => types_mappers.toCurrentStoreContext(activeStore.value, activeVisibleStores.value.length))
  };
}
exports.useCurrentStoreContext = useCurrentStoreContext;
