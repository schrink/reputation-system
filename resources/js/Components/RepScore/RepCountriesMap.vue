<template>
  <div id="worldMap" class="map-container"></div>
</template>

<script setup>
import { onMounted, ref, watch, nextTick, computed } from 'vue';
import svgMap from 'svgmap';
import 'svgmap/dist/svgMap.min.css';
import useDimension from '@/Composables/useDimension';

const {width} = useDimension(0)

const mapInstance = ref(null);
const getMinZoom = width >= 640 ? 1.3 : 1; // determine initial and minZoom based on screen width


const props = defineProps({
  countriesData: Object,
  mapColor: String
});

// used to increase brightness of r,g,b by the provided amount
const increaseBrightness = (r, g, b, amount) => {
    return [
        Math.min(255, r + amount),
        Math.min(255, g + amount),
        Math.min(255, b + amount)
    ];
};

// calculating the mapColorMin parameter
const mapColorMin = computed(()=> {
    // Remove the '#' if it's there
    const hex = props.mapColor.replace('#', '');
    const opacity = 0.4;
  
    // Parse the r, g, b values from the hex string
    const r = parseInt(hex.substring(0, 2), 16);
    const g = parseInt(hex.substring(2, 4), 16);
    const b = parseInt(hex.substring(4, 6), 16);

    const brightnessIncrease = 60; // Adjust this value as needed
    const [newR, newG, newB] = increaseBrightness(r, g, b, brightnessIncrease);

    // Return the rgba string with the specified opacity
    return `rgba(${newR}, ${newG}, ${newB}, ${opacity})`;
})

// remove html from svg map, and reset mapInstance to null
const removeMap = function(){
  const worldMap = document.querySelector('#worldMap')
  if(!worldMap) return
  
  worldMap.innerHTML = ''
  mapInstance.value = null
}

async function initMap() {
  // Ensure the DOM is fully rendered before initializing the map
  await nextTick();

  // Check if the target element exists
  const targetElement = document.getElementById('worldMap');
  if (!targetElement) {
    console.error('Target element #worldMap not found.');
    return;
  }

  // Initialize the svgMap instance only if it hasn't been initialized yet
  if (!mapInstance.value) {
    mapInstance.value = new svgMap({
      targetElementID: 'worldMap',
      // colorMin: mapColorMin.value, // color when there is little data
      // colorMax: props.mapColor, // color when there is a lot of data
      colorMin: '#604141', // Background map color
      colorMax: '#df3535',
      colorNoData: '#262626',
      minZoom: getMinZoom,
      initialZoom: getMinZoom,
      data: {
        data: {
          score: {
            name: 'Users',
            format: '{0}',
            thresholdMax: 200,
            thresholdMin: 0,
          },
        },
        applyData: 'score',
        values: props.countriesData || {},
      },
    });
  }
}

// Watch for changes in countriesData to update the map accordingly
watch(
  () => props.countriesData,
  (newData) => {
    if (mapInstance.value) {
      mapInstance.value.update({
        data: {
          values: newData || {},
        },
      });
    } else {
      removeMap();
      initMap();
    }
  },
  { immediate: true }
);

// if screen width changes, remove currently initialized map, and re-initialize it
watch(width, (_)=>{
  removeMap();
  initMap();
})

// Initialize the map when the component is mounted
onMounted(initMap);
</script>