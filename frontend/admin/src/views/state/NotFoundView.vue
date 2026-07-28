<script setup lang="ts">
import { useRouter } from 'vue-router';

const router = useRouter();
</script>

<template>
  <div class="page-shell">
    <section class="page-section state-section">
      <el-result
        icon="info"
        title="页面不存在"
        sub-title="当前后台页面不存在或路由尚未开放，请返回运营首页继续操作。"
      >
        <template #extra>
          <el-button type="primary" @click="router.replace({ name: 'operations-dashboard' })">返回运营首页</el-button>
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
</style>
