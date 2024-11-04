<script setup>
import {computed, provide, ref} from 'vue';
import {Head, usePage, Link} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import ProfileButton from "@/Components/RepButton.vue";
import backgroundImage from '../../../assets/rep-score/bg-lines.png';
import RepCountriesMap from '@/Components/RepScore/RepCountriesMap.vue';
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';


provide('backgroundImage', backgroundImage);

const page = usePage();

const user = ref(page.props.user);
const {getCategoryColors} = useCategoryColors();


const repScoreCategories = ref(page.props.repScoreCategories);

const preferredCategory = computed(() => {
    const profile = user.value.profile;
    const preferredRole = parseInt(profile.preferredRole, 10);
    return repScoreCategories.value.find(category => category.id === preferredRole);
});
const quests = ref(page.props.allQuestsCompleted.data);
const topUsers = ref(page.props.topUsers);
const topCharacters = ref(page.props.topCharacters);
const recentActions = ref(page.props.recentActions);
const chartData = ref(page.props.chartData);
const userCount = ref(page.props.userCount);
const uncompletedQuests = ref(page.props.uncompletedQuests);
const latestNews = ref(page.props.latestNews);


import ProgressBar from '@/Components/ProgressBar.vue';
import RepQuestProgressChart from "@/Components/RepQuestProgressChart.vue";
import RepCategoriesChart from "@/Components/RepScore/RepCategoriesChart.vue";

const currentLevel = ref(4);

const rawData = [
    {country: 'United States', score: 80},
    {country: 'Brazil', score: 90},
    {country: 'China', score: 70},
    {country: 'Indonesia', score: 50},
    {country: 'Congo (Kinshasa)', score: 60},
];

const formatCountryData = (data) => {
    return data.map((item) => ({
        name: item.country,
        value: item.score,
    }));
};

const formattedCountriesData = formatCountryData(rawData);

