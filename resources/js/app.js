import { createApp } from 'vue';
import axios from 'axios';
import App from './components/App.vue';
import 'bootstrap-icons/font/bootstrap-icons.css';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content;
axios.defaults.withCredentials = true;

createApp(App).mount('#app');
