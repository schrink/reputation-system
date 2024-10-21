<template>
    <div class="chart-container">
        <v-chart :option="chartOptions" autoresize/>
    </div>
</template>

<script>
import {ref, onMounted} from 'vue';
import {use} from 'echarts/core';
import VChart from 'vue-echarts';
import {BarChart} from 'echarts/charts';
import {TooltipComponent, GridComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';

// Register the necessary ECharts components
use([BarChart, TooltipComponent, GridComponent, CanvasRenderer]);

function darkenColor(hexColor, percent) {
  // Remove the hash symbol if present
  let color = hexColor.startsWith('#') ? hexColor.slice(1) : hexColor;

  // Handle shorthand hex colors like #fff
  if (color.length === 3) {
    color = color.split('').map(c => c + c).join('');
  }

  // Convert hex to RGB
  const num = parseInt(color, 16);
  let r = (num >> 16) & 0xFF;
  let g = (num >> 8) & 0xFF;
  let b = num & 0xFF;

  // Darken each channel by the specified percentage
  r = Math.max(0, Math.min(255, Math.floor(r * (1 - percent))));
  g = Math.max(0, Math.min(255, Math.floor(g * (1 - percent))));
  b = Math.max(0, Math.min(255, Math.floor(b * (1 - percent))));

  // Convert back to hex
  const darkHex = `#${(1 << 24 | r << 16 | g << 8 | b).toString(16).slice(1)}`;

  return darkHex;
}

export default {
    name: 'RepQuestProgressChart',
    components: {
        VChart,
    },
    props: {
        color: {
            type: String,
            required: true, // Make sure the parent provides this prop
        },
    },
    setup(props) {
        const darkGradientColor = darkenColor(props.color, 0.3);
        const chartOptions = ref({
            backgroundColor: 'transparent', // Ensures no default background
            tooltip: {
                trigger: 'axis',
                formatter: (params) => {
                    if (!params.length) return '';
                    const data = params[0].data;
                    return `${data.completed} Quests Completed`;
                },
                backgroundColor: '#ffffff',
                borderColor: '#000000',
                borderWidth: 1,
                textStyle: {
                    color: '#000000',
                },
            },
            xAxis: {
                type: 'category',
                data: ['M', 'T', 'W', 'T', 'F', 'S', 'S'],
                axisLabel: {
                    color: '#ffffff',
                    fontSize: 14,
                },
                axisLine: {
                    lineStyle: {
                        color: 'transparent', // Light grey for better contrast
                    },
                },
            },
            yAxis: {
                type: 'value',
                max: 5,
                axisLabel: {
                    color: '#ffffff',
                    fontSize: 14,
                },
                splitLine: {
                    lineStyle: {
                        color: 'transparent', // Dark grey to separate bars
                    },
                },
            },
            series: [
                {
                    type: 'bar',
                    data: [
                        {value: 2, completed: 2},
                        {value: 3, completed: 3},
                        {value: 5, completed: 5},
                        {value: 2, completed: 2},
                        {value: 4, completed: 4},
                        {value: 3, completed: 3},
                        {value: 2, completed: 2},
                    ],
                    itemStyle: {
                        color: () => ({
                            type: 'linear',
                            x: 0,
                            y: 0,
                            x2: 0,
                            y2: 1,
                            colorStops: [
                                {offset: 0, color: props.color}, // Top gradient color
                                {offset: 1, color: darkGradientColor}, // Bottom gradient color
                            ],
                        }),
                        borderRadius: [5, 5, 0, 0], // Round top corners
                    },
                    barWidth: '20%',
                },
            ],
            grid: {
                left: '10%',
                right: '10%',
                bottom: '10%',
                containLabel: true,
            },
        });

        onMounted(() => {
            console.log('Chart Options:', chartOptions.value);
        });

        return {
            chartOptions,
        };
    },
};
</script>

<style scoped>
.chart-container {
    background-color: #1a1a1a; /* Dark background for the container */
    border-radius: 8px;
    width: 100%;
    height: 250px;
}

.v-chart {
    width: 100%;
    height: 100%;
}
</style>