const level = computed(() => {
    const score = page.props.preferredCategoryScore;
    if (score < 3) return 1;
    if (score < 5) return 2;
    if (score < 7) return 3;
    if (score < 9) return 4;
    return 5;
});
</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>

        <!--        Row 1-->
        <div class="flex space-x-2 font-secondary mt-[160px]">

            <div class="w-2/3 bg-[#1B1B1B] border-[#353535] border mr-10 p-8 relative max-h-[400px]" :style="{
             boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`,
         }">
                <h1 class="text-2xl relative z-10 w-full">Hi, Citizen {{ page.props.auth.user.name }}!</h1>

                <p class="mt-6 text-xl max-w-[360px] z-10 relative mb-[48px]">
                    <span
                        v-if="page.props.weeklyQuestsCompleted === 0">Let's complete your first quest this week!</span>
                    <span v-else>You have completed <span class="font-semibold"
                                                          :style="{color: preferredCategory.color}">{{
                            page.props.weeklyQuestsCompleted
                        }} quests</span> this week!</span>
                </p>

                <img class="w-[422px] absolute right-0 bottom-0 z-0"
                     :style="{
                     filter: `drop-shadow(0 -20px 30px rgba(${preferredCategory.color_rgb}, 0.49)`
                      }"
                     :src="preferredCategory.avatar" alt="">
                <div v-if="quests.length > 0" class="flex ml-[20px] items-center">
                    <div
                        class="w-[66px] h-[66px] border border-[#1B1B1B] rounded-full bg-black ml-[-25px] flex justify-center items-center"
                        v-for="(quest, index) in quests.slice(0, 4)" :key="index">
                        <img :src="quest.badge.image_urls['small']" alt="">
                        <!--                        <RepBadgeDisplay :badge-data="quest.badge" :size="`small`"-->
                        <!--                                         />-->
                    </div>
                    <div v-if="quests.length >4" class="ml-4 text-xs">+ {{ quests.length - 4 }} more</div>
                </div>
                <div class="z-10 relative max-w-[300px] mt-[50px] text-base">
                    <div class="flex justify-between mb-2">
                        <span>{{ preferredCategory.name }}</span>
                        <span class="">Level {{ (level) }}<span class="opacity-50">/5</span></span>
                    </div>
                    <ProgressBar :level="level" :maxLevel="5" :color="preferredCategory.color"/>
                </div>
            </div>

            <div class="w-1/3 bg-[#1B1B1B] border-[#353535] border" :style="{
             boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`,
               }">
                <div
                    class="flex items-start justify-between p-6 text-white w-full max-w-md">
                    <div>
                        <p class="text-lg font-light">Total Score</p>
                        <p class="text-6xl font-bold">{{ page.props.averageScore.toFixed(1) }}</p>
                    </div>
                    <ProfileButton :color="preferredCategory.color" link="/profile">
                        Visit Profile
                    </ProfileButton>
                </div>

                <div>
                    <RepQuestProgressChart v-if="page.props.weeklyQuestsCompleted" :data="page.props.questsByDay"
                                           :color="preferredCategory.color"/>
                    <div v-else
                         class="h-[200px] m-6 border border-[#353535] text-[#A4A4A4] flex justify-center items-center font-mono text-sm text-center">
                        Start some quests<br> to see data
                    </div>
                </div>
            </div>

        </div>

        <!--        Row 2-->
        <div class="flex  font-secondary mt-10 bg-[#1B1B1B] border-[#353535] border relative">

            <div class="w-1/3 p-8 ">
                <div class="flex items-center">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M12 11C12.55 11 13.0208 10.8042 13.4125 10.4125C13.8042 10.0208 14 9.55 14 9C14 8.45 13.8042 7.97917 13.4125 7.5875C13.0208 7.19583 12.55 7 12 7C11.45 7 10.9792 7.19583 10.5875 7.5875C10.1958 7.97917 10 8.45 10 9C10 9.55 10.1958 10.0208 10.5875 10.4125C10.9792 10.8042 11.45 11 12 11ZM7 21V19H11V15.9C10.1833 15.7167 9.45417 15.3708 8.8125 14.8625C8.17083 14.3542 7.7 13.7167 7.4 12.95C6.15 12.8 5.10417 12.2542 4.2625 11.3125C3.42083 10.3708 3 9.26667 3 8V7C3 6.45 3.19583 5.97917 3.5875 5.5875C3.97917 5.19583 4.45 5 5 5H7V3H17V5H19C19.55 5 20.0208 5.19583 20.4125 5.5875C20.8042 5.97917 21 6.45 21 7V8C21 9.26667 20.5792 10.3708 19.7375 11.3125C18.8958 12.2542 17.85 12.8 16.6 12.95C16.3 13.7167 15.8292 14.3542 15.1875 14.8625C14.5458 15.3708 13.8167 15.7167 13 15.9V19H17V21H7ZM7 10.8V7H5V8C5 8.63333 5.18333 9.20417 5.55 9.7125C5.91667 10.2208 6.4 10.5833 7 10.8ZM12 14C12.8333 14 13.5417 13.7083 14.125 13.125C14.7083 12.5417 15 11.8333 15 11V5H9V11C9 11.8333 9.29167 12.5417 9.875 13.125C10.4583 13.7083 11.1667 14 12 14ZM17 10.8C17.6 10.5833 18.0833 10.2208 18.45 9.7125C18.8167 9.20417 19 8.63333 19 8V7H17V10.8Z"
                            fill="white"/>
                    </svg>
                    <h2 class="ml-2 text-xl">Leaderboard</h2>


                </div>

                <div class="w-full max-w-md mx-auto  p-4 pl-0 text-sm">
                    <!-- Item 1 -->
                    <div v-for="(topUser, index) in topUsers" :key="topUser.id"
                         class="flex items-center py-2 border-b border-gray-700">
                        <span class="text-white text-sm w-8">0{{ index + 1 }}</span>
                        <Avatar :category-id="topUser.categoryId" :score="topUser.totalScore" :size="30"
                                class="mr-3"/>
                        <span class="flex-1" :style="{color: getCategoryColors(topUser.categoryId).color}">{{
                                topUser.afns
                            }}.apex</span>
                        <span class="text-white text-sm">{{ topUser.totalScore.toFixed(1) }}</span>
                    </div>


                </div>
            </div>

            <div class="w-2/3">
                <div class="flex justify-between">
                    <!-- First Box -->
                    <div v-for="(topCharacter, ind) in topCharacters" :key="topCharacter.id"
                         class="w-1/3 min-h-[350px] flex pt-24 pb-6 items-center flex-col relative" :style="{
        background: `linear-gradient(180deg, rgba(27, 27, 27, 0.7) 16.92%, rgba(${getCategoryColors(topCharacter.categoryId).color_rgb}, 0.7) 80.77%)`
    }">
                        <p v-if="ind < 1" class="absolute left-8 top-9">Top Characters</p>

                        <Avatar :category-id="topCharacter.categoryId" :score="topCharacter.totalScore" :size="147"
                                class="mb-4"/>

                        <!-- Display number 1, 2, 3 using ind + 1 -->
                        <div
                            class="w-8 h-8 top-[225px] left-1/2 transform -translate-x-1/2 rounded-full flex justify-center items-center absolute bg-[#F5841F] text-black font-mono">
                            {{ (ind + 1).toString() }}
                        </div>

                        <h2 class="text-xl mt-6">{{ topCharacter.afns }}.apex</h2>
                        <p class="text-3xl font-bold">{{ topCharacter.totalScore.toFixed(1) }}</p>
                        <p class="text-xs">{{ topCharacter.categoryName }} {{
                                topCharacter.scoreInCategory.toFixed(1)
                            }}</p>
                    </div>


                </div>
            </div>
        </div>

        <!--        Row 3-->
        <div class="flex font-secondary mt-10 border-[#353535] border relative">

            <div class="w-2/3 bg-[#1B1B1B] border-[#353535] border mr-10 p-8 relativ" :style="{
             boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`,
         }">
                <div class="w-full mx-auto text-sm rounded-lg">
                    <h2 class="text-white text-lg mb-4">Recent Activities</h2>
                    <!-- Table Header -->
                    <div class="flex items-center text-gray-400 text-xs py-2 border-b border-gray-700">
                        <span class="w-1/12">#</span>
                        <span class="w-5/12">Quest</span>
                        <span class="w-4/12">User</span>
                        <span class="w-2/12">Points</span>
                    </div>

                    <div v-for="(recentAction, index) in recentActions" :key="index"
                         class="flex items-center py-3 border-b border-gray-700">
                        <span class="text-white w-1/12">0{{ index + 1 }}</span>
                        <span class="text-white w-5/12">{{ recentAction.questName }}</span>
                        <span class="text-[#F5841F] w-4/12 flex items-center"
                              :style="{color: getCategoryColors(recentAction.preferredRole).color}">
                            <Avatar :category-id="recentAction.preferredRole" :score="recentAction.totalScore"
                                    :size="30"
                                    class="mr-3"/>
                            {{ recentAction.userAfns }}.apex
                        </span>
                        <span class="text-white w-2/12 flex items-center" v-for="(point,index) in recentAction.points"
                              :key="index">
                             <Avatar :category-id="point.reputation_score_category_id" :score="recentAction.totalScore"
                                     :size="30"
                                     class="mr-2"/>
                            {{ point.points }}pt
                        </span>
                    </div>

                </div>
            </div>
            <div class="w-1/3 bg-[#1B1B1B] border-[#353535] border" :style="{
             boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`,
               }">
                <div class="p-8">
                    <h2 class="text-white text-lg mb-4">Users by Categories</h2>

                    <RepCategoriesChart :data="chartData" :userCount="userCount"/>
                </div>
            </div>
        </div>

        <!--        Row 4-->
        <!--        <div class="flex font-secondary mt-10 border-[#353535] border relative">-->
        <!--        </div>-->

        <div class="flex font-secondary mt-10 space-x-4">
            <!-- Quests Section -->
            <div class="w-2/3 mr-8">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-white text-lg">Quests</h2>
                    <Link href="/quests" class="text-[#F5841F] text-sm">See All</Link>
                </div>
                <div class="flex space-x-10">

                    <!-- First Quest Block with unique structure -->
                    <div
                        v-if="uncompletedQuests.length > 0"
                        class="w-[45%] border border-[#353535] rounded-lg p-6"
                        :style="{
          background: `linear-gradient(to bottom, #1B1B1B, rgba(${preferredCategory.color_rgb}, 0.5))`
        }"
                    >
                        <div class="flex flex-col justify-center mb-8">
                            <img :src="uncompletedQuests[0].badge" alt="Badge Icon"
                                 class="w-24 h-24 mr-4 bg-background rounded-full mb-8"/>
                            <h3 class="text-white text-2xl font-semibold">{{ uncompletedQuests[0].name }}</h3>
                        </div>
                        <div
                            class="flex items-center justify-between mb-8 p-3 rounded text-sm"
                            style="background: rgba(0, 0, 0, 0.4)"
                        >
                            <div class="flex items-center">
                                <Avatar :category-id="uncompletedQuests[0].categoryId"
                                        :size="30"
                                        class="mr-2"/>
                                <p class="text-white">{{ uncompletedQuests[0].points }}pt</p>
                            </div>
                            <p class="text-white text-sm">{{
                                    uncompletedQuests[0].canAccess ? 'UNLOCKED' : 'LOCKED'
                                }}</p>
                        </div>
                        <div class="flex space-x-4 justify-center">
                            <ProfileButton :color="preferredCategory.color" :link="`/quest/${uncompletedQuests[0].id}`">
                                Details
                            </ProfileButton>
                            <ProfileButton
                                v-if="uncompletedQuests[0].canAccess"
                                :color="preferredCategory.color"
                                :link="`/quest/${uncompletedQuests[0].id}/start`"
                            >
                                Start
                            </ProfileButton>
                        </div>
                    </div>

                    <!-- Remaining Quests Block with standard structure -->
                    <div class="w-[55%] flex flex-col space-y-4">
                        <div
                            v-for="(quest, index) in uncompletedQuests.slice(1)"
                            :key="quest.id"
                            class="flex flex-col bg-[#1B1B1B] border border-[#353535] rounded-lg p-4 relative"
                        >
                            <div class="flex justify-center absolute left-[-45px] top-[5px] h-full items-center ">
            <span class="text-white">
              <svg
                  width="50"
                  height="11"
                  viewBox="0 0 50 11"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
              >
                <path d="M0 5.35693L50 5.35693" stroke="white" stroke-opacity="0.2" stroke-width="0.446429"/>
                <path
                    d="M20.9805 5.35721L12.9448 0.717792L12.9448 9.99664L20.9805 5.35721Z"
                    fill="#F25041"
                    fill-opacity="0.1"
                />
                <path
                    d="M29.4648 5.35721L21.4291 0.717792L21.4291 9.99664L29.4648 5.35721Z"
                    fill="white"
                    fill-opacity="0.6"
                />
                <path d="M37.9453 5.35721L29.9096 0.717792L29.9096 9.99664L37.9453 5.35721Z" fill="white"/>
              </svg>
            </span>
                            </div>
                            <div class="flex justify-between mb-4">
                                <div class="w-10 h-10 flex items-center justify-center bg-[#353535] rounded-full mr-4">
                                    <img src="path_to_unlock_icon" alt="Unlock" class="w-5 h-5"/>
                                </div>
                                <p class="text-[#A1B3A0] text-xs font-bold">{{
                                        quest.canAccess ? 'UNLOCKED' : 'LOCKED'
                                    }}</p>
                            </div>
                            <div class="flex-1 space-y-2">
                                <p class="text-white">{{ quest.name }}</p>
                                <p class="text-[#A1B3A0] text-xs">{{ quest.points }}pts</p>
                            </div>

                            <div class="absolute right-[5px] bottom-[10px]">
                                <svg
                                    width="24"
                                    height="24"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path d="M12.6 12L8 7.4L9.4 6L15.4 12L9.4 18L8 16.6L12.6 12Z" fill="#5F6368"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- News Section -->
            <div class="w-1/3 ">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-white text-lg">News</h2>
                    <a href="https://thefusenews.com" target="_blank" class="text-[#F5841F] text-sm">See All</a>
                </div>
                <div class="flex flex-col space-y-8">
                    <!-- News 1 -->
                    <div v-for="(news, index) in latestNews" class="flex items-start bg-[#2B2B2B] rounded-lg relative" :key="index">
                        <a :href="news.resource_href" target="_blank" class="w-32 h-32 bg-[#1087C9] hover:opacity-90 transition-all bg-center" :style="{
                            backgroundImage: `url(${news.thumbnail_image})`,
                        }"></a>

                        <div class="ml-4 flex-1 pt-4 pr-2 ">
                            <a :href="news.resource_href" target="_blank"  class="text-white text-sm mb-4 hover:text-gray-300">{{news.title}}</a>
                        </div>
                        <div class="absolute right-[5px] bottom-[10px]">
                            <a :href="news.resource_href" target="_blank" >
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path d="M12.6 12L8 7.4L9.4 6L15.4 12L9.4 18L8 16.6L12.6 12Z" fill="#5F6368"/>
                            </svg>
                            </a>
                        </div>
                    </div>


                </div>
            </div>
        </div>

        <!-- Row 5 - Guide to Trust and Rewards & Users by Countries -->
        <div class="flex font-secondary mt-10 border-[#353535] border relative">

            <div class="w-2/3  border-[#353535] border mr-10 p-8 relative" :style="{
             boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)`,
         }">
                <h2 class="text-white text-xl ">Guide to Trust and Rewards</h2>
                <h3 class="mb-4 text-sm text-[#A1B3A0]"> Discover how to build and leverage your reputation across
                    multiple platforms.</h3>
                <div class="grid grid-cols-2 gap-4">
                    <!-- Video Box 1 -->
                    <div class=" flex justify-start items-center space-x-6">
                        <img src="../../../assets/rep-score/video.png" alt="">
                        <h3>Unlocking the Apex Fusion Reputation System: A Guide to Trust and Rewards</h3>
                    </div>
                    <!-- Video Box 2 -->
                    <div class=" flex justify-start items-center space-x-6">
                        <img src="../../../assets/rep-score/video.png" alt="">
                        <h3>How it works?</h3>
                    </div>
                    <!-- Video Box 3 -->
                    <div class=" flex justify-start items-center space-x-6">
                        <img src="../../../assets/rep-score/video.png" alt="">
                        <h3>How it works?</h3>
                    </div>
                    <!-- Video Box 4 -->
                    <div class=" flex justify-start items-center space-x-6">
                        <img src="../../../assets/rep-score/video.png" alt="">
                        <h3>Unlocking the Apex Fusion Reputation System: A Guide to Trust and Rewards</h3>
                    </div>
                </div>
            </div>

            <div class="w-1/3 border-[#353535] border p-8 relative">
                <h2 class="text-white text-xl mb-4">Users by Countries</h2>
                <div class="map-wrapper w-full h-full">
                    <RepCountriesMap :countriesData="formattedCountriesData"/>
                </div>
            </div>

        </div>

    </rep-score-layout-full-menu>
</template>
