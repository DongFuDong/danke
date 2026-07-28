<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { bookingApi, priceApi, type BookingRoomCard, type PackagePricePlan } from '@/api';
import {
  AppPageShell,
  BookingSummaryCard,
  PageErrorState,
  RoomOptionCard,
  TimeSlotBar,
} from '@/components';
import { useBookingDraftStore, useStoreContextStore } from '@/stores';
import type { RoomCard as RoomCardModel, TimeSlot as TimeSlotModel } from '@/types';
import { toRoomCard, toTimeSlot } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { readH5QueryValue } from '@/utils/h5Query';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';

const bookingDraftStore = useBookingDraftStore();
const storeContextStore = useStoreContextStore();

const storeId = ref('');
const activeRoomId = ref('');
const bookingDate = ref(new Date().toISOString().slice(0, 10));
const roomCards = ref<Array<{ raw: BookingRoomCard; card: RoomCardModel }>>([]);
const slots = ref<TimeSlotModel[]>([]);
const selectedDuration = ref(2);
const selectedSlot = ref<TimeSlotModel | null>(null);
const bookingMode = ref<'package' | 'custom'>('custom');
const packagePlans = ref<PackagePricePlan[]>([]);
const selectedPackagePlanId = ref('');
const error = ref('');

const thirdPartyCoupon = computed(() => bookingDraftStore.draft?.thirdPartyCouponContext || null);
const currentRoom = computed(() => roomCards.value.find((item) => item.card.id === activeRoomId.value)?.card || null);
const selectedPackagePlan = computed(() => packagePlans.value.find((item) => String(item.id || '') === selectedPackagePlanId.value) || null);
const selectedPackageDurationHours = computed(() => {
  const minutes = Number(selectedPackagePlan.value?.durationMinutes || 0);
  return Math.max(1, Math.ceil(minutes / 60));
});
const effectiveDurationHours = computed(() => (
  bookingMode.value === 'package' && selectedPackagePlan.value ? selectedPackageDurationHours.value : selectedDuration.value
));
const selectedEndAt = computed(() => {
  if (!selectedSlot.value) return '';
  return buildEndAtByDuration(selectedSlot.value.startAt, effectiveDurationHours.value, selectedSlot.value.endAt);
});
const selectedTimeRangeText = computed(() => {
  if (!selectedSlot.value || !selectedEndAt.value) return '请选择开始时间';
  return `${selectedSlot.value.startAt.slice(0, 16)} ~ ${selectedEndAt.value.slice(11, 16)}`;
});
const bookingSummaryRows = computed(() => [
  { label: '门店', value: storeContextStore.currentStoreName || '门店待确认' },
  { label: '房间', value: currentRoom.value?.title || '请选择房间' },
  { label: '时长', value: `约 ${effectiveDurationHours.value} 小时` },
  { label: '时间', value: selectedSlot.value ? selectedTimeRangeText.value : '请选择时段' },
]);
const dateChoices = computed(() => {
  return Array.from({ length: 6 }).map((_, index) => {
    const current = new Date();
    current.setDate(current.getDate() + index);
    const iso = current.toISOString().slice(0, 10);
    const weekMap = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];

    return {
      value: iso,
      day: iso.slice(8, 10),
      week: index === 0 ? '今天' : weekMap[current.getDay()],
    };
  });
});
const slotEmptyText = computed(() => {
  if (thirdPartyCoupon.value) {
    return '当前券在这个门店/房型下没有可用时段，请换房间、换日期或返回重新选券。';
  }
  return '当前没有可用时段，请换一天或更换门店。';
});

