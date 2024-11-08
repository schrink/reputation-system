<template>
    <div class="relative z-0 chart-container">
        <v-chart
            ref="chartRef"
            :option="chartOptions"
        />
    </div>
</template>

<script>
import {defineComponent, ref, computed, onMounted} from 'vue';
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
    props: {
        data: {
            type: Array,
            required: true
        },
        totalScore: {
            type: Number,
            required: true
        }
    },
    setup(props, {emit}) {
        const chartRef = ref(null);

        const chartOptions = computed(() => ({
            tooltip: {
                show: false,
            },
            series: [
                {
                    type: 'pie',
                    radius: ['45%', '60%'],
                    // center: ['50%', '45%'],
                    avoidLabelOverlap: true,

                    itemStyle: {
                        borderColor: '#262626',
                        borderWidth: 2,
                    },
                    label: {
                        show: false,
                    },
                    data: props.data
                },
            ],
            graphic: [
                {
                    type: 'text',
                    left: 'center',
                    top: 'center',
                    style: {
                        text: props.totalScore.toFixed(1),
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
        }));

        // Function to convert hex color to grayscale
        function toGrayscale(hexColor) {
            hexColor = hexColor.replace('#', '');
            const bigint = parseInt(hexColor, 16);
            const r = (bigint >> 16) & 255;
            const g = (bigint >> 8) & 255;
            const b = bigint & 255;
            let gray = Math.round(r * 0.3 + g * 0.59 + b * 0.11);
            gray = Math.floor(gray * 0.6);
            gray = Math.min(255, Math.max(0, gray));
            const grayHex = gray.toString(16).padStart(2, '0');
            return `#${grayHex}${grayHex}${grayHex}`;
        }

        onMounted(() => {
            const chartInstance = chartRef.value.chart;

            chartInstance.on('mouseover', (params) => {
                if (params.componentType === 'series' && params.seriesType === 'pie') {
                    const hoveredIndex = params.dataIndex;
                    const data = props.data.map((item, index) => {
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
                        series: [{data}],
                    });
                    emit('hover-section', hoveredIndex);
                }
            });

            chartInstance.on('mouseout', () => {
                chartInstance.setOption({
                    series: [{data: props.data}],
                });
                emit('unhover-section');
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
.chart-container {
    margin-top: -30px;
    width: 100%;
    height: 300px;
    padding: 0;
}

.v-chart {
    padding: 0;
}
</style>
