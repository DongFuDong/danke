<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreModuleTabs from '@/components/StoreModuleTabs.vue';
import StoreSubpageHero from '@/components/StoreSubpageHero.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStoreConfigStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, redirectTo, showToast } from '@/utils/navigation';
import { getStoreBusinessStatusText, getStoreBusinessStatusTone } from '@/utils/storeStatus';
import type { Store } from '@/api';

const storeConfigStore = useStoreConfigStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const form = reactive({
  store_name: '',
  address: '',
  contact_phone: '',
});

const mediaForm = reactive({
  imageUrls: [] as string[],
  newImageUrl: '',
});

const canEdit = computed(() => hasActionPermission('store.update') || hasActionPermission('merchant.super'));
const imageSummary = computed(() => storeConfigStore.profile?.imageUrls?.length || 0);
const imageList = computed(() => mediaForm.imageUrls.filter((item) => item.trim() !== ''));
const coverImage = computed(() => imageList.value[0] || '');
const galleryImages = computed(() => imageList.value.slice(1));
const businessStatusLabel = computed(() =>
  getStoreBusinessStatusText(storeConfigStore.profile?.businessStatusText || currentStoreSummary.value.storeStatus || '', '未设置'),
);
const businessStatusTone = computed(() => getStoreBusinessStatusTone(businessStatusLabel.value));
const hasProfileData = computed(() => Boolean(storeConfigStore.profile));
const hasPartialSyncError = computed(() => Boolean(storeConfigStore.error) && hasProfileData.value);
const overviewCards = computed(() => [
  {
    key: 'status',
    label: '营业状态',
    value: businessStatusLabel.value,
    hint: canEdit.value ? '可直接维护门店资料' : '当前账号为只读视角',
  },
  {
    key: 'media',
    label: '媒体数量',
    value: `${imageSummary.value} 张`,
    hint: coverImage.value ? '已设置封面图' : '待补充展示素材',
  },
  {
    key: 'phone',
    label: '联系电话',
    value: form.contact_phone || '-',
    hint: '用于门店联系和售后沟通',
  },
]);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

function syncForm(): void {
  form.store_name = storeConfigStore.profile?.storeName || '';
  form.address = storeConfigStore.profile?.address || '';
  form.contact_phone = storeConfigStore.profile?.contactPhone || '';
  mediaForm.imageUrls = [...(storeConfigStore.profile?.imageUrls || [])];
  mediaForm.newImageUrl = '';
}

async function loadProfile(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  storeConfigStore.setStoreId(storeId);
  await storeConfigStore.loadStoreBundle(storeId);
  syncForm();
}

