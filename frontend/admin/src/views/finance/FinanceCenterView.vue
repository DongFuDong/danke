<script setup lang="ts">
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import { toChineseStatus } from '@/utils/statusText';
import adminFinanceCenterApi, {
  type FinanceCenterOverviewResponse,
  type FinanceReconciliationResponse,
  type FinanceSettlementEntry,
  type FinanceWithdrawalRecord,
} from '@/api/financeCenter';

type ActiveTab = 'overview' | 'withdrawals' | 'settlements' | 'reconciliation';

const route = useRoute();
const router = useRouter();

const activeTab = ref<ActiveTab>('overview');
const loading = ref(false);
const detailLoading = ref(false);
const actionLoading = ref<string | null>(null);

const filters = reactive({
  franchisee_id: '',
  store_id: '',
  request_no: '',
  order_no: '',
  status: '',
});

const overview = ref<FinanceCenterOverviewResponse | null>(null);
const withdrawals = ref<FinanceWithdrawalRecord[]>([]);
const settlementEntries = ref<FinanceSettlementEntry[]>([]);
const reconciliation = ref<FinanceReconciliationResponse | null>(null);

const summaryCards = computed(() => {
  const cards = overview.value?.summary_cards ?? {};

  return [
    {
      key: 'store_actual_received_amount',
      label: '门店实收',
      value: cards.store_actual_received_amount ?? '0.00',
      hint: '订单确认入账金额',
    },
    {
      key: 'franchisee_available_balance',
      label: '加盟商余额',
      value: cards.franchisee_available_balance ?? '0.00',
      hint: '加盟商可用结算余额',
    },
    {
      key: 'pending_withdraw_amount',
      label: '待提现金额',
      value: cards.pending_withdraw_amount ?? '0.00',
      hint: '待审核、待打款中的提现申请',
    },
    {
      key: 'settlement_posted_amount',
      label: '已分润金额',
      value: cards.settlement_posted_amount ?? '0.00',
      hint: '已入账的加盟商分润金额',
    },
  ];
});

function normalizedFilters() {
  return {
    franchisee_id: filters.franchisee_id.trim() || undefined,
    store_id: filters.store_id.trim() || undefined,
    request_no: filters.request_no.trim() || undefined,
    order_no: filters.order_no.trim() || undefined,
    status: filters.status.trim() || undefined,
  };
}

function resolveInitialTab(): ActiveTab {
  const focus = typeof route.query.focus === 'string' ? route.query.focus : '';

  if (focus === 'withdrawals') {
    return 'withdrawals';
  }
  if (focus === 'settlements') {
    return 'settlements';
  }
  if (focus === 'reconciliation') {
    return 'reconciliation';
  }

  return 'overview';
}

function canApprove(row: FinanceWithdrawalRecord) {
  return row.available_actions?.includes('approve') ?? false;
}

function canReject(row: FinanceWithdrawalRecord) {
  return row.available_actions?.includes('reject') ?? false;
}

function canRetryPayout(row: FinanceWithdrawalRecord) {
  return row.available_actions?.includes('retry_payout') ?? false;
}

function walletTypeText(value?: string | null) {
  return toChineseStatus(value, '-');
}

function settlementTypeText(value?: string | null) {
  return toChineseStatus(value, '-');
}

async function loadOverview() {
  loading.value = true;
  try {
    overview.value = await adminFinanceCenterApi.overview(normalizedFilters());
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '财务总览加载失败');
  } finally {
    loading.value = false;
  }
}

async function loadDetailTab() {
  detailLoading.value = true;
  try {
    if (activeTab.value === 'withdrawals') {
      const response = await adminFinanceCenterApi.withdrawals(normalizedFilters());
      withdrawals.value = response.items;
      return;
    }

    if (activeTab.value === 'settlements') {
      const response = await adminFinanceCenterApi.settlementEntries(normalizedFilters());
      settlementEntries.value = response.items;
      return;
    }

    if (activeTab.value === 'reconciliation') {
      reconciliation.value = await adminFinanceCenterApi.reconciliation(normalizedFilters());
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '财务明细加载失败');
  } finally {
    detailLoading.value = false;
  }
}

async function refreshCurrentView() {
  await Promise.all([loadOverview(), loadDetailTab()]);
}

function handleSearch() {
  void refreshCurrentView();
}

function handleReset() {
  filters.franchisee_id = '';
  filters.store_id = '';
  filters.request_no = '';
  filters.order_no = '';
  filters.status = '';
  void refreshCurrentView();
}

function openPriceConfig() {
  void router.push({ name: 'finance-pricing' });
}

async function approveWithdrawal(row: FinanceWithdrawalRecord) {
  actionLoading.value = `${row.request_no}:approve`;
  try {
    await adminFinanceCenterApi.approveWithdrawal(row.request_no);
    ElMessage.success(`提现单 ${row.request_no} 已通过审核`);
    await refreshCurrentView();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '提现审核失败');
  } finally {
    actionLoading.value = null;
  }
}

