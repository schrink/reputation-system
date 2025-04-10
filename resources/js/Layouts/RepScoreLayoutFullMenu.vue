<script setup>
import {ref, onMounted, inject, onUnmounted, computed} from 'vue';
import {Head, Link, usePage, router} from '@inertiajs/vue3';
import Wallet from "@/Components/Wallet.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import RepNavLink from "@/Components/RepNavLink.vue";
import NotificationOpenButton from '@/Components/RepScore/Buttons/NotificationOpenButton.vue';
import NotificationsBox from '@/Components/RepScore/Notifications/NotificationsBox.vue';
import {toast} from 'vue3-toastify';
import NotificationItem from "@/Components/RepScore/Notifications/components/NotificationItem.vue";
import axios from 'axios';

const page = usePage();

/* if passed to repScoreLayoutFullMenu.vue and set to true
the padding set around the container will be removed.
From there the developer should add padding manually to all child elements found in <slot/> of this component, as necessary. */
const {removeContainerPadding} = defineProps({
    removeContainerPadding: {
        type: Boolean,
        required: false
    },
})

const showingNavigationDropdown = ref(false);

const isModalOpen = ref(false);
const hasOverlay = ref(true);
const hasClose = ref(true);

const openModal = (overlay = true, close = true) => {
    isModalOpen.value = true;
    hasOverlay.value = overlay;
    hasClose.value = close;
};

const closeModal = () => {
    isModalOpen.value = false;
};

const isNotificationBarOpen = ref(false)
const openNotificationBar = () => {
    refreshNotifications();
    isNotificationBarOpen.value = true;
}

// emit from NotificationsBox.vue
const closeNotificationBar = () => {
    isNotificationBarOpen.value = false;
    markAllNotificationsAsRead()
}
const notificationArray = ref(page.props.notifications);


// If one notification is unread, returns true. Otherwise, false.
const hasUnreadNotifications = computed(() => {
    return notificationArray.value.some(notification => notification.read_at === null);
});

const currentPage = ref(1);
const perPage = 4;
const loading = ref(false);
const allLoaded = ref(false);
const refreshNotifications = async (page = 1) => {
    if (loading.value || allLoaded.value) return;

    loading.value = true;
    try {
        const response = await axios.get('/api/notifications', {
            params: { page, per_page: perPage },
        });

        if (response.data.data.length > 0) {
            // Filter out notifications already present in the array
            const newNotifications = response.data.data.filter(newNotif =>
                !notificationArray.value.some(existingNotif => existingNotif.id === newNotif.id)
            );

            notificationArray.value.push(...newNotifications);
            currentPage.value = page;
        } else {
            allLoaded.value = true; // No more notifications to load
        }
    } catch (error) {
        console.error('Failed to fetch notifications', error);
    } finally {
        loading.value = false;
    }
};


const fetchMoreNofitications = () => {
    refreshNotifications(currentPage.value + 1);
}

// Call when marking all as read
const markAllNotificationsAsRead = async () => {
    try {
        await axios.post('/api/notifications/mark-all-as-read'); // marking all notifications as read on server

        // ---
        // marking all loically stored notifications as read
        notificationArray.value = notificationArray.value.map(notification=> {
            if(notification.read_at) return notification
            
            return {...notification, read_at: Date.now()}
        })
        // marking all loically stored notifications as read
        // --- 
        
        refreshNotifications(); // retrieving new notifications
    } catch (error) {
        console.error('Failed to mark notifications as read', error);
    }
};

const toggleMobileNavigation = () => {
    showingNavigationDropdown.value = !showingNavigationDropdown.value
}

onMounted(() => {
    // Check if user is authenticated before subscribing to the private channel
    if (page.props.auth.user) {
        const userChannel = `App.Models.User.${page.props.auth.user.id}`;
        notificationArray.value = page.props.notifications;
        Echo.private(userChannel)
            .stopListening('.notification')
            .notification((notification) => {
                console.log('Received notification:', notification);

                // Show as toast notification
                toast(NotificationItem, {
                    type: 'default',
                    theme: 'dark',
                    expandCustomProps: true,
                    autoClose: 6000,
                    closeButton: false,
                    position: "top-right",
                    hideProgressBar: false,
                    progressStyle: {background: 'green'},
                    toastStyle: {
                        background: 'transparent',
                        color: '#fff',
                        padding: '0',
                        margin: '0',
                        marginTop: '10px',
                    },
                    contentProps: notification,
                    onClick: async () => {
                        await axios.post('/api/notifications/mark-as-read', {notification_id: notification.id});
                    },
                    onClose: async () => {
                        refreshNotifications();
                    }
                });
            });
    }


    window.addEventListener('open-modal', (event) => {
        const {hasOverlay} = event.detail;
        const {hasClose} = event.detail;
        openModal(hasOverlay, hasClose);
    });

    window.addEventListener('close-modal', (event) => {
        closeModal();
    });
});

onUnmounted(() => {
    // Check if user was authenticated before trying to leave the channel
    if (page.props.auth.user) {
        const userChannel = `App.Models.User.${page.props.auth.user.id}`;
        Echo.leave(userChannel);
    }
});

