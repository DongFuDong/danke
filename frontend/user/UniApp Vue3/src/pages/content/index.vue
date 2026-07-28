<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { contentApi, messageApi } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { CONTENT_SHORTCUTS } from '@/constants/userContent';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';

const pageState = usePageState();
const unreadCount = ref(0);
const summary = ref({
  total: 0,
  announcement_count: 0,
  faq_count: 0,
  activity_count: 0,
});

async function loadOverview() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const [overview, unread] = await Promise.all([
      contentApi.overview(),
      messageApi.unreadSummary().catch(() => null),
    ]);

    summary.value = overview.summary;
    unreadCount.value = unread?.unreadCount || 0;
    pageState.setEmpty(summary.value.total === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '内容中心加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.content,
  });
  void loadOverview();
});
</script>

<template>
  <AppPageShell title="内容中心" subtitle="文章公告、活动资讯、常见问题和消息提醒都在这里统一查看。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="false"
      @retry="loadOverview"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value" class="content-stack">
      <PageSectionCard title="内容概览" description="这里展示当前可查看的公告、常见问题、活动和消息入口。">
        <view class="summary-grid">
          <view class="summary-card">
            <view class="summary-card__value">{{ summary.total }}</view>
            <view class="summary-card__label">内容总数</view>
          </view>
          <view class="summary-card">
            <view class="summary-card__value">{{ summary.announcement_count }}</view>
            <view class="summary-card__label">文章公告</view>
          </view>
          <view class="summary-card">
            <view class="summary-card__value">{{ summary.faq_count }}</view>
            <view class="summary-card__label">常见问题</view>
          </view>
          <view class="summary-card">
            <view class="summary-card__value">{{ summary.activity_count }}</view>
            <view class="summary-card__label">活动专题</view>
          </view>
        </view>
      </PageSectionCard>

      <PageSectionCard
        title="内容入口"
        :description="pageState.empty.value ? '当前暂时没有可展示内容，但页面入口已经准备好。' : '点击进入对应分组查看详情。'"
      >
        <view class="action-grid">
          <view
            v-for="item in CONTENT_SHORTCUTS"
            :key="item.key"
            class="action-card"
            @tap="navigateTo(item.route)"
          >
            <view class="action-card__title">{{ item.title }}</view>
            <view class="action-card__desc">{{ item.description }}</view>
            <text v-if="item.key === 'messages' && unreadCount > 0" class="tag-soft">未读 {{ unreadCount }}</text>
          </view>
        </view>
      </PageSectionCard>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.content-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.summary-card {
  display: flex;
  min-height: 148rpx;
  flex-direction: column;
  justify-content: center;
  gap: 10rpx;
  padding: 24rpx;
  border-radius: 18rpx;
  background: #f8fbff;
  border: 1rpx solid #e0f2fe;
}

.summary-card__value {
  font-size: 34rpx;
  font-weight: 700;
  color: #0f172a;
}

.summary-card__label {
  font-size: 24rpx;
  color: #64748b;
}

.action-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  min-height: 156rpx;
  padding: 22rpx;
  border-radius: 18rpx;
  background: #f8fbff;
  border: 1rpx solid #e0f2fe;
}

.action-card__title {
  font-size: 28rpx;
  font-weight: 600;
  color: #0f172a;
}

.action-card__desc {
  font-size: 24rpx;
  line-height: 1.6;
  color: #64748b;
}
</style>
