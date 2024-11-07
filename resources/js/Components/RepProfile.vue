<script setup>
import {ref, computed, watch} from 'vue';
import {usePage, router, Link} from '@inertiajs/vue3';
import RepChart from "@/Components/RepChart.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from "@/Components/RepScore/Avatar.vue";
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";

const page = usePage();
const reputationScoreCategories = ref(page.props.repScoreCategories);
const {getCategoryColors} = useCategoryColors();

const hoveredSectionIndex = ref(null);

const handleHoverSection = (index) => {
    hoveredSectionIndex.value = index;
};

const props = defineProps({
    user: Object,
    default: {},
    scores: Object,
    profileData: Object
});

const totalScore = computed(() => {
    const scoreValues = Object.values(props.scores);

    // If there are no scores, return 0 to avoid division by zero
    if (scoreValues.length === 0) return 0;

    // Calculate the average score
    const sumOfScores = scoreValues.reduce((acc, score) => acc + score, 0);
    return sumOfScores / scoreValues.length;
});

const handleUnhoverSection = () => {
    hoveredSectionIndex.value = null;
};

const editingBio = ref(false);
const errors = ref({});
let profile;
let user;
if (!props.user) {
    profile = computed(() => page.props.auth.user.profile || {});
    user = computed(() => page.props.auth.user || {});
} else {
    profile = computed(() => props.user.profile || {});
    user = computed(() => props.user || {});
}


const bio = ref(profile.value.bio ?? '');

function toggleEditingBio() {
    editingBio.value = !editingBio.value;
}

function darkenAndDesaturateColor(hex, darkenPercent, desaturatePercent) {
    // Convert hex to HSL
    const hsl = hexToHSL(hex);
    // Decrease lightness by darkenPercent and decrease saturation by desaturatePercent
    hsl.l = Math.max(0, hsl.l - darkenPercent);  // Darken by decreasing lightness
    hsl.s = Math.max(0, hsl.s - desaturatePercent);  // Desaturate by decreasing saturation
    // Convert HSL back to hex
    return hslToHex(hsl.h, hsl.s, hsl.l);
}

// Convert hex color to HSL
function hexToHSL(H) {
    let r = 0, g = 0, b = 0;
    if (H.length == 4) {
        r = parseInt(H[1] + H[1], 16);
        g = parseInt(H[2] + H[2], 16);
        b = parseInt(H[3] + H[3], 16);
    } else if (H.length == 7) {
        r = parseInt(H[1] + H[2], 16);
        g = parseInt(H[3] + H[4], 16);
        b = parseInt(H[5] + H[6], 16);
    }
    r /= 255;
    g /= 255;
    b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    let h = 0, s = 0, l = (max + min) / 2;
    if (max != min) {
        const d = max - min;
        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
        switch (max) {
            case r:
                h = (g - b) / d + (g < b ? 6 : 0);
                break;
            case g:
                h = (b - r) / d + 2;
                break;
            case b:
                h = (r - g) / d + 4;
                break;
        }
        h /= 6;
    }
    return {h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100)};
}

