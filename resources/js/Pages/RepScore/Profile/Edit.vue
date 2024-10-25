<script setup>
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import UpdateProfileInformationForm from "@/Pages/RepScore/Profile/Partials/UpdateProfileInformationForm.vue";

defineProps({
    reputationScoreCategory: Object,
});
</script>


<template>
    <RepScoreLayoutFullMenu title="Header">

        <Head>
            <title>Edit profile</title>
        </Head>

        <div class="relative bg-[#1B1B1B] border-t border-1 mt-[130px] rounded-sm pb-24"
             :style="{
          boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
          borderColor: reputationScoreCategory.color,

        }"
        >
            <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">

                <UpdateProfileInformationForm :user="$page.props.auth.user"/>


            </div>
        </div>

    </RepScoreLayoutFullMenu>
</template>
