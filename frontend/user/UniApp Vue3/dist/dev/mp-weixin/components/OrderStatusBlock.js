"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "OrderStatusBlock",
  props: {
    title: {},
    statusText: {},
    detail: {}
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.title),
        b: common_vendor.t(_ctx.statusText),
        c: _ctx.detail
      }, _ctx.detail ? {
        d: common_vendor.t(_ctx.detail)
      } : {});
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-f2a12a21"]]);
wx.createComponent(Component);
