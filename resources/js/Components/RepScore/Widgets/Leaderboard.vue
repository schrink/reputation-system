<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    topUsers: Array
});

</script>

<template>
    <div class="lg:w-1/3 p-4 sm:p-6 ">
        <div class="flex items-center">
            <!-- SVG Icon -->
            <!-- <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                
            </svg> -->
            <h2 class="ml-2 text-xl">Leaderboard</h2>
        </div>

        <div class="w-full lg:max-w-md mx-auto p-4 pl-0 text-sm">
            <!-- Leaderboard Items -->
            <div v-for="(topUser, index) in topUsers" :key="topUser.id" class="flex items-center py-2 border-b border-gray-700">
                <span class="text-white text-sm w-8">0{{ index + 1 }}</span>
                <Avatar :category-id="topUser.categoryId" :preferred-gender="topUser.preferredGender" :score="topUser.totalScore" :size="146" :override-size="30" class="mr-3"/>
                <div>
                    <Link class="break-all pr-3 leading-none underline sm:no-underline hover:underline" :href="`/profile/${topUser.afns}`">{{ topUser.afns }}{{ topUser.afns.includes('-unreg') ? '' : '.apex' }}</Link>
                </div>
            </div>
        </div>
    </div>
</template>
