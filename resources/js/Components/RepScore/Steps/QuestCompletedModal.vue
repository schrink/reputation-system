<template>
    <div class="min-h-60 flex flex-col">
        <div class=" h-40 bg-repeat-x bg-top " :style="{ background: `url(${loginImage})`, backgroundSize: '50%' }">

        </div>
        <div class="text-center mt-[-100px]">
            <RepBadgeDisplay :badge-data="selectedQuest.badge" :size="`large`"
                             :animations="{ mounted: 'drawAnimate' }" cssclass=""/>
        </div>
        <h2 class="text-3xl text-center font-mono">Reward Claimed!</h2>
        <div class="text-sm mt-4 text-center w-3/4 m-auto mb-4">You have successfully claimed the reward for completing your
            quest.
        </div>

        <div class="flex justify-center flex-col mb-4">
            <div v-for="activity in selectedQuest.activities"
                 class="flex justify-center items-center rounded text-xs px-6 py-3 bg-[#262626] mt-2 ">
            <span>
                <svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M8.5 0L10.7982 5.33674L16.584 5.87336L12.2186 9.70826L13.4962 15.3766L8.5 12.41L3.50383 15.3766L4.78137 9.70826L0.416019 5.87336L6.20176 5.33674L8.5 0Z"
                        :fill="activity.category.color"/>
                </svg>
            </span>
                <span class="ml-1 mt-0.5">
                You earned <span :style="{ color: activity.category.color, fontWeight: 'bold' }">{{ activity.points }} points</span> in <span
                    :style="{ color: activity.category.color, fontWeight: 'bold' }">{{ activity.category.name }} category. </span>
            </span>
            </div>
        </div>

        <div class="flex justify-center mt-3">
            <RepPrimaryButton @click="goToProfile" :color="reputationScoreCategory.color" :inversed="true" class="">View Profile</RepPrimaryButton>
            <RepPrimaryButton @click="closeModal" :color="reputationScoreCategory.color"  class="ml-4">Close</RepPrimaryButton>
        </div>
    </div>
</template>
<script setup>
import {computed} from 'vue';
import RepBadgeDisplay from "@/Components/RepBadgeDisplay.vue";
import RepPrimaryButton from "@/Components/RepPrimaryButton.vue";
import {usePage, router} from "@inertiajs/vue3";
const page = usePage();

const reputationScoreCategory = computed(() => {
    const categories = page.props.repScoreCategories;
    const preferredRoleId = page.props.auth.user.profile['preferredRole'];
    return categories.find(category => category.id === preferredRoleId) || {};
});

import loginImage from '../../../../assets/rep-score/confeti.png';

const props = defineProps({
    selectedQuest: Object
});

const closeModal = () => {
    window.dispatchEvent(new CustomEvent('close-modal'));
}

const goToProfile = () => {
    router.visit('/profile');
}

</script> 