async function loadRooms() {
  const response = await bookingApi.getBookableRooms(storeId.value);
  const filteredItems = response.items.filter((item) => {
    if (!thirdPartyCoupon.value?.applicableRoomTypeIds.length) {
      return true;
    }

    const roomTypeId = String((item as Record<string, unknown>).room_type_id || (item as Record<string, unknown>).roomTypeId || '');
    return roomTypeId === '' || thirdPartyCoupon.value.applicableRoomTypeIds.includes(roomTypeId);
  });

  roomCards.value = filteredItems.map((item) => ({
    raw: item,
    card: toRoomCard(item),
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
    const calendar = await bookingApi.getRoomAvailableSlots(activeRoomId.value, {
      date: bookingDate.value,
    });

    slots.value = calendar.slots
      .map(toTimeSlot)
      .map((slot, index) => ({
        ...slot,
        reason: slot.reason || '',
        statusText: index === 0 && slot.clickable ? '推荐可约' : slot.statusText,
      }))
      .filter((slot) => {
        if (!thirdPartyCoupon.value?.applicableTimeRanges.length) {
          return true;
        }

        const slotStart = slot.startAt.slice(11, 16);
        const slotEnd = slot.endAt.slice(11, 16);

        return thirdPartyCoupon.value.applicableTimeRanges.some((range) => {
          const start = String(range.start || '').slice(0, 5);
          const end = String(range.end || '').slice(0, 5);
          return start !== '' && end !== '' && slotStart >= start && slotEnd <= end;
        });
      });

    selectedSlot.value = null;
  } catch (err) {
    error.value = err instanceof Error ? err.message : '可预约时段加载失败';
  }
}

async function loadPackagePlans() {
  try {
    const response = await priceApi.listPackagePlans(storeId.value);
    packagePlans.value = response.items;
    if (!selectedPackagePlanId.value && response.items.length > 0) {
      selectedPackagePlanId.value = String(response.items[0].id || '');
    }
  } catch {
    packagePlans.value = [];
  }
}

async function initialize() {
  if (!storeId.value) {
    error.value = '缺少门店编号';
    return;
  }

  if (thirdPartyCoupon.value?.applicableStoreIds.length && !thirdPartyCoupon.value.applicableStoreIds.includes(storeId.value)) {
    error.value = '当前门店不在第三方团购券适用范围内，请重新选择门店';
    return;
  }

  error.value = '';
  await Promise.all([loadRooms(), loadPackagePlans()]);
  await loadSlots();
}

function switchRoom(roomId: string) {
  activeRoomId.value = roomId;
  void loadSlots();
}

function selectDate(date: string) {
  bookingDate.value = date;
  void loadSlots();
}

function syncSelectedDraftEndAt() {
  if (!selectedSlot.value || !bookingDraftStore.draft) return;

  bookingDraftStore.patchDraft({
    endAt: buildEndAtByDuration(selectedSlot.value.startAt, effectiveDurationHours.value, selectedSlot.value.endAt),
    pricePreview: null,
  });
}

function switchBookingMode(mode: 'package' | 'custom') {
  bookingMode.value = mode;

  if (mode === 'package' && !selectedPackagePlan.value && packagePlans.value.length === 0) {
    showToast('当前门店暂无可选套餐');
    bookingMode.value = 'custom';
    return;
  }

  syncSelectedDraftEndAt();
}

function selectDuration(hour: number) {
  selectedDuration.value = hour;
  syncSelectedDraftEndAt();
}

function selectPackagePlan(plan: PackagePricePlan) {
  selectedPackagePlanId.value = String(plan.id || '');
  bookingMode.value = 'package';
  syncSelectedDraftEndAt();
}

function buildEndAtByDuration(startAt: string, durationHours: number, fallbackEndAt = ''): string {
  const startTime = new Date(startAt.replace(' ', 'T')).getTime();
  if (!Number.isFinite(startTime)) return fallbackEndAt;

  const end = new Date(startTime + durationHours * 60 * 60 * 1000);
  const pad = (value: number) => String(value).padStart(2, '0');

  return `${end.getFullYear()}-${pad(end.getMonth() + 1)}-${pad(end.getDate())} ${pad(end.getHours())}:${pad(end.getMinutes())}:${pad(end.getSeconds())}`;
}

function handleSlotSelect(slot: TimeSlotModel) {
  const room = roomCards.value.find((item) => item.card.id === activeRoomId.value);
  if (!room) {
    showToast('请先选择房间');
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
    memberCardId: '',
    walletAmount: '',
    thirdPartyCouponContext: thirdPartyCoupon.value,
    shareToken: bookingDraftStore.shareToken,
    shareContext: null,
    packagePlanId: bookingMode.value === 'package' ? selectedPackagePlanId.value : '',
    bookingMode: bookingMode.value,
  });
}

function goToConfirm() {
  if (!selectedSlot.value) {
    showToast('请先选择开始时间');
    return;
  }

  navigateTo(`${USER_APP_ROUTES.bookingConfirm}?store_id=${encodeURIComponent(storeId.value)}&room_id=${encodeURIComponent(activeRoomId.value)}`);
}

function goBackToCoupon() {
  navigateTo(`${USER_APP_ROUTES.meCoupons}?tab=exchange`);
}

onLoad((query) => {
  storeId.value = readQueryValue(query, 'store_id') || storeContextStore.currentStoreId;
  activeRoomId.value = readQueryValue(query, 'room_id') || bookingDraftStore.selectedRoomId;
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.booking,
    storeId: storeId.value,
    hasThirdPartyCoupon: Boolean(thirdPartyCoupon.value),
  });
  void initialize();
});

