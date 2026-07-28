<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminPaymentApi, {
  type CallbackLogRecord,
  type PaymentTroubleshootingDiagnostics,
  type PaymentTransactionSummary,
  type RefundSummary,
} from '@/api/payments';

type ActiveTab = 'transactions' | 'refunds' | 'callbacks' | 'diagnostics';

const loading = ref(false);
const diagnosticsLoading = ref(false);
const activeTab = ref<ActiveTab>('transactions');

const filters = reactive({
  page: 1,
  page_size: 20,
  order_no: '',
  legacy_order_no: '',
  payment_order_no: '',
  payment_transaction_no: '',
  refund_no: '',
  status: '',
  channel_code: '',
});

const transactions = ref<PaymentTransactionSummary[]>([]);
const refunds = ref<RefundSummary[]>([]);
const callbacks = ref<CallbackLogRecord[]>([]);
const total = ref(0);
const diagnostics = ref<PaymentTroubleshootingDiagnostics | null>(null);

const summaryCards = computed(() => [
  { label: '支付流水', value: transactions.value.length, hint: '当前筛选条件下的支付交易记录' },
  { label: '退款链路', value: refunds.value.length, hint: '退款单与退款交易联合视图' },
  { label: '回调日志', value: callbacks.value.length, hint: '渠道回调、重放与失败日志' },
  {
    label: '核心异常',
    value: (diagnostics.value?.payment_success_without_order_update.length || 0) + (diagnostics.value?.refund_success_without_room_release.length || 0),
    hint: '支付成功未落单与退款成功未释放房态',
  },
]);

function normalizeFilters() {
  return {
    page: filters.page,
    page_size: filters.page_size,
    order_no: filters.order_no.trim() || undefined,
    legacy_order_no: filters.legacy_order_no.trim() || undefined,
    payment_order_no: filters.payment_order_no.trim() || undefined,
    payment_transaction_no: filters.payment_transaction_no.trim() || undefined,
    refund_no: filters.refund_no.trim() || undefined,
    status: filters.status.trim() || undefined,
    channel_code: filters.channel_code.trim() || undefined,
  };
}

async function loadCurrentTab() {
  loading.value = true;
  try {
    if (activeTab.value === 'transactions') {
      const response = await adminPaymentApi.transactions(normalizeFilters());
      transactions.value = response.items;
      total.value = response.meta.total || response.items.length;
      return;
    }

    if (activeTab.value === 'refunds') {
      const response = await adminPaymentApi.refunds(normalizeFilters());
      refunds.value = response.items;
      total.value = response.meta.total || response.items.length;
      return;
    }

    if (activeTab.value === 'callbacks') {
      const response = await adminPaymentApi.callbackLogs(normalizeFilters());
      callbacks.value = response.items;
      total.value = response.meta.total || response.items.length;
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '支付退款排查数据加载失败');
  } finally {
    loading.value = false;
  }
}

async function loadDiagnostics() {
  diagnosticsLoading.value = true;
  try {
    diagnostics.value = await adminPaymentApi.diagnostics({
      payment_order_no: filters.payment_order_no.trim() || undefined,
      status: filters.status.trim() || undefined,
    });
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '排查诊断加载失败');
  } finally {
    diagnosticsLoading.value = false;
  }
}

function handleSearch() {
  filters.page = 1;
  void Promise.all([loadCurrentTab(), loadDiagnostics()]);
}

function handleReset() {
  filters.page = 1;
  filters.page_size = 20;
  filters.order_no = '';
  filters.legacy_order_no = '';
  filters.payment_order_no = '';
  filters.payment_transaction_no = '';
  filters.refund_no = '';
  filters.status = '';
  filters.channel_code = '';
  void Promise.all([loadCurrentTab(), loadDiagnostics()]);
}

function issueTagType(level?: string): 'danger' | 'warning' | 'info' | 'success' {
  if (level === 'error') return 'danger';
  if (level === 'warning') return 'warning';
  if (level === 'success') return 'success';
  return 'info';
}

function callbackTagType(tags: string[]): 'danger' | 'warning' | 'info' {
  if (tags.includes('callback_failed')) return 'danger';
  if (tags.includes('duplicate_callback')) return 'warning';
  return 'info';
}

onMounted(() => {
  void Promise.all([loadCurrentTab(), loadDiagnostics()]);
});
</script>

