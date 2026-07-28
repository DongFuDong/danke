<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { ElMessage } from 'element-plus';
import adminReservationApi from '@/api/reservations';

const route = useRoute();
const loading = ref(false);
const items = ref<Array<Record<string, unknown>>>([]);
const reservationNo = computed(() => String(route.params.reservationNo || ''));

async function loadData(): Promise<void> {
  if (!reservationNo.value) return;
  loading.value = true;
  try {
    const response = await adminReservationApi.deviceCommandRecords(reservationNo.value);
    items.value = response.items;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '设备指令记录加载失败');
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
    <template #header><span>预约设备指令记录</span></template>
    <el-table v-loading="loading" :data="items" border>
      <el-table-column prop="type" label="类型" min-width="140" />
      <el-table-column prop="command_status" label="状态" min-width="120" />
      <el-table-column prop="lock_no" label="占用锁" min-width="160" />
      <el-table-column prop="source" label="来源" min-width="140" />
      <el-table-column prop="start_at" label="开始时间" min-width="180" />
      <el-table-column prop="end_at" label="结束时间" min-width="180" />
    </el-table>
  </el-card>
</template>
