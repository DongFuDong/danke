import { createApp } from 'vue';
import ElementPlus from 'element-plus';
import zhCn from 'element-plus/es/locale/lang/zh-cn';
import 'element-plus/dist/index.css';
import 'dayjs/locale/zh-cn';
import App from '@/App.vue';
import { registerDirectives } from '@/directives';
import router from '@/router';
import { pinia } from '@/stores';
import { bootstrapAdminRuntimeConfig } from '@/utils/runtimeConfig';
import '@/styles/index.css';

bootstrapAdminRuntimeConfig();

const app = createApp(App);

app.use(pinia);
app.use(router);
app.use(ElementPlus, {
  locale: zhCn,
});

registerDirectives(app);

app.mount('#app');
