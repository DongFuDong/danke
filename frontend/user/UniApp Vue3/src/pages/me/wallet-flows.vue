<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { walletApi } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { toBalanceFlowItem, type BalanceFlowItem } from '@/types';

const pageState = usePageState();
const items = ref<BalanceFlowItem[]>([]);
const page = ref(1);
const pageSize = 20;
const hasMore = ref(false);

async function loadFlows(reset = false) {
  if (reset) {
    page.value = 1;
  }

  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await walletApi.listWalletTransactions({
      page: page.value,
      page_size: pageSize,
    });

    const nextItems = response.items.map(toBalanceFlowItem);
    items.value = reset ? nextItems : [...items.value, ...nextItems];
    hasMore.value = Number(response.meta.total_pages || 0) > page.value;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '余额流水加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function loadMore() {
  if (!hasMore.value || pageState.loading.value) {
    return;
  }

  page.value += 1;
  void loadFlows();
}

onPullDownRefresh(async () => {
  await loadFlows(true);
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.meWalletFlows,
  });
  void loadFlows(true);
});
</script>

<template>
  <AppPageShell title="余额明细" subtitle="这里统一展示账户余额流水，支持分页、下拉刷新和错误重试。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无余额记录"
      empty-description="当前账号还没有余额流水。"
      @retry="loadFlows(true)"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="`${item.subtitle} · ${item.createdAtText}`"
        compact
      >
        <view class="flow-meta">
          <text class="tag-soft">{{ item.directionText }}</text>
          <text class="flow-amount">{{ item.amountText }}</text>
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

.flow-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
}

.flow-amount {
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
