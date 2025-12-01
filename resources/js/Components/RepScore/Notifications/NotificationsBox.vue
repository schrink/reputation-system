<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import NotificationItem from './components/NotificationItem.vue';
import { formatDistanceToNow } from 'date-fns';
import NotificationSpinner from './components/NotificationSpinner.vue';
import { useThrottleFn } from '@vueuse/core'

const formatTimePassed = (date) => {
    return formatDistanceToNow(new Date(date), { addSuffix: true });
};

const emit = defineEmits();
const isOpen = ref(false);
const touchStartX = ref(0);
const touchEndX = ref(0);
const rightX = ref(0) 

const closeNotificationBar = () => {
    isOpen.value = false;
    setTimeout(() => {
        emit('closeNotificationBar');
    }, 200);
};

const props = defineProps({
    notifications: {
        type: Array,
        required: true,
    },
    allLoaded: {
        type: Boolean,
        required: true,
    },
});

const fetchMoreNofitications = () => {
    emit('fetchMoreNofitications');
};

const handleClickOutside = () => {
    closeNotificationBar();
};

const handleClickInside = (event) => {
    event.stopPropagation(); // to not trigger the listener which would close the notification box
};

const handleTouchStart = (event) => {
    touchStartX.value = event.changedTouches[0].clientX;
};

const handleTouchMove = (event) => {
    const newRightXvalue = event.changedTouches[0].clientX - touchStartX.value
    rightX.value = newRightXvalue > 0 ? `-${newRightXvalue}px` : 0
};

const handleTouchEnd = (event) => {
    touchEndX.value = event.changedTouches[0].clientX;
    handleSwipe();
};

const handleSwipe = () => {
    if (touchEndX.value - touchStartX.value > 50) {
        // Swipe left detected
        closeNotificationBar();
    } else {
        rightX.value = 0
    }
};

// reference to the notification container 
const notificationContainerEl = ref(null)

/** Called when a user scrolls the notification box.
 * Fetches more notifications when the user scrolls near the bottom
 */
const checkScroll = () => {
    const container = notificationContainerEl.value;
    const isNearBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 80;

    if (isNearBottom) {
        fetchMoreNofitications()
    }
}

// to throttle the scroll event
const throttleCheckScroll = useThrottleFn(checkScroll, 200)

onMounted(() => {
    isOpen.value = true;

    setTimeout(() => {
        document.addEventListener('click', handleClickOutside);
    }, 1); // TODO AF - best solution to not trigger this right away
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
// @todo - add preferredGender to notifications
</script>

<template>
    <Transition name="slide">
        <!--  DO NOT REMOVE CLASSES: pb-[100px] lg:pb-8 - its compensation for space covered by the fixed bottom navigation bar -->
        <div ref="notificationContainerEl" v-if="isOpen" @click="handleClickInside" @touchstart="handleTouchStart"
            @touchmove="handleTouchMove" @touchend="handleTouchEnd" @scroll="throttleCheckScroll" @scrollend="checkScroll"
            class="notifications-container w-full md:max-w-[480px] border-l border-[#353535] fixed z-[9999999] top-0 bg-[#1B1B1B] px-6 py-8 text-white h-screen overflow-auto pb-[100px] lg:pb-8"
            :style="`right:${rightX}`">
            <div class="flex justify-between items-center">
                <h2 class="text-[20px]">Notifications</h2>
                <button @click="closeNotificationBar" class="w-[26px] h-[26px] flex items-center cursor-pointer">
                    <svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle opacity="0.69" cx="13" cy="13" r="12" fill="#262626" stroke="#A1B3A0"
                            stroke-opacity="0.3" />
                        <path
                            d="M9.8 17L9 16.2L12.2 13L9 9.8L9.8 9L13 12.2L16.2 9L17 9.8L13.8 13L17 16.2L16.2 17L13 13.8L9.8 17Z"
                            fill="white" />
                    </svg>
                </button>
            </div>

            <!-- unread container -->
            <div class="mt-3">
                <div v-if="notifications.find(n => n.read_at === null)"
                    class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                    <span>New</span>
                    <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
                </div>

                <div class="space-y-4 mt-2">
                    <NotificationItem v-for="notification in notifications.filter(n => n.read_at === null)"
                        :key="notification.id" :title="notification.data.title" :message="notification.data.message"
                        :imageSrc="notification.data.imageSrc" :timePassed="formatTimePassed(notification.created_at)"
                        :ctaText="notification.data.ctaText" :ctaUrl="notification.data.ctaUrl"
                        :unread="notification.read_at === null" :categoryId="notification.data.categoryId"
                        :score="notification.data.score" :displayType="notification.data.displayType"
                        :imageType="notification.data.imageType" :imageUrl="notification.data.imageUrl" />
                </div>
            </div>

            <!-- Read Notifications -->
            <div class="mt-3">
                <div v-if="notifications.find(n => n.read_at === null)"
                    class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                    <span>Earlier</span>
                    <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
                </div>

                <div class="space-y-4 mt-2">
                    <NotificationItem v-for="notification in notifications.filter(n => n.read_at)"
                        :key="notification.id" :title="notification.data.title" :message="notification.data.message"
                        :imageSrc="notification.data.imageSrc" :timePassed="formatTimePassed(notification.created_at)"
                        :ctaText="notification.data.ctaText" :ctaUrl="notification.data.ctaUrl"
                        :unread="notification.read_at === null" :categoryId="notification.data.categoryId"
                        :score="notification.data.score" :displayType="notification.data.displayType"
                        :imageType="notification.data.imageType" :imageUrl="notification.data.imageUrl" />
                </div>
            </div>

            <!-- <button v-if="!allLoaded" @click="fetchMoreNofitications"
                class="border border-[#F25041] rounded-s block w-full py-2 mt-4 font-medium text-[14px] hover:bg-[#F25041]">
                See Previous Notifications
            </button> -->

            <!-- notification progress spinner -->
            <div v-if="!allLoaded" class="flex justify-center mt-4">
                <div class="animate-repsys-loader">
                    <NotificationSpinner />
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
/* Slide-in animation */
.slide-enter-active,
.slide-leave-active {
    transition: transform 0.2s ease-out, opacity 0.2s ease-in-out;
}

.slide-enter-from {
    transform: translateX(100%);
    opacity: 0;
}

.slide-leave-to {
    transform: translateX(100%);
    opacity: 0;
}

.notification[data-unread="true"] {
    box-sizing: content-box;
    border: 1px solid #F25041;
}

.notification:not([data-unread="true"]) {
    box-sizing: content-box;
    border: 1px solid #A1B3A04D;
}

.notification:not([data-unread="true"]) .notification-date-circle {
    display: none;
}
</style>
