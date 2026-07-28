<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import type { AdminDeviceEvidenceResponse } from '@/api/devices';

const loading = ref(false);
const evidence = ref<AdminDeviceEvidenceResponse | null>(null);

const filters = reactive({
  device_id: '',
  store_id: '',
  room_id: '',
  record_type: '',
  alert_work_item_id: '',
  result_status: '',
});

async function loadEvidence() {
  loading.value = true;
  try {
    evidence.value = await adminDeviceApi.evidence({
      device_id: filters.device_id || undefined,
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
      record_type: filters.record_type || undefined,
      alert_work_item_id: filters.alert_work_item_id || undefined,
      result_status: filters.result_status || undefined,
    });
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备证据流加载失败');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.device_id = '';
  filters.store_id = '';
  filters.room_id = '';
  filters.record_type = '';
  filters.alert_work_item_id = '';
  filters.result_status = '';
  void loadEvidence();
}

onMounted(() => {
  void loadEvidence();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>监控证据中心</h2>
          <p>统一查看抓拍、回放、重点片段、出入记录和异常证据。</p>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="?? ID"><el-input v-model="filters.device_id" clearable /></el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item label="房间 ID"><el-input v-model="filters.room_id" clearable /></el-form-item>
          <el-form-item label="记录类型"><el-input v-model="filters.record_type" clearable /></el-form-item>
          <el-form-item label="工作项"><el-input v-model="filters.alert_work_item_id" clearable /></el-form-item>
          <el-form-item label="结果状态"><el-input v-model="filters.result_status" clearable /></el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadEvidence">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="summary-grid">
        <article class="summary-card">
          <span>证据总数</span>
          <strong>{{ evidence?.summary?.media_total || evidence?.media_records.length || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>抓拍</span>
          <strong>{{ evidence?.summary?.snapshot_total || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>重点片段</span>
          <strong>{{ evidence?.summary?.highlight_total || 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>异常出入</span>
          <strong>{{ evidence?.summary?.abnormal_access_total || 0 }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <h3>证据列表</h3>
        <el-table :data="evidence?.media_records || []" border stripe v-loading="loading">
          <el-table-column prop="start_at" label="开始时间" min-width="160" />
          <el-table-column prop="record_type" label="类型" min-width="100" />
          <el-table-column prop="device_id" label="设备 ID" min-width="90" />
          <el-table-column prop="store_id" label="门店 ID" min-width="90" />
          <el-table-column prop="room_id" label="房间 ID" min-width="90" />
          <el-table-column prop="record_url" label="链接" min-width="240" show-overflow-tooltip />
          <el-table-column prop="vendor_record_no" label="厂商单号" min-width="160" />
        </el-table>
      </div>

      <div class="content-panel">
        <h3>出入记录</h3>
        <el-table :data="evidence?.access_records || []" border stripe v-loading="loading">
          <el-table-column prop="occurred_at" label="时间" min-width="160" />
          <el-table-column prop="device_id" label="设备 ID" min-width="90" />
          <el-table-column prop="person_name" label="人员" min-width="120" />
          <el-table-column prop="result_status" label="结果" min-width="100" />
          <el-table-column prop="credential_type" label="凭证类型" min-width="110" />
          <el-table-column prop="abnormal_reason" label="异常原因" min-width="220" show-overflow-tooltip />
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
