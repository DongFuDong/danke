<script setup lang="ts">
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();

const message = computed(() => String(route.query.message || '接口暂时不可用，请稍后重试。'));
const traceId = computed(() => String(route.query.traceId || ''));
</script>

<template>
  <div class="page-shell">
    <section class="page-section state-section">
      <el-result icon="error" title="接口异常" :sub-title="message">
        <template #extra>
          <div class="state-actions">
            <el-button type="primary" @click="router.go(0)">重试当前页面</el-button>
            <el-button @click="router.replace({ name: 'operations-dashboard' })">返回运营首页</el-button>
            <el-tag v-if="traceId" type="info">trace: {{ traceId }}</el-tag>
          </div>
        </template>
      </el-result>
    </section>
  </div>
</template>

<style scoped>
.state-section {
  min-height: 520px;
  justify-content: center;
}

.state-actions {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}
</style>
