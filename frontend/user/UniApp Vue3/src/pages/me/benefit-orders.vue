<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { benefitApi, type BenefitOrder } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { formatAmount, formatDateTime } from '@/types';

const pageState = usePageState();
const items = ref<BenefitOrder[]>([]);
const page = ref(1);
const pageSize = 20;
const hasMore = ref(false);

async function loadOrders(reset = false) {
  if (reset) {
    page.value = 1;
  }

  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await benefitApi.listBenefitOrders({
      page: page.value,
      page_size: pageSize,
    });

    items.value = reset ? response.items : [...items.value, ...response.items];
    hasMore.value = Number(response.meta.total_pages || 0) > page.value;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '权益记录加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function loadMore() {
  if (!hasMore.value || pageState.loading.value) {
    return;
  }

  page.value += 1;
  void loadOrders();
}

onPullDownRefresh(async () => {
  await loadOrders(true);
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.meBenefitOrders,
  });
  void loadOrders(true);
});
</script>

<template>
  <AppPageShell title="权益明细" subtitle="统一承接会员卡、储值卡和优惠券的使用/购买记录。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无权益记录"
      empty-description="当前账号还没有可展示的权益订单。"
      @retry="loadOrders(true)"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard
        v-for="item in items"
        :key="String(item.id || item.benefitOrderNo)"
        :title="item.title"
        :description="`${formatDateTime(item.createdAt)} · ${item.status}`"
        compact
      >
        <view class="order-meta">
          <text class="tag-soft">{{ item.benefitType }}</text>
          <text class="order-amount">{{ formatAmount(item.amount || 0) }}</text>
        </view>
      </PageSectionCard>

      <button v-if="hasMore" class="page-button" @tap="loadMore">加载更多</button>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.list-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.order-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
}

.order-amount {
  font-size: 28rpx;
  font-weight: 600;
  color: #0f172a;
}

.page-button {
  padding: 18rpx 24rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 24rpx;
  line-height: 1;
}
</style>