onMounted(() => {
  if (!storeId.value) {
    storeId.value = readH5QueryValue('store_id') || storeContextStore.currentStoreId;
  }
  if (!activeRoomId.value) {
    activeRoomId.value = readH5QueryValue('room_id') || bookingDraftStore.selectedRoomId;
  }
  if (storeId.value && roomCards.value.length === 0) {
    void initialize();
  }
});
</script>

<template>
  <AppPageShell title="预约下单" subtitle="先选房、选时段，再到结算页统一核算" showBack>
    <BookingSummaryCard
      :title="storeContextStore.currentStoreName || '门店待确认'"
      :subtitle="currentRoom?.title || '请选择房间'"
      :rows="bookingSummaryRows"
    />

    <view v-if="thirdPartyCoupon" class="page-panel coupon-banner">
      <view class="coupon-banner__title">当前使用第三方团购券</view>
      <view class="coupon-banner__desc">
        {{ thirdPartyCoupon.title }}，预约页仅展示当前券可用的房间与时段。
      </view>
      <view class="coupon-banner__action" @tap="goBackToCoupon">返回重新选券</view>
    </view>

    <view class="page-panel date-panel">
      <view class="page-divider-title">选择日期</view>
      <view class="date-panel__list">
        <view
          v-for="item in dateChoices"
          :key="item.value"
          class="date-panel__item"
          :class="{ 'date-panel__item--active': bookingDate === item.value }"
          @tap="selectDate(item.value)"
        >
          <view class="date-panel__day">{{ item.day }}</view>
          <view class="date-panel__week">{{ item.week }}</view>
        </view>
      </view>
    </view>

    <view class="page-panel mode-panel">
      <view class="mode-panel__tabs">
        <view class="mode-panel__tab" :class="{ 'mode-panel__tab--active': bookingMode === 'package' }" @tap="switchBookingMode('package')">
          套餐预约
        </view>
        <view class="mode-panel__tab" :class="{ 'mode-panel__tab--active': bookingMode === 'custom' }" @tap="switchBookingMode('custom')">
          自选时长
        </view>
      </view>

      <view v-if="bookingMode === 'package'" class="package-list">
        <view
          v-for="plan in packagePlans"
          :key="String(plan.id || plan.title)"
          class="package-card"
          :class="{ 'package-card--active': selectedPackagePlanId === String(plan.id || '') }"
          @tap="selectPackagePlan(plan)"
        >
          <view class="package-card__title">{{ plan.title }}</view>
          <view class="package-card__meta">{{ plan.durationMinutes }} 分钟 / ¥{{ Number(plan.price || 0).toFixed(2) }}</view>
        </view>
        <view v-if="packagePlans.length === 0" class="mode-panel__hint">当前门店暂无可选套餐，请切换为自选时长。</view>
      </view>

      <view v-else class="duration-list">
        <view
          v-for="hour in [2, 3, 4, 5]"
          :key="hour"
          class="duration-item"
          :class="{ 'duration-item--active': selectedDuration === hour }"
          @tap="selectDuration(hour)"
        >
          {{ hour }} 小时
        </view>
      </view>
    </view>

    <PageErrorState v-if="error" title="预约信息加载失败" :description="error" />

    <template v-else>
      <view class="page-panel room-section">
        <view class="page-divider-title">选择房间</view>
        <view class="room-section__list">
          <RoomOptionCard
            v-for="item in roomCards"
            :key="item.card.id"
            :card="item.card"
            :active="activeRoomId === item.card.id"
            @select="switchRoom(item.card.id)"
          />
        </view>
      </view>

      <view class="page-panel slot-section">
        <view class="page-divider-title">选择时段</view>
        <TimeSlotBar :slots="slots" :model-value="bookingDraftStore.selectedSlotValue" @select="handleSlotSelect" />
        <view v-if="slots.length === 0" class="slot-section__empty">{{ slotEmptyText }}</view>
      </view>
    </template>

    <view class="booking-footer">
      <view>
        <view class="booking-footer__title">约 {{ effectiveDurationHours }} 小时</view>
        <view class="booking-footer__sub">{{ selectedTimeRangeText }}</view>
      </view>
      <view class="booking-footer__button" :class="{ 'booking-footer__button--disabled': !selectedSlot }" @tap="goToConfirm">
        去结算
      </view>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.coupon-banner,
