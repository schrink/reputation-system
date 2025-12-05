<script setup>
import { computed } from 'vue';
import { usePage } from "@inertiajs/vue3";
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import UpdateProfileInformationForm from "@/Pages/RepScore/Profile/Partials/UpdateProfileInformationForm.vue";
import RepLogoutOtherBrowserSessionsForm from "@/Pages/Profile/Partials/RepLogoutOtherBrowserSessionsForm.vue";
import RepDeleteUserForm from "@/Pages/Profile/Partials/RepDeleteUserForm.vue";
import SelectPreferredCategory from "@/Pages/RepScore/Profile/Partials/SelectPreferredCategory.vue";
import SelectPreferredGender from "@/Pages/RepScore/Profile/Partials/SelectPreferredGender.vue";

const page = usePage();

const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]);
const categories = page.props.repScoreCategories;

const preferredGender = computed(() => page.props.auth.user.profile['preferredGender'] || 'masculine');

defineProps({
    sessions: Array
});
</script>


<template>
    <RepScoreLayoutFullMenu title="Header">


        <div class="relative bg-[#1B1B1B] border-t border-1 mt-[40px] rounded-sm font-secondary"
             :style="{
        //   boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
            boxShadow: `0px -15px 20px -12px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
            borderColor: reputationScoreCategory.color,
        }"
        >
            <div class="max-w-7xl mx-auto p-4 sm:p-6">

                <div class="mb-8">
                    <UpdateProfileInformationForm :user="$page.props.auth.user"
                                                  :reputation-score-category="reputationScoreCategory"/>
                </div>

                <div class="mb-8">
                    <SelectPreferredCategory 
                        :categories="categories" 
                        :preferredGender="preferredGender" 
                        :reputation-score-category="reputationScoreCategory"
                    />
                </div>
                
                <div class="mb-8">
                    <SelectPreferredGender 
                        :preferred-gender="preferredGender" 
                        :reputation-score-category="reputationScoreCategory"
                    />
                </div>

                <div class="mb-8">
                    <RepLogoutOtherBrowserSessionsForm :sessions="sessions" :reputation-score-category="reputationScoreCategory" class="mt-10 sm:mt-0"/>
                </div>


                <div class="mb-8">
                    <RepDeleteUserForm class="mt-10 sm:mt-0"/>
                </div>

            </div>
        </div>

    </RepScoreLayoutFullMenu>
</template>