async function rejectWithdrawal(row: FinanceWithdrawalRecord) {
  try {
    const { value } = await ElMessageBox.prompt('请输入驳回原因，便于财务与加盟商追溯。', '驳回提现申请', {
      confirmButtonText: '确认驳回',
      cancelButtonText: '取消',
      inputPlaceholder: '例如：银行卡信息不完整',
      inputValidator: (input) => input.trim().length > 0,
      inputErrorMessage: '请填写驳回原因',
    });

    actionLoading.value = `${row.request_no}:reject`;
    await adminFinanceCenterApi.rejectWithdrawal(row.request_no, value);
    ElMessage.success(`提现单 ${row.request_no} 已驳回`);
    await refreshCurrentView();
  } catch (error) {
    if (error !== 'cancel') {
      ElMessage.error(error instanceof Error ? error.message : '驳回提现申请失败');
    }
  } finally {
    actionLoading.value = null;
  }
}

async function retryPayout(row: FinanceWithdrawalRecord) {
  actionLoading.value = `${row.request_no}:retry`;
  try {
    await adminFinanceCenterApi.retryWithdrawalPayout(row.request_no);
    ElMessage.success(`提现单 ${row.request_no} 已重新发起打款`);
    await refreshCurrentView();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '重新打款失败');
  } finally {
    actionLoading.value = null;
  }
}

watch(
  () => route.query.focus,
  () => {
    activeTab.value = resolveInitialTab();
    void loadDetailTab();
  },
);

onMounted(() => {
  activeTab.value = resolveInitialTab();
  void refreshCurrentView();
});
</script>

