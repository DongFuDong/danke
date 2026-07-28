<script setup lang="ts">
import { CirclePlus, RefreshRight, Search, View } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminReservationApi from '@/api/reservations';
import type {
  AdminReservationAvailabilityAlert,
  AdminReservationAvailabilityProbeResponse,
  AdminReservationRule,
  AdminReservationSummary,
} from '@/api/reservations';

const router = useRouter();

const listLoading = ref(false);
const rulesLoading = ref(false);
const alertsLoading = ref(false);
const probeLoading = ref(false);
const savingRule = ref(false);

const reservations = ref<AdminReservationSummary[]>([]);
const rules = ref<AdminReservationRule[]>([]);
const alerts = ref<AdminReservationAvailabilityAlert[]>([]);
const total = ref(0);
const summary = ref<Record<string, number>>({});
const probeResult = ref<AdminReservationAvailabilityProbeResponse | null>(null);

const filters = reactive({
  page: 1,
  page_size: 20,
  store_id: '',
  room_id: '',
  status: '',
  keyword: '',
  date_from: '',
  date_to: '',
});

const ruleDialogVisible = ref(false);
const ruleForm = reactive<AdminReservationRule>({
  rule_key: 'business_hours',
  rule_scope: 'store',
  store_id: null,
  room_id: null,
  rule_value: [],
  enabled_flag: true,
  effective_start_at: '',
  effective_end_at: '',
  source: 'manual',
  meta: { admin_surface: 'reservation_center' },
});

const probeForm = reactive({
  store_id: 0,
  room_id: 0,
  start_at: '',
  end_at: '',
});

const summaryCards = computed(() => [
  { label: '预约总数', value: total.value, hint: '当前筛选条件下的预约记录' },
  { label: '已取消', value: summary.value.cancelled_total || 0, hint: '已取消或已释放的预约' },
  { label: '退款处理中', value: summary.value.refund_pending_total || 0, hint: '仍需继续跟踪退款状态' },
  { label: '异常告警', value: alerts.value.length, hint: '续时未同步、超时未释放等排查入口' },
]);

function formatDateTime(value?: string | null): string {
  return value || '-';
}

function formatStatusType(status?: string | null): '' | 'success' | 'warning' | 'danger' | 'info' {
  if (!status) return 'info';
  if (['paid', 'confirmed', 'converted', 'completed'].includes(status)) return 'success';
  if (['cancelled', 'canceled', 'released'].includes(status)) return 'info';
  if (['refund_pending', 'expired', 'held'].includes(status)) return 'warning';
  if (['failed', 'blocked'].includes(status)) return 'danger';
  return 'info';
}

function buildListParams() {
  return {
    page: filters.page,
    page_size: filters.page_size,
    store_id: filters.store_id || undefined,
    room_id: filters.room_id || undefined,
    status: filters.status || undefined,
    keyword: filters.keyword || undefined,
    date_from: filters.date_from || undefined,
    date_to: filters.date_to || undefined,
  };
}

async function loadReservations(): Promise<void> {
  listLoading.value = true;
  try {
    const response = await adminReservationApi.list(buildListParams());
    reservations.value = response.items;
    total.value = response.meta.total ?? response.items.length;
    summary.value = response.summary || {};
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '预约列表加载失败');
  } finally {
    listLoading.value = false;
  }
}

async function loadRules(): Promise<void> {
  rulesLoading.value = true;
  try {
    const response = await adminReservationApi.rules({
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
    });
    rules.value = response.items;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '可约规则加载失败');
  } finally {
    rulesLoading.value = false;
  }
}

async function loadAlerts(): Promise<void> {
  alertsLoading.value = true;
  try {
    const response = await adminReservationApi.availabilityAlerts({
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
    });
    alerts.value = response.items;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '预约异常监控加载失败');
  } finally {
    alertsLoading.value = false;
  }
}

async function refreshAll(): Promise<void> {
  await Promise.all([loadReservations(), loadRules(), loadAlerts()]);
}

function handleSearch(): void {
  filters.page = 1;
  void refreshAll();
}

function handleReset(): void {
  filters.page = 1;
  filters.page_size = 20;
  filters.store_id = '';
  filters.room_id = '';
  filters.status = '';
  filters.keyword = '';
  filters.date_from = '';
  filters.date_to = '';
  void refreshAll();
}

function openDetail(reservationNo: string): void {
  void router.push({ name: 'reservation-detail', params: { reservationNo } });
}

function openRuleDialog(): void {
  Object.assign(ruleForm, {
    rule_key: 'business_hours',
    rule_scope: 'store',
    store_id: filters.store_id ? Number(filters.store_id) : null,
    room_id: filters.room_id ? Number(filters.room_id) : null,
    rule_value: [],
    enabled_flag: true,
    effective_start_at: '',
    effective_end_at: '',
    source: 'manual',
    meta: { admin_surface: 'reservation_center' },
  });
  ruleDialogVisible.value = true;
}

