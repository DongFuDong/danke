"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "StoreSwitchBar",
  props: {
    currentStoreId: {},
    visibleStores: {}
  },
  emits: ["select"],
  setup(__props, { emit: __emit }) {
    const props = __props;
    const emit = __emit;
    const currentStoreLabel = common_vendor.computed(() => {
      const matched = props.visibleStores.find(
        (store) => String(store.storeId || store.store_id || store.id) === props.currentStoreId
      );
      return (matched == null ? void 0 : matched.storeName) || (matched == null ? void 0 : matched.store_name) || "当前门店";
    });
    function handleSwitch() {
      const next = props.visibleStores.find(
        (store) => String(store.storeId || store.store_id || store.id) !== props.currentStoreId
      );
      if (next) {
        emit("select", next);
      }
    }
    return (_ctx, _cache) => {
      return {
        a: common_vendor.t(currentStoreLabel.value),
        b: common_vendor.o(handleSwitch, "b1")
      };
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-553c1e97"]]);
wx.createComponent(Component);
