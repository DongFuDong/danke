"use strict";
const common_vendor = require("../../common/vendor.js");
const api_bookingApi = require("../../api/bookingApi.js");
const api_priceApi = require("../../api/priceApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_h5Query = require("../../utils/h5Query.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_bookingDraft = require("../../stores/bookingDraft.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  (TimeSlotBar + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const TimeSlotBar = () => "../../components/TimeSlotBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const bookingDraftStore = stores_bookingDraft.useBookingDraftStore();
    const storeContextStore = stores_storeContext.useStoreContextStore();
    const storeId = common_vendor.ref("");
    const activeRoomId = common_vendor.ref("");
    const bookingDate = common_vendor.ref((/* @__PURE__ */ new Date()).toISOString().slice(0, 10));
    const roomCards = common_vendor.ref([]);
    const slots = common_vendor.ref([]);
    const selectedDuration = common_vendor.ref(2);
    const selectedSlot = common_vendor.ref(null);
    const bookingMode = common_vendor.ref("custom");
    const packagePlans = common_vendor.ref([]);
    const selectedPackagePlanId = common_vendor.ref("");
    const error = common_vendor.ref("");
    const currentRoom = common_vendor.computed(() => {
      var _a;
      return ((_a = roomCards.value.find((item) => item.card.id === activeRoomId.value)) == null ? void 0 : _a.card) || null;
    });
    const selectedEndAt = common_vendor.computed(() => {
      if (!selectedSlot.value) {
        return "";
      }
      return buildEndAtByDuration(selectedSlot.value.startAt, selectedDuration.value, selectedSlot.value.endAt);
    });
    const selectedTimeRangeText = common_vendor.computed(() => {
      if (!selectedSlot.value || !selectedEndAt.value) {
        return "请选择开始时间";
      }
      return `${selectedSlot.value.startAt.slice(0, 16)} ~ ${selectedEndAt.value.slice(11, 16)}`;
    });
    const dateChoices = common_vendor.computed(() => {
      return Array.from({ length: 6 }).map((_, index) => {
        const current = /* @__PURE__ */ new Date(`${bookingDate.value}T00:00:00`);
        current.setDate(current.getDate() + index);
        const label = current.toISOString().slice(8, 10);
        const weekMap = ["周日", "周一", "周二", "周三", "周四", "周五", "周六"];
        return {
          value: current.toISOString().slice(0, 10),
          day: label,
          week: index === 0 ? "今天" : weekMap[current.getDay()]
        };
      });
    });
    const selectedPackagePlan = common_vendor.computed(() => {
      return packagePlans.value.find((item) => String(item.id || "") === selectedPackagePlanId.value) || null;
    });
    const selectedPackageDurationHours = common_vendor.computed(() => {
      var _a;
      const minutes = ((_a = selectedPackagePlan.value) == null ? void 0 : _a.durationMinutes) || 0;
      return Math.max(1, Math.ceil(minutes / 60));
    });
    const effectiveDurationHours = common_vendor.computed(() => {
      return bookingMode.value === "package" && selectedPackagePlan.value ? selectedPackageDurationHours.value : selectedDuration.value;
    });
    async function loadRooms() {
      const response = await api_bookingApi.bookingApi.getBookableRooms(storeId.value);
      roomCards.value = response.items.map((item) => ({
        raw: item,
        card: types_userViews.toRoomCard(item)
      }));
      if (!activeRoomId.value && roomCards.value.length > 0) {
        activeRoomId.value = roomCards.value[0].card.id;
      }
    }
    async function loadSlots() {
      if (!activeRoomId.value) {
        slots.value = [];
        return;
      }
      try {
        const calendar = await api_bookingApi.bookingApi.getRoomAvailableSlots(activeRoomId.value, {
          date: bookingDate.value
        });
        slots.value = calendar.slots.map(types_userViews.toTimeSlot);
        selectedSlot.value = null;
      } catch (err) {
        error.value = err instanceof Error ? err.message : "可预约时段加载失败";
      }
    }
    async function loadPackagePlans() {
      try {
        const response = await api_priceApi.priceApi.listPackagePlans(storeId.value);
        packagePlans.value = response.items;
        if (!selectedPackagePlanId.value && response.items.length > 0) {
          selectedPackagePlanId.value = String(response.items[0].id || "");
        }
      } catch {
        packagePlans.value = [];
      }
    }
    async function initialize() {
      if (!storeId.value) {
        error.value = "缺少门店编号";
        return;
      }
      error.value = "";
      await Promise.all([loadRooms(), loadPackagePlans()]);
      await loadSlots();
    }
    function switchRoom(roomId) {
      activeRoomId.value = roomId;
      void loadSlots();
    }
    function selectDate(date) {
      bookingDate.value = date;
      void loadSlots();
    }
    function syncSelectedDraftEndAt() {
      if (!selectedSlot.value || !bookingDraftStore.draft) {
        return;
      }
      bookingDraftStore.patchDraft({
        endAt: buildEndAtByDuration(selectedSlot.value.startAt, effectiveDurationHours.value, selectedSlot.value.endAt),
        pricePreview: null
      });
    }
    function switchBookingMode(mode) {
      bookingMode.value = mode;
      if (mode === "package" && !selectedPackagePlan.value && packagePlans.value.length === 0) {
        utils_navigation.showToast("当前门店暂无可选套餐");
        bookingMode.value = "custom";
        return;
      }
      syncSelectedDraftEndAt();
    }
    function selectDuration(hour) {
      selectedDuration.value = hour;
      syncSelectedDraftEndAt();
    }
    function selectPackagePlan(plan) {
      selectedPackagePlanId.value = String(plan.id || "");
      bookingMode.value = "package";
      syncSelectedDraftEndAt();
    }
    function buildEndAtByDuration(startAt, durationHours, fallbackEndAt = "") {
      const startTime = new Date(startAt.replace(" ", "T")).getTime();
      if (!Number.isFinite(startTime)) {
        return fallbackEndAt;
      }
      const end = new Date(startTime + durationHours * 60 * 60 * 1e3);
      const pad = (value) => String(value).padStart(2, "0");
      return `${end.getFullYear()}-${pad(end.getMonth() + 1)}-${pad(end.getDate())} ${pad(end.getHours())}:${pad(
        end.getMinutes()
      )}:${pad(end.getSeconds())}`;
    }
    function handleSlotSelect(slot) {
      const room = roomCards.value.find((item) => item.card.id === activeRoomId.value);
      if (!room) {
        utils_navigation.showToast("请先选择包间");
        return;
      }
      selectedSlot.value = slot;
      const endAt = buildEndAtByDuration(slot.startAt, effectiveDurationHours.value, slot.endAt);
      bookingDraftStore.setDraft({
        storeId: storeId.value,
        storeName: storeContextStore.currentStoreName,
        roomId: room.card.id,
        roomName: room.card.title,
        bookingDate: bookingDate.value,
        startAt: slot.startAt,
        endAt,
        slotValue: slot.value,
        slotStatus: slot.status,
        pricePreview: null,
        selectedCouponIds: [],
        memberCardId: "",
        walletAmount: "",
        shareToken: bookingDraftStore.shareToken,
        shareContext: null,
        packagePlanId: bookingMode.value === "package" ? selectedPackagePlanId.value : "",
        bookingMode: bookingMode.value
      });
    }
    function goToConfirm() {
      if (!selectedSlot.value) {
        utils_navigation.showToast("请先选择开始时间");
        return;
      }
      utils_navigation.navigateTo(
        `${utils_appRoutes.USER_APP_ROUTES.bookingConfirm}?store_id=${encodeURIComponent(storeId.value)}&room_id=${encodeURIComponent(
          activeRoomId.value
        )}`
      );
    }
    common_vendor.onLoad((query) => {
      storeId.value = utils_query.readQueryValue(query, "store_id") || storeContextStore.currentStoreId;
      activeRoomId.value = utils_query.readQueryValue(query, "room_id") || bookingDraftStore.selectedRoomId;
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.booking,
        storeId: storeId.value
      });
      void initialize();
    });
    common_vendor.onMounted(() => {
      if (!storeId.value) {
        storeId.value = utils_h5Query.readH5QueryValue("store_id") || storeContextStore.currentStoreId;
      }
      if (!activeRoomId.value) {
        activeRoomId.value = utils_h5Query.readH5QueryValue("room_id") || bookingDraftStore.selectedRoomId;
      }
      if (storeId.value && roomCards.value.length === 0) {
        void initialize();
      }
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.f(dateChoices.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.day),
            b: common_vendor.t(item.week),
            c: item.value,
            d: bookingDate.value === item.value ? 1 : "",
            e: common_vendor.o(($event) => selectDate(item.value), item.value)
          };
        }),
        b: bookingMode.value === "package" ? 1 : "",
        c: common_vendor.o(($event) => switchBookingMode("package"), "4d"),
        d: bookingMode.value === "custom" ? 1 : "",
        e: common_vendor.o(($event) => switchBookingMode("custom"), "e3"),
        f: bookingMode.value === "package"
      }, bookingMode.value === "package" ? common_vendor.e({
        g: packagePlans.value.length > 0
      }, packagePlans.value.length > 0 ? {
        h: common_vendor.f(packagePlans.value, (plan, k0, i0) => {
          return {
            a: common_vendor.t(plan.title),
            b: common_vendor.t(plan.durationMinutes),
            c: common_vendor.t(plan.price.toFixed(2)),
            d: String(plan.id || plan.title),
            e: selectedPackagePlanId.value === String(plan.id || "") ? 1 : "",
            f: common_vendor.o(($event) => selectPackagePlan(plan), String(plan.id || plan.title))
          };
        })
      } : {}) : {
        i: common_vendor.f([2, 3, 4, 5], (hour, k0, i0) => {
          return {
            a: common_vendor.t(hour),
            b: hour,
            c: selectedDuration.value === hour ? 1 : "",
            d: common_vendor.o(($event) => selectDuration(hour), hour)
          };
        }),
        j: common_vendor.t(selectedDuration.value)
      }, {
        k: currentRoom.value
      }, currentRoom.value ? {
        l: common_vendor.t(currentRoom.value.title),
        m: common_vendor.t(currentRoom.value.subtitle || "可预约房间")
      } : {}, {
        n: common_vendor.f(roomCards.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.card.title),
            b: item.card.id,
            c: activeRoomId.value === item.card.id ? 1 : "",
            d: common_vendor.o(($event) => switchRoom(item.card.id), item.card.id)
          };
        }),
        o: error.value
      }, error.value ? {
        p: common_vendor.t(error.value)
      } : {
        q: common_vendor.o(handleSlotSelect, "3a"),
        r: common_vendor.p({
          slots: slots.value,
          ["model-value"]: common_vendor.unref(bookingDraftStore).selectedSlotValue
        })
      }, {
        s: common_vendor.t(effectiveDurationHours.value),
        t: common_vendor.t(selectedTimeRangeText.value),
        v: !selectedSlot.value ? 1 : "",
        w: common_vendor.o(goToConfirm, "40"),
        x: common_vendor.p({
          title: "预约下单",
          subtitle: "先选日期、时长和包间，再确认本次预约。",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-4d1c7071"]]);
wx.createPage(MiniProgramPage);
