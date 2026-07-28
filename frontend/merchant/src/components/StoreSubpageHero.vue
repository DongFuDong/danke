<script setup lang="ts">
import { useSlots } from 'vue';
import LegacyBizIcon from './LegacyBizIcon.vue';

type HeroCardItem = {
  key: string;
  label: string;
  value: string;
  hint?: string;
};

withDefaults(defineProps<{
  iconTitle: string;
  title: string;
  description: string;
  cards: HeroCardItem[];
  tone?: 'marketing' | 'store' | 'device' | 'finance' | 'default';
}>(), {
  tone: 'store',
});

const slots = useSlots();
</script>

<template>
  <view class="store-subpage-hero page-panel">
    <view class="store-subpage-hero__head">
      <view class="store-subpage-hero__brand">
        <LegacyBizIcon :title="iconTitle" :tone="tone" :size="88" />
        <view class="store-subpage-hero__copy">
          <text class="store-subpage-hero__title">{{ title }}</text>
          <text class="store-subpage-hero__desc">{{ description }}</text>
        </view>
      </view>
      <view v-if="slots.aside" class="store-subpage-hero__aside">
        <slot name="aside" />
      </view>
    </view>

    <view class="store-subpage-hero__grid">
      <view v-for="item in cards" :key="item.key" class="store-subpage-hero__stat">
        <text class="store-subpage-hero__stat-label">{{ item.label }}</text>
        <text class="store-subpage-hero__stat-value">{{ item.value }}</text>
        <text v-if="item.hint" class="store-subpage-hero__stat-hint">{{ item.hint }}</text>
      </view>
    </view>

    <view v-if="slots.actions" class="store-subpage-hero__actions">
      <slot name="actions" />
    </view>

    <view v-if="slots.after" class="store-subpage-hero__after">
      <slot name="after" />
    </view>
  </view>
</template>

<style scoped lang="scss">
.store-subpage-hero {
  display: flex;
  flex-direction: column;
  gap: 22rpx;
  padding: 28rpx 24rpx;
  background: linear-gradient(180deg, rgba(255, 247, 239, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
}

.store-subpage-hero__head,
.store-subpage-hero__brand,
.store-subpage-hero__copy {
  display: flex;
}

.store-subpage-hero__head {
  justify-content: space-between;
  gap: 18rpx;
  align-items: flex-start;
}

.store-subpage-hero__brand {
  flex: 1;
  min-width: 0;
  align-items: center;
  gap: 18rpx;
}

.store-subpage-hero__copy {
  min-width: 0;
  flex-direction: column;
  gap: 8rpx;
}

.store-subpage-hero__title {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.store-subpage-hero__desc,
.store-subpage-hero__stat-label,
.store-subpage-hero__stat-hint {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.store-subpage-hero__aside {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8rpx;
  text-align: right;
}

.store-subpage-hero__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16rpx;
}

.store-subpage-hero__stat {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  min-height: 150rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.store-subpage-hero__stat-value {
  font-size: 30rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.45;
}

.store-subpage-hero__after {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.store-subpage-hero__actions {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}
</style>
