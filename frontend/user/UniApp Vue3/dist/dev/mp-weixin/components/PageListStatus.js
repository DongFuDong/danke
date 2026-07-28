"use strict";
const common_vendor = require("../common/vendor.js");
if (!Math) {
  (PageSkeletonList + PageErrorState + PageEmptyState)();
}
const PageEmptyState = () => "./PageEmptyState.js";
const PageErrorState = () => "./PageErrorState.js";
const PageSkeletonList = () => "./PageSkeletonList.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "PageListStatus",
  props: {
    loading: { type: Boolean, default: false },
    error: { default: "" },
    empty: { type: Boolean, default: false },
    emptyTitle: { default: "暂无数据" },
    emptyDescription: { default: "当前筛选条件下还没有可展示的内容。" },
    errorTitle: { default: "加载失败" },
    retryText: { default: "重新加载" },
    skeletonRows: { default: 4 }
  },
  emits: ["retry"],
  setup(__props, { emit: __emit }) {
    const emit = __emit;
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: _ctx.loading
      }, _ctx.loading ? {
        b: common_vendor.p({
          rows: _ctx.skeletonRows
        })
      } : _ctx.error ? {
        d: common_vendor.p({
          title: _ctx.errorTitle,
          description: _ctx.error
        }),
        e: common_vendor.t(_ctx.retryText),
        f: common_vendor.o(($event) => emit("retry"), "62")
      } : _ctx.empty ? {
        h: common_vendor.p({
          title: _ctx.emptyTitle,
          description: _ctx.emptyDescription
        })
      } : {}, {
        c: _ctx.error,
        g: _ctx.empty
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-4b7ec195"]]);
wx.createComponent(Component);
