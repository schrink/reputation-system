<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    topCharacters: Array
});

const { getCategoryColors } = useCategoryColors();

</script>

<template>
    <div class="lg:w-2/3">
        <div class="sm:grid grid-cols-3 justify-between">
            <div v-for="(topCharacter, ind) in topCharacters" :key="topCharacter.id"
                class="min-h-[350px] flex pt-24 pb-6 items-center flex-col relative" :style="{
                    background: `linear-gradient(180deg, rgba(27, 27, 27, 0.7) 16.92%, rgba(${getCategoryColors(topCharacter.categoryId).color_rgb}, 0.7) 80.77%)`
                }">
                <p v-if="ind < 1" class="absolute left-8 top-9">Top Characters</p>

                <Link :href="`/profile/${topCharacter.afns}`">
                    <Avatar :category-id="topCharacter.categoryId" :preferred-gender="topCharacter.preferredGender" :score="topCharacter.scoreInCategory" :size="240" :override-size="146" class="mb-4" />
                </Link>

                <div
                    class="w-8 h-8 top-[225px] left-1/2 transform -translate-x-1/2 rounded-full flex justify-center items-center absolute bg-[#F5841F] text-gray-100 font-mono"
                    :style="`background-color: ${getCategoryColors(topCharacter.categoryId).color}`"
                    >
                    {{ ind + 1 }}
                </div>

                <h2 class="text-xl mt-6">
                    <Link :href="`/profile/${topCharacter.afns}`">{{ topCharacter.afns }}{{ topCharacter.afns.includes('-unreg') ? '' : '.apex' }}</Link>
                </h2>
                <div class="flex items-center space-x-2">
                    <p class="ml-7 text-3xl font-bold">{{ topCharacter.totalScore.toFixed(1) }}</p>
                    
                    <!-- floating vue tooltop -->
                    <VTooltip :distance="4" :placement="'right-end'" :triggers="['hover', 'click']">
                        <button class="text-[#fff] opacity-70 hover:text-opacity-70 transition duration-150 ease-in-out mt-1 cursor-pointer">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 15H11V9H9V15ZM10 7C10.2833 7 10.5208 6.90417 10.7125 6.7125C10.9042 6.52083 11 6.28333 11 6C11 5.71667 10.9042 5.47917 10.7125 5.2875C10.5208 5.09583 10.2833 5 10 5C9.71667 5 9.47917 5.09583 9.2875 5.2875C9.09583 5.47917 9 5.71667 9 6C9 6.28333 9.09583 6.52083 9.2875 6.7125C9.47917 6.90417 9.71667 7 10 7ZM10 20C8.61667 20 7.31667 19.7375 6.1 19.2125C4.88333 18.6875 3.825 17.975 2.925 17.075C2.025 16.175 1.3125 15.1167 0.7875 13.9C0.2625 12.6833 0 11.3833 0 10C0 8.61667 0.2625 7.31667 0.7875 6.1C1.3125 4.88333 2.025 3.825 2.925 2.925C3.825 2.025 4.88333 1.3125 6.1 0.7875C7.31667 0.2625 8.61667 0 10 0C11.3833 0 12.6833 0.2625 13.9 0.7875C15.1167 1.3125 16.175 2.025 17.075 2.925C17.975 3.825 18.6875 4.88333 19.2125 6.1C19.7375 7.31667 20 8.61667 20 10C20 11.3833 19.7375 12.6833 19.2125 13.9C18.6875 15.1167 17.975 16.175 17.075 17.075C16.175 17.975 15.1167 18.6875 13.9 19.2125C12.6833 19.7375 11.3833 20 10 20ZM10 18C12.2333 18 14.125 17.225 15.675 15.675C17.225 14.125 18 12.2333 18 10C18 7.76667 17.225 5.875 15.675 4.325C14.125 2.775 12.2333 2 10 2C7.76667 2 5.875 2.775 4.325 4.325C2.775 5.875 2 7.76667 2 10C2 12.2333 2.775 14.125 4.325 15.675C5.875 17.225 7.76667 18 10 18Z" fill="currentColor"></path></svg>
                        </button>
                        <template #popper>
                            <div class="px-2 py-1 text-white">
                                <div>Average score: {{ topCharacter.totalScore.toFixed(1) }}</div>
                                <div>{{topCharacter.categoryName}} score: {{ topCharacter.scoreInCategory.toFixed(1) }}</div>
                            </div>
                        </template>
                    </VTooltip>

                </div>
                <p class="text-xs">{{ topCharacter.categoryName }} {{ topCharacter.scoreInCategory.toFixed(1) }}</p>
            </div>
        </div>
    </div>
</template>
<style>
.v-popper--theme-dropdown .v-popper__inner{
    border-color: #353535!important;
    background: #1B1B1B!important;
    
}
.v-popper--theme-dropdown .v-popper__arrow-outer  {
    border-color: #353535!important;
}

.v-popper--theme-dropdown .v-popper__arrow-inner  {
    border-color: #1B1B1B!important;
}

.v-popper--theme-dropdown .v-popper__outer {
    border-color: #353535!important;
}
</style>
