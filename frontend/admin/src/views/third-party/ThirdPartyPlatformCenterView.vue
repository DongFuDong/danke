<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminStoreApi from '@/api/stores';
import adminThirdPartyPlatformApi, {
  type ThirdPartyAuthorizationItem,
  type ThirdPartyExceptionItem,
  type ThirdPartyOverviewResponse,
  type ThirdPartyProductMappingItem,
  type ThirdPartyStoreMappingItem,
  type ThirdPartyWriteoffLogItem,
} from '@/api/thirdPartyPlatforms';
import type { StoreSummary } from '@/api/types/store';
import { useAuthStore } from '@/stores/auth';

type TabKey = 'overview' | 'authorizations' | 'store-mappings' | 'product-mappings' | 'writeoff-logs' | 'exceptions';

const authStore = useAuthStore();
const loading = ref(false);
const actionLoading = ref<string | null>(null);
const activeTab = ref<TabKey>('overview');

const stores = ref<StoreSummary[]>([]);
const overview = ref<ThirdPartyOverviewResponse | null>(null);
const authorizations = ref<ThirdPartyAuthorizationItem[]>([]);
const storeMappings = ref<ThirdPartyStoreMappingItem[]>([]);
const productMappings = ref<ThirdPartyProductMappingItem[]>([]);
const writeoffLogs = ref<ThirdPartyWriteoffLogItem[]>([]);
const writeoffMeta = ref({
  current_page: 1,
  page_size: 20,
  total: 0,
  total_pages: 0,
});
const exceptionItems = ref<ThirdPartyExceptionItem[]>([]);

const filters = reactive({
  channel_type: '',
  store_id: '',
  binding_status: '',
  successful: '',
  action_type: '',
  keyword: '',
  page: 1,
  page_size: 20,
});

const canOperate = computed(() => authStore.hasPermission(['page.finance', 'action.device.operate']));
const summaryCards = computed(() => {
  const cards = overview.value?.summary_cards;
  if (!cards) {
    return [];
  }

  return [
    { key: 'channel_total', label: '渠道总数', value: cards.channel_total, hint: '已纳入后台排查的第三方平台' },
    { key: 'authorized_channel_total', label: '可用授权', value: cards.authorized_channel_total, hint: '授权正常或可降级排查的渠道' },
    { key: 'writeoff_total', label: '核销日志', value: cards.writeoff_total, hint: '当前筛选范围内的验券日志总数' },
    { key: 'exception_total', label: '异常分类', value: cards.exception_total, hint: '当前汇总出来的异常类目数' },
  ];
});

function queryParams() {
  return {
    channel_type: filters.channel_type || undefined,
    store_id: filters.store_id || undefined,
    binding_status: filters.binding_status || undefined,
    successful: filters.successful === '' ? undefined : filters.successful,
    action_type: filters.action_type || undefined,
    keyword: filters.keyword.trim() || undefined,
    page: filters.page,
    page_size: filters.page_size,
  };
}

function authorizationTagType(status: string): 'success' | 'warning' | 'danger' | 'info' {
  if (status === 'authorized') return 'success';
  if (status === 'degraded') return 'warning';
  if (status === 'unauthorized') return 'danger';
  return 'info';
}

function severityTagType(severity: string): 'danger' | 'warning' | 'info' {
  if (severity === 'critical') return 'danger';
  if (severity === 'warning') return 'warning';
  return 'info';
}

function boolTagType(value: boolean): 'success' | 'danger' {
  return value ? 'success' : 'danger';
}

async function loadStores() {
  try {
    const response = await adminStoreApi.list({ page: 1, page_size: 200 });
    stores.value = response.items;
  } catch {
    stores.value = [];
  }
}

async function loadData() {
  loading.value = true;
  try {
    const params = queryParams();
    const [
      overviewResponse,
      authorizationResponse,
      storeMappingResponse,
      productMappingResponse,
      writeoffResponse,
      exceptionResponse,
    ] = await Promise.all([
      adminThirdPartyPlatformApi.overview(params),
      adminThirdPartyPlatformApi.authorizations(params),
      adminThirdPartyPlatformApi.storeMappings(params),
      adminThirdPartyPlatformApi.productMappings(params),
      adminThirdPartyPlatformApi.writeoffLogs(params),
      adminThirdPartyPlatformApi.exceptions(params),
    ]);

    overview.value = overviewResponse;
    authorizations.value = authorizationResponse.items;
    storeMappings.value = storeMappingResponse.items;
    productMappings.value = productMappingResponse.items;
    writeoffLogs.value = writeoffResponse.items;
    writeoffMeta.value = writeoffResponse.meta;
    exceptionItems.value = exceptionResponse.items;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '第三方平台中心加载失败');
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  filters.page = 1;
  void loadData();
}

