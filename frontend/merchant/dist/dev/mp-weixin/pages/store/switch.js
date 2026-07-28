"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  (StoreSwitchBar + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "switch",
  setup(__props) {
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const storeContextStore = stores_storeContext.useMerchantStoreContextStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    function handleSelectStore(store) {
      sessionStore.setCurrentStore(store);
      storeContextStore.setCurrentStore(store);
    }
    return (_ctx, _cache) => {
      return {
        a: common_vendor.o(handleSelectStore, "8d"),
        b: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        c: common_vendor.p({
          title: "切换门店",
          subtitle: "门店工作上下文统一切换入口"
        })
      };
    };
  }
});
wx.createPage(_sfc_main);
