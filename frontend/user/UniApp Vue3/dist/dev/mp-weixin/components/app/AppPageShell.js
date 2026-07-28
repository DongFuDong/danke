"use strict";
const common_vendor = require("../../common/vendor.js");
const utils_navigation = require("../../utils/navigation.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "AppPageShell",
  props: {
    title: {},
    subtitle: { default: "" },
    showBack: { type: Boolean, default: false },
    hideHeader: { type: Boolean, default: false }
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !_ctx.hideHeader
      }, !_ctx.hideHeader ? common_vendor.e({
        b: _ctx.showBack
      }, _ctx.showBack ? {
        c: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateBack)(), "cf")
      } : {}, {
        d: common_vendor.t(_ctx.title),
        e: _ctx.subtitle
      }, _ctx.subtitle ? {
        f: common_vendor.t(_ctx.subtitle)
      } : {}) : {});
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-dfc2fbc3"]]);
wx.createComponent(Component);