function handleReset() {
  filters.channel_type = '';
  filters.store_id = '';
  filters.binding_status = '';
  filters.successful = '';
  filters.action_type = '';
  filters.keyword = '';
  filters.page = 1;
  filters.page_size = 20;
  void loadData();
}

async function handleRefreshToken(channel: string) {
  actionLoading.value = `refresh:${channel}`;
  try {
    const response = await adminThirdPartyPlatformApi.refreshToken(channel);
    ElMessage.success(response.message);
    await loadData();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '刷新 token 失败');
  } finally {
    actionLoading.value = null;
  }
}

async function handleRevalidate(channel: string) {
  actionLoading.value = `revalidate:${channel}`;
  try {
    const response = await adminThirdPartyPlatformApi.revalidateMappings(channel);
    ElMessage.success(response.message);
    await loadData();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '映射校验失败');
  } finally {
    actionLoading.value = null;
  }
}

async function handleRetry(logNo: string) {
  actionLoading.value = `retry:${logNo}`;
  try {
    const response = await adminThirdPartyPlatformApi.retryWriteoff(logNo);
    ElMessage.success(response.message);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '重试验券失败');
  } finally {
    actionLoading.value = null;
  }
}

onMounted(() => {
  void Promise.all([loadStores(), loadData()]);
});
</script>