// Convert HSL to hex color
function hslToHex(h, s, l) {
    s /= 100;
    l /= 100;
    const C = (1 - Math.abs(2 * l - 1)) * s;
    const X = C * (1 - Math.abs((h / 60) % 2 - 1));
    const m = l - C / 2;
    let r = 0, g = 0, b = 0;
    if (0 <= h && h < 60) {
        r = C;
        g = X;
        b = 0;
    } else if (60 <= h && h < 120) {
        r = X;
        g = C;
        b = 0;
    } else if (120 <= h && h < 180) {
        r = 0;
        g = C;
        b = X;
    } else if (180 <= h && h < 240) {
        r = 0;
        g = X;
        b = C;
    } else if (240 <= h && h < 300) {
        r = X;
        g = 0;
        b = C;
    } else if (300 <= h && h < 360) {
        r = C;
        g = 0;
        b = X;
    }
    r = Math.round((r + m) * 255);
    g = Math.round((g + m) * 255);
    b = Math.round((b + m) * 255);
    return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1).toUpperCase()}`;
}


function saveBio() {
    errors.value = {};
    router.post('/profile', {bio: bio.value}, {
        onSuccess: () => {
            editingBio.value = false;
        },
        onError: (err) => {
            errors.value = err;
        }
    });
}

function cancelEditingBio() {
    bio.value = profile.value.bio ?? '';
    editingBio.value = false;
}

watch(() => profile.value.bio, (newBio) => {
    bio.value = newBio ?? '';
});

const chartData = computed(() => {
    return Object.entries(props.scores).map(([categoryId, score]) => {
        const categoryColor = getCategoryColors(categoryId);
        return {
            value: score,
            name: categoryColor.name,
            itemStyle: {
                color: categoryColor.color,
            },
        };
    });
});

// Level calculation
const level = computed(() => {
    const score = props.profileData.preferredCategoryScore;
    if (score < 3) return 1;
    if (score < 5) return 2;
    if (score < 7) return 3;
    if (score < 9) return 4;
    return 5;
});
</script>


<template>

    <div class="relative bg-[#1B1B1B] border-t border-1 mt-[130px] rounded-sm px-[70px] pb-24"
         :style="{
          boxShadow: `0 -24px 54px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.49)`,
          borderColor: getCategoryColors(profile['preferredRole']).color,

        }"
    >

        <div
            class="absolute flex justify-center left-[90px] top-[-90px] rounded-full w-[180px] h-[180px] overflow-hidden border border-1 border-[#524D4D]">

            <Avatar :categoryId="profile['preferredRole']" :size="180" :gradient="true"/>
        </div>

        <div class="mt-36">
            <div class="flex justify-between items-start">
                <div>
                    <div class="flex justify-left items-center mb-6">
                        <h2 class="text-3xl font-mono font-bold mr-2">{{ user.afns }}.apex</h2>
                        <div class="rounded-3xl h-6 flex justify-center items-center px-4 py-0 text-xs font-mono"
                             :style="{
                    background: getCategoryColors(profile['preferredRole']).color
                }">{{ reputationScoreCategories[profile['preferredRole'] - 1].name }}
                        </div>
                    </div>

                    <div class="flex justify-start space-x-2">
                        <p class="text-white font-mono text-sm">{{ user.formatted_address }}</p>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                             stroke="currentColor"
                             class="size-4 cursor-pointer text-[#5F6368] hover:text-white transition-all">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5A3.375 3.375 0 0 0 6.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0 0 15 2.25h-1.5a2.251 2.251 0 0 0-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V16.5a9 9 0 0 0-9-9Z"/>
                        </svg>

                    </div>
                </div>
                <div class="text-[87px] font-medium font-secondary m-0 p-0 leading-none"
                >
                    {{ totalScore.toFixed(1) }}
                </div>
            </div>
        </div>

        <div class="flex space-x-5">
            <!--        About -->
            <div class="relative bg-[#262626] mt-12 p-8 rounded-md w-2/3">

                <!-- Edit Icon -->
                <svg
                    v-if="user.id === page.props.auth.user.id"
                    @click="toggleEditingBio"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                    class="size-5 absolute right-[18px] top-[18px] text-[#5F6368] hover:text-white cursor-pointer transition-all"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"
                    />
                </svg>

                <h2 class="text-xl font-secondary font-medium">About</h2>

                <div v-if="editingBio">
                <textarea
                    v-model="bio"
                    class="text-md font-secondary mt-4 w-full bg-transparent border border-gray-500 rounded p-2 text-white"
                    :style="{borderColor: getCategoryColors(profile['preferredRole']).color,}"
                    rows="4"
                ></textarea>
                    <div v-if="errors.bio" class="text-red-500 mt-1">
                        {{ errors.bio }}
                    </div>
                    <div class="mt-2 flex space-x-2">
                        <button
                            @click="saveBio"
                            class="px-4 py-2 bg-blue-500 text-white rounded-2xl hover:bg-blue-600 transition"
                            :style="{
                            background: getCategoryColors(profile['preferredRole']).color,

                        }"
                        >
                            Save
                        </button>
                        <button
                            @click="cancelEditingBio"
                            class="px-4 py-2 bg-gray-500 text-white rounded-2xl hover:bg-gray-600 transition"
                        >
                            Cancel
                        </button>
                    </div>
                </div>
                <p v-else class="text-md font-secondary mt-4">{{ bio || 'No bio' }}</p>

            </div>

            <!--            Rank-->
            <div class="relative bg-[#262626] mt-12 rounded-md w-1/3 min-h-60">

                <div class="absolute bottom-0 z-0">
                    <Avatar :size="180" :category-id="profile['preferredRole']" :background="false"/>
                </div>

                <div class="relative z-10 p-6 flex justify-end">
                    <div><span class="text-[#A1B3A0] mr-2">Rank</span> <span>#{{ profileData.userRank }}</span> <span
                        class="text-[#A1B3A0]">/{{ profileData.totalUsers }}</span></div>
                </div>

                <div class="z-10 relative bottom-0 mt-[80px] text-base p-6 ">
                    <div class="flex justify-between mb-2">
                        <span>{{ reputationScoreCategories[profile['preferredRole'] - 1].name }}</span>
                        <span class="">Level {{ level }}<span class="opacity-50">/5</span></span>
                    </div>
                    <ProgressBar :level="level" :maxLevel="5"
                                 :color="getCategoryColors(profile['preferredRole']).color"/>
                </div>

            </div>
        </div>

        <div class="flex mt-8 h-[310px] items-stretch ">

            <div class=" bg-[#262626] p-8 rounded-md w-1/3  mt-0 mr-4 h-full  z-0">
                <div class="flex justify-start">
                    <h3 class="mr-1 font-secondary">Total Score</h3>

                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                         stroke="currentColor"
                         class="size-5 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/>
                    </svg>


                </div>
                <RepChart
                    :data="chartData"
                    :totalScore="totalScore"
                    @hover-section="handleHoverSection"
                    @unhover-section="handleUnhoverSection"
                />
            </div>

            <div class="flex flex-wrap w-1/3 gap-2 h-full pr-[8px] ">
                <div v-for="(category, index) in reputationScoreCategories" :key="category.id"
                     class="relative bg-[#262626] p-8 rounded-md w-[calc(47%)] bg-highlight"
                     :style="{
                      background: hoveredSectionIndex === index ? darkenAndDesaturateColor(category.color, 10, 40) : '#262626'
                   }"

                >
                    <div class="flex items-center">
                        <span class="w-2 h-2 rounded-full inline-block mr-2" :style="{
                            background: category.color
                        }"></span>
                        <span class="text-white">{{ category.name }}</span>
                    </div>

                    <div class="flex justify-start items-center h-full">
                        <div class="text-white text-3xl font-mono">
                            {{ scores[category.id] ? scores[category.id].toFixed(1) : '-' }}
                        </div>
                    </div>

                </div>

            </div>

            <div class="flex flex-col bg-[#262626] rounded-md w-1/3 min-h-60 p-6">
                <div class="flex justify-between mb-4">
                    <h2 class="text-sm">Achievements</h2>
                    <span :style="{
                        color: getCategoryColors(profile['preferredRole']).color,
                    }" class="text-sm" v-if="profileData.quests.data.length > 10">View All</span>
                </div>
                <div v-if="profileData.quests.data.length > 0" class="flex flex-wrap mt-4 items-center">
                    <div
                        class="w-[66px] h-[66px] border border-[#1B1B1B] rounded-full bg-black ml-[-5px] flex justify-center items-center"
                        :style="{
                        boxShadow: `0 -5px 30px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.7)`
                        }"
                        v-for="(quest, index) in profileData.quests.data.slice(0, 15)" :key="index">
                        <img :src="quest.badge.image_urls['small']" alt="">
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-white text-lg font-bold">Completed Quests</h2>
                <Link href="/quests" class="text-[#F5841F] text-sm">See All</Link>
            </div>
            <div class="flex w-full space-x-5 ">

                <div
                    v-if="profileData.last3Completed.length > 0"
                    v-for="(quest, index) in profileData.last3Completed.slice(0, 3)" :key="index"
                    class="w-1/3 border border-[#353535] rounded-lg p-6"
                    :style="{
                    background: `linear-gradient(to bottom, #1B1B1B, rgba(${getCategoryColors(quest.preferredRole).color_rgb}, 0.5))`
                }"
                >
                    <div class="flex flex-col justify-center mb-8">
                        <div class="flex justify-between">
                            <img :src="quest.badgeUrl" alt="Badge Icon"
                                 class="w-24 h-24 mr-4 bg-background rounded-full mb-8"/>
                            <div class="text-sm text-[#00B875] space-x-4 flex">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <path d="M10 16.4L6 12.4L7.4 11L10 13.6L16.6 7L18 8.4L10 16.4Z" fill="#00B875"/>
                                </svg>
                                Completed
                            </div>
                        </div>
                        <h3 class="text-white text-2xl font-semibold">{{ quest.questName }}</h3>
                    </div>
                    <div

                        class="flex items-center justify-between mb-8 p-3 rounded text-sm"
                        style="background: rgba(0, 0, 0, 0.4)"
                    >
                        <div class="flex space-x-2">
                            <div class="flex items-center" v-for="(point, ind) in quest.points" :key="ind">
                                <Avatar :category-id="point.reputation_score_category_id"
                                        :size="30"
                                        class="mr-2"/>
                                <p class="text-white">{{ point.points }}pt</p>
                            </div>
                        </div>
                        <p class="text-white text-sm">{{ quest.steps }} step<span v-if="quest.steps > 1"></span></p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bg-highlight {
    transition: background-color 0.3s ease;
}
</style>
