"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "AmountInfoBar",
  props: {
    title: {},
    value: {},
    detail: {}
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.title),
        b: _ctx.detail
      }, _ctx.detail ? {
        c: common_vendor.t(_ctx.detail)
      } : {}, {
        d: common_vendor.t(_ctx.value)
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-a148d4cc"]]);
wx.createComponent(Component);
