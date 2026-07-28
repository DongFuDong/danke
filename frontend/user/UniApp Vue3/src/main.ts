import { createSSRApp } from 'vue';
import App from './App.vue';
import { pinia } from './stores';
import { bootstrapUserApp } from './stores/bootstrap';
import './styles/index.scss';

export function createApp() {
  const app = createSSRApp(App);

  app.use(pinia);
  void bootstrapUserApp(pinia);

  return {
    app,
  };
}