async function saveRule(): Promise<void> {
  savingRule.value = true;
  try {
    await adminReservationApi.createRule({
      ...ruleForm,
      effective_start_at: ruleForm.effective_start_at || null,
      effective_end_at: ruleForm.effective_end_at || null,
    });
    ElMessage.success('可约规则已保存');
    ruleDialogVisible.value = false;
    await loadRules();
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '可约规则保存失败');
  } finally {
    savingRule.value = false;
  }
}

async function runProbe(): Promise<void> {
  if (!probeForm.store_id || !probeForm.room_id || !probeForm.start_at || !probeForm.end_at) {
    ElMessage.warning('请填写门店、房间和排查时间段');
    return;
  }

  probeLoading.value = true;
  try {
    probeResult.value = await adminReservationApi.probeAvailability({
      store_id: probeForm.store_id,
      room_id: probeForm.room_id,
      start_at: probeForm.start_at,
      end_at: probeForm.end_at,
    });
    ElMessage.success('占用来源排查完成');
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '占用来源排查失败');
  } finally {
    probeLoading.value = false;
  }
}

onMounted(() => {
  void refreshAll();
});
</script>

<template>
  <div class="reservation-page">
    <section class="page-hero">
      <div>
        <h1>预约中心与可约时段中心</h1>
        <p>统一查看预约列表、可约规则、黑名单/特殊日时段、占用来源和预约异常监控。</p>
      </div>
      <div class="hero-actions">
        <el-button :icon="RefreshRight" @click="refreshAll">刷新</el-button>
        <el-button type="primary" :icon="CirclePlus" @click="openRuleDialog">新增时段规则</el-button>
      </div>
    </section>

    <div class="summary-grid">
      <article v-for="card in summaryCards" :key="card.label" class="summary-card">
        <span>{{ card.label }}</span>
        <strong>{{ card.value }}</strong>
        <small>{{ card.hint }}</small>
      </article>
    </div>

    <el-card shadow="never" class="panel-card">
      <el-form :inline="true" class="toolbar">
        <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
        <el-form-item label="房间 ID"><el-input v-model="filters.room_id" clearable placeholder="房间 ID" /></el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" clearable placeholder="全部" style="width: 160px">
            <el-option label="待支付" value="pending_payment" />
            <el-option label="已支付" value="paid" />
            <el-option label="已确认" value="confirmed" />
            <el-option label="已转单" value="converted" />
            <el-option label="已取消" value="cancelled" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词"><el-input v-model="filters.keyword" clearable placeholder="预约号 / 订单类型" /></el-form-item>
        <el-form-item label="开始日期"><el-date-picker v-model="filters.date_from" type="date" value-format="YYYY-MM-DD" /></el-form-item>
        <el-form-item label="结束日期"><el-date-picker v-model="filters.date_to" type="date" value-format="YYYY-MM-DD" /></el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" :loading="listLoading" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>

      <el-table v-loading="listLoading" :data="reservations" border stripe>
        <el-table-column prop="reservation_no" label="预约号" min-width="180" />
        <el-table-column prop="store_name" label="门店" min-width="160" />
        <el-table-column prop="room_name" label="房间" min-width="140" />
        <el-table-column label="预约状态" min-width="140">
          <template #default="{ row }">
            <el-tag :type="formatStatusType(row.status)">{{ row.status_text || row.status }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="start_at" label="开始时间" min-width="180">
          <template #default="{ row }">{{ formatDateTime(row.start_at) }}</template>
        </el-table-column>
        <el-table-column prop="end_at" label="结束时间" min-width="180">
          <template #default="{ row }">{{ formatDateTime(row.end_at) }}</template>
        </el-table-column>
        <el-table-column label="未来预约标记" min-width="140">
          <template #default="{ row }">
            <el-tag :type="row.future_marker?.is_future_reservation ? 'success' : 'info'">
              {{ row.future_marker?.is_future_reservation ? '未来预约' : '非未来预约' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120">
          <template #default="{ row }">
            <el-button text type="primary" :icon="View" @click="openDetail(row.reservation_no)">详情</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <div class="two-column-grid">
      <el-card shadow="never" class="panel-card">
        <template #header><span>可约时段规则</span></template>
        <el-table v-loading="rulesLoading" :data="rules" border>
          <el-table-column prop="rule_key" label="规则键" min-width="160" />
          <el-table-column prop="rule_scope" label="作用范围" width="120" />
          <el-table-column label="门店 / 房间" min-width="160">
            <template #default="{ row }">门店 {{ row.store_id || '-' }} / 房间 {{ row.room_id || '-' }}</template>
          </el-table-column>
          <el-table-column label="启用" width="100">
            <template #default="{ row }"><el-tag :type="row.enabled_flag ? 'success' : 'info'">{{ row.enabled_flag ? '启用' : '停用' }}</el-tag></template>
          </el-table-column>
          <el-table-column prop="updated_at" label="更新时间" min-width="180" />
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header><span>预约异常监控</span></template>
        <el-table v-loading="alertsLoading" :data="alerts" border>
          <el-table-column prop="title" label="异常项" min-width="200" />
          <el-table-column prop="level" label="级别" width="110">
            <template #default="{ row }"><el-tag :type="row.level === 'critical' ? 'danger' : 'warning'">{{ row.level }}</el-tag></template>
          </el-table-column>
          <el-table-column label="门店 / 房间" min-width="160">
            <template #default="{ row }">门店 {{ row.store_id || '-' }} / 房间 {{ row.room_id || '-' }}</template>
          </el-table-column>
          <el-table-column prop="reservation_no" label="预约号" min-width="160" />
          <el-table-column prop="suggestion" label="排查建议" min-width="220" />
        </el-table>
      </el-card>
    </div>

    <el-card shadow="never" class="panel-card">
      <template #header><span>预约占用来源排查</span></template>
      <el-form :inline="true" class="toolbar">
        <el-form-item label="门店 ID"><el-input-number v-model="probeForm.store_id" :min="1" controls-position="right" /></el-form-item>
        <el-form-item label="房间 ID"><el-input-number v-model="probeForm.room_id" :min="1" controls-position="right" /></el-form-item>
        <el-form-item label="开始时间"><el-date-picker v-model="probeForm.start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
        <el-form-item label="结束时间"><el-date-picker v-model="probeForm.end_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
        <el-form-item><el-button type="primary" :loading="probeLoading" @click="runProbe">开始排查</el-button></el-form-item>
      </el-form>

      <el-alert
        v-if="probeResult"
        :title="probeResult.available ? '当前时段可约' : '当前时段不可约'"
        :type="probeResult.available ? 'success' : 'warning'"
        show-icon
        :closable="false"
      >
        <template #default>
          <div>{{ probeResult.concept_note }}</div>
          <div>当前房态：{{ probeResult.room_state || '-' }}</div>
          <div>不可约原因：{{ probeResult.unavailable_reason || '-' }}</div>
        </template>
      </el-alert>

      <el-table v-if="probeResult" :data="probeResult.blocking_sources || []" border class="probe-table">
        <el-table-column prop="source" label="占用来源" min-width="140" />
        <el-table-column prop="status" label="状态" width="120" />
        <el-table-column prop="start_at" label="开始时间" min-width="180" />
        <el-table-column prop="end_at" label="结束时间" min-width="180" />
        <el-table-column label="附加信息" min-width="260">
          <template #default="{ row }"><pre class="json-block">{{ JSON.stringify(row.meta || {}, null, 2) }}</pre></template>
        </el-table-column>
      </el-table>
    </el-card>

    <el-dialog v-model="ruleDialogVisible" title="新增可约规则" width="760px">
      <el-form label-width="120px">
        <el-form-item label="规则键">
          <el-select v-model="ruleForm.rule_key">
            <el-option label="营业时间" value="business_hours" />
            <el-option label="时段步长" value="slot_interval_minutes" />
            <el-option label="时段时长" value="slot_duration_minutes" />
            <el-option label="清洁缓冲" value="cleaning_buffer_minutes" />
            <el-option label="黑名单时段" value="blacklist_ranges" />
            <el-option label="特殊日时段" value="special_day_ranges" />
            <el-option label="预约须知" value="booking_notice" />
          </el-select>
        </el-form-item>
        <el-form-item label="作用范围">
          <el-select v-model="ruleForm.rule_scope">
            <el-option label="平台" value="platform" />
            <el-option label="门店" value="store" />
            <el-option label="房间" value="room" />
          </el-select>
        </el-form-item>
        <el-form-item label="门店 ID"><el-input-number v-model="ruleForm.store_id" :min="1" controls-position="right" /></el-form-item>
        <el-form-item label="房间 ID"><el-input-number v-model="ruleForm.room_id" :min="1" controls-position="right" /></el-form-item>
        <el-form-item label="规则值(JSON)">
          <el-input
            :model-value="JSON.stringify(ruleForm.rule_value ?? [], null, 2)"
            type="textarea"
            :rows="8"
            @update:model-value="(value: string) => { try { ruleForm.rule_value = JSON.parse(value || 'null'); } catch { ruleForm.rule_value = value; } }"
          />
        </el-form-item>
        <el-form-item label="生效开始"><el-date-picker v-model="ruleForm.effective_start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
        <el-form-item label="生效结束"><el-date-picker v-model="ruleForm.effective_end_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
        <el-form-item label="启用"><el-switch v-model="ruleForm.enabled_flag" /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="ruleDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="savingRule" @click="saveRule">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.reservation-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-hero,
.hero-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.page-hero h1 {
  margin: 0;
  color: #111827;
  font-size: 24px;
}

.page-hero p {
  margin: 8px 0 0;
  color: #667085;
}

.summary-grid,
.two-column-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.summary-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
  padding: 16px;
}

.summary-card span {
  color: #667085;
  font-size: 13px;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  color: #111827;
  font-size: 26px;
}

.summary-card small {
  display: block;
  margin-top: 6px;
  color: #98a2b3;
}

.panel-card {
  border-radius: 8px;
}

.toolbar {
  margin-bottom: 12px;
}

.probe-table {
  margin-top: 14px;
}

.json-block {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
  font-family: inherit;
  line-height: 1.5;
  color: #334155;
}

@media (max-width: 960px) {
  .summary-grid,
  .two-column-grid {
    grid-template-columns: 1fr;
  }

  .page-hero {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
