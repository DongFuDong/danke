"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "PermissionEmptyState",
  props: {
    title: {},
    description: {}
  },
  setup(__props) {
    return (_ctx, _cache) => {
      return {
        a: common_vendor.t(_ctx.title || "暂无权限"),
        b: common_vendor.t(_ctx.description || "当前账号没有访问此页面或执行该动作的权限。")
      };
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-d938325d"]]);
wx.createComponent(Component);
