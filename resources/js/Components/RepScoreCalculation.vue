<script setup>
import { Link } from '@inertiajs/vue3';
import formulaImage from "../../../resources/assets/rep-score/score-calculation/formula.png"
import pointsPieChart from "../../../resources/assets/rep-score/score-calculation/points-pie-chart.png"
import { onMounted, ref } from 'vue';
import { Chart, CategoryScale, LinearScale, LineElement, LineController, PointElement, Filler } from "chart.js"

Chart.register([CategoryScale, LinearScale, LineElement, LineController, PointElement, Filler])

// const sliderPoints = ref(0)
const sliderPoints = ref(23000)
const sliderConfig = {
    min: 0,
    max: 100000,
    step: 500
}

function calculateRepScore(x) {
    // the starting score in the event that no points were passed to the method
    if (x == 0) return 1;
    const numerator = 9 * Math.pow(x, 4);
    const denominator = Math.pow(x, 4) + 10000 * Math.pow(x, 3) + 100 * Math.pow(x, 2);

    // To avoid division by zero
    if (denominator === 0) {
        throw new Error("Denominator is zero. Please provide a different value for x.");
    }

    return 1 + (numerator / denominator);
}

function formatNumber(num) {
    const score = calculateRepScore(num)
    // Round the number to two decimal places
    const rounded = Math.round(score * 100) / 100;

    // Convert to string and remove unnecessary trailing zeros
    return parseFloat(rounded.toFixed(2)).toString();
}

function calcSliderProgressPercentage() {
    return (sliderPoints.value / sliderConfig.max) * 100;
};

function setUpChart() {
    const xPoints = [0, 5000, 10000, 15000, 20000, 30000];
    // Calculate Y points
    const yPoints = xPoints.map(calculateRepScore);

    // Create the chart
    const ctx = document.getElementById('repScoreGraphChart').getContext('2d');

    // Create a linear gradient
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(242, 80, 65, 0.1)'); // Start color
    gradient.addColorStop(1, 'rgba(132, 132, 132, 0.1)'); // End color


    // const repScoreGraphChart = 
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: xPoints,
            datasets: [{
                label: 'Reputation Score',
                data: yPoints,
                borderColor: 'rgba(242, 80, 65, 1)', // Red line
                fill: true,
                backgroundColor: gradient,
                tension: 0.2 // Smooth line
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false // Hide the legend
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'QUEST POINTS (X)',
                        color: 'rgba(255, 255, 255, 0.5)', // Title color
                        font: {
                            size: '10px',
                            family: 'Geist Mono, sans-serif',
                            weight: 500
                        },
                        align: 'start'
                    },
                    grid: {
                        color: '#5F6368', // Grid line color
                    },
                    border: {
                        dash: [5, 5],
                    },
                },
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'REPUTATION SCORE',
                        color: 'rgba(255, 255, 255, 0.5)', // Title color
                        font: {
                            size: '10px',
                            family: 'Geist Mono, sans-serif',
                            weight: 500
                        }
                    },
                    grid: {
                        color: '#5F6368', // Grid line color
                    },
                    border: {
                        dash: [5, 5],
                    },
                }
            }
        }
    });
}

onMounted(() => {
    /* let interval;
    interval = setInterval(()=>{
        if(sliderPoints.value >= 23000) {
            clearInterval(interval);
        }

        sliderPoints.value = sliderPoints.value + 500
    },10) */

    setUpChart()
})
</script>

