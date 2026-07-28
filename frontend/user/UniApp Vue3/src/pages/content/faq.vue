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

const pageState = usePageState();
const items = ref<UserContentItem[]>([]);
const openedId = ref<number | null>(null);

async function loadFaqs() {
  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await contentApi.list({
      content_type: 'faq',
      placement_code: 'faq_center',
      page: 1,
      page_size: 50,
    });

    items.value = response.items;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '常见问题加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

function toggleFaq(id: number) {
  openedId.value = openedId.value === id ? null : id;
}

async function copyAnswer(item: UserContentItem) {
  const success = await copyText(`${item.title}\n${item.body || item.summary || ''}`);
  showToast(success ? '问题说明已复制' : '复制失败');
}

onPullDownRefresh(async () => {
  await loadFaqs();
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.contentFaq,
  });
  void loadFaqs();
});
</script>

<template>
  <AppPageShell title="常见问题" subtitle="统一展示管理后台发布的 FAQ 内容。">
    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无常见问题"
      empty-description="content_items 表里当前还没有已发布的 FAQ 内容。"
      @retry="loadFaqs"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="faq-list">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="item.tags.join(' / ') || 'FAQ'"
        compact
      >
        <view class="faq-summary">
          {{ openedId === item.id ? (item.body || item.summary || '暂无答案内容') : (item.summary || '点击展开查看详情') }}
        </view>
        <view class="faq-actions">
          <button class="faq-button" @tap="toggleFaq(item.id)">
            {{ openedId === item.id ? '收起答案' : '展开答案' }}
          </button>
          <button class="faq-button faq-button--ghost" @tap="copyAnswer(item)">复制答案</button>
        </view>
      </PageSectionCard>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.faq-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.faq-summary {
  font-size: 24rpx;
  line-height: 1.7;
  color: #64748b;
  white-space: pre-wrap;
}

.faq-actions {
  display: flex;
  gap: 12rpx;
  margin-top: 18rpx;
}

.faq-button {
  min-height: 64rpx;
  padding: 0 20rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 22rpx;
}

.faq-button--ghost {
  background: #e0f2fe;
  color: #0369a1;
}
</style>
