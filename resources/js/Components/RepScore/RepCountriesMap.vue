<template>
  <div id="worldMap" class="map-container"></div>
</template>

<script setup>
import { onMounted, ref, watch, nextTick, computed } from 'vue';
import svgMap from 'svgmap';
import 'svgmap/dist/svgMap.min.css';
import useDimension from '@/Composables/useDimension';

const { width } = useDimension(0)

const mapInstance = ref(null);
const getMinZoom = width >= 640 ? 1.3 : 1; // determine initial and minZoom based on screen width

const props = defineProps({
  countriesData: Object,
  preferredCategory: Object
});


/** calculating the mapColors (maxColor and minColor) 
 * maxColor applied where > 200 users, 
 *  minColor where users > 0 AND < 200 users
 */
const mapColors = computed(() => {
  const categoriesAndMapColors = [
    { id: 1, category: 'Citizen', maxColor: '#df3535', minColor: '#604141' },
    { id: 2, category: 'Mason', maxColor: '#077368', minColor: '#374f4c' },
    { id: 3, category: 'Sentinel', maxColor: '#f5831f', minColor: '#594b3e' },
    { id: 4, category: 'Senator', maxColor: '#df3535', minColor: '#604141'} // TODO - currently not used - added citizen colors until role becomes available. Replace when required.
  ]

  const mapColors = categoriesAndMapColors.find(cat => cat.id === props.preferredCategory.id)
  if(!mapColors) return categoriesAndMapColors[0]; // return citizen colors if there is no match

  return { maxColor: mapColors.maxColor, minColor: mapColors.minColor }
})


// remove html from svg map, and reset mapInstance to null
const removeMap = function () {
  const worldMap = document.querySelector('#worldMap')
  if (!worldMap) return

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
      colorMin: mapColors.value.minColor, // color when there is little data
      colorMax: mapColors.value.maxColor, // color when there is a lot of data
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
        
        // testing values - NO NOT uncomment in production
        /* values: {
          BR: { score: 199 },
          US: { score: 1000 },
        } */

      },
    });
  }
}


// Watch for changes in countriesData to update the map accordingly
watch(
  () => props.countriesData,
  (newData) => {
    if (mapInstance.value) {
      try {
        // Check if update method exists before calling it
        if (typeof mapInstance.value.update === 'function') {
          mapInstance.value.update({
            data: {
              values: newData || {},
            },
          });
        } else {
          console.warn('RepCountriesMap: update method not available, reinitializing map');
          removeMap();
          initMap();
        }
      } catch (error) {
        console.error('RepCountriesMap: Error updating map:', error);
        removeMap();
        initMap();
      }
    } else {
      removeMap();
      initMap();
    }
  },
  { immediate: true }
);


// if screen width changes, remove currently initialized map, and re-initialize it
watch(width, (_) => {
  removeMap();
  initMap();
})


// Initialize the map when the component is mounted
onMounted(() => {
  initMap()
});
</script>