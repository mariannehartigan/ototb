<template>
  <!-- On Top of the Bills' logo: the name, on two lines, inside a leaf on a
       slant, the words level (its stem at the left, its tip at the right, a few veins near each end
       where the words aren't). In the theme's colours (theme.js), so it
       follows a colour theme picked in Colours. -->
  <span class="ototbLogo" role="img" aria-label="On Top of the Bills">
    <svg class="ototbLogoLeaf" viewBox="0 0 124 56" aria-hidden="true">
      <!-- The leaf tilted a little, its tip down; the words level on it. -->
      <g transform="rotate(8 62 28)">
        <path class="ototbLeafStem" d="M11 28Q6 30 1.5 35" />
        <path class="ototbLeafBody" d="M10 28C26-2 94-2 121 28C94 58 26 58 10 28Z" />
        <path class="ototbLeafVeins" d="M10 28H21M104 28H116M106 28l6-5M106 28l6 5M14 28l5-4M14 28l5 4" />
      </g>
      <text class="ototbLogoWords" x="64" y="25.5" text-anchor="middle">On Top of</text>
      <text class="ototbLogoWords second" x="64" y="40" text-anchor="middle">the Bills</text>
    </svg>
  </span>
</template>

<style>
.ototbLogo {
  display: inline-flex;
  align-items: center;
  height: 100%;
}

.ototbLogoLeaf {
  display: block;
  height: 100%;
  width: auto;
  aspect-ratio: 124 / 56;
  overflow: visible;
}

.ototbLeafBody {
  fill: var(--theme-100);
  stroke: var(--theme-700);
  stroke-width: 1.6;
}

.ototbLeafStem {
  fill: none;
  stroke: var(--theme-700);
  stroke-width: 1.8;
  stroke-linecap: round;
}

.ototbLeafVeins {
  fill: none;
  stroke: var(--theme-400);
  stroke-width: 0.8;
  stroke-linecap: round;
}

/* The name: two lines, in the middle of the leaf. */
.ototbLogoWords {
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0.01em;
  fill: var(--theme-900);
}

.ototbLogoWords.second {
  fill: var(--theme-800);
}
</style>
