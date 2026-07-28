<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { onPullDownRefresh } from '@dcloudio/uni-app';
import { messageApi } from '@/api';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageListStatus from '@/components/PageListStatus.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { showToast } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';
import { usePageState } from '@/hooks';
import type { MessageListItem } from '@/types';

const pageState = usePageState();
const items = ref<MessageListItem[]>([]);
const page = ref(1);
const pageSize = 20;
const hasMore = ref(false);

async function loadMessages(reset = false) {
  if (reset) {
    page.value = 1;
  }

  pageState.setLoading(true);
  pageState.setError('');

  try {
    const response = await messageApi.list({
      page: page.value,
      page_size: pageSize,
    });

    const nextItems = response.items.map((item) => ({
      id: String(item.id || ''),
      title: item.title,
      content: item.content,
      createdAtText: item.createdAtText || item.createdAt || '时间待确认',
      readText: item.isRead ? '已读' : '未读',
      isRead: item.isRead,
    }));

    items.value = reset ? nextItems : [...items.value, ...nextItems];
    hasMore.value = Number(response.meta.total_pages || 0) > page.value;
    pageState.setEmpty(items.value.length === 0);
  } catch (error) {
    pageState.setError(error instanceof Error ? error.message : '消息加载失败');
  } finally {
    pageState.setLoading(false);
  }
}

async function clearAllMessages() {
  try {
    await messageApi.clearAll();
    showToast('消息已清空', 'success');
    await loadMessages(true);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '清空消息失败');
  }
}

function loadMore() {
  if (!hasMore.value || pageState.loading.value) {
    return;
  }

  page.value += 1;
  void loadMessages();
}

onPullDownRefresh(async () => {
  await loadMessages(true);
  uni.stopPullDownRefresh();
});

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.contentMessages,
  });
  void loadMessages(true);
});
</script>

<template>
  <AppPageShell title="消息中心" subtitle="统一查看系统通知、订单提醒和活动消息。">
    <PageSectionCard title="消息操作" description="支持分页查看、下拉刷新和一键清空。">
      <button class="action-button" @tap="clearAllMessages">清空消息</button>
    </PageSectionCard>

    <PageListStatus
      :loading="pageState.loading.value"
      :error="pageState.error.value"
      :empty="!pageState.loading.value && pageState.empty.value"
      empty-title="暂无消息"
      empty-description="当前账号还没有可展示的消息。"
      @retry="loadMessages(true)"
    />

    <view v-if="!pageState.loading.value && !pageState.error.value && !pageState.empty.value" class="list-stack">
      <PageSectionCard
        v-for="item in items"
        :key="item.id"
        :title="item.title"
        :description="item.createdAtText"
        compact
      >
        <view class="message-content">{{ item.content }}</view>
        <text class="tag-soft">{{ item.readText }}</text>
      </PageSectionCard>

      <button v-if="hasMore" class="action-button" @tap="loadMore">加载更多</button>
    </view>
  </AppPageShell>
</template>

<style scoped lang="scss">
.list-stack {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.message-content {
  font-size: 24rpx;
  line-height: 1.7;
  color: #475569;
}

.action-button {
  padding: 18rpx 24rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 24rpx;
  line-height: 1;
}
</style>
