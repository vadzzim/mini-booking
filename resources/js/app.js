import { createApp } from 'vue';
import PrimeVue from 'primevue/config';
import ConfirmationService from 'primevue/confirmationservice';
import ToastService from 'primevue/toastservice';
import Aura from '@primeuix/themes/aura';
import App from './App.vue';
import ru from './locale-ru';

createApp(App)
    // Light theme only: the page styles use light surface colors.
    .use(PrimeVue, { theme: { preset: Aura, options: { darkModeSelector: false } }, locale: ru })
    .use(ConfirmationService)
    .use(ToastService)
    .mount('#app');
