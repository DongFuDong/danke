<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    title: string;
    size?: number;
    tone?: 'marketing' | 'store' | 'device' | 'finance' | 'default';
  }>(),
  {
    size: 72,
    tone: 'default',
  },
);

const ICON_MAP: Array<{ keywords: string[]; src: string }> = [
  { keywords: ['卡券'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/7e6910ccc521eff328440e0a70a34b2b.png' },
  { keywords: ['充值'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/cfe8c22f6659a25edfe9c73e9839f610.png' },
  { keywords: ['经营', '营收', '报表', '统计'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/ac77d07c2a7e396fe5955036658a930b.png' },
  { keywords: ['门店资料', '门店信息'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/2db0132ccd19d36a68cf89a7ff9fb740.png' },
  { keywords: ['门店配置'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/45b76a2859b7841843b19cc46177d051.png' },
  { keywords: ['价格规则', '收费规则'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/ad661405d7668067bf2dec246bee83ea.png' },
  { keywords: ['访客', '顾客'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/f96c2ac6c0a3d29366fb3abc77becb95.png' },
  { keywords: ['保洁'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/62c6b41eef4ec3dd5ab4a6863597dbab.png' },
  { keywords: ['房间', '空间'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/63f2de8396cb1899208d452852b592f2.png' },
  { keywords: ['公共设备'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/f9f084110c86b9c765c75c1a32643211.png' },
  { keywords: ['监控'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/906dae964381e83fe2b3bd67e99d94c4.png' },
  { keywords: ['门禁'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/0ea17f4d50cad0b0f77db733c6ddd908.png' },
  { keywords: ['设备'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/f9f084110c86b9c765c75c1a32643211.png' },
  { keywords: ['余额', '提现', '流水'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/cfe8c22f6659a25edfe9c73e9839f610.png' },
  { keywords: ['员工'], src: 'https://client-min.oss-cn-hangzhou.aliyuncs.com/client-image/20260319/7feefb48bac80bde5b19bb933a96abdf.png' },
];

const fallbackLabel = computed(() => props.title.slice(0, 2));
const iconSrc = computed(() => {
  const matched = ICON_MAP.find((item) => item.keywords.some((keyword) => props.title.includes(keyword)));
  return matched?.src || '';
});

const iconStyle = computed(() => ({
  width: `${props.size}rpx`,
  height: `${props.size}rpx`,
}));
</script>

<template>
  <view class="legacy-biz-icon" :class="`legacy-biz-icon--${tone}`" :style="iconStyle">
    <image v-if="iconSrc" class="legacy-biz-icon__image" :src="iconSrc" mode="aspectFit" />
    <text v-else class="legacy-biz-icon__fallback">{{ fallbackLabel }}</text>
  </view>
</template>

<style scoped lang="scss">
.legacy-biz-icon {
  width: 72rpx;
  height: 72rpx;
  border-radius: 22rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: linear-gradient(180deg, #fff8ee 0%, #fff1e1 100%);
  box-shadow: 0 10rpx 24rpx rgba(218, 149, 108, 0.12);
}

.legacy-biz-icon--marketing {
  background: linear-gradient(180deg, #fff7eb 0%, #ffe8c5 100%);
}

.legacy-biz-icon--store {
  background: linear-gradient(180deg, #fff7f0 0%, #ffe4d1 100%);
}

.legacy-biz-icon--device {
  background: linear-gradient(180deg, #fff9f2 0%, #ffe8d4 100%);
}

.legacy-biz-icon--finance {
  background: linear-gradient(180deg, #fff7ec 0%, #ffe6c8 100%);
}

.legacy-biz-icon__image {
  width: 100%;
  height: 100%;
}

.legacy-biz-icon__fallback {
  font-size: 24rpx;
  font-weight: 800;
  color: var(--merchant-primary);
}
</style>
