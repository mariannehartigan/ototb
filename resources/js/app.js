import './bootstrap';
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { createPinia } from 'pinia'
import InertiaPersistentLayout from './Pages/InertiaPersistentLayout.vue';
// Saves go one at a time, and can show on the page before they're saved.
import './showNow.js'
import './tabSwitchHold.js'
import { moneyDirective } from './money.js'
import '../css/app.css'
import { VueDatePicker } from '@vuepic/vue-datepicker'
import '@vuepic/vue-datepicker/dist/main.css'

createInertiaApp({
  resolve: name => {
    const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })
    const page = pages[`./Pages/${name}.vue`]
    page.default.layout = page.default.layout || InertiaPersistentLayout
    return page
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(createPinia())
      .component('VueDatePicker', VueDatePicker)
      // Amount boxes: two decimal places (see money.js).
      .directive('money', moneyDirective)
      .mount(el)
  },
  title: (title) => title ? `${import.meta.env.VITE_APP_NAME} - ${title}` : import.meta.env.VITE_APP_NAME,
})