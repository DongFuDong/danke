<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { ElMessage } from 'element-plus';
import adminReservationApi from '@/api/reservations';

const loading = ref(false);
const items = ref<Array<Record<string, unknown>>>([]);

async function loadData(): Promise<void> {
  loading.value = true;
  try {
    const response = await adminReservationApi.transferLogs();
    items.value = response.items;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '转单记录加载失败');
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  void loadData();
});
</script>

<template>
  <el-card shadow="never">
    <template #header><span>预约转单记录</span></template>
    <el-table v-loading="loading" :data="items" border>
      <el-table-column prop="reservation_no" label="预约号" min-width="180" />
      <el-table-column prop="store_id" label="门店 ID" min-width="100" />
      <el-table-column prop="room_id" label="房间 ID" min-width="100" />
      <el-table-column prop="status" label="状态" min-width="120" />
      <el-table-column prop="converted_at" label="转单时间" min-width="180" />
      <el-table-column prop="start_at" label="开始时间" min-width="180" />
      <el-table-column prop="end_at" label="结束时间" min-width="180" />
    </el-table>
  </el-card>
</template>
