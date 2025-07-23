<script setup>
import {computed, provide, ref, onMounted, defineAsyncComponent} from 'vue';
import {Head, usePage, router} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import backgroundImage from '../../../assets/rep-score/bg-lines.png';
// import useCategoryColors from '@/Composables/useCategoryColors';
import 'shepherd.js/dist/css/shepherd.css';
import Shepherd from 'shepherd.js';

// Import components
import UserGreeting from '@/Components/RepScore/Widgets/UserGreeting.vue';
import SocialUserBanner from '@/Components/SocialUserBanner.vue';
import Leaderboard from '@/Components/RepScore/Widgets/Leaderboard.vue';
import TopCharacters from '@/Components/RepScore/Widgets/TopCharacters.vue';
import RecentActivities from '@/Components/RepScore/Widgets/RecentActivities.vue';
import CategoriesChart from '@/Components/RepScore/Widgets/CategoriesChart.vue';
import NewsSection from '@/Components/RepScore/Widgets/NewsSection.vue';
import GuideSection from '@/Components/RepScore/Widgets/GuideSection.vue';
import UsersByCountries from '@/Components/RepScore/Widgets/UsersByCountries.vue';
import UncompletedQuests from "@/Components/RepScore/Widgets/UncompletedQuests.vue";
import ReferralWidget from "@/Components/RepScore/Widgets/ReferralWidget.vue";
import DelegationWidget from '@/Components/RepScore/Widgets/DelegationWidget.vue';
import UpdatedScoreCalculationPopup from '@/Components/RepScore/Widgets/UpdatedScoreCalculationPopup.vue';

// Lazy load heavy components
const CaptainsLog = defineAsyncComponent(() => import('@/Components/RepScore/Widgets/CaptainsLog.vue'));
const RadarWidget = defineAsyncComponent(() => import('@/Components/RepScore/Widgets/RadarWidget.vue'));
const IntergalacticFeed = defineAsyncComponent(() => import('@/Components/RepScore/Widgets/IntergalacticFeed.vue'));

provide('backgroundImage', backgroundImage);

const page = usePage();
const user = ref(page.props.user);
// const {getCategoryColors} = useCategoryColors();

const repScoreCategories = ref(page.props.repScoreCategories);

localStorage.removeItem('shownUpdatedScorePopup') // @todo remove this later

// Showing popup for new score calculation if not already shown, and it is not september 2025 or later
const showUpdatedScoreCalc = ref(!localStorage.getItem('shownUpdatedScorePopup') && new Date() < new Date('2025-09-30'));

const closeUpdatedScoreCalcPopup = () =>{
    localStorage.setItem('shownUpdatedScorePopup',true)
    showUpdatedScoreCalc.value = false
}

