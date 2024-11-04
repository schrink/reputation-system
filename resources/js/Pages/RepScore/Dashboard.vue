<script setup>
import { computed, provide, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import backgroundImage from '../../../assets/rep-score/bg-lines.png';
import useCategoryColors from '@/Composables/useCategoryColors';


import UserGreeting from '@/Components/RepScore/Widgets/UserGreeting.vue';
import Leaderboard from '@/Components/RepScore/Widgets/Leaderboard.vue';
import TopCharacters from '@/Components/RepScore/Widgets/TopCharacters.vue';
import RecentActivities from '@/Components/RepScore/Widgets/RecentActivities.vue';
import CategoriesChart from '@/Components/RepScore/Widgets/CategoriesChart.vue';
import QuestsSection from '@/Components/RepScore/Widgets/QuestsSection.vue';
import NewsSection from '@/Components/RepScore/Widgets/NewsSection.vue';
import GuideSection from '@/Components/RepScore/Widgets/GuideSection.vue';
import UsersByCountries from '@/Components/RepScore/Widgets/UsersByCountries.vue';

provide('backgroundImage', backgroundImage);

const page = usePage();
const user = ref(page.props.user);
const { getCategoryColors } = useCategoryColors();

const repScoreCategories = ref(page.props.repScoreCategories);

const preferredCategory = computed(() => {
    const profile = user.value.profile;
    const preferredRole = parseInt(profile.preferredRole, 10);
    return repScoreCategories.value.find(category => category.id === preferredRole);
});

// Level calculation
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

        <UserGreeting
            :user="user"
            :preferredCategory="preferredCategory"
            :level="level"
            :quests="page.props.allQuestsCompleted.data"
            :weeklyQuestsCompleted="page.props.weeklyQuestsCompleted"
            :averageScore="page.props.averageScore"
            :questsByDay="page.props.questsByDay"
        />

        <div class="flex font-secondary mt-10 bg-[#1B1B1B] border-[#353535] border relative">
            <Leaderboard :topUsers="page.props.topUsers" />
            <TopCharacters :topCharacters="page.props.topCharacters" />
        </div>

        <div class="flex font-secondary mt-10 border-[#353535] border relative">
            <RecentActivities :recentActions="page.props.recentActions" />
            <CategoriesChart :chartData="page.props.chartData" :userCount="page.props.userCount" />
        </div>

        <div class="flex font-secondary mt-10 space-x-4">
            <QuestsSection :uncompletedQuests="page.props.uncompletedQuests" :preferredCategory="preferredCategory" />
            <NewsSection :latestNews="page.props.latestNews" />
        </div>

        <div class="flex font-secondary mt-10 border-[#353535] border relative">
            <GuideSection />
            <UsersByCountries :countriesData="page.props.formattedCountriesData" />
        </div>
    </rep-score-layout-full-menu>
</template>
