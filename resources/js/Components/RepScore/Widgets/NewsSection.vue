<script setup>
import { onMounted, watch, ref, onBeforeUnmount } from 'vue';
import useDimension from '@/Composables/useDimension';

const { width } = useDimension()


const props = defineProps({
    latestNews: Array
});

const swiperRef = ref(null)

watch(width, (newWidth) => {
    if(newWidth < 1024 && swiperRef.value && !swiperRef.value.isInitialized){
        initializeNewsSwiper()
    }
});

const initializeNewsSwiper = () =>{
    swiperRef.value.initialize();
    swiperRef.value.isInitialized = true // prevent from reinititialization
}

onMounted(()=>{
    swiperRef.value = document.querySelector('#news-swiper-container');
    
    // swiper parameters
    const swiperParams = {
        slidesPerView: 1.1,
        spaceBetween:20,
        breakpoints: {
            580: {
                slidesPerView: 1.2,
                spaceBetween:20
            },
            750: {
                slidesPerView: 2.2,
                spaceBetween:20
            },
            1024: {
                slidesPerView: 3,
                spaceBetween:20
            },
        },
        pagination:true,
        injectStyles:[`.swiper-pagination-bullet {background-color:rgb(79,78,78)}`]
    };
    Object.assign(swiperRef.value, swiperParams);
    
    if(width.value < 1024){
        initializeNewsSwiper()
    }
})

onBeforeUnmount(()=>{
    if(swiperRef.value && swiperRef.value.isInitialized){
        swiperRef.value.swiper.destroy()
        swiperRef.value.isInitialized = false
        swiperRef.value = null
    }
})
</script>

<template>
    <!-- box for news -->
    <div class="hidden lg:block col-span-4 border-[#353535] border rounded-md p-4 sm:p-6 bg-[#1B1B1B]">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-white text-lg">News</h2>
            <a href="https://thefusenews.com" target="_blank" class="text-sm see-all-link">See All</a>
        </div>
        <div class="space-y-4 lg:space-y-5">
            <!-- News Items -->
            <div v-for="(news, index) in latestNews" :key="index" class="flex items-start bg-[#1B1B1B] rounded-sm relative">
                <a :href="news.resource_href" target="_blank" class="w-[136px] h-[77px] bg-[#1087C9] hover:opacity-90 transition-all bg-center border border-[#353535] rounded-sm overflow-hidden">
                    <img :src="news.thumbnail_image" :alt="news.title" class="w-full h-full object-cover">
                </a>
                <div class="ml-4 flex-1">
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

    <!-- swiper for news -->
    <div class="lg:hidden block col-span-12">
        <h2 class="text-white text-lg font-bold px-4 sm:px-6 lg:px-8">News</h2>
        <swiper-container init="false" class="mt-6" id="news-swiper-container">
            <swiper-slide v-for="(news, index) in latestNews" :key="index" class="swiper-slide first:pl-4 sm:first:pl-6 lg:first:pl-0 last:pr-4 sm:last:pr-6 lg:last:pr-0 pb-10" style="height: auto;">
                <a href="#" target="_blank" class="inline-block w-full h-full bg-[#1B1B1B] border border-[#353535] rounded-sm hover:text-gray-300">
                    <div>
                        <img loading="lazy" class="w-full h-[250px] object-cover" :src="`${news.thumbnail_image}&width=470`" :alt="news.title">
                    </div>
                    <h4 class="p-6">{{ news.title }}</h4>
                </a>
            </swiper-slide>
        </swiper-container>
    </div>

</template>
<style scoped>
.see-all-link {
    color:var(--nav-link-btn-color);
}

.see-all-link:hover{
    filter: brightness(120%);
}
</style>