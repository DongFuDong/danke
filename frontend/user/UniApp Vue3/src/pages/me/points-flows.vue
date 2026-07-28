<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { pointsApi } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { toPointsFlowItem, type PointsFlowItem } from '@/types';

const pageState = usePageState();
const accountPoints = ref(0);
const items = ref<PointsFlowItem[]>([]);
const page = ref(1);
const pageSize = 20;
const hasMore = ref(false);

const emptyDescription = computed(() => {
  if (accountPoints.value > 0) {
    return '当前积分账户已有积分，积分明细会在后续积分变动后展示在这里。';
  }

  return '当前账号还没有积分明细记录。';
});

async function loadPoints(reset = false) {
  if (reset) {
    page.value = 1;
  }

  pageState.setLoading(true);
  pageState.setError('');

  try {
    const [account, response] = await Promise.all([
      pointsApi.getPointsAccount().catch(() => null),
      pointsApi.listPointsTransactions({
        page: page.value,
        page_size: pageSize,
      }),
    ]);

    accountPoints.value = account?.points || 0;
    const nextItems = response.items.map(toPointsFlowItem);
    items.value = reset ? nextItems : [...items.value, ...nextItems];
    hasMore.value = Number(response.meta.total_pages || 0) > page.value;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '积分记录加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

async function signInNow() {
  try {
    await pointsApi.signIn();
    showToast('今日签到状态已同步');
    await loadPoints(true);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '签到失败');
  }
}

function openRecharge() {
  navigateTo(USER_APP_ROUTES.meRecharge);
}

function loadMore() {
  if (!hasMore.value || pageState.loading.value) {
    return;
  }

  page.value += 1;
  void loadPoints();
}

onPullDownRefresh(async () => {
  await loadPoints(true);
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.mePointsFlows,
  });
  void loadPoints(true);
});
</script>

<template>
  <AppPageShell title="积分中心" showBack>
    <view class="points-balance">当前积分 {{ accountPoints }}</view>
    <view class="points-hero">积分账户</view>
    <view class="points-subtitle">这里展示当前账户的积分余额、签到结果和积分流水。</view>

    <view class="points-actions">
      <view class="points-link" @tap="signInNow">同步签到状态</view>
      <view class="points-link points-link--ghost" @tap="openRecharge">前往充值中心</view>
    </view>

    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无积分流水"
      :empty-description="emptyDescription"
      @retry="loadPoints(true)"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="`${item.subtitle} · ${item.createdAtText}`"
        compact
      >
        <view class="points-meta">
          <text class="tag-soft">{{ item.directionText }}</text>
          <text class="points-amount">{{ item.pointsText }}</text>
        </view>
      </PageSectionCard>

      <button v-if="hasMore" class="page-button" @tap="loadMore">加载更多</button>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.points-balance {
  color: #ff5d47;
  font-size: 28rpx;
  font-weight: 700;
  text-align: center;
}

.points-hero {
  margin-top: 20rpx;
  color: #111111;
  font-size: 54rpx;
  font-weight: 900;
  line-height: 1.28;
  text-align: center;
}

.points-subtitle {
  margin-top: 24rpx;
  color: #a5a3a7;
  font-size: 28rpx;
  line-height: 1.7;
  text-align: center;
}

.points-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
  margin-top: 28rpx;
}

.points-link {
  min-height: 94rpx;
  border-radius: 20rpx;
  background: linear-gradient(135deg, #ff6c5d 0%, #ff4f43 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28rpx;
  font-weight: 800;
  text-align: center;
}

.points-link--ghost {
  background: #fff3ea;
  color: #ff6c5d;
}

.list-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.points-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
}

.points-amount {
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
