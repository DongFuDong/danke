import { computed, ref } from 'vue';

export function usePageShellState() {
  const loading = ref(false);
  const error = ref('');
  const empty = ref(false);

  return {
    loading: computed(() => loading.value),
    error: computed(() => error.value),
    empty: computed(() => empty.value),
    setLoading(value: boolean) {
      loading.value = value;
    },
    setError(message = '') {
      error.value = message;
    },
    setEmpty(value: boolean) {
      empty.value = value;
    },
    reset() {
      loading.value = false;
      error.value = '';
      empty.value = false;
    },
  };
}
