"use strict";
const common_vendor = require("../common/vendor.js");
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "DeviceActionPanel",
  props: {
    actions: {},
    disabled: { type: Boolean, default: false },
    title: { default: "统一动作面板" },
    emptyText: { default: "暂无可执行动作" }
  },
  emits: ["select"],
  setup(__props, { emit: __emit }) {
    const props = __props;
    const emit = __emit;
    const normalizedActions = common_vendor.computed(
      () => (props.actions || []).map((action, index) => {
        if (typeof action === "string") {
          return {
            key: action || `action_${index}`,
            label: action || `动作 ${index + 1}`,
            tone: "primary"
          };
        }
        return {
          tone: "primary",
          actionType: "execute",
          ...action
        };
      })
    );
    function handleSelect(action) {
      if (props.disabled || action.disabled) {
        return;
      }
      emit("select", action);
    }
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(props.title),
        b: common_vendor.f(normalizedActions.value, (action, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(action.label),
            b: action.description
          }, action.description ? {
            c: common_vendor.t(action.description)
          } : {}, {
            d: action.key,
            e: common_vendor.n(`action-chip--${action.tone || "primary"}`),
            f: common_vendor.n({
              "action-chip--disabled": props.disabled || action.disabled
            }),
            g: props.disabled || action.disabled,
            h: common_vendor.o(($event) => handleSelect(action), action.key)
          });
        }),
        c: normalizedActions.value.length === 0
      }, normalizedActions.value.length === 0 ? {
        d: common_vendor.t(props.emptyText)
      } : {});
    };
  }
});
const Component = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-7f2f6775"]]);
wx.createComponent(Component);
