<script setup lang="ts">
import { ArrowLeft, CloseBold, RefreshRight } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminReservationApi from '@/api/reservations';
import type { AdminReservationDetailResponse } from '@/api/reservations';

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const cancelling = ref(false);
const detail = ref<AdminReservationDetailResponse | null>(null);

const cancelForm = reactive({
  reason: 'admin_cancel',
  operator: 'platform_admin',
});

const reservationNo = computed(() => String(route.params.reservationNo || ''));
const reservation = computed(() => detail.value?.detail ?? null);

const summaryCards = computed(() => [
  { label: '预约状态', value: reservation.value?.status_text || reservation.value?.status || '-', hint: '预约主状态' },
  { label: '门店 / 房间', value: `${reservation.value?.store_name || '-'} / ${reservation.value?.room_name || '-'}`, hint: '当前预约所属空间' },
  { label: '未来预约标记', value: reservation.value?.future_marker?.is_future_reservation ? '是' : '否', hint: '来自预约时间线，不等于当前房态' },
  { label: '占用来源数', value: String(detail.value?.occupancy_sources.length || 0), hint: '用于排查为什么当前时段不可约' },
]);

function formatStatusType(status?: string | null): '' | 'success' | 'warning' | 'danger' | 'info' {
  if (!status) return 'info';
  if (['paid', 'confirmed', 'converted', 'completed'].includes(status)) return 'success';
  if (['cancelled', 'canceled', 'released'].includes(status)) return 'info';
  if (['refund_pending', 'expired', 'held'].includes(status)) return 'warning';
  if (['failed', 'blocked'].includes(status)) return 'danger';
  return 'info';
}

function formatDateTime(value?: string | null): string {
  return value || '-';
}

async function loadDetail(): Promise<void> {
  if (!reservationNo.value) return;
  loading.value = true;
  try {
    detail.value = await adminReservationApi.detail(reservationNo.value);
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '预约详情加载失败');
  } finally {
    loading.value = false;
  }
}

async function cancelReservation(): Promise<void> {
  if (!reservationNo.value) return;
  cancelling.value = true;
  try {
    await adminReservationApi.cancel(reservationNo.value, cancelForm);
    ElMessage.success('预约已取消，相关占用已释放');
    await loadDetail();
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '预约取消失败');
  } finally {
    cancelling.value = false;
  }
}

function goBack(): void {
  void router.push({ name: 'reservations' });
}

onMounted(() => {
  void loadDetail();
});
</script>

