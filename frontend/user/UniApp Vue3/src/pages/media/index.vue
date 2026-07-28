<script setup lang="ts">
import { onMounted } from 'vue';
import AppPageShell from '@/components/app/AppPageShell.vue';
import PageSectionCard from '@/components/PageSectionCard.vue';
import { MEDIA_ENTRY_CARDS } from '@/constants/userContent';
import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo } from '@/utils/navigation';
import { trackEvent } from '@/utils/telemetry';

onMounted(() => {
  trackEvent('page_view', {
    pageRoute: USER_APP_ROUTES.media,
  });
});
</script>

<template>
  <AppPageShell title="分享访客" subtitle="当前媒体与增值服务模块只保留分享访客入口。">
    <PageSectionCard title="模块说明" description="当前用户端仅保留与订单关联的分享访客能力。">
      <view class="media-hero">
        <view class="media-hero__title">当前仅保留分享访客能力</view>
        <view class="media-hero__desc">你可以从这里进入订单关联的分享访客页面，查看分享记录和访客入口。</view>
      </view>
    </PageSectionCard>

    <PageSectionCard title="页面入口" description="统一收口分享访客相关入口，便于后续继续扩展。">
      <view class="media-grid">
        <view
          v-for="item in MEDIA_ENTRY_CARDS"
          :key="item.key"
          class="media-card"
          @tap="navigateTo(item.route)"
        >
          <view class="media-card__header">
            <view class="media-card__title">{{ item.title }}</view>
            <text class="tag-soft">{{ item.badge }}</text>
          </view>
          <view class="media-card__desc">{{ item.description }}</view>
        </view>
      </view>
    </PageSectionCard>
  </AppPageShell>
</template>

<style scoped lang="scss">
.media-hero {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 28rpx;
  border-radius: 20rpx;
  background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
}

.media-hero__title {
  font-size: 30rpx;
  font-weight: 600;
  color: #0f172a;
}

.media-hero__desc {
  font-size: 24rpx;
  line-height: 1.7;
  color: #475569;
}

.media-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.media-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  min-height: 160rpx;
  padding: 22rpx;
  border-radius: 18rpx;
  background: #f8fbff;
  border: 1rpx solid #e0f2fe;
}

.media-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
}

.media-card__title {
  font-size: 28rpx;
  font-weight: 600;
  color: #0f172a;
}

.media-card__desc {
  font-size: 24rpx;
  line-height: 1.6;
  color: #64748b;
}
</style>