<template>
  <div class="page-shell third-party-platform-center">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>第三方平台接入中心</h2>
          <p>统一查看抖音、美团等平台的授权状态、门店映射、商品映射、验券日志和异常分类，减少线上排查时来回翻 SQL。</p>
        </div>
        <div class="section-actions">
          <el-button @click="loadData">刷新</el-button>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline>
          <el-form-item label="渠道">
            <el-select v-model="filters.channel_type" placeholder="全部渠道" clearable style="width: 180px">
              <el-option label="抖音" value="douyin_coupon" />
              <el-option label="美团" value="meituan_coupon" />
            </el-select>
          </el-form-item>
          <el-form-item label="门店">
            <el-select v-model="filters.store_id" placeholder="全部门店" clearable filterable style="width: 220px">
              <el-option v-for="store in stores" :key="store.id" :label="store.name" :value="String(store.id)" />
            </el-select>
          </el-form-item>
          <el-form-item label="绑定状态">
            <el-select v-model="filters.binding_status" placeholder="全部状态" clearable style="width: 160px">
              <el-option label="已启用" value="active" />
              <el-option label="已暂停" value="paused" />
              <el-option label="草稿" value="draft" />
              <el-option label="已解绑" value="unbound" />
            </el-select>
          </el-form-item>
          <el-form-item label="核销结果">
            <el-select v-model="filters.successful" placeholder="全部结果" clearable style="width: 160px">
              <el-option label="成功" value="true" />
              <el-option label="失败" value="false" />
            </el-select>
          </el-form-item>
          <el-form-item label="动作类型">
            <el-select v-model="filters.action_type" placeholder="全部动作" clearable style="width: 160px">
              <el-option label="验券校验" value="VERIFY" />
              <el-option label="核销" value="CONSUME" />
              <el-option label="状态查询" value="QUERY" />
            </el-select>
          </el-form-item>
          <el-form-item label="关键词">
            <el-input v-model="filters.keyword" placeholder="门店 / 券码 / request_no / logid" clearable style="width: 240px" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="summary-grid" v-loading="loading">
        <article v-for="card in summaryCards" :key="card.key" class="summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
          <small>{{ card.hint }}</small>
        </article>
      </div>

      <el-tabs v-model="activeTab" class="content-panel">
        <el-tab-pane label="总览" name="overview">
          <div class="overview-grid" v-loading="loading">
            <article class="content-panel compact-panel">
              <h3>渠道状态</h3>
              <div class="channel-card-grid">
                <div v-for="item in overview?.channel_cards || []" :key="item.channel" class="channel-card">
                  <div class="channel-card__head">
                    <strong>{{ item.channel_label }}</strong>
                    <el-tag :type="authorizationTagType(item.authorization_status)" effect="light">
                      {{ item.authorization_status_text }}
                    </el-tag>
                  </div>
                  <div class="channel-card__meta">
                    <span>Token：{{ item.token_status_text }}</span>
                    <span>门店绑定：{{ item.binding_store_count }}</span>
                    <span>商品映射：{{ item.mapped_product_count }}</span>
                    <span>最近失败：{{ item.recent_failed_count }}</span>
                  </div>
                  <p v-if="item.last_error_message" class="channel-card__error">{{ item.last_error_message }}</p>
                </div>
              </div>
            </article>

            <article class="content-panel compact-panel">
              <h3>最近失败日志</h3>
              <el-table :data="overview?.recent_failures || []" border stripe max-height="360">
                <el-table-column prop="channel_label" label="渠道" min-width="100" />
                <el-table-column prop="log_no" label="日志号" min-width="150" />
                <el-table-column prop="voucher_code" label="券码" min-width="160" />
                <el-table-column prop="exception_category_text" label="异常分类" min-width="130" />
                <el-table-column prop="message" label="错误信息" min-width="220" show-overflow-tooltip />
              </el-table>
            </article>
          </div>

          <article class="content-panel compact-panel overview-notes">
            <h3>口径说明</h3>
            <ul>
              <li v-for="note in overview?.action_notes || []" :key="note">{{ note }}</li>
            </ul>
          </article>
        </el-tab-pane>

        <el-tab-pane label="授权状态" name="authorizations">
          <el-table :data="authorizations" border stripe v-loading="loading">
            <el-table-column prop="channel_label" label="渠道" min-width="120" />
            <el-table-column label="授权状态" min-width="120">
              <template #default="{ row }">
                <el-tag :type="authorizationTagType(row.authorization_status)" effect="light">
                  {{ row.authorization_status_text }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="token_status_text" label="Token" min-width="110" />
            <el-table-column prop="token_expires_at" label="过期时间" min-width="180" />
            <el-table-column prop="binding_store_count" label="绑定门店" min-width="100" />
            <el-table-column prop="mapped_product_count" label="商品映射" min-width="100" />
            <el-table-column prop="recent_failed_count" label="最近失败" min-width="100" />
            <el-table-column prop="last_error_message" label="最近异常" min-width="220" show-overflow-tooltip />
            <el-table-column label="操作" min-width="220">
              <template #default="{ row }">
                <el-button
                  size="small"
                  :disabled="!canOperate"
                  :loading="actionLoading === `refresh:${row.channel}`"
                  @click="handleRefreshToken(row.channel)"
                >
                  刷新 token
                </el-button>
                <el-button
                  size="small"
                  :loading="actionLoading === `revalidate:${row.channel}`"
                  @click="handleRevalidate(row.channel)"
                >
                  校验映射
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="门店映射" name="store-mappings">
          <el-table :data="storeMappings" border stripe v-loading="loading">
            <el-table-column prop="store_name" label="门店" min-width="180" />
            <el-table-column prop="franchisee_name" label="加盟商" min-width="160" />
            <el-table-column prop="channel_label" label="渠道" min-width="100" />
            <el-table-column prop="binding_status_text" label="绑定状态" min-width="110" />
            <el-table-column prop="external_store_id" label="外部门店ID" min-width="150" />
            <el-table-column prop="external_shop_id" label="外部店铺ID" min-width="150" />
            <el-table-column prop="external_org_id" label="外部组织ID" min-width="150" />
            <el-table-column prop="token_status_text" label="Token" min-width="100" />
            <el-table-column prop="updated_at" label="更新时间" min-width="180" />
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="商品映射" name="product-mappings">
          <el-table :data="productMappings" border stripe v-loading="loading">
            <el-table-column prop="template_no" label="模板编号" min-width="140" />
            <el-table-column prop="template_name" label="模板名称" min-width="180" />
            <el-table-column prop="channel_label" label="渠道" min-width="100" />
            <el-table-column prop="external_product_id" label="外部商品ID" min-width="150" />
            <el-table-column prop="external_sku_id" label="外部SKU" min-width="150" />
            <el-table-column label="门店范围" min-width="220">
              <template #default="{ row }">
                <span>{{ row.mapped_store_names.join('、') || '-' }}</span>
              </template>
            </el-table-column>
            <el-table-column label="商品编码" min-width="220">
              <template #default="{ row }">
                <span>{{ row.mapped_goods_codes.join(', ') || '-' }}</span>
              </template>
            </el-table-column>
            <el-table-column prop="settlement_mode" label="结算模式" min-width="120" />
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="验券日志" name="writeoff-logs">
          <el-table :data="writeoffLogs" border stripe v-loading="loading">
            <el-table-column prop="channel_label" label="渠道" min-width="100" />
            <el-table-column prop="log_no" label="日志号" min-width="150" />
            <el-table-column prop="request_no" label="请求号" min-width="150" />
            <el-table-column prop="voucher_code" label="券码" min-width="150" />
            <el-table-column prop="logid" label="logid" min-width="150" />
            <el-table-column label="结果" min-width="100">
              <template #default="{ row }">
                <el-tag :type="boolTagType(row.successful)" effect="light">{{ row.result_text }}</el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="exception_category_text" label="异常分类" min-width="130" />
            <el-table-column prop="store_name" label="门店" min-width="160" />
            <el-table-column prop="occurred_at" label="发生时间" min-width="180" />
            <el-table-column prop="message" label="返回信息" min-width="220" show-overflow-tooltip />
            <el-table-column label="操作" min-width="120">
              <template #default="{ row }">
                <el-button
                  size="small"
                  :disabled="row.successful || !canOperate"
                  :loading="actionLoading === `retry:${row.log_no}`"
                  @click="handleRetry(row.log_no)"
                >
                  重试
                </el-button>
              </template>
            </el-table-column>
          </el-table>
          <div class="table-footer">
            <span>共 {{ writeoffMeta.total }} 条日志</span>
          </div>
        </el-tab-pane>

        <el-tab-pane label="异常分类" name="exceptions">
          <el-table :data="exceptionItems" border stripe v-loading="loading">
            <el-table-column prop="channel_label" label="渠道" min-width="100" />
            <el-table-column label="严重级别" min-width="120">
              <template #default="{ row }">
                <el-tag :type="severityTagType(row.severity)" effect="light">
                  {{ row.severity }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="category_text" label="异常分类" min-width="150" />
            <el-table-column prop="count" label="次数" min-width="90" />
            <el-table-column prop="sample_log_no" label="样例日志号" min-width="150" />
            <el-table-column prop="sample_request_no" label="样例请求号" min-width="150" />
            <el-table-column prop="sample_message" label="样例信息" min-width="240" show-overflow-tooltip />
            <el-table-column prop="suggested_action" label="建议动作" min-width="260" show-overflow-tooltip />
            <el-table-column prop="latest_occurred_at" label="最近出现" min-width="180" />
          </el-table>
        </el-tab-pane>
      </el-tabs>
    </section>
  </div>
</template>

<style scoped>
.third-party-platform-center {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.overview-grid {
  display: grid;
  gap: 16px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
}

.summary-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 16px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: #fff;
}

.summary-card strong {
  font-size: 24px;
  font-weight: 700;
  color: var(--el-text-color-primary);
}

.summary-card small {
  color: var(--el-text-color-secondary);
  line-height: 1.5;
}

.channel-card-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 12px;
}

.channel-card {
  padding: 14px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: var(--el-fill-color-blank);
}

.channel-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.channel-card__meta {
  display: grid;
  gap: 6px;
  color: var(--el-text-color-secondary);
  font-size: 13px;
}

.channel-card__error {
  margin: 10px 0 0;
  color: var(--el-color-danger);
  font-size: 13px;
  line-height: 1.5;
}

.compact-panel h3 {
  margin: 0 0 12px;
  font-size: 16px;
}

.overview-notes ul {
  margin: 0;
  padding-left: 18px;
  color: var(--el-text-color-regular);
  line-height: 1.7;
}

.table-footer {
  display: flex;
  justify-content: flex-end;
  margin-top: 12px;
  color: var(--el-text-color-secondary);
}
</style>
