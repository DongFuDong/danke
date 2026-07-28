"use strict";
const common_vendor = require("../../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "MerchantPageShell",
  props: {
    title: {},
    subtitle: {},
    heroSubtitle: {},
    showBack: { type: Boolean, default: false }
  },
  setup(__props) {
    function handleBack() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.navigateBack) == null ? void 0 : _a.call(runtime, { delta: 1 });
    }
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: _ctx.showBack
      }, _ctx.showBack ? {
        b: common_vendor.o(handleBack, "63")
      } : {}, {
        c: common_vendor.t(_ctx.title),
        d: _ctx.heroSubtitle || _ctx.subtitle
      }, _ctx.heroSubtitle || _ctx.subtitle ? {
        e: common_vendor.t(_ctx.heroSubtitle || _ctx.subtitle)
      } : {});
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-8b786955"]]);
wx.createComponent(Component);
