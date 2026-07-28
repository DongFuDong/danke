<script setup lang="ts">
import { ArrowLeft, RefreshRight, Warning, Wallet } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminOrderApi from '@/api/orders';
import type {
  AdminOrderDetailResponse,
  AdminOrderExceptionMarkPayload,
  AdminOrderRefundPayload,
  OrderAmountInfo,
  OrderBillingSnapshotSummary,
  OrderDeviceCommandRecord,
  OrderEventRecord,
  OrderExceptionRecord,
  OrderOperationLogRecord,
  OrderRefundRecord,
  OrderTimelineEntry,
  PaymentTransactionRecord,
} from '@/api/types/order';

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const refundSubmitting = ref(false);
const exceptionSubmitting = ref(false);
const refundDialogVisible = ref(false);
const exceptionDialogVisible = ref(false);
const detail = ref<AdminOrderDetailResponse | null>(null);

const refundForm = reactive<AdminOrderRefundPayload>({
  amount: '',
  reason: '',
  idempotency_key: '',
  operator_id: 1,
  operator_type: 'admin',
});

const exceptionForm = reactive<AdminOrderExceptionMarkPayload>({
  tag: '',
  reason: '',
  note: '',
  operator_id: 1,
  operator_type: 'admin',
});

const orderNo = computed(() => String(route.params.orderNo || ''));
const basicInfo = computed<Record<string, unknown>>(() => detail.value?.basic_info ?? {});
const amountInfo = computed<OrderAmountInfo>(() => detail.value?.amount_info ?? {});
const paymentTransactions = computed<PaymentTransactionRecord[]>(() => detail.value?.payment_transactions ?? []);
const refundTransactions = computed<OrderRefundRecord[]>(() => detail.value?.refund_transactions ?? []);
const statusTimeline = computed<OrderTimelineEntry[]>(() => detail.value?.status_timeline ?? []);
const operationLogs = computed<OrderOperationLogRecord[]>(() => detail.value?.operation_logs ?? []);
const deviceCommands = computed<OrderDeviceCommandRecord[]>(() => detail.value?.device_commands ?? []);
const eventRecords = computed<OrderEventRecord[]>(() => detail.value?.event_records ?? []);
const exceptionItems = computed<OrderExceptionRecord[]>(() => detail.value?.exception_records?.items ?? []);
const renewalRecords = computed(() => detail.value?.renewal_records ?? []);
const linkedContext = computed<Record<string, unknown>>(() => detail.value?.linked_context ?? {});
const fieldScopeNote = computed<Record<string, string>>(() => detail.value?.field_scope_note ?? {});

const summaryCards = computed(() => {
  const current = amountInfo.value;
  const paymentSummary = paymentTransactions.value[0];
  const refundSummary = refundTransactions.value[0];

  return [
    {
      label: '订单金额',
      value: formatCurrency(current.order_amount ?? current.final_amount),
      hint: '订单侧最终应收金额。',
    },
    {
      label: '实付金额',
      value: formatCurrency(current.paid_amount ?? paymentSummary?.confirmed_amount),
      hint: '最新确认的支付金额。',
    },
    {
      label: '退款金额',
      value: formatCurrency(current.refund_amount ?? refundSummary?.confirmed_amount),
      hint: '累计已退款金额。',
    },
    {
      label: '续时金额',
      value: formatCurrency(current.renewal_paid_amount),
      hint: '主订单关联续时累计实付。',
    },
    {
      label: '异常记录',
      value: String(exceptionItems.value.length),
      hint: '包含人工标记、计费、设备与退款异常。',
    },
  ].slice(0, 4);
});

const billingSnapshotCards = computed(() => {
  const snapshot = detail.value?.billing_snapshot;
  if (!snapshot) {
    return [];
  }

  return [
    buildSnapshotCard('创建快照', snapshot.created),
    buildSnapshotCard('结算快照', snapshot.settlement),
  ].filter((item) => item !== null);
});

