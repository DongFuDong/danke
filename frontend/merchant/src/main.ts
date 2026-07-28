import { createSSRApp } from 'vue';
import App from './App.vue';
import { pinia, bootstrapMerchantApp } from './stores';
import './styles/index.scss';

export function createApp() {
  const app = createSSRApp(App);

  app.use(pinia);
  void bootstrapMerchantApp(pinia);

  return {
    app,
  };
}
