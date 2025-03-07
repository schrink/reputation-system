<script setup>
import {ref, onMounted, onBeforeUnmount} from 'vue';
import NotificationItem from './NotificationItem.vue';
import {formatDistanceToNow} from 'date-fns'

const formatTimePassed = (date) => {
    return formatDistanceToNow(new Date(date), {addSuffix: true})
}

const emit = defineEmits();
const isOpen = ref(false);
const closeNotificationBar = () => {
    isOpen.value = false;
    setTimeout(() => {
        emit('closeNotificationBar');
    }, 200);
}

const props = defineProps({
    notifications: {
        type: Array,
        required: true
    },
    allLoaded: {
        type: Boolean,
        required: true
    }
})

const readNotificationsVisible = ref(true) // true:show read and unread notifications. false:show only unread notifications.
const setReadNotificationsVisible = (value) => readNotificationsVisible.value = value;

const fetchMoreNofitications = () => {
    emit('fetchMoreNofitications')
}

const handleClickOutside = () => {
    closeNotificationBar()
};

const isMoreMenuOpen = ref(false); // determines visibility of small box that allows us to mark all notifications as read

const handleClickInside = (event) => {
    event.stopPropagation(); // to not trigger the listener which would close the notification box
    isMoreMenuOpen.value = false
}

const setIsMoreMenuOpen = (event, value) => {
    event.stopPropagation() // to not trigger the handleClickInside listener above, which would automatically close the box
    isMoreMenuOpen.value = value
}

const markAllNotificationsAsRead = () => {
    // isMoreMenuOpen.value = false // not necessary, closes automatically with the handleClickInside method
    emit('markAllNotificationsAsRead')
}

