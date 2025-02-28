<script setup>
const props = defineProps({
    latestNews: Array
});
</script>

<template>
    <div class="lg:w-1/3 p-2 sm:p-4 lg:p-2">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-white text-lg">News</h2>
            <a href="https://thefusenews.com" target="_blank" class="text-[#F5841F] text-sm">See All</a>
        </div>
        <div class="flex flex-col space-y-4 lg:space-y-8">
            <!-- News Items -->
            <div v-for="(news, index) in latestNews" :key="index" class="flex items-start bg-[#1B1B1B] border border-[#353535] rounded-sm relative">
                <a :href="news.resource_href" target="_blank" class="w-32 h-32 bg-[#1087C9] hover:opacity-90 transition-all bg-center" :style="{ backgroundImage: `url(${news.thumbnail_image})` }"></a>
                <div class="ml-4 flex-1 pt-4 pr-2 ">
                    <a :href="news.resource_href" target="_blank" class="text-white text-sm mb-4 hover:text-gray-300">{{ news.title }}</a>
                </div>
                <div class="absolute right-[5px] bottom-[10px]">
                    <a :href="news.resource_href" target="_blank">
                        <!-- SVG arrow icon -->
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
