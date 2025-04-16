<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const page = usePage();
// console.log(reputationScoreCategory.value.color)
// @todo - implement this for color of the links

// Condition for determining which page is currently active
const isDashboardPageActive = page.url.startsWith('/dashboard')
const isProfilePageActive = (/^\/profile(?:\?.*)?$/).test(page.url)
const isQuestsPageActive = page.url.startsWith('/quests')
const isHallOfFamePageActive = page.url.startsWith('/hall-of-fame')


const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] -1 ]);

// setting css variable to be used for bottom mobile navigation on this page
document.documentElement.style.setProperty('--bottom-nav-item-active-color', reputationScoreCategory.value.color);

// watching if value changes (user changes role in settings) to update the color
watch(reputationScoreCategory, () => {
    document.documentElement.style.setProperty('--bottom-nav-item-active-color', reputationScoreCategory.value.color);
});

</script>

<template>
    <div class="fixed inset-x-0 bottom-0 bg-[#1b1b1b] border-t border-[#353535] shadow-lg pb-safe z-[999]">
        <!--  padding left set to zero for spacing purposes-->
        <div class="flex justify-around py-4 text-[#757575]">

            <Link :href="route('rep.dashboard')"
                class="mobileNavLinkItem flex flex-col flex-1 items-center transition duration-150 ease-in-out"
                :class="isDashboardPageActive && 'activeLink'"
            >
                <!-- active -->
                <svg v-if="isDashboardPageActive" width="28" height="28" viewBox="0 0 29 28" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4.79167 24.5V10.5L14.125 3.5L23.4583 10.5V24.5H16.4583V16.3333H11.7917V24.5H4.79167Z" />
                </svg>
                
                <!-- inactive -->
                <svg v-else width="28" height="28" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 19H9V13H15V19H18V10L12 5.5L6 10V19ZM4 21V9L12 3L20 9V21H13V15H11V21H4Z"/>
                </svg>

                <span class="text-xs hidden sm:block">Home</span>
            </Link>


            <Link :href="route('rep.profile')"
                class="mobileNavLinkItem flex flex-col flex-1 items-center transition duration-150 ease-in-out"
                :class="isProfilePageActive && 'activeLink'"
            >
                <!-- active -->
                <svg v-if="isProfilePageActive" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 12C10.9 12 9.95833 11.6083 9.175 10.825C8.39167 10.0417 8 9.1 8 8C8 6.9 8.39167 5.95833 9.175 5.175C9.95833 4.39167 10.9 4 12 4C13.1 4 14.0417 4.39167 14.825 5.175C15.6083 5.95833 16 6.9 16 8C16 9.1 15.6083 10.0417 14.825 10.825C14.0417 11.6083 13.1 12 12 12ZM4 20V17.2C4 16.6333 4.14583 16.1125 4.4375 15.6375C4.72917 15.1625 5.11667 14.8 5.6 14.55C6.63333 14.0333 7.68333 13.6458 8.75 13.3875C9.81667 13.1292 10.9 13 12 13C13.1 13 14.1833 13.1292 15.25 13.3875C16.3167 13.6458 17.3667 14.0333 18.4 14.55C18.8833 14.8 19.2708 15.1625 19.5625 15.6375C19.8542 16.1125 20 16.6333 20 17.2V20H4Z"/>
                </svg>

                <!-- inactive -->
                <svg v-else width="29" height="28" viewBox="0 0 29 28" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M14.375 14C13.0917 14 11.9931 13.543 11.0792 12.6291C10.1653 11.7152 9.70835 10.6166 9.70835 9.33329C9.70835 8.04996 10.1653 6.95135 11.0792 6.03746C11.9931 5.12357 13.0917 4.66663 14.375 4.66663C15.6584 4.66663 16.757 5.12357 17.6709 6.03746C18.5847 6.95135 19.0417 8.04996 19.0417 9.33329C19.0417 10.6166 18.5847 11.7152 17.6709 12.6291C16.757 13.543 15.6584 14 14.375 14ZM5.04169 23.3333V20.0666C5.04169 19.4055 5.21183 18.7979 5.5521 18.2437C5.89238 17.6895 6.34446 17.2666 6.90835 16.975C8.11391 16.3722 9.33891 15.9201 10.5834 15.6187C11.8278 15.3173 13.0917 15.1666 14.375 15.1666C15.6584 15.1666 16.9222 15.3173 18.1667 15.6187C19.4111 15.9201 20.6361 16.3722 21.8417 16.975C22.4056 17.2666 22.8577 17.6895 23.1979 18.2437C23.5382 18.7979 23.7084 19.4055 23.7084 20.0666V23.3333H5.04169ZM7.37502 21H21.375V20.0666C21.375 19.8527 21.3215 19.6583 21.2146 19.4833C21.1077 19.3083 20.9667 19.1722 20.7917 19.075C19.7417 18.55 18.682 18.1562 17.6125 17.8937C16.5431 17.6312 15.4639 17.5 14.375 17.5C13.2861 17.5 12.207 17.6312 11.1375 17.8937C10.0681 18.1562 9.00835 18.55 7.95835 19.075C7.78335 19.1722 7.64238 19.3083 7.53544 19.4833C7.42849 19.6583 7.37502 19.8527 7.37502 20.0666V21ZM14.375 11.6666C15.0167 11.6666 15.566 11.4382 16.0229 10.9812C16.4799 10.5243 16.7084 9.97496 16.7084 9.33329C16.7084 8.69163 16.4799 8.14232 16.0229 7.68538C15.566 7.22843 15.0167 6.99996 14.375 6.99996C13.7334 6.99996 13.184 7.22843 12.7271 7.68538C12.2702 8.14232 12.0417 8.69163 12.0417 9.33329C12.0417 9.97496 12.2702 10.5243 12.7271 10.9812C13.184 11.4382 13.7334 11.6666 14.375 11.6666Z" />
                </svg>


                <span class="text-xs hidden sm:block">Profile</span>
            </Link>


            <Link :href="route('rep.quests-all')"
                class="mobileNavLinkItem flex flex-col flex-1 items-center transition duration-150 ease-in-out"
                :class="isQuestsPageActive && 'activeLink'"
            >   
                <!-- active -->                
                <svg v-if="isQuestsPageActive" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4 21C3.45 21 2.97917 20.8042 2.5875 20.4125C2.19583 20.0208 2 19.55 2 19V5C2 4.45 2.19583 3.97917 2.5875 3.5875C2.97917 3.19583 3.45 3 4 3H20C20.55 3 21.0208 3.19583 21.4125 3.5875C21.8042 3.97917 22 4.45 22 5V19C22 19.55 21.8042 20.0208 21.4125 20.4125C21.0208 20.8042 20.55 21 20 21H4ZM5 17H10V15H5V17ZM14.55 15L19.5 10.05L18.075 8.625L14.55 12.175L13.125 10.75L11.725 12.175L14.55 15ZM5 13H10V11H5V13ZM5 9H10V7H5V9Z"/>
                </svg>

                <!-- inactive -->
                <svg v-else width="29" height="28"  viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4 21C3.45 21 2.97917 20.8042 2.5875 20.4125C2.19583 20.0208 2 19.55 2 19V5C2 4.45 2.19583 3.97917 2.5875 3.5875C2.97917 3.19583 3.45 3 4 3H20C20.55 3 21.0208 3.19583 21.4125 3.5875C21.8042 3.97917 22 4.45 22 5V19C22 19.55 21.8042 20.0208 21.4125 20.4125C21.0208 20.8042 20.55 21 20 21H4ZM4 19H20V5H4V19ZM5 17H10V15H5V17ZM14.55 15L19.5 10.05L18.075 8.625L14.55 12.175L13.125 10.75L11.725 12.175L14.55 15ZM5 13H10V11H5V13ZM5 9H10V7H5V9Z"/>
                </svg>

                <span class="text-xs hidden sm:block">Quests</span>
            </Link>


            <Link :href="route('rep.leaderboard')"
                class="mobileNavLinkItem flex flex-col flex-1 items-center transition duration-150 ease-in-out"
                :class="isHallOfFamePageActive && 'activeLink'"
            >
                <!-- active -->
                <svg v-if="isHallOfFamePageActive" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 21V19H11V15.9C10.1833 15.7167 9.45417 15.3708 8.8125 14.8625C8.17083 14.3542 7.7 13.7167 7.4 12.95C6.15 12.8 5.10417 12.2542 4.2625 11.3125C3.42083 10.3708 3 9.26667 3 8V7C3 6.45 3.19583 5.97917 3.5875 5.5875C3.97917 5.19583 4.45 5 5 5H7V3H17V5H19C19.55 5 20.0208 5.19583 20.4125 5.5875C20.8042 5.97917 21 6.45 21 7V8C21 9.26667 20.5792 10.3708 19.7375 11.3125C18.8958 12.2542 17.85 12.8 16.6 12.95C16.3 13.7167 15.8292 14.3542 15.1875 14.8625C14.5458 15.3708 13.8167 15.7167 13 15.9V19H17V21H7ZM7 10.8V7H5V8C5 8.63333 5.18333 9.20417 5.55 9.7125C5.91667 10.2208 6.4 10.5833 7 10.8ZM17 10.8C17.6 10.5833 18.0833 10.2208 18.45 9.7125C18.8167 9.20417 19 8.63333 19 8V7H17V10.8Z" fill="currentColor"/>
                </svg>


                <!-- inactive -->
                <svg v-else width="29" height="28" viewBox="0 0 29 28" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path
                    d="M9.04167 24.5V22.1667H13.7083V18.55C12.7556 18.3361 11.9049 17.9326 11.1562 17.3396C10.4076 16.7465 9.85833 16.0028 9.50833 15.1083C8.05 14.9333 6.82986 14.2965 5.84792 13.1979C4.86597 12.0993 4.375 10.8111 4.375 9.33333V8.16667C4.375 7.525 4.60347 6.97569 5.06042 6.51875C5.51736 6.06181 6.06667 5.83333 6.70833 5.83333H9.04167V3.5H20.7083V5.83333H23.0417C23.6833 5.83333 24.2326 6.06181 24.6896 6.51875C25.1465 6.97569 25.375 7.525 25.375 8.16667V9.33333C25.375 10.8111 24.884 12.0993 23.9021 13.1979C22.9201 14.2965 21.7 14.9333 20.2417 15.1083C19.8917 16.0028 19.3424 16.7465 18.5938 17.3396C17.8451 17.9326 16.9944 18.3361 16.0417 18.55V22.1667H20.7083V24.5H9.04167ZM9.04167 12.6V8.16667H6.70833V9.33333C6.70833 10.0722 6.92222 10.7382 7.35 11.3313C7.77778 11.9243 8.34167 12.3472 9.04167 12.6ZM14.875 16.3333C15.8472 16.3333 16.6736 15.9931 17.3542 15.3125C18.0347 14.6319 18.375 13.8056 18.375 12.8333V5.83333H11.375V12.8333C11.375 13.8056 11.7153 14.6319 12.3958 15.3125C13.0764 15.9931 13.9028 16.3333 14.875 16.3333ZM20.7083 12.6C21.4083 12.3472 21.9722 11.9243 22.4 11.3313C22.8278 10.7382 23.0417 10.0722 23.0417 9.33333V8.16667H20.7083V12.6Z" />
                </svg>

                <span class="text-xs hidden sm:block">Hall of Fame</span>
            </Link>
        </div>
    </div>
</template>
<style scoped>
.mobileNavLinkItem.activeLink {
    color: var(--bottom-nav-item-active-color)!important;
}

.mobileNavLinkItem:hover {
    color: var(--bottom-nav-item-active-color)!important;
    opacity: 70%;
}
</style>