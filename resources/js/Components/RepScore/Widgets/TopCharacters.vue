<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import {Link} from '@inertiajs/vue3';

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
                <Avatar :category-id="topCharacter.categoryId" :score="topCharacter.scoreInCategory" :size="146" class="mb-4"/>
                </Link>

                <div class="w-8 h-8 top-[225px] left-1/2 transform -translate-x-1/2 rounded-full flex justify-center items-center absolute bg-[#F5841F] text-black font-mono">
                    {{ ind + 1 }}
                </div>

                <h2 class="text-xl mt-6">{{ topCharacter.afns }}.apex</h2>
                <p class="text-3xl font-bold">{{ topCharacter.totalScore.toFixed(1) }}</p>
                <p class="text-xs">{{ topCharacter.categoryName }} {{ topCharacter.scoreInCategory.toFixed(1) }}</p>
            </div>
        </div>
    </div>
</template>
