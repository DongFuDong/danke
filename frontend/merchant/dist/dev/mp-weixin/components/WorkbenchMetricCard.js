"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "WorkbenchMetricCard",
  props: {
    title: {},
    value: {},
    subtitle: {},
    trend: {},
    tone: {}
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.title),
        b: _ctx.trend
      }, _ctx.trend ? {
        c: common_vendor.t(_ctx.trend)
      } : {}, {
        d: common_vendor.t(_ctx.value),
        e: common_vendor.t(_ctx.subtitle),
        f: common_vendor.n(_ctx.tone ? `metric-card--${_ctx.tone}` : "metric-card--primary")
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-ee3cdd6a"]]);
wx.createComponent(Component);
