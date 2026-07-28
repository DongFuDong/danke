"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "PageSectionCard",
  props: {
    title: {},
    description: {},
    compact: { type: Boolean }
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.title),
        b: _ctx.description
      }, _ctx.description ? {
        c: common_vendor.t(_ctx.description)
      } : {}, {
        d: _ctx.compact ? 1 : ""
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-6b8e043b"]]);
wx.createComponent(Component);
