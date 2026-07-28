<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import type { AdminDeviceOperationLogItem } from '@/api/devices';
import { toChineseStatus } from '@/utils/statusText';

const loading = ref(false);
const items = ref<AdminDeviceOperationLogItem[]>([]);

const filters = reactive({
  operator_type: '',
  operator_id: '',
  device_id: '',
  store_id: '',
  room_id: '',
  action_code: '',
  status: '',
});

async function loadAudit() {
  loading.value = true;
  try {
    items.value = await adminDeviceApi.operationLogs({
      operator_type: filters.operator_type || undefined,
      operator_id: filters.operator_id || undefined,
      device_id: filters.device_id || undefined,
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
      action_code: filters.action_code || undefined,
      status: filters.status || undefined,
      limit: 100,
    });
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备运维审计加载失败');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.operator_type = '';
  filters.operator_id = '';
  filters.device_id = '';
  filters.store_id = '';
  filters.room_id = '';
  filters.action_code = '';
  filters.status = '';
  void loadAudit();
}

onMounted(() => {
  void loadAudit();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>设备运维审计</h2>
          <p>统一查看人工重试、状态刷新、告警处置与证据挂载的留痕记录。</p>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="操作人类型"><el-input v-model="filters.operator_type" clearable /></el-form-item>
          <el-form-item label="操作人 ID"><el-input v-model="filters.operator_id" clearable /></el-form-item>
          <el-form-item label="?? ID"><el-input v-model="filters.device_id" clearable /></el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item label="房间 ID"><el-input v-model="filters.room_id" clearable /></el-form-item>
          <el-form-item label="动作码"><el-input v-model="filters.action_code" clearable /></el-form-item>
          <el-form-item label="状态"><el-input v-model="filters.status" clearable /></el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadAudit">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <el-table :data="items" border stripe v-loading="loading">
          <el-table-column prop="occurred_at" label="时间" min-width="160" />
          <el-table-column prop="operator_type" label="操作人类型" min-width="120" />
          <el-table-column prop="operator_name" label="操作人" min-width="120" />
          <el-table-column prop="device_id" label="设备 ID" min-width="90" />
          <el-table-column prop="action_code" label="动作码" min-width="160" />
          <el-table-column label="状态" min-width="100">
            <template #default="{ row }">{{ toChineseStatus(row.status, row.status || '-') }}</template>
          </el-table-column>
          <el-table-column prop="note" label="说明" min-width="260" show-overflow-tooltip />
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
</style>
