"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "RoomCard",
  props: {
    card: {}
  },
  emits: ["select"],
  setup(__props, { emit: __emit }) {
    const props = __props;
    const emit = __emit;
    const normalizedStatus = common_vendor.computed(() => (props.card.status || "").trim().toUpperCase());
    const toneClass = common_vendor.computed(() => {
      if (normalizedStatus.value === "IN_USE") {
        return "room-card--using";
      }
      if (normalizedStatus.value === "RESERVED" || normalizedStatus.value === "WAIT_USE") {
        return "room-card--reserved";
      }
      if (normalizedStatus.value === "MAINTENANCE" || normalizedStatus.value === "RENOVATION") {
        return "room-card--maintenance";
      }
      if (normalizedStatus.value === "CLEANING" || normalizedStatus.value === "WAIT_CLEAN") {
        return "room-card--cleaning";
      }
      return "room-card--idle";
    });
    const statusText = common_vendor.computed(() => props.card.statusText || "空闲中");
    const actionText = common_vendor.computed(() => {
      if (normalizedStatus.value === "IN_USE") return "查看";
      if (normalizedStatus.value === "RESERVED" || normalizedStatus.value === "WAIT_USE") return "看时段";
      if (normalizedStatus.value === "CLEANING" || normalizedStatus.value === "WAIT_CLEAN") return "稍后约";
      if (normalizedStatus.value === "MAINTENANCE" || normalizedStatus.value === "RENOVATION") return "暂不可约";
      return "选择";
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(statusText.value),
        b: _ctx.card.cover
      }, _ctx.card.cover ? {
        c: _ctx.card.cover
      } : {}, {
        d: common_vendor.t(_ctx.card.title),
        e: _ctx.card.subtitle
      }, _ctx.card.subtitle ? {
        f: common_vendor.t(_ctx.card.subtitle)
      } : {}, {
        g: _ctx.card.features.length
      }, _ctx.card.features.length ? {
        h: common_vendor.f(_ctx.card.features.slice(0, 3), (feature, k0, i0) => {
          return {
            a: common_vendor.t(feature),
            b: feature
          };
        })
      } : {}, {
        i: common_vendor.t(_ctx.card.priceText || "价格待确认"),
        j: common_vendor.t(actionText.value),
        k: common_vendor.o(($event) => emit("select"), "60"),
        l: common_vendor.n(toneClass.value),
        m: common_vendor.o(($event) => emit("select"), "69")
      });
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-8d0a825a"]]);
wx.createComponent(Component);