onMounted(() => {
    isOpen.value = true;

    setTimeout(() => {
        document.addEventListener('click', handleClickOutside)
    }, 1) // TODO AF - best solution to not trigger this right away
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>


<template>
    <Transition name="slide">
        <div
            v-if="isOpen"
            @click="handleClickInside"
            class="notifications-container w-full md:max-w-[480px] fixed z-[9999999] top-0 right-0 bg-[#1B1B1B] px-6 py-8 text-white h-screen overflow-auto">
            <div class="flex justify-between items-center">
                <h2 class="text-[20px]">Notifications</h2>
                <button @click="closeNotificationBar" class="w-[26px] h-[26px] flex items-center cursor-pointer">
                    <svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle opacity="0.69" cx="13" cy="13" r="12" fill="#262626" stroke="#A1B3A0"
                                stroke-opacity="0.3"/>
                        <path
                            d="M9.8 17L9 16.2L12.2 13L9 9.8L9.8 9L13 12.2L16.2 9L17 9.8L13.8 13L17 16.2L16.2 17L13 13.8L9.8 17Z"
                            fill="white"/>
                    </svg>
                </button>
            </div>

            <div class="mt-4 flex items-center justify-between relative">
                <!-- <div class="flex space-x-1">
                    <button @click="setReadNotificationsVisible(true)"
                            :class="{'p-[4px] px-[10px] text-[14px] font-medium rounded-lg': true, 'bg-[#F2504166]': readNotificationsVisible }">
                        All
                    </button>
                    <button @click="setReadNotificationsVisible(false)"
                            :class="{'p-[4px] px-[10px] text-[14px] font-medium rounded-lg': true, 'bg-[#F2504166]': !readNotificationsVisible }">
                        Unread
                    </button>
                </div> -->

                
                <!-- TODO AF - re-add this when mark all button is returned -->
                <!-- <div>
                    <button @click="(event)=> setIsMoreMenuOpen(event,!isMoreMenuOpen)">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M12 20C11.45 20 10.9792 19.8042 10.5875 19.4125C10.1958 19.0208 10 18.55 10 18C10 17.45 10.1958 16.9792 10.5875 16.5875C10.9792 16.1958 11.45 16 12 16C12.55 16 13.0208 16.1958 13.4125 16.5875C13.8042 16.9792 14 17.45 14 18C14 18.55 13.8042 19.0208 13.4125 19.4125C13.0208 19.8042 12.55 20 12 20ZM12 14C11.45 14 10.9792 13.8042 10.5875 13.4125C10.1958 13.0208 10 12.55 10 12C10 11.45 10.1958 10.9792 10.5875 10.5875C10.9792 10.1958 11.45 10 12 10C12.55 10 13.0208 10.1958 13.4125 10.5875C13.8042 10.9792 14 11.45 14 12C14 12.55 13.8042 13.0208 13.4125 13.4125C13.0208 13.8042 12.55 14 12 14ZM12 8C11.45 8 10.9792 7.80417 10.5875 7.4125C10.1958 7.02083 10 6.55 10 6C10 5.45 10.1958 4.97917 10.5875 4.5875C10.9792 4.19583 11.45 4 12 4C12.55 4 13.0208 4.19583 13.4125 4.5875C13.8042 4.97917 14 5.45 14 6C14 6.55 13.8042 7.02083 13.4125 7.4125C13.0208 7.80417 12.55 8 12 8Z"
                                fill="#A1B3A0"/>
                        </svg>
                    </button>
                </div>

                <div v-if="isMoreMenuOpen"
                     class="absolute left-0 right-0 bg-[#262626] top-[40px] p-3 border border-[#A1B3A0] rounded-md">
                    <button @click="markAllNotificationsAsRead" class="flex items-center space-x-2 w-full">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M7.06683 11.0666L11.7668 6.36658L10.8335 5.43325L7.06683 9.19992L5.16683 7.29992L4.2335 8.23325L7.06683 11.0666ZM8.00016 14.6666C7.07794 14.6666 6.21127 14.4916 5.40016 14.1416C4.58905 13.7916 3.8835 13.3166 3.2835 12.7166C2.6835 12.1166 2.2085 11.411 1.8585 10.5999C1.5085 9.78881 1.3335 8.92214 1.3335 7.99992C1.3335 7.0777 1.5085 6.21103 1.8585 5.39992C2.2085 4.58881 2.6835 3.88325 3.2835 3.28325C3.8835 2.68325 4.58905 2.20825 5.40016 1.85825C6.21127 1.50825 7.07794 1.33325 8.00016 1.33325C8.92238 1.33325 9.78905 1.50825 10.6002 1.85825C11.4113 2.20825 12.1168 2.68325 12.7168 3.28325C13.3168 3.88325 13.7918 4.58881 14.1418 5.39992C14.4918 6.21103 14.6668 7.0777 14.6668 7.99992C14.6668 8.92214 14.4918 9.78881 14.1418 10.5999C13.7918 11.411 13.3168 12.1166 12.7168 12.7166C12.1168 13.3166 11.4113 13.7916 10.6002 14.1416C9.78905 14.4916 8.92238 14.6666 8.00016 14.6666Z"
                                fill="#A1B3A0"/>
                        </svg>
                        <span>Mark all as read</span>
                    </button>
                </div> -->

            </div>

            <!-- notifications container -->
            <div class="mt-3">
                <div v-if="notifications.find(n => n.read_at === null)"
                     class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                    <span>New</span>
                    <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
                </div>

                <div class="space-y-4 mt-2">

                    <NotificationItem v-for="notification in notifications.filter(n => n.read_at === null)"
                                      :key="notification.id"
                                      :title="notification.data.title" :message="notification.data.message"
                                      :imageSrc="notification.data.imageSrc"
                                      :timePassed="formatTimePassed(notification.created_at)"
                                      :ctaText="notification.data.ctaText"
                                      :ctaUrl="notification.data.ctaUrl"
                                      :unread="notification.read_at === null"
                                      :categoryId="notification.data.categoryId" :score="notification.data.score"
                                      :displayType="notification.data.displayType"
                                      :imageType="notification.data.imageType"
                                      :imageUrl="notification.data.imageUrl"
                    />
                </div>
            </div>

            <!-- Read Notifications -->
            <div v-if="readNotificationsVisible" class="mt-3">
                <div v-if="notifications.find(n => n.read_at === null)" class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                    <span>Earlier</span>
                    <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
                </div>

                <div class="space-y-4 mt-2">
                    <NotificationItem v-for="notification in notifications.filter(n => n.read_at)"
                                      :key="notification.id"
                                      :title="notification.data.title" :message="notification.data.message"
                                      :imageSrc="notification.data.imageSrc"
                                      :timePassed="formatTimePassed(notification.created_at)"
                                      :ctaText="notification.data.ctaText"
                                      :ctaUrl="notification.data.ctaUrl"
                                      :unread="notification.read_at === null"
                                      :categoryId="notification.data.categoryId" :score="notification.data.score"
                                      :displayType="notification.data.displayType"
                                      :imageType="notification.data.imageType"
                                      :imageUrl="notification.data.imageUrl"
                    />
                </div>
            </div>

            <button v-if="!allLoaded" @click="fetchMoreNofitications"
                    class="border border-[#F25041] rounded-s block w-full py-2 mt-4 font-medium text-[14px] hover:bg-[#F25041]">
                See Previous Notifications
            </button>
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