const paymentStatusSummary = computed(() => paymentTransactions.value[0]?.status_text || '-');
const refundStatusSummary = computed(() => refundTransactions.value[0]?.status_text || '-');

function buildSnapshotCard(label: string, snapshot?: OrderBillingSnapshotSummary | null) {
  if (!snapshot) {
    return null;
  }

  return {
    label,
    value: snapshot.billing_snapshot_id || '-',
    hint: `${snapshot.snapshot_type || '快照'} / ${snapshot.line_count ?? 0} 条明细`,
    summary: snapshot.summary ?? {},
  };
}

async function loadDetail() {
  if (!orderNo.value) {
    return;
  }

  loading.value = true;

  try {
    detail.value = await adminOrderApi.detail(orderNo.value);
    hydrateActionDefaults();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '订单详情加载失败。');
  } finally {
    loading.value = false;
  }
}

function hydrateActionDefaults() {
  refundForm.amount = String(amountInfo.value.paid_amount || amountInfo.value.order_amount || amountInfo.value.final_amount || '');
  refundForm.reason = '';
  refundForm.idempotency_key = '';

  exceptionForm.tag = '';
  exceptionForm.reason = '';
  exceptionForm.note = '';
}

function goBack() {
  void router.push({ name: 'orders' });
}

function openRefundDialog() {
  refundDialogVisible.value = true;
}

function openExceptionDialog() {
  exceptionDialogVisible.value = true;
}

async function submitRefund() {
  if (!refundForm.amount) {
    ElMessage.warning('退款金额不能为空。');
    return;
  }

  refundSubmitting.value = true;

  try {
    await adminOrderApi.createRefund(orderNo.value, refundForm);
    ElMessage.success('退款申请已创建。');
    refundDialogVisible.value = false;
    await loadDetail();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '退款申请创建失败。');
  } finally {
    refundSubmitting.value = false;
  }
}

async function submitException() {
  if (!exceptionForm.tag || !exceptionForm.reason) {
    ElMessage.warning('异常标签和原因不能为空。');
    return;
  }

  exceptionSubmitting.value = true;

  try {
    await adminOrderApi.markException(orderNo.value, exceptionForm);
    ElMessage.success('异常标记已记录。');
    exceptionDialogVisible.value = false;
    await loadDetail();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '异常标记失败。');
  } finally {
    exceptionSubmitting.value = false;
  }
}

function formatCurrency(value?: string | number | null): string {
  if (value === null || value === undefined || value === '') {
    return '-';
  }

  return `¥${Number(value).toFixed(2)}`;
}

function formatValue(value: unknown): string {
  if (value === null || value === undefined || value === '') {
    return '-';
  }

  if (typeof value === 'object') {
    return JSON.stringify(value, null, 2);
  }

  return String(value);
}

function formatStatusType(status?: string | null): '' | 'success' | 'warning' | 'danger' | 'info' {
  if (!status) {
    return 'info';
  }

  if (['COMPLETED', 'REFUNDED', 'SUCCEEDED', 'PAID'].includes(status)) {
    return 'success';
  }

  if (['FAILED', 'EXCEPTION', 'ABNORMAL'].includes(status)) {
    return 'danger';
  }

  if (['CANCELLED'].includes(status)) {
    return 'info';
  }

  return 'warning';
}

function billingSummaryText(summary: Record<string, unknown>): string {
  const entries = Object.entries(summary);
  if (entries.length === 0) {
    return '-';
  }

  return entries.map(([key, value]) => `${key}: ${formatValue(value)}`).join('\n');
}

function orderTypeText(value?: string | null): string {
  return ({
    booking_order: '预约订单',
    room_service: '开台订单',
    renewal_order: '续时订单',
    recharge_order: '充值订单',
    benefit_order: '卡券订单',
    third_party_coupon_order: '第三方验券订单',
  } as Record<string, string>)[value || ''] || value || '-';
}

