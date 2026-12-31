<template>
  <!-- On Top of the Bills' logo: the happy stick man (logo.png), arms up, standing on
       top of a stack of bills, and the name beside him (wordmark: false,
       just him). In the theme's colours (theme.js), so it follows a colour
       theme picked in Colours. -->
  <span class="ototbLogo" role="img" aria-label="On Top of the Bills">
    <svg class="ototbLogoMark" viewBox="0 0 48 48" aria-hidden="true">
      <!-- The bills: three, stacked a little askew. -->
      <g class="ototbLogoBills">
        <rect x="6" y="39" width="36" height="7" rx="1.5" transform="rotate(-3 24 42.5)" class="ototbBillBack" />
        <rect x="7" y="35" width="34" height="7" rx="1.5" transform="rotate(2.5 24 38.5)" class="ototbBillMid" />
        <rect x="8" y="31" width="32" height="7.5" rx="1.5" class="ototbBillTop" />
        <!-- The top one's middle (a coin with $) and its corners. -->
        <circle cx="24" cy="34.75" r="2.6" class="ototbBillCoin" />
        <path d="M23.1 33.6c0-.5.4-.8.9-.8s.9.3.9.7M24.9 35.9c0 .5-.4.8-.9.8s-.9-.3-.9-.7M23.2 34.5c.3.3 1.6.2 1.6.6M24 32.6v.3M24 36.6v.3" class="ototbBillDollar" />
        <circle cx="11.5" cy="34.75" r="0.9" class="ototbBillDot" />
        <circle cx="36.5" cy="34.75" r="0.9" class="ototbBillDot" />
      </g>
      <!-- The happy guy (the stick man drawing, logo.png), on top of them:
           his lines thickened so they show at this size, and in the
           theme's dark green. (Its background is see-through.) -->
      <defs>
        <filter id="ototbLogoInk" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
          <feMorphology in="SourceAlpha" operator="dilate" radius="0.42" result="thick" />
          <feFlood class="ototbLogoInkColour" />
          <feComposite in2="thick" operator="in" />
        </filter>
      </defs>
      <!-- (The drawing's man spans 315-531 across and 171-527 down of its
           946 by 728: scaled to stand 28 tall, from 3 down to the bills.) -->
      <image href="/logo.png" x="-9.27" y="-10.45" width="74.4" height="57.26" filter="url(#ototbLogoInk)" />
    </svg>
    <span v-if="wordmark" class="ototbLogoWords" aria-hidden="true">
      <span>On Top of</span>
      <span>the Bills</span>
    </span>
  </span>
</template>

<script setup>
defineProps({ wordmark: { type: Boolean, default: true } })
</script>

<style>
.ototbLogo {
  display: inline-flex;
  align-items: center;
  gap: 0.45em;
  height: 100%;
  color: var(--theme-900);
}

.ototbLogoMark {
  display: block;
  height: 100%;
  width: auto;
  aspect-ratio: 1;
  overflow: visible;
}

.ototbLogoInkColour {
  flood-color: var(--theme-900);
}

.ototbBillBack {
  fill: var(--theme-400);
}

.ototbBillMid {
  fill: var(--theme-600);
}

.ototbBillTop {
  fill: var(--theme-800);
}

.ototbBillCoin {
  fill: var(--theme-200);
}

.ototbBillDollar {
  fill: none;
  stroke: var(--theme-900);
  stroke-width: 0.7;
  stroke-linecap: round;
}

.ototbBillDot {
  fill: var(--theme-400);
}

/* The name: two lines, beside him. */
.ototbLogoWords {
  display: flex;
  flex-direction: column;
  justify-content: center;
  line-height: 1.02;
  font-weight: 800;
  font-size: 1.05em;
  letter-spacing: 0.01em;
  white-space: nowrap;
  color: var(--theme-800);
}

.ototbLogoWords > span {
  display: block;
}

.ototbLogoWords > span:last-child {
  color: var(--theme-600, var(--theme-700));
}
</style>
