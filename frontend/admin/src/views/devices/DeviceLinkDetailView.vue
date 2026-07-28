<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { onMounted, reactive, ref } from 'vue';
import adminDeviceApi from '@/api/devices';
import type { AdminDeviceLinkDetailResponse } from '@/api/devices';

const loading = ref(false);
const detail = ref<AdminDeviceLinkDetailResponse | null>(null);

const filters = reactive({
  device_id: '',
  command_no: '',
  order_no: '',
  alert_work_item_id: '',
});

async function loadDetail() {
  loading.value = true;
  try {
    detail.value = await adminDeviceApi.linkDetail({
      device_id: filters.device_id || undefined,
      command_no: filters.command_no || undefined,
      order_no: filters.order_no || undefined,
      alert_work_item_id: filters.alert_work_item_id || undefined,
    });
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备链路详情加载失败');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.device_id = '';
  filters.command_no = '';
  filters.order_no = '';
  filters.alert_work_item_id = '';
  void loadDetail();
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
          <h2>设备链路详情</h2>
          <p>按设备或指令号聚合设备日志、运维动作、告警工作项、证据流和时间线。</p>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="设备 ID"><el-input v-model="filters.device_id" clearable /></el-form-item>
          <el-form-item label="指令号"><el-input v-model="filters.command_no" clearable /></el-form-item>
          <el-form-item label="订单号"><el-input v-model="filters.order_no" clearable /></el-form-item>
          <el-form-item label="告警工作项"><el-input v-model="filters.alert_work_item_id" clearable /></el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadDetail">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="summary-grid">
        <article class="summary-card">
          <span>日志数</span>
          <strong>{{ detail?.summary?.log_total || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>运维动作数</span>
          <strong>{{ detail?.summary?.operation_total || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>告警数</span>
          <strong>{{ detail?.summary?.alert_total || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>证据数</span>
          <strong>{{ detail?.summary?.media_total || 0 }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <h3>时间线</h3>
        <el-timeline v-loading="loading">
          <el-timeline-item v-for="item in detail?.timeline || []" :key="`${item.kind}-${item.occurred_at}-${item.title}`" :timestamp="item.occurred_at || '-'">
            <strong>{{ item.title }}</strong>
            <p>{{ item.message || '-' }}</p>
            <small>{{ item.kind }} / {{ item.status || '-' }}</small>
          </el-timeline-item>
        </el-timeline>
      </div>

      <div class="content-panel">
        <h3>关联日志</h3>
        <el-table :data="detail?.logs.items || []" border stripe v-loading="loading">
          <el-table-column prop="occurred_at" label="时间" min-width="160" />
          <el-table-column prop="log_type" label="类型" min-width="160" />
          <el-table-column prop="status_code" label="状态" min-width="120" />
          <el-table-column prop="message" label="说明" min-width="260" show-overflow-tooltip />
        </el-table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.summary-card {
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span {
  color: #64748b;
  font-size: 12px;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  font-size: 24px;
}
</style>
