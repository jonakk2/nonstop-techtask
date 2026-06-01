import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { VueQueryPlugin } from '@tanstack/vue-query';
import App from '@/App.vue';
import router from '@/router';
import '../css/app.css';

createApp(App)
    .use(createPinia())
    .use(VueQueryPlugin)
    .use(router)
    .mount('#app');
