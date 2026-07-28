<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { contentApi, type UserContentItem } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { copyText, showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import { formatDateTime } from '@/types';

const pageState = usePageState();
const items = ref<UserContentItem[]>([]);
const expandedId = ref<number | null>(null);

async function loadArticles() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await contentApi.list({
      content_type: 'announcement',
      placement_code: 'announcement_center',
      page: 1,
      page_size: 50,
    });

    items.value = response.items;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '文章公告加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function toggleArticle(id: number) {
  expandedId.value = expandedId.value === id ? null : id;
}

async function copyArticle(item: UserContentItem) {
  const text = [item.title, item.summary || '', item.body || ''].filter(Boolean).join('\n');
  const success = await copyText(text);
  showToast(success ? '内容已复制' : '复制失败');
}

onPullDownRefresh(async () => {
  await loadArticles();
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.contentArticle,
  });
  void loadArticles();
});
</script>

<template>
  <AppPageShell title="文章公告" subtitle="查看平台公告、预约提醒和门店使用说明。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无文章公告"
      empty-description="当前还没有可展示的文章或公告内容。"
      @retry="loadArticles"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="article-list">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="formatDateTime(item.publish_at || item.created_at || null)"
        compact
      >
        <view class="article-summary">
          {{ expandedId === item.id ? (item.body || item.summary || '暂无详细内容') : (item.summary || '暂无内容摘要') }}
        </view>
        <view class="article-actions">
          <button class="article-button" @tap="toggleArticle(item.id)">
            {{ expandedId === item.id ? '收起' : '展开' }}
          </button>
          <button class="article-button article-button--ghost" @tap="copyArticle(item)">复制</button>
        </view>
      </PageSectionCard>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.article-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.article-summary {
  font-size: 24rpx;
  line-height: 1.7;
  color: #64748b;
  white-space: pre-wrap;
}

.article-actions {
  display: flex;
  gap: 12rpx;
  margin-top: 18rpx;
}

.article-button {
  min-height: 64rpx;
  padding: 0 20rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 22rpx;
}

.article-button--ghost {
  background: #e0f2fe;
  color: #0369a1;
}
</style>
