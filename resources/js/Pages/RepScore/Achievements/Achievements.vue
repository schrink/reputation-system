<script setup>
import {ref, computed, onMounted, onUnmounted, watch } from 'vue';
import {Head, usePage, Link, router} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import TableDesktop from './components/TableDesktop.vue'
import TableMobile from './components/TableMobile.vue';
import StreakRewardWidget from './components/StreakRewardWidget/StreakRewardWidget.vue';
import ReferralRewardWidget from './components/ReferralRewardWidget/ReferralRewardWidget.vue';

const page = usePage();

const DESKTOP_BREAKPOINT = 1190 // from here and above this point is desktop screen
const isDesktop = ref(window.innerWidth >= DESKTOP_BREAKPOINT)

function handleResize() {
  isDesktop.value = window.innerWidth >= DESKTOP_BREAKPOINT
}

const urlParams = new URLSearchParams(window.location.search);
/**
 * Show widgets only on first page (page not set or page = 1)
 */
const shouldShowWidgets = computed(() => {
  const currentUrlParams = new URLSearchParams(window.location.search);
  const pageParam = currentUrlParams.get('page');
  return !pageParam || pageParam === '1';
});

/**
 * OrderBy sort handling
 */
const initialOrderBy = urlParams.get('orderBy');
const orderBy = ref((initialOrderBy === 'asc' || initialOrderBy === 'desc') ? initialOrderBy : 'desc');

// When orderBy changes, re-navigate to the page with new orderBy get param
watch(orderBy, ()=>{
  router.get(window.location.pathname, { 
    ...Object.fromEntries(new URLSearchParams(window.location.search)), 
    page: 1,
    orderBy: orderBy.value
  }, { preserveState: true, replace: true })
});

/**
 * filter handling
 */
const initialFilterBy = urlParams.get('filter')
const acceptedFilterByValues = ['all','badge','nft','partner'];

const filterBy = ref(acceptedFilterByValues.includes(initialFilterBy) ? initialFilterBy : 'all')

const updateFilterByBadge = (badgeType) => {
  filterBy.value = badgeType;
}

watch(filterBy, ()=>{
  router.get(window.location.pathname, {
    ...Object.fromEntries(new URLSearchParams(window.location.search)),
    page: 1,
    filter: filterBy.value === 'all' ? null : filterBy.value
  }, { preserveState: true, replace: true })
})

onMounted(() => {
  window.addEventListener('resize', handleResize)
  handleResize()
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
})

