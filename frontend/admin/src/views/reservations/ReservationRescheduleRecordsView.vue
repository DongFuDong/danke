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
    const response = await adminReservationApi.rescheduleRecords(reservationNo.value);
    items.value = response.items;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '改期记录加载失败');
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
    <template #header><span>预约改期记录</span></template>
    <el-table v-loading="loading" :data="items" border>
      <el-table-column prop="type" label="类型" min-width="140" />
      <el-table-column prop="before_end_at" label="原结束时间" min-width="180" />
      <el-table-column prop="after_end_at" label="新结束时间" min-width="180" />
      <el-table-column prop="updated_at" label="更新时间" min-width="180" />
      <el-table-column prop="source" label="来源" min-width="180" />
    </el-table>
  </el-card>
</template>
