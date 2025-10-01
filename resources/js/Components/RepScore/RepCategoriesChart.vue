<template>
    <div class="relative z-0 chart-container">
        <v-chart
            ref="chartRef"
            :autoresize="true"
            :option="chartOptions"
        />
    </div>
</template>

<script>
import {defineComponent, ref, onMounted, computed} from 'vue';
import {use} from 'echarts/core';
import {PieChart} from 'echarts/charts';
import {TooltipComponent, LegendComponent, GraphicComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';
import VChart from 'vue-echarts';

use([PieChart, TooltipComponent, LegendComponent, CanvasRenderer, GraphicComponent]);

export default defineComponent({
    components: {
        VChart,
    },
    props: {
        data: {
            type: Array,
            required: true,
        },
        userCount: {
            type: Number,
            required: true,
        },
    },
    setup(props, {emit}) {
        const chartRef = ref(null);

        const total = computed(() => {
            return props.data.reduce((sum, item) => sum + item.value, 0);
        });

        const percentages = computed(() => {
            return props.data.reduce((acc, item) => {
                acc[item.name] = ((item.value / total.value) * 100).toFixed(2) + '%';
                return acc;
            }, {});
        });

        const chartOptions = {
            tooltip: {
                show: true,
                formatter: '{b}: {d}%',
            },
            legend: {
                orient: 'horizontal',
                bottom: '0%',
                left: 'center',
                itemWidth: 14,
                itemHeight: 14,
                itemGap: 6,
                formatter: (name) => {
                    return `{name|${name}} {percent|${percentages.value[name]}}`;
                },
                textStyle: {
                    rich: {
                        name: {
                            color: '#ffffff',
                            fontSize: 12,
                            lineHeight: 20,
                        },
                        percent: {
                            color: '#ffffff',
                            fontSize: 12,
                            lineHeight: 20,
                            fontWeight: 'bold',
                        },
                    },
                },
                data: props.data.map(item => ({
                    name: item.name,
                    icon: 'circle',
                    textStyle: {color: item.itemStyle.color}
                })),
            },
            series: [
                {
                    type: 'pie',
                    radius: ['45%', '60%'],
                    center: ['50%', '45%'],
                    avoidLabelOverlap: true,
                    itemStyle: {
                        borderColor: '#262626',
                        borderWidth: 2,
                    },
                    label: {
                        show: false,
                    },
                    data: props.data,
                },
            ],
            graphic: [
                {
                    type: 'text',
                    left: 'center',
                    top: '37%',
                    style: {
                        text: props.userCount.toLocaleString(),
                        textAlign: 'center',
                        fill: '#fff',
                        fontSize: 36,
                        fontWeight: 'bold',
                    },
                },
                {
                    type: 'text',
                    left: 'center',
                    top: '49%',
                    style: {
                        text: 'Users',
                        textAlign: 'center',
                        fill: '#fff',
                        fontSize: 14,
                        fontWeight: 'normal',
                    },
                },
            ],
        };

        function toGrayscale(hexColor) {
            hexColor = hexColor.replace('#', '');
            let bigint = parseInt(hexColor, 16);
            let r = (bigint >> 16) & 255;
            let g = (bigint >> 8) & 255;
            let b = bigint & 255;
            let gray = Math.round(r * 0.3 + g * 0.59 + b * 0.11);
            gray = Math.floor(gray * 0.6);
            gray = Math.min(255, Math.max(0, gray));
            let grayHex = gray.toString(16).padStart(2, '0');
            return `#${grayHex}${grayHex}${grayHex}`;
        }

        onMounted(() => {
            const chartInstance = chartRef.value.chart;

            chartInstance.on('mouseover', (params) => {
                if (params.componentType === 'series' && params.seriesType === 'pie') {
                    const hoveredIndex = params.dataIndex;
                    const data = chartOptions.series[0].data;
                    const updatedData = data.map((item, index) => {
                        return index !== hoveredIndex
                            ? {...item, itemStyle: {color: toGrayscale(item.itemStyle.color)}}
                            : item;
                    });
                    chartInstance.setOption({series: [{data: updatedData}]});
                    emit('hover-section', hoveredIndex);
                }
            });

            chartInstance.on('mouseout', () => {
                chartInstance.setOption({series: [{data: chartOptions.series[0].data}]});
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