const preferredCategory = computed(() => {
    const preferredRole = page.props.auth.user.profile.preferredRole;
    return repScoreCategories.value.find(category => category.id === preferredRole) || repScoreCategories.value[0];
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

// Lazy loading functionality with Inertia partial reloads
const visibleSections = ref({
    activities: false,
    leaderboard: false,
    categories: false,
    uncompleted: false,
    guide: false
});

const loadedSections = ref({
    activities: false,
    leaderboard: false,
    categories: false,
    uncompleted: false,
    guide: false
});

const loadSectionData = (sectionName) => {
    if (loadedSections.value[sectionName]) return;
    
    loadedSections.value[sectionName] = true;
    
    let only = [];
    switch (sectionName) {
        case 'activities':
            only = ['recentActions'];
            break;
        case 'leaderboard':
            only = ['topUsers', 'topCharacters'];
            break;
        case 'categories':
            only = ['chartData', 'formattedCountriesData'];
            break;
        case 'uncompleted':
            only = ['uncompletedQuests'];
            break;
        case 'guide':
            only = ['guideTVItems', 'latestNews'];
            break;
    }
    
    router.reload({ 
        only,
        onSuccess: () => {
            console.log(`Loaded section: ${sectionName}`, only);
        },
        onError: (errors) => {
            console.error(`Error loading section: ${sectionName}`, errors);
            loadedSections.value[sectionName] = false; // Reset on error
        }
    });
};

const observeSection = (sectionName) => {
    return (entries) => {
        if (entries[0].isIntersecting) {
            visibleSections.value[sectionName] = true;
            loadSectionData(sectionName);
        }
    };
};

const setupObservers = () => {
    const options = {
        root: null,
        rootMargin: '50px',
        threshold: 0.1
    };

    Object.keys(visibleSections.value).forEach(section => {
        const element = document.getElementById(`section-${section}`);
        if (element) {
            const observer = new IntersectionObserver(observeSection(section), options);
            observer.observe(element);
        }
    });
};

// Tour setup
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

onMounted(() => {
    const hasSeenTour = localStorage.getItem('hasSeenTour');
    if (!hasSeenTour && page.props.averageScore === 1) {
        tour.start();
        localStorage.setItem('hasSeenTour', 'true');
    }
    
    // Setup intersection observers with a small delay
    setTimeout(setupObservers, 100);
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

        <!-- Social User Banner for wallet connection -->
        <div class="px-4 sm:px-6 lg:px-8">
            <SocialUserBanner :user="user" />
        </div>

        <!-- Promo Section - DelegationWidget and Referral Widget -->
        <div class="grid grid-cols-12 gap-4 font-secondary mt-5 lg:px-8">
            <div class="col-span-12 lg:col-span-8 md:bg-[#1B1B1B] relative rounded-sm mx-4 md:mx-4 lg:mx-0"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                <DelegationWidget :preferredCategory="preferredCategory"/>
            </div>
            <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] rounded-sm mx-4 md:mx-4 lg:mx-0 flex flex-col gap-4"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                <ReferralWidget :referralLink="page.props.referralLink" :preferredCategory="preferredCategory"/>
            </div>
        </div>

        <!-- Captain's Log and Radar Row -->
        <div class="grid grid-cols-12 gap-4 font-secondary mt-5 lg:px-8">
            <div class="col-span-12 lg:col-span-8 md:bg-[#1B1B1B] relative rounded-sm mx-0 md:mx-4 lg:mx-0"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                <Suspense>
                    <CaptainsLog ref="captainsLog" />
                    <template #fallback>
                        <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                            <div class="text-gray-400">Loading Mission Command...</div>
                        </div>
                    </template>
                </Suspense>
            </div>
            <div class="col-span-12 lg:col-span-4 bg-[#1B1B1B] rounded-sm mx-4 md:mx-4 lg:mx-0 flex flex-col gap-4"
                :style="{ boxShadow: `0 -34px 54px -26px rgba(${preferredCategory.color_rgb}, 0.49)` }">
                 <Suspense>
                    <RadarWidget @userSelected="handleUserSelected" />
                     <template #fallback>
                        <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                            <div class="text-gray-400">Loading Radar...</div>
                        </div>
                    </template>
                </Suspense>
                 <Suspense>
                    <IntergalacticFeed />
                     <template #fallback>
                        <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                            <div class="text-gray-400">Loading Feed...</div>
                        </div>
                    </template>
                </Suspense>
            </div>
        </div>

        <!-- Lazy loaded sections below -->
        <div id="section-guide" class="grid grid-cols-12 gap-4 font-secondary mt-5 lg:px-8">
            <template v-if="page.props.guideTVItems.length > 0">
                <GuideSection :items="page.props.guideTVItems"/>
                <NewsSection :latestNews="page.props.latestNews"/>
            </template>
            <template v-else-if="visibleSections.guide && loadedSections.guide">
                <div class="col-span-12 flex justify-center p-8">
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                        <div class="text-gray-400">Loading guide and news...</div>
                    </div>
                </div>
            </template>
        </div>
        
        <div id="section-uncompleted" class="px-0 lg:px-8" v-if="page.props.uncompletedQuests.length > 0 || visibleSections.uncompleted">
            <div class="flex mt-8 font-secondary space-x-4">
                <template v-if="page.props.uncompletedQuests.length > 0">
                    <UncompletedQuests :quests="page.props.uncompletedQuests"/>
                </template>
                <template v-else-if="visibleSections.uncompleted && loadedSections.uncompleted">
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                        <div class="text-gray-400">Loading quests...</div>
                    </div>
                </template>
            </div>
        </div>

        <div id="section-activities" class="px-4 sm:px-6 lg:px-8">
            <div class="flex font-secondary mt-5 relative">
                <template v-if="page.props.recentActions.length > 0">
                    <RecentActivities :recentActions="page.props.recentActions"/>
                </template>
                <template v-else-if="visibleSections.activities && loadedSections.activities">
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                        <div class="text-gray-400">Loading activities...</div>
                    </div>
                </template>
            </div>
        </div>

        <div id="section-leaderboard" class="px-4 sm:px-6 lg:px-8">
            <div class="lg:flex font-secondary mt-5 bg-[#1B1B1B] border-[#353535] border rounded-sm relative welcome3">
                <template v-if="page.props.topUsers.length > 0">
                    <Leaderboard :topUsers="page.props.topUsers"/>
                    <TopCharacters :topCharacters="page.props.topCharacters"/>
                </template>
                <template v-else-if="visibleSections.leaderboard && loadedSections.leaderboard">
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                        <div class="text-gray-400">Loading leaderboard...</div>
                    </div>
                </template>
            </div>
        </div>

        <div id="section-categories" class="px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4 font-secondary mt-5 border-[#353535] relative">
                <template v-if="page.props.chartData.length > 0">
                    <CategoriesChart :chartData="page.props.chartData" :userCount="page.props.userCount"/>
                    <UsersByCountries :countriesData="page.props.formattedCountriesData" :preferredCategory="preferredCategory"/>
                </template>
                <template v-else-if="visibleSections.categories && loadedSections.categories">
                    <div class="col-span-3 flex justify-center p-8">
                        <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                            <div class="text-gray-400">Loading statistics...</div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <UpdatedScoreCalculationPopup 
            v-if="showUpdatedScoreCalc" 
            @closePopup="closeUpdatedScoreCalcPopup" 
        />

    </rep-score-layout-full-menu>
</template>