onMounted(() => {
  void loadDetail();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>订单 360</h2>
          <p>把客服和运营理解一笔订单所需的支付、退款、状态、设备和计费信息放到同一页里。</p>
        </div>

        <div class="section-actions">
          <el-button :icon="ArrowLeft" @click="goBack">
            返回列表
          </el-button>
          <el-button :icon="RefreshRight" @click="loadDetail">
            刷新
          </el-button>
          <el-button
            type="primary"
            :icon="Wallet"
            :disabled="!(detail?.available_actions || []).includes('apply_refund')"
            @click="openRefundDialog"
          >
            发起退款
          </el-button>
          <el-button type="warning" :icon="Warning" @click="openExceptionDialog">
            标记异常
          </el-button>
        </div>
      </div>

      <div v-if="detail" class="detail-grid" v-loading="loading">
        <div class="metric-grid detail-metric-grid">
          <article v-for="card in summaryCards" :key="card.label" class="metric-card">
            <span class="metric-card__label">{{ card.label }}</span>
            <strong class="metric-card__value">{{ card.value }}</strong>
            <span class="metric-card__hint">{{ card.hint }}</span>
          </article>
        </div>

        <div class="content-panel detail-header-panel">
          <div class="detail-header-main">
            <div class="detail-header-block">
              <span class="detail-header-block__label">订单号</span>
              <strong class="detail-header-block__value">{{ detail.order_no }}</strong>
              <small>{{ formatValue(basicInfo.user_display_name) }}</small>
            </div>
            <div class="detail-header-block">
              <span class="detail-header-block__label">订单状态</span>
              <el-tag :type="formatStatusType(detail.status)">
                {{ detail.status_text || detail.status }}
              </el-tag>
              <small>{{ formatValue(basicInfo.created_at) }}</small>
            </div>
            <div class="detail-header-block">
              <span class="detail-header-block__label">支付状态</span>
              <el-tag :type="formatStatusType(paymentTransactions[0]?.status)">
                {{ paymentStatusSummary }}
              </el-tag>
              <small>{{ paymentTransactions[0]?.channel_text || '-' }}</small>
            </div>
            <div class="detail-header-block">
              <span class="detail-header-block__label">退款状态</span>
              <el-tag :type="formatStatusType(refundTransactions[0]?.status)">
                {{ refundStatusSummary }}
              </el-tag>
              <small>{{ refundTransactions[0]?.reason || '-' }}</small>
            </div>
          </div>
        </div>

        <div class="overview-grid">
          <article class="content-panel compact-panel">
            <h3>基础信息</h3>
            <div class="detail-list">
              <div><span>订单类型</span><strong>{{ orderTypeText(detail.order_type) }}</strong></div>
              <div><span>门店</span><strong>{{ formatValue(basicInfo.store_name) }}</strong></div>
              <div><span>房间</span><strong>{{ formatValue(basicInfo.room_name) }}</strong></div>
              <div><span>会员 ID</span><strong>{{ formatValue(basicInfo.member_id) }}</strong></div>
              <div><span>来源渠道</span><strong>{{ formatValue(basicInfo.source_channel) }}</strong></div>
              <div><span>支付时间</span><strong>{{ formatValue(basicInfo.paid_at) }}</strong></div>
              <div><span>完成时间</span><strong>{{ formatValue(basicInfo.completed_at) }}</strong></div>
            </div>
          </article>

          <article class="content-panel compact-panel">
            <h3>金额摘要</h3>
            <div class="detail-list">
              <div><span>原价</span><strong>{{ formatCurrency(amountInfo.original_amount) }}</strong></div>
              <div><span>应付金额</span><strong>{{ formatCurrency(amountInfo.payable_amount) }}</strong></div>
              <div><span>最终金额</span><strong>{{ formatCurrency(amountInfo.final_amount) }}</strong></div>
              <div><span>已退款</span><strong>{{ formatCurrency(amountInfo.refund_amount) }}</strong></div>
              <div><span>续时累计</span><strong>{{ formatCurrency(amountInfo.renewal_paid_amount) }}</strong></div>
              <div><span>渠道实收</span><strong>{{ formatCurrency(amountInfo.channel_paid_amount) }}</strong></div>
              <div><span>汇总金额</span><strong>{{ formatCurrency(amountInfo.summary_amount) }}</strong></div>
            </div>
          </article>
        </div>

        <div class="two-column-grid">
          <section class="content-panel">
            <h3>关联链路</h3>
            <div class="detail-list">
              <div><span>关联预约</span><strong>{{ formatValue(linkedContext.reservation_no) }}</strong></div>
              <div><span>预约锁单</span><strong>{{ formatValue(linkedContext.booking_lock_no) }}</strong></div>
              <div><span>来源业务号</span><strong>{{ formatValue(linkedContext.source_no) }}</strong></div>
              <div><span>支付单号</span><strong>{{ formatValue(linkedContext.payment_order_no) }}</strong></div>
              <div><span>支付流水号</span><strong>{{ formatValue(linkedContext.payment_transaction_no) }}</strong></div>
              <div><span>退款单号</span><strong>{{ formatValue(linkedContext.refund_no) }}</strong></div>
              <div><span>续时单号</span><strong>{{ formatValue(linkedContext.latest_renewal_no) }}</strong></div>
              <div><span>设备动作数</span><strong>{{ formatValue(linkedContext.device_command_count) }}</strong></div>
            </div>
          </section>

          <section class="content-panel">
            <h3>跨端字段说明</h3>
            <div class="detail-list">
              <div><span>后台</span><strong>{{ formatValue(fieldScopeNote.admin) }}</strong></div>
              <div><span>商户端</span><strong>{{ formatValue(fieldScopeNote.merchant) }}</strong></div>
              <div><span>用户端</span><strong>{{ formatValue(fieldScopeNote.user) }}</strong></div>
            </div>
          </section>
        </div>

        <div class="two-column-grid">
          <section class="content-panel">
            <h3>支付流水</h3>
            <el-table :data="paymentTransactions" border stripe>
              <el-table-column prop="payment_transaction_no" label="支付流水号" min-width="180" />
              <el-table-column prop="status_text" label="状态" min-width="120">
                <template #default="{ row }">
                  <el-tag :type="formatStatusType(row.status)">{{ row.status_text || row.status }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="channel_text" label="渠道" min-width="140" />
              <el-table-column prop="confirmed_amount" label="确认金额" min-width="120">
                <template #default="{ row }">{{ formatCurrency(row.confirmed_amount) }}</template>
              </el-table-column>
              <el-table-column prop="payer_id" label="付款方" min-width="160" />
              <el-table-column prop="paid_at" label="支付时间" min-width="180" />
            </el-table>
          </section>

          <section class="content-panel">
            <h3>退款流水</h3>
            <el-table :data="refundTransactions" border stripe>
              <el-table-column prop="refund_transaction_no" label="退款流水号" min-width="180" />
              <el-table-column prop="status_text" label="状态" min-width="120">
                <template #default="{ row }">
                  <el-tag :type="formatStatusType(row.status)">{{ row.status_text || row.status }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="requested_amount" label="申请金额" min-width="120">
                <template #default="{ row }">{{ formatCurrency(row.requested_amount) }}</template>
              </el-table-column>
              <el-table-column prop="confirmed_amount" label="确认金额" min-width="120">
                <template #default="{ row }">{{ formatCurrency(row.confirmed_amount) }}</template>
              </el-table-column>
              <el-table-column prop="reason" label="原因" min-width="180" />
              <el-table-column prop="created_at" label="创建时间" min-width="180" />
            </el-table>
          </section>
        </div>

        <section class="content-panel">
          <h3>续时记录</h3>
          <el-table :data="renewalRecords" border stripe>
            <el-table-column prop="renewal_no" label="续时单号" min-width="180" />
            <el-table-column prop="status_text" label="状态" min-width="120">
              <template #default="{ row }">
                <el-tag :type="formatStatusType(row.status)">{{ row.status_text || row.status || '-' }}</el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="start_at" label="开始时间" min-width="180" />
            <el-table-column prop="end_at" label="结束时间" min-width="180" />
            <el-table-column prop="duration_minutes" label="时长(分钟)" min-width="120" />
            <el-table-column prop="paid_amount" label="实付金额" min-width="120">
              <template #default="{ row }">{{ formatCurrency(row.paid_amount) }}</template>
            </el-table-column>
            <el-table-column prop="created_at" label="创建时间" min-width="180" />
          </el-table>
        </section>

        <div class="two-column-grid">
          <section class="content-panel">
            <h3>状态流转</h3>
            <el-timeline>
              <el-timeline-item
                v-for="item in statusTimeline"
                :key="item.key"
                :timestamp="item.occurred_at || '-'"
                placement="top"
              >
                <div class="timeline-entry">
                  <strong>{{ item.title }}</strong>
                  <div>{{ item.status_text || item.status || '-' }}</div>
                  <small>{{ formatValue(item.payload) }}</small>
                </div>
              </el-timeline-item>
            </el-timeline>
          </section>

          <section class="content-panel">
            <h3>设备指令</h3>
            <el-table :data="deviceCommands" border stripe>
              <el-table-column prop="command_no" label="指令号" min-width="170" />
              <el-table-column prop="command_type_text" label="动作" min-width="130" />
              <el-table-column prop="status_text" label="状态" min-width="120">
                <template #default="{ row }">
                  <el-tag :type="formatStatusType(row.status)">{{ row.status_text || row.status }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="device_name" label="设备" min-width="150" />
              <el-table-column prop="failure_reason" label="失败原因" min-width="180" />
              <el-table-column prop="updated_at" label="更新时间" min-width="180" />
            </el-table>
          </section>
        </div>

        <div class="two-column-grid">
          <section class="content-panel">
            <h3>计费快照</h3>
            <div class="snapshot-grid">
              <article v-for="card in billingSnapshotCards" :key="card.label" class="snapshot-card">
                <span>{{ card.label }}</span>
                <strong>{{ card.value }}</strong>
                <small>{{ card.hint }}</small>
                <pre>{{ billingSummaryText(card.summary) }}</pre>
              </article>
            </div>
          </section>

          <section class="content-panel">
            <h3>计费拆解</h3>
            <pre class="json-block">{{ formatValue(detail.billing_breakdown) }}</pre>
          </section>
        </div>

        <div class="two-column-grid">
          <section class="content-panel">
            <h3>操作日志</h3>
            <el-table :data="operationLogs" border stripe>
              <el-table-column prop="occurred_at" label="时间" min-width="180" />
              <el-table-column prop="operation_title" label="动作" min-width="160" />
              <el-table-column prop="operator_type" label="来源" min-width="100" />
              <el-table-column prop="operator_id" label="操作人" min-width="100" />
              <el-table-column label="载荷" min-width="260">
                <template #default="{ row }">
                  <pre class="table-pre">{{ formatValue(row.payload) }}</pre>
                </template>
              </el-table-column>
            </el-table>
          </section>

          <section class="content-panel">
            <h3>异常记录</h3>
            <el-table :data="exceptionItems" border stripe>
              <el-table-column prop="source" label="来源" min-width="120" />
              <el-table-column prop="tag" label="标签" min-width="140">
                <template #default="{ row }">{{ row.tag || '-' }}</template>
              </el-table-column>
              <el-table-column prop="reason" label="原因" min-width="180">
                <template #default="{ row }">{{ row.reason || row.message || '-' }}</template>
              </el-table-column>
              <el-table-column prop="status" label="状态" min-width="120">
                <template #default="{ row }">{{ row.status || '-' }}</template>
              </el-table-column>
              <el-table-column label="时间" min-width="180">
                <template #default="{ row }">{{ row.occurred_at || row.detected_at || '-' }}</template>
              </el-table-column>
            </el-table>
          </section>
        </div>

        <section class="content-panel">
          <h3>事件记录</h3>
          <el-table :data="eventRecords" border stripe>
            <el-table-column prop="event_name" label="事件" min-width="180" />
            <el-table-column prop="occurred_at" label="发生时间" min-width="180" />
            <el-table-column label="载荷" min-width="320">
              <template #default="{ row }">
                <pre class="table-pre">{{ formatValue(row.payload) }}</pre>
              </template>
            </el-table-column>
          </el-table>
        </section>
      </div>
    </section>

    <el-dialog v-model="refundDialogVisible" title="发起退款" width="520px">
      <el-form label-width="120px">
        <el-form-item label="退款金额" required>
          <el-input v-model="refundForm.amount" />
        </el-form-item>
        <el-form-item label="退款原因">
          <el-input v-model="refundForm.reason" maxlength="255" />
        </el-form-item>
        <el-form-item label="幂等键">
          <el-input v-model="refundForm.idempotency_key" maxlength="128" />
        </el-form-item>
        <el-form-item label="操作人 ID">
          <el-input-number v-model="refundForm.operator_id" :min="1" controls-position="right" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="refundDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="refundSubmitting" @click="submitRefund">提交</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="exceptionDialogVisible" title="标记异常" width="560px">
      <el-form label-width="120px">
        <el-form-item label="异常标签" required>
          <el-input v-model="exceptionForm.tag" maxlength="64" />
        </el-form-item>
        <el-form-item label="异常原因" required>
          <el-input v-model="exceptionForm.reason" maxlength="255" />
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="exceptionForm.note" type="textarea" :rows="4" maxlength="2000" show-word-limit />
        </el-form-item>
        <el-form-item label="操作人 ID">
          <el-input-number v-model="exceptionForm.operator_id" :min="1" controls-position="right" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="exceptionDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="exceptionSubmitting" @click="submitException">提交</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.detail-grid {
  display: grid;
  gap: 16px;
}

.detail-metric-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.detail-header-panel {
  padding: 20px;
}

.detail-header-main {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.detail-header-block {
  display: flex;
  min-height: 92px;
  flex-direction: column;
  justify-content: space-between;
  gap: 8px;
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.detail-header-block__label,
.detail-header-block small {
  color: #64748b;
}

.detail-header-block__value {
  color: #0f172a;
  font-size: 20px;
}

.overview-grid,
.two-column-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.compact-panel {
  min-height: auto;
}

.detail-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 18px;
}

.detail-list div {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.detail-list span {
  color: #64748b;
  font-size: 13px;
}

.detail-list strong {
  color: #0f172a;
  font-size: 15px;
  line-height: 1.6;
}

.timeline-entry {
  display: grid;
  gap: 6px;
}

.timeline-entry small {
  color: #64748b;
  white-space: pre-wrap;
  word-break: break-word;
}

.snapshot-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.snapshot-card {
  display: grid;
  gap: 8px;
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.snapshot-card span,
.snapshot-card small {
  color: #64748b;
}

.snapshot-card strong {
  color: #0f172a;
}

.snapshot-card pre,
.json-block,
.table-pre {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
  font-family: inherit;
  line-height: 1.5;
  color: #334155;
}

@media (max-width: 1200px) {
  .detail-metric-grid,
  .detail-header-main,
  .overview-grid,
  .two-column-grid,
  .snapshot-grid,
  .detail-list {
    grid-template-columns: 1fr;
  }
}
</style>