<template>
  <div class="payment-troubleshooting-view">
    <section class="summary-grid">
      <article v-for="card in summaryCards" :key="card.label" class="summary-card">
        <span class="summary-label">{{ card.label }}</span>
        <strong class="summary-value">{{ card.value }}</strong>
        <p class="summary-hint">{{ card.hint }}</p>
      </article>
    </section>

    <el-card shadow="never" class="filter-card">
      <el-form inline label-width="92px">
        <el-form-item label="订单号">
          <el-input v-model="filters.order_no" placeholder="新订单号" clearable />
        </el-form-item>
        <el-form-item label="旧单号">
          <el-input v-model="filters.legacy_order_no" placeholder="兼容旧单号" clearable />
        </el-form-item>
        <el-form-item label="支付单号">
          <el-input v-model="filters.payment_order_no" placeholder="请输入支付单号" clearable />
        </el-form-item>
        <el-form-item label="支付流水">
          <el-input v-model="filters.payment_transaction_no" placeholder="请输入支付流水号" clearable />
        </el-form-item>
        <el-form-item label="退款单号">
          <el-input v-model="filters.refund_no" placeholder="请输入退款单号" clearable />
        </el-form-item>
        <el-form-item label="状态">
          <el-input v-model="filters.status" placeholder="支付/退款状态" clearable />
        </el-form-item>
        <el-form-item label="渠道">
          <el-input v-model="filters.channel_code" placeholder="例如：wechat / balance" clearable />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never">
      <el-tabs v-model="activeTab" @tab-change="() => loadCurrentTab()">
        <el-tab-pane label="支付流水" name="transactions">
          <el-table :data="transactions" v-loading="loading" border>
            <el-table-column prop="payment_transaction_no" label="支付流水号" min-width="180" />
            <el-table-column prop="payment_order_no" label="支付单号" min-width="180" />
            <el-table-column prop="order_no" label="订单号" min-width="150" />
            <el-table-column prop="legacy_order_no" label="旧单号" min-width="100" />
            <el-table-column prop="store_name" label="门店" min-width="140" />
            <el-table-column prop="channel_text" label="渠道" min-width="100" />
            <el-table-column prop="status_text" label="支付状态" min-width="100" />
            <el-table-column prop="order_status" label="订单状态" min-width="110" />
            <el-table-column prop="confirmed_amount" label="确认金额" min-width="100" />
            <el-table-column prop="paid_at" label="支付时间" min-width="160" />
            <el-table-column label="回调数" min-width="80">
              <template #default="{ row }">
                {{ row.callback_log_count }}
              </template>
            </el-table-column>
            <el-table-column label="排查提示" min-width="260">
              <template #default="{ row }">
                <div class="issue-stack">
                  <el-tag v-if="row.diagnosis.healthy" type="success">同步正常</el-tag>
                  <el-tag v-for="issue in row.diagnosis.issues" :key="issue.code" :type="issueTagType(issue.level)">
                    {{ issue.message }}
                  </el-tag>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="退款链路" name="refunds">
          <el-table :data="refunds" v-loading="loading" border>
            <el-table-column prop="refund_no" label="退款单号" min-width="160" />
            <el-table-column prop="refund_transaction_no" label="退款流水号" min-width="180" />
            <el-table-column prop="business_order_no" label="业务单号" min-width="150" />
            <el-table-column prop="order_no" label="订单号" min-width="150" />
            <el-table-column prop="store_name" label="门店" min-width="140" />
            <el-table-column prop="channel_text" label="退款渠道" min-width="110" />
            <el-table-column prop="status_text" label="退款单状态" min-width="110" />
            <el-table-column prop="refund_transaction_status" label="退款交易状态" min-width="120" />
            <el-table-column prop="succeeded_amount" label="成功金额" min-width="100" />
            <el-table-column prop="room_state" label="房态投影" min-width="100" />
            <el-table-column label="排查提示" min-width="280">
              <template #default="{ row }">
                <div class="issue-stack">
                  <el-tag v-if="row.diagnosis.healthy" type="success">链路正常</el-tag>
                  <el-tag v-for="issue in row.diagnosis.issues" :key="issue.code" :type="issueTagType(issue.level)">
                    {{ issue.message }}
                  </el-tag>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="回调日志" name="callbacks">
          <el-table :data="callbacks" v-loading="loading" border>
            <el-table-column prop="callback_log_no" label="回调日志号" min-width="180" />
            <el-table-column prop="payment_order_no" label="支付单号" min-width="180" />
            <el-table-column prop="payment_transaction_no" label="支付流水号" min-width="180" />
            <el-table-column prop="callback_type" label="回调类型" min-width="100" />
            <el-table-column prop="channel_text" label="渠道" min-width="100" />
            <el-table-column prop="status_text" label="处理状态" min-width="100" />
            <el-table-column prop="duplicate_callback_count" label="重复回调" min-width="90" />
            <el-table-column prop="duplicate_idempotency_count" label="幂等命中" min-width="90" />
            <el-table-column label="诊断标签" min-width="220">
              <template #default="{ row }">
                <div class="issue-stack">
                  <el-tag :type="row.signature_verified ? 'success' : 'danger'">
                    {{ row.signature_verified ? '签名通过' : '签名失败' }}
                  </el-tag>
                  <el-tag v-for="tag in row.diagnosis_tags" :key="tag" :type="callbackTagType(row.diagnosis_tags)">
                    {{ tag }}
                  </el-tag>
                </div>
              </template>
            </el-table-column>
            <el-table-column prop="received_at" label="接收时间" min-width="160" />
          </el-table>
        </el-tab-pane>

        <el-tab-pane label="售后诊断" name="diagnostics">
          <div v-loading="diagnosticsLoading" class="diagnostics-grid">
            <el-card shadow="never">
              <template #header>支付成功但订单未更新</template>
              <el-empty v-if="!diagnostics?.payment_success_without_order_update.length" description="暂无异常" />
              <ul v-else class="diagnostic-list">
                <li v-for="item in diagnostics.payment_success_without_order_update" :key="String(item.payment_transaction_no)">
                  <strong>{{ item.payment_transaction_no }}</strong>
                  <span>{{ item.order_no || '-' }} / {{ item.order_status || '未落状态' }}</span>
                </li>
              </ul>
            </el-card>

            <el-card shadow="never">
              <template #header>退款成功但房态未恢复</template>
              <el-empty v-if="!diagnostics?.refund_success_without_room_release.length" description="暂无异常" />
              <ul v-else class="diagnostic-list">
                <li v-for="item in diagnostics.refund_success_without_room_release" :key="String(item.refund_transaction_no)">
                  <strong>{{ item.refund_transaction_no }}</strong>
                  <span>{{ item.order_no || '-' }} / {{ item.room_state || '-' }}</span>
                </li>
              </ul>
            </el-card>

            <el-card shadow="never">
              <template #header>重复回调 / 幂等风险</template>
              <div class="diagnostic-block">
                <p class="diagnostic-subtitle">重复回调</p>
                <el-empty v-if="!diagnostics?.duplicate_callbacks.length" description="暂无异常" />
                <ul v-else class="diagnostic-list compact">
                  <li v-for="item in diagnostics.duplicate_callbacks" :key="String(item.callback_identity)">
                    <strong>{{ item.callback_identity }}</strong>
                    <span>重复 {{ item.duplicate_count }} 次</span>
                  </li>
                </ul>
              </div>
              <div class="diagnostic-block">
                <p class="diagnostic-subtitle">幂等命中</p>
                <el-empty v-if="!diagnostics?.idempotency_risks.length" description="暂无异常" />
                <ul v-else class="diagnostic-list compact">
                  <li v-for="item in diagnostics.idempotency_risks" :key="String(item.idempotency_key)">
                    <strong>{{ item.idempotency_key }}</strong>
                    <span>命中 {{ item.duplicate_count }} 次</span>
                  </li>
                </ul>
              </div>
            </el-card>

            <el-card shadow="never">
              <template #header>对账差异与补偿入口</template>
              <div class="diagnostic-block">
                <p class="diagnostic-subtitle">对账差异</p>
                <el-empty v-if="!diagnostics?.reconciliation_differences.length" description="暂无差异" />
                <ul v-else class="diagnostic-list compact">
                  <li v-for="item in diagnostics.reconciliation_differences" :key="String(item.difference_no)">
                    <strong>{{ item.difference_no }}</strong>
                    <span>{{ item.difference_type }} / {{ item.status }}</span>
                  </li>
                </ul>
              </div>
              <div class="diagnostic-block">
                <p class="diagnostic-subtitle">补偿入口</p>
                <ul class="diagnostic-list compact">
                  <li v-for="item in diagnostics?.replay_entrypoints || []" :key="item.type">
                    <strong>{{ item.type }}</strong>
                    <span>{{ item.description }}</span>
                  </li>
                </ul>
              </div>
            </el-card>
          </div>
        </el-tab-pane>
      </el-tabs>
    </el-card>
  </div>
</template>

<style scoped>
.payment-troubleshooting-view {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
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
  color: var(--el-text-color-primary);
}

.summary-hint {
  margin: 8px 0 0;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.filter-card :deep(.el-form-item) {
  margin-bottom: 12px;
}

.issue-stack {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.diagnostics-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.diagnostic-list {
  margin: 0;
  padding-left: 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.diagnostic-list.compact {
  gap: 8px;
}

.diagnostic-list li {
  display: flex;
  flex-direction: column;
  gap: 4px;
  color: var(--el-text-color-regular);
}

.diagnostic-subtitle {
  margin: 0 0 10px;
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.diagnostic-block + .diagnostic-block {
  margin-top: 16px;
}

@media (max-width: 1280px) {
  .summary-grid,
  .diagnostics-grid {
    grid-template-columns: 1fr;
  }
}
</style>
