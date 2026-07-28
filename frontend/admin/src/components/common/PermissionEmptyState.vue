<script setup lang="ts">
defineProps<{
  title?: string;
  description?: string;
  permission?: string | string[];
}>();
</script>

<template>
  <el-result
    icon="warning"
    :title="title || '无权限'"
    :sub-title="description || '当前账号没有访问该内容的权限。'"
  >
    <template #extra>
      <el-tag v-if="permission" type="warning">
        {{ Array.isArray(permission) ? permission.join(', ') : permission }}
      </el-tag>
    </template>
  </el-result>
</template>