<template>
  <div class="finance-center-view">
    <section class="summary-grid">
      <article v-for="card in summaryCards" :key="card.key" class="summary-card">
        <span class="summary-label">{{ card.label }}</span>
        <strong class="summary-value">¥{{ card.value }}</strong>
        <p class="summary-hint">{{ card.hint }}</p>
      </article>
    </section>

    <el-card shadow="never">
      <el-form inline label-width="96px">
        <el-form-item label="加盟商 ID">
          <el-input v-model="filters.franchisee_id" placeholder="请输入加盟商 ID" clearable />
        </el-form-item>
        <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
        <el-form-item label="提现单号">
          <el-input v-model="filters.request_no" placeholder="请输入提现单号" clearable />
        </el-form-item>
        <el-form-item label="订单号">
          <el-input v-model="filters.order_no" placeholder="请输入订单号" clearable />
        </el-form-item>
        <el-form-item label="状态">
          <el-input v-model="filters.status" placeholder="例如：pending_review / posted / paid" clearable />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
          <el-button @click="openPriceConfig">进入价格中心</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never">
      <el-tabs v-model="activeTab" @tab-change="() => loadDetailTab()">
        <el-tab-pane label="金额口径" name="overview">
          <div v-loading="loading" class="glossary-grid">
            <el-card v-for="item in overview?.amount_glossary || []" :key="item.code" shadow="never">
              <template #header>{{ item.label }}</template>
              <p class="glossary-definition">{{ item.definition }}</p>
            </el-card>
          </div>

          <div class="ranking-grid">
            <el-card shadow="never">
              <template #header>门店实收排行</template>
              <el-table :data="overview?.store_finance_rankings || []" size="small">
                <el-table-column prop="store_name" label="门店" min-width="140" />
                <el-table-column prop="payment_amount" label="支付金额" min-width="110" />
                <el-table-column prop="actual_received_amount" label="实收金额" min-width="110" />
                <el-table-column prop="benefit_writeoff_amount" label="卡券核销" min-width="110" />
              </el-table>
            </el-card>

            <el-card shadow="never">
              <template #header>加盟商财务排行</template>
              <el-table :data="overview?.franchisee_finance_rankings || []" size="small">
                <el-table-column prop="franchisee_name" label="加盟商" min-width="140" />
                <el-table-column prop="available_balance" label="可用余额" min-width="110" />
                <el-table-column prop="frozen_balance" label="冻结余额" min-width="110" />
                <el-table-column prop="total_posted_amount" label="累计分润" min-width="110" />
              </el-table>
            </el-card>
          </div>
        </el-tab-pane>

        <el-tab-pane label="提现管理" name="withdrawals">
          <el-table :data="withdrawals" v-loading="detailLoading" border>
            <el-table-column prop="request_no" label="提现单号" min-width="160" />
            <el-table-column prop="franchisee_name" label="加盟商" min-width="140" />
            <el-table-column label="钱包类型" min-width="100">
              <template #default="{ row }">{{ walletTypeText(row.wallet_type) }}</template>
            </el-table-column>
            <el-table-column prop="amount" label="申请金额" min-width="100" />
            <el-table-column prop="fee_amount" label="手续费" min-width="90" />
            <el-table-column prop="net_amount" label="打款净额" min-width="100" />
            <el-table-column prop="status_text" label="状态" min-width="90" />
            <el-table-column prop="payout_no" label="打款单号" min-width="150" />
            <el-table-column prop="channel_resp_desc" label="渠道结果" min-width="180" show-overflow-tooltip />
            <el-table-column label="操作" min-width="220">
              <template #default="{ row }">
                <div class="table-actions">
                  <el-button
                    v-if="canApprove(row)"
                    size="small"
                    type="primary"
                    :loading="actionLoading === `${row.request_no}:approve`"
                    @click="approveWithdrawal(row)"
                  >
                    审核通过
                  </el-button>
                  <el-button
                    v-if="canReject(row)"
                    size="small"
                    :loading="actionLoading === `${row.request_no}:reject`"
                    @click="rejectWithdrawal(row)"
                  >
                    驳回
                  </el-button>
                  <el-button
                    v-if="canRetryPayout(row)"
                    size="small"
                    type="warning"
                    :loading="actionLoading === `${row.request_no}:retry`"
                    @click="retryPayout(row)"
                  >
                    重新打款
                  </el-button>
                  <span v-if="!canApprove(row) && !canReject(row) && !canRetryPayout(row)" class="action-empty">
                    当前状态无可执行动作
                  </span>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="分润明细" name="settlements">
          <el-table :data="settlementEntries" v-loading="detailLoading" border>
            <el-table-column prop="entry_no" label="分录号" min-width="160" />
            <el-table-column prop="franchisee_name" label="加盟商" min-width="140" />
            <el-table-column prop="store_name" label="门店" min-width="140" />
            <el-table-column prop="order_no" label="订单号" min-width="150" />
            <el-table-column label="类型" min-width="100">
              <template #default="{ row }">{{ settlementTypeText(row.entry_type) }}</template>
            </el-table-column>
            <el-table-column prop="gross_amount" label="结算基数" min-width="100" />
            <el-table-column prop="platform_amount" label="平台分润" min-width="100" />
            <el-table-column prop="franchisee_amount" label="加盟商分润" min-width="110" />
            <el-table-column prop="agent_amount" label="代理分润" min-width="100" />
            <el-table-column label="状态" min-width="90">
              <template #default="{ row }">{{ toChineseStatus(row.status, '-') }}</template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="对账中心" name="reconciliation">
          <div v-loading="detailLoading" class="ranking-grid">
            <el-card shadow="never">
              <template #header>系统账本与渠道余额</template>
              <el-table :data="reconciliation?.channel_balances || []" size="small">
                <el-table-column prop="franchisee_name" label="加盟商" min-width="140" />
                <el-table-column label="钱包类型" min-width="100">
                  <template #default="{ row }">{{ walletTypeText(row.wallet_type) }}</template>
                </el-table-column>
                <el-table-column prop="system_available_balance" label="系统可用余额" min-width="120" />
                <el-table-column prop="system_frozen_balance" label="系统冻结余额" min-width="120" />
                <el-table-column prop="message" label="说明" min-width="220" show-overflow-tooltip />
              </el-table>
            </el-card>

            <el-card shadow="never">
              <template #header>对账差异摘要</template>
              <el-table :data="reconciliation?.difference_items || []" size="small">
                <el-table-column prop="difference_no" label="差异号" min-width="160" />
                <el-table-column prop="run_type" label="类型" min-width="100" />
                <el-table-column prop="difference_type" label="差异项" min-width="140" />
                <el-table-column prop="business_key" label="业务键" min-width="150" />
                <el-table-column label="状态" min-width="90">
                  <template #default="{ row }">{{ toChineseStatus(row.status, '-') }}</template>
                </el-table-column>
              </el-table>
            </el-card>
          </div>

          <el-card shadow="never">
            <template #header>第三方券口径</template>
            <p class="glossary-definition">
              核销量：{{ reconciliation?.third_party_coupon_summary?.writeoff_count ?? 0 }}，
              成功核销：{{ reconciliation?.third_party_coupon_summary?.successful_writeoff_count ?? 0 }}，
              核销金额：¥{{ reconciliation?.third_party_coupon_summary?.writeoff_amount ?? '0.00' }}
            </p>
            <p class="glossary-definition">{{ reconciliation?.third_party_coupon_summary?.note }}</p>
          </el-card>
        </el-tab-pane>
      </el-tabs>
    </el-card>
  </div>
</template>

<style scoped>
.finance-center-view {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.ranking-grid,
.glossary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.summary-card {
  padding: 16px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: var(--el-bg-color);
}

.summary-label {
  display: block;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.summary-value {
  display: block;
  margin-top: 8px;
  font-size: 28px;
  line-height: 1.2;
}

.summary-hint,
.glossary-definition {
  margin: 8px 0 0;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.action-empty {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

@media (max-width: 1280px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ranking-grid,
  .glossary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