.date-panel,
.mode-panel,
.room-section,
.slot-section {
  margin-top: 18rpx;
  padding: 24rpx;
}

.coupon-banner__title,
.booking-footer__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 800;
}

.coupon-banner__desc,
.coupon-banner__action,
.mode-panel__hint,
.slot-section__empty,
.booking-footer__sub {
  margin-top: 10rpx;
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.6;
}

.coupon-banner__action {
  color: #ef5a36;
  font-weight: 800;
}

.date-panel__list,
.duration-list,
.mode-panel__tabs {
  display: flex;
  gap: 12rpx;
}

.date-panel__list {
  overflow-x: auto;
}

.date-panel__item,
.mode-panel__tab,
.duration-item {
  flex-shrink: 0;
  border-radius: 22rpx;
  background: #f7f1ea;
}

.date-panel__item {
  min-width: 118rpx;
  padding: 18rpx 16rpx;
  text-align: center;
}

.date-panel__item--active,
.mode-panel__tab--active,
.duration-item--active,
.package-card--active {
  background: #fff2dd;
  box-shadow: 0 10rpx 24rpx rgba(255, 179, 39, 0.14);
}

.date-panel__day {
  color: #231815;
  font-size: 30rpx;
  font-weight: 800;
}

.date-panel__week {
  margin-top: 8rpx;
  color: #8b8079;
  font-size: 22rpx;
}

.mode-panel__tab {
  flex: 1;
  min-height: 76rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #6c6057;
  font-size: 26rpx;
  font-weight: 800;
}

.package-list,
.room-section__list {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  margin-top: 18rpx;
}

.package-card,
.duration-item {
  border: 1rpx solid #efe6db;
}

.package-card {
  padding: 22rpx;
  border-radius: 22rpx;
  background: #ffffff;
}

.package-card__title {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.package-card__meta {
  margin-top: 8rpx;
  color: #8b8079;
  font-size: 22rpx;
}

.duration-list {
  flex-wrap: wrap;
  margin-top: 18rpx;
}

.duration-item {
  min-width: calc(50% - 6rpx);
  min-height: 80rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #4a3d36;
  font-size: 26rpx;
  font-weight: 800;
}

.booking-footer {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18rpx;
  margin-top: 24rpx;
  padding: 24rpx 8rpx 12rpx;
  background: linear-gradient(180deg, rgba(246, 243, 240, 0) 0%, #f6f3f0 18%, #f6f3f0 100%);
}

.booking-footer__button {
  min-width: 172rpx;
  min-height: 82rpx;
  padding: 0 26rpx;
  border-radius: 999rpx;
  background: linear-gradient(135deg, #ffb327 0%, #ff9800 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 800;
}

.booking-footer__button--disabled {
  opacity: 0.45;
}
</style>
