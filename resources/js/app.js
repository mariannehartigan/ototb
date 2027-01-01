import './bootstrap';
import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { createPinia } from 'pinia'
import InertiaPersistentLayout from './Pages/InertiaPersistentLayout.vue';
// Saves go one at a time, and can show on the page before they're saved.
import './showNow.js'
import './tabSwitchHold.js'
// A date box's calendar icon opens and closes its calendar.
import './calendarToggle.js'
import { moneyDirective } from './money.js'
import { moreBelowDirective } from './moreBelow.js'
import MoneyInput from './Pages/Components/MoneyInput.vue'
import DollarAmount from './Pages/Components/DollarAmount.vue'
import '../css/app.css'
// The person's colour theme (Colours, in the avatar menu).
import { followTheme } from './theme.js'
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
    followTheme(router, props.initialPage)
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(createPinia())
      .component('VueDatePicker', VueDatePicker)
      // Amount boxes: two decimal places (see money.js).
      .directive('money', moneyDirective)
      // A list that scrolls: its cut-off last line faded (see moreBelow.js).
      .directive('more-below', moreBelowDirective)
      // Amounts with the $ at the left and the number at the right, lined up.
      .component('MoneyInput', MoneyInput)
      .component('DollarAmount', DollarAmount)
      .mount(el)
  },
  // The browser tab: "On Top of the Bills" (the sign-in pages add theirs,
  // e.g. "On Top of the Bills - Sign In"). Not the .env name, which can
  // still be Laravel's default.
  title: (title) => title && title !== 'Home' ? `On Top of the Bills - ${title}` : 'On Top of the Bills',
})