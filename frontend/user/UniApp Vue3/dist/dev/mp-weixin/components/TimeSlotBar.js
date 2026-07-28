"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "TimeSlotBar",
  props: {
    slots: {},
    modelValue: {}
  },
  emits: ["update:modelValue", "select"],
  setup(__props, { emit: __emit }) {
    const props = __props;
    const emit = __emit;
    function handleSelect(slot) {
      if (!slot.clickable) {
        return;
      }
      emit("update:modelValue", slot.value);
      emit("select", slot);
    }
    function isActive(slot) {
      return props.modelValue === slot.value;
    }
    return (_ctx, _cache) => {
      return {
        a: common_vendor.f(_ctx.slots, (slot, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(slot.label),
            b: common_vendor.t(slot.statusText),
            c: slot.nextDay
          }, slot.nextDay ? {} : {}, {
            d: slot.value,
            e: !slot.clickable ? 1 : "",
            f: isActive(slot) ? 1 : "",
            g: common_vendor.o(($event) => handleSelect(slot), slot.value)
          });
        })
      };
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-ebea6f33"]]);
wx.createComponent(Component);
