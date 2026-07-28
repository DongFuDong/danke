"use strict";
const common_vendor = require("../common/vendor.js");
const common_assets = require("../common/assets.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "BoardRoomCard",
  props: {
    item: {}
  },
  emits: ["open"],
  setup(__props, { emit: __emit }) {
    const emit = __emit;
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.n(`room-card__stripe--${_ctx.item.roomStateTone}`),
        b: common_assets._imports_0,
        c: common_vendor.t(_ctx.item.roomName),
        d: common_vendor.t(_ctx.item.categoryName),
        e: common_vendor.t(_ctx.item.roomStateText),
        f: common_vendor.n(`status-tag--${_ctx.item.roomStateTone}`),
        g: common_vendor.t(_ctx.item.currentOrderText),
        h: common_vendor.f(_ctx.item.availableActions.slice(0, 4), (action, k0, i0) => {
          return {
            a: common_vendor.t(action),
            b: action
          };
        }),
        i: _ctx.item.availableActions.length === 0
      }, _ctx.item.availableActions.length === 0 ? {} : {}, {
        j: common_vendor.o(($event) => emit("open", _ctx.item), "e2")
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-f33154cd"]]);
wx.createComponent(Component);
