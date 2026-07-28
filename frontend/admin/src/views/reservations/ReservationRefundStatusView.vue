<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { ElMessage } from 'element-plus';
import adminReservationApi from '@/api/reservations';

const route = useRoute();
const loading = ref(false);
const payload = ref<Record<string, unknown> | null>(null);
const reservationNo = computed(() => String(route.params.reservationNo || ''));

async function loadData(): Promise<void> {
  if (!reservationNo.value) return;
  loading.value = true;
  try {
    payload.value = await adminReservationApi.refundStatus(reservationNo.value);
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '退款状态加载失败');
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  void loadData();
});
</script>

<template>
  <el-card shadow="never" v-loading="loading">
    <template #header><span>预约退款状态</span></template>
    <pre v-if="payload" class="json-block">{{ JSON.stringify(payload, null, 2) }}</pre>
  </el-card>
</template>

<style scoped>
.json-block {
  margin: 0;
  white-space: pre-wrap;
  word-break: break-word;
  font-family: inherit;
  line-height: 1.6;
}
</style>