<template>
    <div class="sm:px-6 lg:px-8">
        <h1 class="px-6 sm:px-0 text-4xl leading-none font-medium text-center my-[40px]">Understanding Your Reputation Score</h1>
        <Link :href="route('rep.dashboard')"
            class="hidden sm:inline-flex items-center text-[24px] text-white hover:text-rep_primary transition duration-150 ease-in-out">
        <svg width="24" height="20" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <g clip-path="url(#clip0_3603_1257)">
                <path d="M10 22L0 12L10 2L11.775 3.775L3.55 12L11.775 20.225L10 22Z" fill="currentColor" />
            </g>
            <defs>
                <clipPath id="clip0_3603_1257">
                    <rect width="24" height="24" fill="currentColor" />
                </clipPath>
            </defs>
        </svg>
        <span>
            Back
        </span>
        </Link>

        <!-- box -->
        <div class="bg-[#1B1B1B] p-6 sm:p-8 lg:p-16 pb-14 relative rounded-md overflow-hidden mt-6">
            <div class="w-full h-[2px] absolute top-0 left-0 linear-gradient-border rounded-tl-md rounded tr-md"></div>
            <p class="text-lg leading-none font-medium mb-8">
                Your Reputation Score is a combination of your base score and the points you earn from completing
                quests.
            </p>

            <!-- formula box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <h3 class="text-lg leading-none font-medium mb-8">Formula</h3>
                <div class="lg:grid grid-cols-12">
                    <div class="col-span-6">
                        <img class="max-w-[650px] lg:max-w-full w-full" :src="formulaImage"
                            alt="reputation system calculation formula">
                    </div>
                    <div class="col-span-6 mt-6 lg:mt-0 lg:px-6">
                        <ul id="formula-list" class="text-sm leading-5 font-medium ml-4">
                            <li>
                                Every user starts with a base score of 1.
                            </li>
                            <li>
                                You earn points (X) from completing quests, and these points contribute to your total
                                reputation.
                            </li>
                            <li>
                                The more you engage with the system, the higher your score can grow.
                            </li>
                            <li>
                                Your points are amplified based on your activity.
                            </li>
                            <li>
                                To avoid your score growing too quickly, we also stabilize it, ensuring a balanced
                                increase
                                over time.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- calculate your score box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div class="lg:grid grid-cols-12">

                    <div class="col-span-8 lg:p-6">
                        <h3 class="text-lg leading-none font-medium mb-8">Calculate your score</h3>

                        <div class="grid grid-cols-12 mb-4">
                            <label for="reputation-points" class="col-span-6">Your quest points (X)</label>
                            <div class="col-span-6 text-right">
                                <span class="font-semibold text-[16px] leading-[24px]">{{ sliderPoints }}</span>
                                <span class="font-medium text-[10px] leading-[23px] font-mono"> PTS</span>
                            </div>
                        </div>

                        <div class="relative h-2 rounded-[5px] w-full bg-[#F2504133] mb-4 lg:mt-0">
                            <div class="h-2 bg-[#F25041] absolute z-10 rounded-[5px] transition-width duration-600 ease-out"
                                :style="`width:${calcSliderProgressPercentage()}%`"></div>
                            <input v-model="sliderPoints" id="reputation-points" type="range" :min="sliderConfig.min"
                                :max="sliderConfig.max" :step="sliderConfig.step"
                                class="w-full h-2 rounded-lg appearance-none cursor-pointer
                                absolute top-0 left-0 w-full h-full bg-transparent outline-none transition-opacity rounded-[5px] z-20">
                        </div>

                        <p class="font-normal text-[11px] leading-none tracking-normal opacity-50">
                            Move the slider to see how earning more points affects your reputation score.
                        </p>
                    </div>

                    <div class="mt-6 lg:mt-0 col-span-4 p-6 bg-[#353537] rounded-md">
                        <div
                            class="text-xs leading-none font-medium text-center uppercase tracking-wider opacity-60 font-mono mb-8">
                            Your Reputation Score
                        </div>
                        <div class="text-4xl leading-none font-semibold text-center uppercase tracking-wider">
                            {{ formatNumber(sliderPoints) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reputation Score Growth box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <h3 class="text-lg leading-none font-medium mb-8 lg:pl-6">Reputation Score Growth</h3>
                <div class="grid grid-cols-12">

                    <!-- points graph chart -->
                    <div class="col-span-12 lg:col-span-8 lg:pr-6 min-h-[255px]">
                        <canvas id="repScoreGraphChart"></canvas>
                    </div>

                    <div class="col-span-12 lg:col-span-4 p-6 bg-[#353537] rounded-md mt-6 lg:mt-0">
                        <div class="font-medium text-[10px] leading-none text-[#F25041] uppercase font-mono mb-8">key
                            tresholds</div>
                        <div class="grid grid-cols-12">
                            <div class="col-span-6 pb-6 border-b border-r border-[#222222] text-left">
                                <div class="font-medium text-[10px] leading-none uppercase mb-1">500 pts</div>
                                <div class="font-semibold text-[16px] leading-none">{{ formatNumber(500) }} score</div>
                            </div>

                            <div class="col-span-6 pb-6 border-b border-[#222222] text-right">
                                <div class="font-medium text-[10px] leading-none uppercase mb-1">5,000 pts</div>
                                <div class="font-semibold text-[16px] leading-none">{{ formatNumber(5000) }} score</div>
                            </div>

                            <div class="col-span-6 pt-6 border-r border-[#222222] text-left">
                                <div class="font-medium text-[10px] leading-none uppercase mb-1">20,000 pts</div>
                                <div class="font-semibold text-[16px] leading-none">{{ formatNumber(20000) }} score
                                </div>
                            </div>

                            <div class="col-span-6 pt-6 text-right">
                                <div class="font-medium text-[10px] leading-none uppercase mb-1">30,000 pts</div>
                                <div class="font-semibold text-[16px] leading-none">{{ formatNumber(30000) }} score
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-8 lg:p-6 mt-8">
                        <p class="text-sm leading-5 font-medium">
                            The score increases rapidly at first, giving users a clear sense of progress.
                        </p>
                        <p class="text-sm leading-5 font-medium">
                            As you earn more points, the growth slows down and approaches a maximum value of 10.
                        </p>
                        <p class="hidden lg:block text-sm leading-5 font-medium mt-4">
                            The total score displayed in the center of the chart is the average of the scores from the
                            three
                            categories: Sentinel, Mason, and Citizen. Each segment represents a specific category's
                            contribution to the overall score. The total score is derived by summing up the individual
                            category scores and then dividing by three.
                        </p>
                    </div>

                    <div class="col-span-12 lg:col-span-4 mt-8">
                        <!-- image pie chart -->
                        <div class="rounded-md bg-[#353537]">
                            <img class="mx-auto max-w-[350px] w-full" :src="pointsPieChart"
                                alt="Reputation System points pie chart">
                        </div>
                        <p class="lg:hidden text-sm leading-5 font-medium mt-6">
                            The total score displayed in the center of the chart is the average of the scores from the
                            three
                            categories: Sentinel, Mason, and Citizen. Each segment represents a specific category's
                            contribution to the overall score. The total score is derived by summing up the individual
                            category scores and then dividing by three.
                        </p>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <Link :href="route('rep.dashboard')" class="bg-[#F25041] hover:bg-[#f06356] px-6 py-4 rounded-md transition duration-150 ease-in-out">Go Back
                </Link>
            </div>
        </div>
    </div>

</template>

<style scoped>
#reputation-points::-webkit-slider-thumb {
    -webkit-appearance: none;
    /* Remove default styling */
    appearance: none;
    width: 16px;
    /* Thumb width */
    height: 16px;
    /* Thumb height */
    border-radius: 50%;
    /* Circle shape */
    background: #F25041;
    /* Thumb color */
    cursor: pointer;
    /* Pointer cursor on hover */
}

#reputation-points::-moz-range-thumb {
    width: 16px;
    /* Thumb width */
    height: 16px;
    /* Thumb height */
    border-radius: 50%;
    /* Circle shape */
    background: #F25041;
    /* Thumb color */
    cursor: pointer;
    /* Pointer cursor on hover */
}

/* linear gradient top box border */
.linear-gradient-border {
    background: rgb(130, 68, 68);
    background: linear-gradient(93deg, rgba(130, 68, 68, 0.35) 0%, rgba(238, 73, 70, 1) 50%, rgba(105, 67, 68, 0.2) 100%);
}

/* bullet point styling for the formula description unordered list */
#formula-list li {
    position: relative;
}

#formula-list li::after {
    content: '';
    position: absolute;
    top: 8px;
    left: -12px;
    width: 6px;
    height: 6px;
    border-radius: 100%;
}

#formula-list li:nth-child(1)::after {
    background-color: #F25041;
}

#formula-list li:nth-child(2)::after {
    background-color: #D9D9D9;
}

#formula-list li:nth-child(3)::after {
    background-color: #A1B3A0;
}

#formula-list li:nth-child(4)::after {
    background-color: #077368;
}
</style>