</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>

        <h1 class="text-xl">Completed quests and earned badges</h1>

        <div v-if="shouldShowWidgets" class="grid grid-cols-3 gap-4 my-6">
          <StreakRewardWidget />
          <ReferralRewardWidget />
        </div>

        <!-- <h2 class="text-xl mt-10">Achievements</h2> -->

        <div class="flex flex-wrap justify-center sm:justify-start items-center">
            <transition name="page-fade" mode="out-in">
                <TableDesktop v-if="isDesktop" 
                  :completed_quests="page.props.pageData.completed_quests" 
                  :pagination_data="page.props.pageData.pagination_data"
                  :order-by="orderBy"
                  :filter-by="filterBy"
                  @update-order-by="(newOrderByValue)=> orderBy = newOrderByValue"
                  @update-filter-by="(newBadgeFilter) => updateFilterByBadge(newBadgeFilter)"
                  />
                  <TableMobile v-else 
                  :completed_quests="page.props.pageData.completed_quests" 
                  :pagination_data="page.props.pageData.pagination_data"
                  :order-by="orderBy"
                  :filter-by="filterBy"
                  @update-order-by="(newOrderByValue)=> orderBy = newOrderByValue"
                  @update-filter-by="(newBadgeFilter) => updateFilterByBadge(newBadgeFilter)"
                />
            </transition>
        </div>
        <!-- if there are no achievements have been made -->
        <div v-if="page.props.pageData.completed_quests.length <= 0" class="text-center flex flex-col justify-center h-full" style="margin-top: 20vh;">
            <div class="flex flex-col items-center">
                <svg width="116" height="134" viewBox="0 0 58 67" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.01543 16.3934C1.03878 15.3929 1.05212 14.9693 1.22221 14.5691C1.3792 14.2045 1.62449 13.8847 1.93594 13.6386C2.26945 13.3718 2.74305 13.2317 3.85699 12.9115C12.0381 10.5402 19.8657 6.6648 26.9729 2.01892C27.4399 1.71542 27.7767 1.4953 28.0535 1.35189C28.261 1.22481 28.4856 1.12821 28.7206 1.06506C29.0722 0.978313 29.4396 0.978313 29.7912 1.06506C30.0261 1.12821 30.2508 1.22481 30.4582 1.35189C30.735 1.50864 31.0719 1.72876 31.5388 2.01892C38.656 6.6648 46.4736 10.5402 54.6547 12.9115C55.7687 13.2451 56.2356 13.3718 56.5758 13.6386C56.8872 13.8847 57.1325 14.2045 57.2895 14.5691C57.4596 14.9693 57.473 15.3862 57.4963 16.3934C57.613 21.7097 57.1828 33.1259 52.2468 43.1614C46.1568 55.5382 35.2608 62.9189 30.9418 65.4803C30.5829 65.7327 30.1836 65.9222 29.7611 66.0406C29.4301 66.0985 29.0916 66.0985 28.7606 66.0406C28.3392 65.922 27.9411 65.7325 27.5833 65.4803C23.2476 62.9189 12.365 55.5382 6.27498 43.1614C1.33228 33.1259 0.898702 21.7097 1.01543 16.3934Z" fill="#353535" stroke="black" stroke-width="0.667032" stroke-linecap="round"/>
                    <path d="M3.86747 18.4073C3.86747 17.4068 3.89752 16.9866 4.06428 16.5863C4.22081 16.2215 4.46479 15.9007 4.77467 15.6525C5.10818 15.3857 5.58178 15.2423 6.69906 14.9121C13.8663 12.8009 20.7067 9.40909 26.9701 5.35354C27.4404 5.05004 27.7806 4.82992 28.0574 4.68651C28.2641 4.55876 28.489 4.46317 28.7244 4.40302C29.0733 4.31293 29.4394 4.31293 29.7883 4.40302C30.0238 4.46317 30.2487 4.55876 30.4554 4.68651C30.7355 4.84326 31.0724 5.06338 31.5426 5.35354C37.7994 9.40909 44.6498 12.8009 51.817 14.9121C52.931 15.2456 53.3979 15.3857 53.7414 15.6525C54.0504 15.9008 54.2933 16.2216 54.4485 16.5863C54.6186 16.9866 54.6286 17.4035 54.6452 18.4073C54.7286 23.31 54.2651 33.3388 49.9193 42.177C44.5297 53.1363 34.9445 59.7433 30.939 62.1413C30.5845 62.395 30.1883 62.5846 29.7683 62.7016C29.4375 62.7616 29.0986 62.7616 28.7678 62.7016C28.3467 62.5848 27.9494 62.3951 27.5938 62.1413C23.5916 59.7433 14.0064 53.1363 8.61344 42.177C4.24772 33.3388 3.78743 23.31 3.86747 18.4073Z" fill="#2B2B2B" stroke="black" stroke-width="0.667032" stroke-linecap="round"/>
                    <path d="M21.8375 22.5V19.8375H36.1625V22.5V22.8375H36.5H39.5C40.2348 22.8375 40.8554 23.0952 41.3801 23.6199C41.9048 24.1446 42.1625 24.7652 42.1625 25.5V27C42.1625 28.8173 41.5616 30.3934 40.3546 31.7438C39.1466 33.0953 37.653 33.8747 35.8598 34.0899L35.6593 34.114L35.5857 34.302C35.1573 35.3967 34.4871 36.304 33.5717 37.0292C32.6499 37.7595 31.6027 38.2566 30.4261 38.5207L30.1625 38.5799V38.85V43.5V43.8375H30.5H36.1625V46.1625H21.8375V43.8375H27.5H27.8375V43.5V38.85V38.5799L27.5739 38.5207C26.3973 38.2566 25.3501 37.7595 24.4283 37.0292C23.5129 36.304 22.8427 35.3967 22.4143 34.302L22.3407 34.114L22.1402 34.0899C20.347 33.8747 18.8534 33.0953 17.6454 31.7438C16.4384 30.3934 15.8375 28.8173 15.8375 27V25.5C15.8375 24.7652 16.0952 24.1446 16.6199 23.6199C17.1446 23.0952 17.7652 22.8375 18.5 22.8375H21.5H21.8375V22.5ZM21.3854 31.5174L21.8375 31.6807V31.2V25.5V25.1625H21.5H18.5H18.1625V25.5V27C18.1625 28.0201 18.4594 28.9456 19.0513 29.7662C19.6418 30.5848 20.4227 31.1698 21.3854 31.5174ZM33.8375 22.5V22.1625H33.5H24.5H24.1625V22.5V31.5C24.1625 32.8385 24.6348 33.9871 25.5739 34.9261C26.5129 35.8652 27.6615 36.3375 29 36.3375C30.3385 36.3375 31.4871 35.8652 32.4261 34.9261C33.3652 33.9871 33.8375 32.8385 33.8375 31.5V22.5ZM36.1625 31.2V31.6807L36.6146 31.5174C37.5773 31.1698 38.3582 30.5848 38.9487 29.7662C39.5407 28.9456 39.8375 28.0201 39.8375 27V25.5V25.1625H39.5H36.5H36.1625V25.5V31.2Z" fill="#A1B3A0" stroke="#161616" stroke-width="0.675"/>
                </svg>
            </div>
            
            <h3 class="text-[20px]">No Achievements</h3>
            <p class="mt-3 mx-auto max-w-[313px]" v-if="page.props.auth.user.id == page.props.user.id">Start completing quests to earn your first badge and unlock exciting rewards!</p>
            <Link href="/quests" class="mx-auto mt-6 inline-block border border-[#F25041] hover:bg-[#F25041] transition rounded-sm w-full max-w-[330px] text-[15px] p-3" v-if="page.props.auth.user.id == page.props.user.id">Explore Quests</Link>
        </div>

    </rep-score-layout-full-menu>
</template>
<style scoped>
body {
  margin: 0;
}
.page-fade-enter-active {
  transition: opacity 0.4s cubic-bezier(.4,0,.2,1), transform 0.6s cubic-bezier(.4,0,.2,1);
}
.page-fade-leave-active {
  transition: opacity 0.3s cubic-bezier(.4,0,.2,1), transform 0.3s cubic-bezier(.4,0,.2,1);
}
.page-fade-enter-from {
  opacity: 0;
  /* transform: scale(0.992); */
  transform: translateY(5px);
}
.page-fade-enter-to {
  opacity: 1;
  /* transform: scale(1); */
  transform: translateY(0);
}
.page-fade-leave-from {
  opacity: 1;
  /* transform: scale(1); */
  transform: translateY(0);
}
.page-fade-leave-to {
  opacity: 0;
  /* transform: scale(0.992); */
  /* transform: translateY(10px); */
}
</style>