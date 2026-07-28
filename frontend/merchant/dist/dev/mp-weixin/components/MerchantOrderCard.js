"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "MerchantOrderCard",
  props: {
    item: {}
  },
  emits: ["open"],
  setup(__props, { emit: __emit }) {
    const emit = __emit;
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(_ctx.item.orderNo),
        b: common_vendor.t(_ctx.item.statusText),
        c: common_vendor.n(`status-tag--${_ctx.item.statusTone}`),
        d: common_vendor.t(_ctx.item.orderTypeText),
        e: common_vendor.t(_ctx.item.roomName),
        f: common_vendor.t(_ctx.item.storeName),
        g: common_vendor.t(_ctx.item.amountText),
        h: common_vendor.t(_ctx.item.createdAt),
        i: common_vendor.t(_ctx.item.paymentStatusText),
        j: common_vendor.t(_ctx.item.refundStatusText),
        k: _ctx.item.canRenew
      }, _ctx.item.canRenew ? {} : {}, {
        l: _ctx.item.canChangeRoom
      }, _ctx.item.canChangeRoom ? {} : {}, {
        m: _ctx.item.canCancelReservation
      }, _ctx.item.canCancelReservation ? {} : {}, {
        n: common_vendor.o(($event) => emit("open", _ctx.item), "07"),
        o: common_vendor.o(($event) => emit("open", _ctx.item), "5e")
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-31f1ab36"]]);
wx.createComponent(Component);
