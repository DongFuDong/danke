"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "SectionCard",
  props: {
    title: {},
    subtitle: {}
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.title),
        b: _ctx.subtitle
      }, _ctx.subtitle ? {
        c: common_vendor.t(_ctx.subtitle)
      } : {});
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-b3ada238"]]);
wx.createComponent(Component);
