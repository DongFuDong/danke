"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "StoreCard",
  props: {
    card: {}
  },
  emits: ["select"],
  setup(__props, { emit: __emit }) {
    const props = __props;
    const emit = __emit;
    const statusTag = common_vendor.computed(() => {
      if (props.card.businessStatus === "OPEN") {
        return "营业中";
      }
      if (props.card.businessStatus === "PAUSED") {
        return "暂停营业";
      }
      if (props.card.businessStatus === "MAINTENANCE_UPGRADE") {
        return "装修中";
      }
      return props.card.businessStatusText || "待确认";
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: _ctx.card.cover
      }, _ctx.card.cover ? {
        b: _ctx.card.cover
      } : {}, {
        c: common_vendor.t(statusTag.value),
        d: common_vendor.t(_ctx.card.title),
        e: common_vendor.t(_ctx.card.address || "地址待补充"),
        f: common_vendor.t(statusTag.value),
        g: common_vendor.t(_ctx.card.distanceText || "--"),
        h: common_vendor.o(($event) => emit("select"), "e6")
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-3f7d272a"]]);
wx.createComponent(Component);
