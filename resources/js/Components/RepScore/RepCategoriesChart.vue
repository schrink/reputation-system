<template>
    <div class="relative z-0 chart-container">
        <v-chart
            ref="chartRef"
            :option="chartOptions"
        />
    </div>
</template>

<script>
import {defineComponent, ref, onMounted} from 'vue';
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
    setup(props, {emit}) {
        const chartRef = ref(null);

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
                textStyle: {
                    color: '#ffffff',
                    fontSize: 12,
                },
                formatter: (name) => {
                    const percentages = {
                        'Citizen': '55%',
                        'Sentinel': '8%',
                        'Mason': '25%',
                        'Senator': '12%',
                    };
                    return `{name|${name}} {percent|${percentages[name]}}`;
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
                data: [
                    {name: 'Citizen', icon: 'circle', textStyle: {color: '#ee4946'}},
                    {name: 'Sentinel', icon: 'circle', textStyle: {color: '#077368'}},
                    {name: 'Mason', icon: 'circle', textStyle: {color: '#1087c9'}},
                    {name: 'Senator', icon: 'circle', textStyle: {color: '#f5841f'}},
                ],
            },
            series: [
                {
                    type: 'pie',
                    radius: ['45%', '60%'], // Increase size without changing container
                    center: ['50%', '45%'], // Center the pie higher
                    avoidLabelOverlap: true,
                    itemStyle: {
                        borderColor: '#262626',
                        borderWidth: 2,
                    },
                    label: {
                        show: false, // Hide labels on the chart itself
                    },
                    data: [
                        {value: 55, name: 'Citizen', itemStyle: {color: '#ee4946'}},
                        {value: 8, name: 'Sentinel', itemStyle: {color: '#077368'}},
                        {value: 25, name: 'Mason', itemStyle: {color: '#1087c9'}},
                        {value: 12, name: 'Senator', itemStyle: {color: '#f5841f'}},
                    ],
                },
            ],
            graphic: [
                {
                    type: 'text',
                    left: 'center',
                    top: '40%',
                    style: {
                        text: '1526k',
                        textAlign: 'center',
                        fill: '#fff',
                        fontSize: 36,
                        fontWeight: 'bold',
                    },
                },
                {
                    type: 'text',
                    left: 'center',
                    top: '55%',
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
