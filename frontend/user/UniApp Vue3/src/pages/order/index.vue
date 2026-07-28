<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import { orderApi } from '@/api';
import { AppPageShell, OrderStatusCard } from '@/components';
import { useOrderQueryStore, useStoreContextStore } from '@/stores';
import type { OrderSummaryView } from '@/types';
import { toOrderSummaryView } from '@/types';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

const orderQueryStore = useOrderQueryStore();
const storeContextStore = useStoreContextStore();
const orders = ref<OrderSummaryView[]>([]);
const hasLoaded = ref(false);

const tabs = [
  { label: '全部订单', value: '' },
  { label: '待到店', value: 'WAIT_USE' },
  { label: '进行中', value: 'IN_USE' },
  { label: '已完成', value: 'COMPLETED' },
  { label: '已取消', value: 'CANCELLED' },
];

const activeStatus = computed(() => orderQueryStore.status);
const storeTitle = computed(() => storeContextStore.currentStoreName || '全部门店订单');
const visibleOrders = computed(() => {
  if (!activeStatus.value) {
    return orders.value;
  }
  return orders.value.filter((item) => item.status === activeStatus.value);
});

async function loadOrders() {
  try {
    const response = await orderApi.list({
      status: orderQueryStore.status || undefined,
      page: 1,
      page_size: 20,
    });

    orders.value = response.items.map(toOrderSummaryView);
  } catch {
    orders.value = [];
  } finally {
    hasLoaded.value = true;
  }
}

function switchStatus(status: string) {
  orderQueryStore.setQuery({
    status,
    page: 1,
  });
  void loadOrders();
}

function openOrder(orderNo: string) {
  navigateTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.order,
    orderStatus: orderQueryStore.status,
  });
  void loadOrders();
});

onShow(() => {
  if (hasLoaded.value) {
    void loadOrders();
  }
});
</script>

<template>
  <AppPageShell title="我的订单" subtitle="查看预约、支付、使用和完成状态。" showBack>
    <view class="order-store-title">
      {{ storeTitle }}
      <text class="order-store-title__status">{{ activeStatus ? tabs.find((item) => item.value === activeStatus)?.label : '全部状态' }}</text>
    </view>

    <view class="order-tabs">
      <view
        v-for="tab in tabs"
        :key="tab.value || 'all'"
        class="order-tabs__item"
        :class="{ 'order-tabs__item--active': activeStatus === tab.value }"
        @tap="switchStatus(tab.value)"
      >
        {{ tab.label }}
      </view>
    </view>

    <view v-if="!visibleOrders.length" class="page-panel order-empty">
      <view class="order-empty__icon">订单</view>
      <view class="order-empty__text">当前没有符合条件的订单</view>
      <button class="order-empty__button" @tap="navigateTo(USER_APP_ROUTES.store)">
        前往预约
      </button>
    </view>

    <view v-else class="order-list">
      <OrderStatusCard
        v-for="order in visibleOrders"
        :key="order.orderNo"
        :title="order.title"
        :status="order.statusText"
        :subtitle="`${order.subtitle} · ${order.timeText}`"
        :amount="order.amountText"
        @tap="openOrder(order.orderNo)"
      />
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.order-store-title {
  margin-bottom: 18rpx;
  color: #231815;
  font-size: 26rpx;
  font-weight: 700;
}

.order-store-title__status {
  display: inline-flex;
  margin-left: 10rpx;
  padding: 6rpx 12rpx;
  border-radius: 10rpx;
  background: #ffb327;
  color: #ffffff;
  font-size: 22rpx;
}

.order-tabs {
  display: flex;
  gap: 14rpx;
  margin-bottom: 22rpx;
  overflow-x: auto;
  white-space: nowrap;
}

.order-tabs__item {
  min-width: 140rpx;
  min-height: 62rpx;
  padding: 0 20rpx;
  border-radius: 999rpx;
  background: #eff1f4;
  color: #5c6472;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 24rpx;
  font-weight: 700;
}

.order-tabs__item--active {
  background: #ffb327;
  color: #ffffff;
}

.order-empty {
  display: flex;
  min-height: 760rpx;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 24rpx;
}

.order-empty__icon {
  font-size: 112rpx;
}

.order-empty__text {
  color: #50607f;
  font-size: 30rpx;
}

.order-empty__button {
  width: 360rpx;
  min-height: 82rpx;
  border: none;
  border-radius: 999rpx;
  background: linear-gradient(135deg, #ffb327 0%, #ff9800 100%);
  color: #ffffff;
  font-size: 32rpx;
  font-weight: 800;
}

.order-list {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}
</style>
