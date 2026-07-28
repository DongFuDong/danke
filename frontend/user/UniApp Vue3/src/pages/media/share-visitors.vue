<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { orderApi } from '@/api';
import { AppPageShell, PageListStatus, PageSectionCard } from '@/components';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import { readQueryValue } from '@/utils/query';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';

interface ShareVisitorView {
  orderNo: string;
  title: string;
  shareCount: number;
  createdAt: string;
}

const pageState = usePageState();
const items = ref<ShareVisitorView[]>([]);
const focusOrderNo = ref('');

async function loadVisitors() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await orderApi.list({
      page: 1,
      page_size: 8,
      keyword: focusOrderNo.value || undefined,
    });

    items.value = response.items
      .map((item) => ({
        orderNo: item.order_no,
        title: String(item.room_name || item.store_name || '订单'),
        shareCount: Array.isArray(item.available_actions) ? item.available_actions.length : 0,
        createdAt: String(item.created_at || ''),
      }))
      .filter((item) => !focusOrderNo.value || item.orderNo === focusOrderNo.value);
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '分享访客加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function openOrder(orderNo: string) {
  navigateTo(`${USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
}

function openShareAction(item: ShareVisitorView) {
  showToast(`订单 ${item.orderNo} 的访客分享入口请在订单详情内查看`);
}

onLoad((query) => {
  focusOrderNo.value = readQueryValue(query, 'order_no') || '';
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.mediaShareVisitors,
    orderNo: focusOrderNo.value,
  });
  void loadVisitors();
});
</script>

<template>
  <AppPageShell title="分享访客" subtitle="按订单查看可进入的访客分享入口和关联记录" showBack>
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无可展示订单"
      empty-description="当前账号还没有可用于访客分享展示的订单。"
      @retry="loadVisitors"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard
        v-for="item in items"
        :key="item.orderNo"
        :title="item.title"
        :description="`订单号 ${item.orderNo}`"
        compact
        @tap="openOrder(item.orderNo)"
      >
        <view class="visitor-meta">
          <text class="tag-soft">关联订单</text>
          <text class="visitor-count">可用动作 {{ item.shareCount }}</text>
        </view>
        <view class="visitor-created">{{ item.createdAt || '时间待确认' }}</view>
        <button class="visitor-action" @tap.stop="openShareAction(item)">查看分享说明</button>
      </PageSectionCard>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.list-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.visitor-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
}

.visitor-count,
.visitor-created {
  font-size: 24rpx;
  color: #475569;
}

.visitor-created {
  margin-top: 12rpx;
}

.visitor-action {
  margin-top: 16rpx;
  min-height: 64rpx;
  padding: 0 20rpx;
  border-radius: 16rpx;
  background: #0f172a;
  color: #ffffff;
  font-size: 22rpx;
}
</style>