<template>
  <div class="reservation-detail-page">
    <section class="page-hero">
      <div>
        <el-button text @click="goBack">返回列表</el-button>
        <h1>预约详情</h1>
        <p>查看预约基础信息、未来预约标记、当前占用来源、退款记录、改期记录和设备指令链路。</p>
      </div>
      <div class="hero-actions">
        <el-button :icon="ArrowLeft" @click="goBack">返回</el-button>
        <el-button :icon="RefreshRight" @click="loadDetail">刷新</el-button>
        <el-button type="danger" :icon="CloseBold" :loading="cancelling" @click="cancelReservation">取消预约</el-button>
      </div>
    </section>

    <div class="summary-grid">
      <article v-for="card in summaryCards" :key="card.label" class="summary-card">
        <span>{{ card.label }}</span>
        <strong>{{ card.value }}</strong>
        <small>{{ card.hint }}</small>
      </article>
    </div>

    <el-card shadow="never" class="panel-card" v-loading="loading">
      <template #header><span>基础信息</span></template>
      <el-descriptions v-if="reservation" border :column="2">
        <el-descriptions-item label="预约号">{{ reservation.reservation_no }}</el-descriptions-item>
        <el-descriptions-item label="状态">
          <el-tag :type="formatStatusType(reservation.status)">{{ reservation.status_text || reservation.status }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="门店">{{ reservation.store_name || '-' }}</el-descriptions-item>
        <el-descriptions-item label="房间">{{ reservation.room_name || '-' }}</el-descriptions-item>
        <el-descriptions-item label="开始时间">{{ formatDateTime(reservation.start_at) }}</el-descriptions-item>
        <el-descriptions-item label="结束时间">{{ formatDateTime(reservation.end_at) }}</el-descriptions-item>
        <el-descriptions-item label="原结束时间">{{ formatDateTime(reservation.original_end_at) }}</el-descriptions-item>
        <el-descriptions-item label="支付时间">{{ formatDateTime(reservation.paid_at) }}</el-descriptions-item>
        <el-descriptions-item label="转单时间">{{ formatDateTime(reservation.converted_at) }}</el-descriptions-item>
        <el-descriptions-item label="说明" :span="2">{{ detail?.concept_note || '-' }}</el-descriptions-item>
      </el-descriptions>
    </el-card>

    <div class="two-column-grid">
      <el-card shadow="never" class="panel-card">
        <template #header><span>预约时段与占用来源</span></template>
        <el-table :data="detail?.slots || []" border>
          <el-table-column prop="status" label="时段状态" width="120" />
          <el-table-column prop="start_at" label="开始时间" min-width="180" />
          <el-table-column prop="end_at" label="结束时间" min-width="180" />
          <el-table-column prop="duration_seconds" label="时长(秒)" min-width="110" />
        </el-table>
        <el-table :data="detail?.occupancy_sources || []" border class="sub-table">
          <el-table-column prop="source" label="占用来源" min-width="140" />
          <el-table-column prop="status" label="状态" width="120" />
          <el-table-column prop="start_at" label="开始时间" min-width="180" />
          <el-table-column prop="end_at" label="结束时间" min-width="180" />
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header><span>事件时间线</span></template>
        <el-timeline>
          <el-timeline-item
            v-for="item in detail?.event_logs || []"
            :key="`${item.type}-${item.occurred_at}`"
            :timestamp="item.occurred_at || '-'"
            placement="top"
          >
            <div class="timeline-entry">
              <strong>{{ item.title }}</strong>
              <small>{{ JSON.stringify(item.payload || {}, null, 2) }}</small>
            </div>
          </el-timeline-item>
        </el-timeline>
      </el-card>
    </div>

    <div class="two-column-grid">
      <el-card shadow="never" class="panel-card">
        <template #header><span>退款状态 / 退款记录</span></template>
        <el-table :data="detail?.payment_refund_logs || []" border>
          <el-table-column prop="type" label="类型" min-width="140" />
          <el-table-column prop="status" label="状态" width="120" />
          <el-table-column prop="occurred_at" label="时间" min-width="180" />
          <el-table-column label="载荷" min-width="260">
            <template #default="{ row }"><pre class="json-block">{{ JSON.stringify(row.payload || row, null, 2) }}</pre></template>
          </el-table-column>
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header><span>改期记录 / 设备指令</span></template>
        <el-table :data="detail?.reschedule_records || []" border>
          <el-table-column prop="type" label="改期类型" min-width="140" />
          <el-table-column prop="before_end_at" label="原结束时间" min-width="180" />
          <el-table-column prop="after_end_at" label="新结束时间" min-width="180" />
          <el-table-column prop="updated_at" label="更新时间" min-width="180" />
        </el-table>
        <el-table :data="detail?.device_command_records || []" border class="sub-table">
          <el-table-column prop="type" label="指令类型" min-width="140" />
          <el-table-column prop="command_status" label="状态" width="120" />
          <el-table-column prop="lock_no" label="占用锁" min-width="160" />
          <el-table-column prop="start_at" label="开始时间" min-width="180" />
          <el-table-column prop="end_at" label="结束时间" min-width="180" />
        </el-table>
      </el-card>
    </div>
  </div>
</template>

<style scoped>
.reservation-detail-page {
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
  font-size: 24px;
}

.summary-card small {
  display: block;
  margin-top: 6px;
  color: #98a2b3;
}

.panel-card {
  border-radius: 8px;
}

.sub-table {
  margin-top: 14px;
}

.timeline-entry {
  display: grid;
  gap: 6px;
}

.timeline-entry small,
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