const backgroundImage = inject('backgroundImage', '')


</script>

<template>
    <div :style="{ backgroundImage: `url(${backgroundImage})` }" class=" bg-[#161616] bg-repeat bg-top min-h-screen">


        <nav class="relative z-[999]">
            <div class="mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center">
                            <Link href="/" class="flex items-center text-white hover:text-rep_primary">
                                <ApplicationMark class="block h-5 w-auto"/>
                                <span class="hidden sm:block ml-3 text-sm font-mono">Reputation System</span>
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center ml-6">

                        <!-- Navigation Links -->
                        <div class="hidden space-x-8 lg:-my-px lg:ml-10 lg:flex font-secondary text-sm">
                            <RepNavLink :href="route('rep.dashboard')" :active="page.url.startsWith('/dashboard')">
                                Dashboard
                            </RepNavLink>
                            <RepNavLink :href="route('rep.profile')" :active="(/^\/profile(?:\?.*)?$/).test(page.url)">
                                Profile
                            </RepNavLink>
                            <RepNavLink :href="route('rep.quests-all')" :active="page.url.startsWith('/quests')">
                                Quests
                            </RepNavLink>
                            <RepNavLink :href="route('rep.leaderboard')" :active="page.url.startsWith('/hall-of-fame')">
                                Hall of Fame
                            </RepNavLink>

                            <!--                            <Link href="/profile" class="text-gray-600 hover:text-gray-800">-->
                            <div class="cursor-pointer">
                                <Wallet/>
                            </div>
                            <!--                            </Link>-->

                        </div>

                        <!-- Notifications Links -->
                        <div class="cursor-pointer flex items-center ml-3">
                            <NotificationOpenButton
                                :hasUndreadNotifications="hasUnreadNotifications"
                                @click="openNotificationBar"
                            />
                        </div>

                        <!-- Mobile Nav Button toggler -->
                        <div class="lg:hidden flex items-center ml-3">
                            <button @click="toggleMobileNavigation()">
                                <svg width="40" height="40" viewBox="0 0 40 40" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <rect x="8.57129" y="10.7143" width="22.8571" height="2.14286" rx="1.07143"
                                          fill="white"/>
                                    <rect x="8.57129" y="18.5714" width="22.8571" height="2.14286" rx="1.07143"
                                          fill="white"/>
                                    <rect x="8.57129" y="26.4286" width="22.8571" height="2.14286" rx="1.07143"
                                          fill="white"/>
                                </svg>
                            </button>
                        </div>


                    </div>
                </div>
            </div>

            <!-- notifications SideBar -->
            <NotificationsBox
                v-if="isNotificationBarOpen"
                :notifications="notificationArray"
                @closeNotificationBar="closeNotificationBar"
                @fetchMoreNofitications="fetchMoreNofitications"
                :allLoaded="allLoaded"
            />

            <!-- Responsive Navigation Menu -->
            <!-- hidden on lg: regardless on state -->
            <div :class="{ 'lg:hidden block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown }">
                <div class="space-y-1 px-4 sm:px-6 lg:px-8 fixed inset-0 bg-[#1B1B1B]">
                    <div class="h-16 flex items-center justify-between">
                        <div class="shrink-0 flex items-center flex-1">
                            <!-- logo -->
                            <Link href="/" class="flex items-center text-white hover:text-rep_primary">
                                <ApplicationMark class="block h-5 w-auto"/>
                                <span class="hidden sm:block ml-3 text-sm font-mono">Reputation System</span>
                            </Link>
                        </div>


                        <div class="flex items-center">
                            <Wallet/>
                        </div>

                        <div class="flex-1 flex items-center justify-end">
                            <button @click="toggleMobileNavigation()">
                                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <rect width="25.3286" height="2.81428" rx="1.40714"
                                          transform="matrix(0.706618 0.707596 -0.706618 0.707596 15.5347 13.6607)"
                                          fill="white"/>
                                    <rect width="25.3286" height="2.81428" rx="1.40714"
                                          transform="matrix(0.706618 -0.707596 0.706618 0.707596 13.6597 31.4968)"
                                          fill="white"/>
                                </svg>

                            </button>
                        </div>
                    </div>
                    <div class="w-full h-[calc(100%-100px)] flex flex-col items-center justify-center">
                        <RepNavLink href="/dashboard"><span
                            class="text-[31px] leading-[47px] font-medium">Dashboard</span></RepNavLink>
                        <RepNavLink href="/profile"><span class="text-[31px] leading-[47px] font-medium">Profile</span>
                        </RepNavLink>
                        <RepNavLink href="/quests"><span class="text-[31px] leading-[47px] font-medium">Quests</span>
                        </RepNavLink>
                        <RepNavLink href="/hall-of-fame"><span class="text-[31px] leading-[47px] font-medium">Hall of fame</span>
                        </RepNavLink>
                    </div>
                </div>
            </div>
        </nav>

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div :class="!removeContainerPadding && 'px-4 sm:px-6 lg:px-8'" class="max-w-7xl mx-auto pb-24">
                <slot/>
            </div>
        </main>
    </div>
</template>

<style>
.Toastify__toast-body {
    padding: 0;
    margin: 0;
}
</style>
