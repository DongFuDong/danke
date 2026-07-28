<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { contentApi, type UserContentItem } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo, openFallbackUrl, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { formatDateTime } from '@/types';

const pageState = usePageState();
const items = ref<UserContentItem[]>([]);

async function loadActivities() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await contentApi.list({
      content_type: 'activity_topic',
      placement_code: 'activity_topic',
      page: 1,
      page_size: 50,
    });

    items.value = response.items;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '活动内容加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function handleActivityAction(item: UserContentItem) {
  if (item.link_url) {
    openFallbackUrl(item.link_url);
    return;
  }

  if ((item.link_label || '').includes('充值')) {
    navigateTo(USER_APP_ROUTES.meRecharge);
    return;
  }

  showToast('当前活动暂未配置跳转入口');
}

onPullDownRefresh(async () => {
  await loadActivities();
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.contentActivity,
  });
  void loadActivities();
});
</script>

<template>
  <AppPageShell title="活动中心" subtitle="查看当前可参与的活动专题和门店福利。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无活动内容"
      empty-description="当前还没有可展示的活动专题。"
      @retry="loadActivities"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="activity-list">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="formatDateTime(item.publish_at || item.created_at || null)"
        compact
      >
        <view class="activity-summary">{{ item.summary || item.body || '暂无活动说明' }}</view>
        <button class="activity-button" @tap="handleActivityAction(item)">
          {{ item.link_label || '查看活动' }}
        </button>
      </PageSectionCard>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.activity-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.activity-summary {
  font-size: 24rpx;
  line-height: 1.7;
  color: #64748b;
  white-space: pre-wrap;
}

.activity-button {
  align-self: flex-start;
  margin-top: 18rpx;
  padding: 18rpx 24rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 24rpx;
  line-height: 1;
}
</style>
