<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

function backHome() {
  router.replace({ name: 'operations-dashboard' });
}
</script>

<template>
  <div class="page-shell">
    <section class="page-section state-section">
      <el-result
        icon="warning"
        title="无权限访问"
        sub-title="当前账号没有访问该页面或执行该操作的权限，请联系后台管理员调整角色或数据范围。"
      >
        <template #extra>
          <div class="state-actions">
            <el-button type="primary" @click="backHome">返回运营首页</el-button>
            <el-tag type="info">角色：{{ authStore.user?.roleName || '未登录' }}</el-tag>
            <el-tag type="warning">权限：{{ route.query.permission || '未声明' }}</el-tag>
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