async function refreshProfile(showSuccess = false): Promise<void> {
  try {
    await loadProfile();
    if (showSuccess && !storeConfigStore.error) {
      showToast('门店资料已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店资料加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshProfile();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function submitProfile(): Promise<void> {
  if (!canEdit.value) {
    showToast('当前角色没有编辑门店资料的权限');
    return;
  }

  try {
    await storeConfigStore.updateProfile({
      store_name: form.store_name,
      address: form.address,
      contact_phone: form.contact_phone,
    });
    showToast('门店资料已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店资料更新失败');
  }
}

function addImageUrl(): void {
  const value = mediaForm.newImageUrl.trim();
  if (!value) {
    showToast('请输入图片地址');
    return;
  }

  mediaForm.imageUrls = [...mediaForm.imageUrls, value];
  mediaForm.newImageUrl = '';
}

function removeImageUrl(index: number): void {
  mediaForm.imageUrls = mediaForm.imageUrls.filter((_, itemIndex) => itemIndex !== index);
}

async function submitMedia(): Promise<void> {
  if (!canEdit.value) {
    showToast('当前角色没有编辑门店媒体的权限');
    return;
  }

  try {
    await storeConfigStore.updateStoreMedia({
      images: imageList.value.map((url, index) => ({
        url,
        type: index === 0 ? 'cover' : 'gallery',
        sort: index,
        isCover: index === 0,
      })),
    });
    syncForm();
    showToast('门店媒体已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店媒体更新失败');
  }
}

function goToStoreOverview(): void {
  redirectTo(MERCHANT_APP_ROUTES.storeIndex);
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshProfile();
});

onPullDownRefresh(() => {
  void refreshProfile(true);
});
</script>

<template>
  <MerchantPageShell
    title="门店资料"
    subtitle="资料编辑跟随当前门店，员工默认只读"
    :fallback-route="MERCHANT_APP_ROUTES.storeIndex"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.store')"
      title="无法访问门店资料"
      description="当前账号没有查看门店资料页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <StoreModuleTabs />

      <StoreSubpageHero
        icon-title="门店资料"
        :title="form.store_name || currentStoreSummary.storeName || '未命名门店'"
        :description="form.address || '补齐门店名称、地址、联系电话和展示图片，便于门店页统一维护。'"
        :cards="overviewCards"
      >
        <template #aside>
          <text class="status-tag" :class="`status-tag--${businessStatusTone}`">
            {{ businessStatusLabel }}
          </text>
          <text class="overview-panel__permission">{{ canEdit ? '当前账号可编辑' : '当前账号只读' }}</text>
        </template>
        <template #actions>
          <view class="shortcut-grid">
            <button class="ghost-btn shortcut-btn" @tap="refreshProfile(true)" @click="refreshProfile(true)">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">刷新资料</text>
                <text class="shortcut-btn__desc">重新同步门店资料与媒体信息</text>
              </view>
            </button>
            <button class="ghost-btn shortcut-btn" @tap="goToStoreOverview" @click="goToStoreOverview">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">返回总览</text>
                <text class="shortcut-btn__desc">回到门店配置总览继续查看其他模块</text>
              </view>
            </button>
          </view>
        </template>
      </StoreSubpageHero>

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">资料已展示，但同步存在异常</text>
          <text class="soft-alert__desc">{{ storeConfigStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshProfile(true)" @click="refreshProfile(true)">重新同步</button>
          <button class="ghost-btn" @tap="goToStoreOverview" @click="goToStoreOverview">返回总览</button>
        </view>
      </view>

      <SectionCard title="基础资料" subtitle="维护门店名称、地址和联系电话">
        <view v-if="storeConfigStore.loading && !storeConfigStore.profile" class="placeholder-text">门店资料加载中...</view>
        <view v-else-if="storeConfigStore.error && !storeConfigStore.profile" class="state-block">
          <text class="placeholder-text">{{ storeConfigStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshProfile()">重新加载</button>
        </view>
        <template v-else>
          <view class="form-list">
            <view class="form-item">
              <text class="form-item__label">门店名称</text>
              <input v-model="form.store_name" class="text-input" :disabled="!canEdit" placeholder="请输入门店名称" />
            </view>
            <view class="form-item">
              <text class="form-item__label">门店地址</text>
              <textarea v-model="form.address" class="textarea-input" :disabled="!canEdit" placeholder="请输入门店地址" />
            </view>
            <view class="form-item">
              <text class="form-item__label">联系电话</text>
              <input v-model="form.contact_phone" class="text-input" :disabled="!canEdit" placeholder="请输入联系电话" />
            </view>
          </view>
          <button class="primary-btn" :disabled="!canEdit || storeConfigStore.saving" @tap="submitProfile">保存资料</button>
        </template>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认本次资料编辑落在哪家门店">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ form.store_name || currentStoreSummary.storeName || '未命名门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">资料状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">编辑权限</text>
            <text class="kv-row__value">{{ canEdit ? '可编辑' : '只读' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="门店媒体" subtitle="门店展示图、封面图和补充图片统一来自 store API">
        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">新增图片地址</text>
            <input v-model="mediaForm.newImageUrl" class="text-input" :disabled="!canEdit" placeholder="请输入图片 URL" />
          </view>
        </view>
        <view class="action-row">
          <button class="ghost-btn" :disabled="!canEdit" @tap="addImageUrl">加入列表</button>
          <button class="primary-btn" :disabled="!canEdit || storeConfigStore.saving" @tap="submitMedia">保存媒体</button>
        </view>
        <view v-if="imageList.length === 0" class="placeholder-text">当前门店还没有媒体图片。</view>
        <view v-else class="media-layout">
          <view class="cover-card">
            <image :src="coverImage" mode="aspectFill" class="cover-card__image" />
            <view class="cover-card__overlay">
              <view>
                <text class="cover-card__title">封面图</text>
                <text class="cover-card__desc">用户端和商户端优先展示的门店图片</text>
              </view>
              <button class="danger-btn cover-card__remove" :disabled="!canEdit" @tap="removeImageUrl(0)">删除封面</button>
            </view>
          </view>

          <view v-if="galleryImages.length > 0" class="gallery-grid">
            <view v-for="(item, index) in galleryImages" :key="`${item}-${index}`" class="gallery-card">
              <image :src="item" mode="aspectFill" class="gallery-card__image" />
              <view class="gallery-card__meta">
                <text class="gallery-card__title">展示图 {{ index + 2 }}</text>
                <button class="text-btn gallery-card__remove" :disabled="!canEdit" @tap="removeImageUrl(index + 1)">删除</button>
              </view>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="权限摘要">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">媒体数量</text>
            <text class="kv-row__value">{{ imageSummary }} 张</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">旧权限摘要</text>
            <text class="kv-row__value">{{ storeConfigStore.profile?.authSummaryText || '-' }}</text>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.form-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.form-item__label {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.overview-panel__permission,
.cover-card__desc {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
}

.media-layout,
.gallery-grid {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.cover-card {
  position: relative;
  overflow: hidden;
  border-radius: 26rpx;
  min-height: 320rpx;
  background: #f5efe8;
}

.cover-card__image {
  width: 100%;
  height: 320rpx;
}

.cover-card__overlay {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  justify-content: space-between;
  gap: 20rpx;
  align-items: flex-end;
  padding: 20rpx;
  background: linear-gradient(180deg, rgba(30, 18, 10, 0) 0%, rgba(30, 18, 10, 0.72) 100%);
}

.cover-card__title,
.cover-card__desc {
  display: block;
  color: #fff;
}

.cover-card__title {
  font-size: 28rpx;
  font-weight: 700;
}

.cover-card__desc {
  margin-top: 6rpx;
  font-size: 22rpx;
  line-height: 1.5;
  color: rgba(255, 255, 255, 0.82);
}

.cover-card__remove {
  min-height: 72rpx;
  padding: 0 22rpx;
  font-size: 24rpx;
  box-shadow: none;
}

.gallery-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.gallery-card {
  overflow: hidden;
  border-radius: 22rpx;
  background: rgba(255, 251, 247, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.gallery-card__image {
  width: 100%;
  height: 200rpx;
  background: #f1ebe3;
}

.gallery-card__meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16rpx;
  padding: 16rpx 18rpx;
}

.gallery-card__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.shortcut-btn {
  min-height: 124rpx;
  padding: 20rpx 22rpx;
  justify-content: flex-start;
  border-radius: 24rpx;
}

.shortcut-btn__copy {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  align-items: flex-start;
  text-align: left;
}

.shortcut-btn__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.shortcut-btn__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}
</style>
