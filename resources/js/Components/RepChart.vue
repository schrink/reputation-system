<template>
    <div class="relative z-0">
        <v-chart
            ref="chartRef"
            :option="chartOptions"
            style="width: 600px; height: 500px;"
        />
    </div>
</template>

<script>
import {defineComponent, ref, onMounted} from 'vue';
import {use} from 'echarts/core';
import {PieChart} from 'echarts/charts';
import {TooltipComponent, GraphicComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';
import VChart from 'vue-echarts';

use([PieChart, TooltipComponent, CanvasRenderer, GraphicComponent]);

export default defineComponent({
    components: {
        VChart,
    },
    setup(props, {emit}) {
        const chartRef = ref(null);

        const chartOptions = {
            tooltip: {
                show: false,
            },
            series: [
                {
                    type: 'pie',
                    radius: ['70%', '90%'],
                    avoidLabelOverlap: false,
                    left: 'center',
                    top: 'center',
                    label: {
                        show: true,
                        position: 'outside',
                        formatter: '{b}: {d}%',
                        color: '#ffffff',
                        fontSize: 12,
                        fontWeight: 'bold',
                    },
                    itemStyle: {
                        borderColor: '#262626',
                        borderWidth: 2,
                    },
                    labelLine: {
                        show: true,
                        length: 20,
                        length2: 20,
                        lineStyle: {
                            color: '#ffffff',
                            width: 2,
                        },
                    },
                    emphasis: {
                        // focus: 'self',
                    },
                    blur: {
                        // show: true,
                        //opacity: 0.9,
                    },
                    data: [
                        {value: 8.7, name: 'Citizen', itemStyle: {color: '#ee4946'}},
                        {value: 4, name: 'Sentinel', itemStyle: {color: '#f5841f'}},
                        {value: 3, name: 'Mason', itemStyle: {color: '#077368'}},
                        {value: 2, name: 'Senator', itemStyle: {color: '#1087c9'}},
                    ],
                },
            ],
            graphic: [
                {
                    type: 'text',
                    left: 'center',
                    top: 'center',
                    style: {
                        text: '4.5',
                        textAlign: 'center',
                        fill: '#fff',
                        fontSize: 40,
                        fontWeight: 'bold',
                    },
                    z: 100,
                },
                {
                    type: 'text',
                    left: 'center',
                    top: '55%',
                    style: {
                        text: 'REPUTATION SCORE',
                        textAlign: 'center',
                        fill: '#fff',
                        fontSize: 8,
                        fontWeight: 'normal',
                    },
                    z: 100,
                },
            ],
        };

        // Function to convert hex color to grayscale
        function toGrayscale(hexColor) {
            // Remove the '#' if present
            hexColor = hexColor.replace('#', '');
            // Parse the hex color
            let bigint = parseInt(hexColor, 16);
            let r = (bigint >> 16) & 255; // Extract red component
            let g = (bigint >> 8) & 255;  // Extract green component
            let b = bigint & 255;         // Extract blue component
            // Calculate grayscale value using luminance formula
            let gray = Math.round(r * 0.3 + g * 0.59 + b * 0.11);
            // Darken the gray value by multiplying by a factor less than 1
            gray = Math.floor(gray * 0.6); // Darken by 30%
            // Ensure the grayscale value is within 0-255
            gray = Math.min(255, Math.max(0, gray));
            // Convert back to hex
            let grayHex = gray.toString(16).padStart(2, '0');
            // Create the grayscale hex color code
            return `#${grayHex}${grayHex}${grayHex}`;
        }

        onMounted(() => {
            const chartInstance = chartRef.value.chart;

            chartInstance.on('mouseover', (params) => {
                if (params.componentType === 'series' && params.seriesType === 'pie') {
                    const hoveredIndex = params.dataIndex;
                    const data = chartOptions.series[0].data;
                    const updatedData = data.map((item, index) => {
                        if (index !== hoveredIndex) {
                            return {
                                ...item,
                                itemStyle: {
                                    ...item.itemStyle,
                                    color: toGrayscale(item.itemStyle.color),
                                },
                            };
                        } else {
                            return item;
                        }
                    });
                    chartInstance.setOption({
                        series: [{data: updatedData}],
                    });
                    emit('hover-section', hoveredIndex);
                }
            });

            chartInstance.on('mouseout', (params) => {
                if (params.componentType === 'series' && params.seriesType === 'pie') {
                    // Reset data to original colors
                    const data = chartOptions.series[0].data;
                    chartInstance.setOption({
                        series: [{data: data}],
                    });
                    emit('unhover-section', params.dataIndex);
                }
            });
        });

        return {
            chartRef,
            chartOptions,
        };
    },
});
</script>

<style scoped>
.v-chart {
    position: relative;
    padding: 20px;
}
</style>
