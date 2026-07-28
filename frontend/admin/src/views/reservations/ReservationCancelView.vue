<script setup lang="ts">
import { computed, reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import adminReservationApi from '@/api/reservations';

const route = useRoute();
const router = useRouter();

const reservationNo = computed(() => String(route.params.reservationNo || ''));
const form = reactive({
  reason: 'admin_cancel',
  operator: 'platform_admin',
});

async function submit(): Promise<void> {
  try {
    await adminReservationApi.cancel(reservationNo.value, form);
    ElMessage.success('预约已取消');
    void router.push({ name: 'reservation-detail', params: { reservationNo: reservationNo.value } });
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '预约取消失败');
  }
}
</script>

<template>
  <el-card shadow="never">
    <template #header><span>取消预约</span></template>
    <el-form label-width="120px">
      <el-form-item label="预约号"><span>{{ reservationNo }}</span></el-form-item>
      <el-form-item label="取消原因"><el-input v-model="form.reason" /></el-form-item>
      <el-form-item label="操作人"><el-input v-model="form.operator" /></el-form-item>
      <el-form-item>
        <el-button type="primary" @click="submit">提交取消</el-button>
      </el-form-item>
    </el-form>
  </el-card>
</template>
