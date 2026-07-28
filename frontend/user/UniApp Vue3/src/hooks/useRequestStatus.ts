import { computed, ref } from 'vue';

export function useRequestStatus() {
  const pendingCount = ref(0);
  const lastError = ref('');

  return {
    pending: computed(() => pendingCount.value > 0),
    lastError: computed(() => lastError.value),
    async wrap<T>(task: () => Promise<T>): Promise<T> {
      pendingCount.value += 1;
      lastError.value = '';

      try {
        return await task();
      } catch (error) {
        lastError.value = error instanceof Error ? error.message : '请求失败';
        throw error;
      } finally {
        pendingCount.value = Math.max(0, pendingCount.value - 1);
      }
    },
  };
}
