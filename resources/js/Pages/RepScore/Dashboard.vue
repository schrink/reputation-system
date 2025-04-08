<script setup>
import {computed, provide, ref, onMounted} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import backgroundImage from '../../../assets/rep-score/bg-lines.png';
// import useCategoryColors from '@/Composables/useCategoryColors';
import 'shepherd.js/dist/css/shepherd.css';
import Shepherd from 'shepherd.js';


const tour = new Shepherd.Tour({
    useModalOverlay: true,
    defaultStepOptions: {
        classes: 'shadow-md bg-purple-dark',
        scrollTo: true
    }
});

tour.addStep({
    id: 'welcome1',
    text: `<div class="prose">
  <h2>Welcome!</h2>
  <p>This is your character, your virtual avatar on this adventure!</p>
  <ul>
    <li><strong>Level 1 to 5:</strong> Your character levels up as you complete quests.</li>
    <li><strong>Badges:</strong> Earn badges by solving quests—each badge represents a milestone in your journey.</li>
  </ul>
  <p>
    <span role="img" aria-label="Pro tip">💡</span>
    <strong>Pro tip:</strong> Want to switch categories to update your character? Head to Settings anytime.
  </p>
</div>`,
    attachTo: {
        element: '.welcome1',
        on: 'right'
    },
    buttons: [
        {
            text: 'Next',
            action: tour.next
        }
    ]
});

tour.addStep({
    id: 'welcome2',
    text: `<div class="prose">
  <h3>Your journey begins now!</h3>
  <p>
    Complete your first quest to earn reward points and start tracking your progress.
    Watch your progress bar come to life as you succeed!
  </p>
</div>`,
    attachTo: {
        element: '.welcome2',
        on: 'left'
    },
    buttons: [
        {
            text: 'Next',
            action: tour.next
        }
    ]
});


// tour.addStep({
//   id: 'welcome3',
//   text: `<div class="prose">
//   <h2>Welcome to the Leaderboard!</h2>
//   <p>What You'll See:</p>
//   <ul>
//     <li>The all-time top characters across all categories.</li>
//     <li>The top player in each category.</li>
//   </ul>
//   <p>
//     <span role="img" aria-label="Pro tip">💡</span>
//     Keep solving quests to climb the ranks and secure your spot among the legends!
//   </p>
// </div>`,
//   attachTo: {
//     element: '.welcome3',
//     on: 'top'
//   },
//   buttons: [
//     {
//       text: 'Next',
//       action: tour.next
//     }
//   ]
// });


import UserGreeting from '@/Components/RepScore/Widgets/UserGreeting.vue';
import Leaderboard from '@/Components/RepScore/Widgets/Leaderboard.vue';
import TopCharacters from '@/Components/RepScore/Widgets/TopCharacters.vue';
import RecentActivities from '@/Components/RepScore/Widgets/RecentActivities.vue';
import CategoriesChart from '@/Components/RepScore/Widgets/CategoriesChart.vue';
import QuestsSection from '@/Components/RepScore/Widgets/QuestsSection.vue';
import NewsSection from '@/Components/RepScore/Widgets/NewsSection.vue';
import GuideSection from '@/Components/RepScore/Widgets/GuideSection.vue';
import UsersByCountries from '@/Components/RepScore/Widgets/UsersByCountries.vue';
import UncompletedQuests from "@/Components/RepScore/Widgets/UncompletedQuests.vue";
import ReferralWidget from "@/Components/RepScore/Widgets/ReferralWidget.vue";
import CaptainsLog from '@/Components/RepScore/Widgets/CaptainsLog.vue';
import RadarWidget from '@/Components/RepScore/Widgets/RadarWidget.vue';
import IntergalacticFeed from '@/Components/RepScore/Widgets/IntergalacticFeed.vue';

provide('backgroundImage', backgroundImage);

const page = usePage();
const user = ref(page.props.user);
// const {getCategoryColors} = useCategoryColors();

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

onMounted(() => {
    const hasSeenTour = localStorage.getItem('hasSeenTour');
    if (!hasSeenTour && page.props.averageScore === 1) {
        tour.start();
        localStorage.setItem('hasSeenTour', 'true');
    }

});

const captainsLog = ref(null);

const handleUserSelected = (user) => {
    if (captainsLog.value) {
        captainsLog.value.selectedUser = user;
    }
};

</script>

<template>
    <rep-score-layout-full-menu :removeContainerPadding="true">
        <Head>
            <title>Reputation Score</title>
        </Head>

        
        <UserGreeting
            :user="user"
            :preferredCategory="preferredCategory"
            :preferredCategoryScore="page.props.preferredCategoryScore"
            :level="level"
            :quests="page.props.allQuestsCompleted.data"
            :weeklyQuestsCompleted="page.props.weeklyQuestsCompleted"
            :averageScore="page.props.averageScore"
            :questsByDay="page.props.questsByDay"
        />

        <!-- Captain's Log and Radar Row -->
        <div class="grid grid-cols-12 gap-4 font-secondary mt-5 lg:px-8">
            <div class="col-span-12 lg:col-span-8 md:bg-[#1B1B1B] relative rounded-sm mx-0 md:mx-4 lg:mx-0"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                <CaptainsLog ref="captainsLog" />
            </div>
            <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] rounded-sm mx-4 md:mx-4 lg:mx-0 flex flex-col gap-4"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                <RadarWidget @userSelected="handleUserSelected" />
                <IntergalacticFeed />
            </div>
        </div>

        <div class="grid grid-cols-12 gap-4 font-secondary mt-5 lg:px-8">
                <GuideSection :items="page.props.guideTVItems"/>
                <NewsSection :latestNews="page.props.latestNews"/>            
        </div>
        

        <div class="px-0 lg:px-8" v-if="page.props.uncompletedQuests.length > 0">
            <div class="flex mt-8 font-secondary space-x-4">
                <UncompletedQuests :quests="page.props.uncompletedQuests"/>
            </div>
        </div>


        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex font-secondary mt-5 relative">
                <RecentActivities :recentActions="page.props.recentActions"/>
            </div>
        </div>

        <div class="px-4 sm:px-6 lg:px-8">
            <div class="lg:flex font-secondary mt-5 bg-[#1B1B1B] border-[#353535] border rounded-sm relative welcome3">
                <Leaderboard :topUsers="page.props.topUsers"/>
                <TopCharacters :topCharacters="page.props.topCharacters"/>
            </div>
        </div>


        <div class="px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4 font-secondary mt-5 border-[#353535] relative">
                <CategoriesChart :chartData="page.props.chartData" :userCount="page.props.userCount"/>
                <!--            <QuestsSection :uncompletedQuests="page.props.uncompletedQuests" :preferredCategory="preferredCategory"/>-->
                <UsersByCountries :countriesData="page.props.formattedCountriesData"/>
                
                <ReferralWidget :referralLink="page.props.referralLink" :preferredCategory="preferredCategory"/>
            </div>
        </div>

    </rep-score-layout-full-menu>
</template>
