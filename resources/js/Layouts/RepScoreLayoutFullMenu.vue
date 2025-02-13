<script setup>
import {ref, onMounted, inject} from 'vue';
import {Head, Link, usePage} from '@inertiajs/vue3';
import Wallet from "@/Components/Wallet.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import RepNavLink from "@/Components/RepNavLink.vue";
import NotificationOpenButton from '@/Components/RepScore/Buttons/NotificationOpenButton.vue';
import NotificationsSidebar from '@/Components/Notifications/NotificationsSidebar.vue';
import { initialMockNotifications } from './initialDummyNotifications'; // TODO AF - remove in production
import {toast} from 'vue3-toastify';

const page = usePage();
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
    isNotificationBarOpen.value = true;
}

// emit from NotificationsSidebar.vue
const closeNotificationBar = () => {
    isNotificationBarOpen.value = false;
    // TODO AF - mark that notifications had been seen after this on this line.
    // TODO AF - call this method when clicking outside of the notifications sidebar
}

const notificationArray = ref(initialMockNotifications) // TODO AF - fetch this in production

// If one notification is unread, returns true. Otherwise false.
const hasUnreadNotifications = notificationArray.value.some(notification => notification.unread === true);

const fetchMoreNofitications = () =>{

    // TODO AF - fetch more notifications here
    // for now we're just adding new notifications
    notificationArray.value = [...notificationArray.value,
        {
            title:"Profile Updated new 1",
            imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
            timePassed:'2m',
            message:'Your personal details were saved successfully. You\'re all set!',
            ctaText:"View Profile",
            ctaUrl:"/some-url-here",
            unread:false,
        },
        {
            title:"Profile Updated new 2",
            imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
            timePassed:'2m',
            message:'Your personal details were saved successfully. You\'re all set!',
            ctaText:"View Profile",
            ctaUrl:"/some-url-here",
            unread:false,
        },
        {
            title:"Profile Updated new 3",
            imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
            timePassed:'2m',
            message:'Your personal details were saved successfully. You\'re all set!',
            ctaText:"View Profile",
            ctaUrl:"/some-url-here",
            unread:false,
        },
    ]
}

const markAllNotificationsAsRead = () => {
    // TODO af - actually mark it in the databse
    // simulating here
    notificationArray.value = notificationArray.value.map(notification=>{return {...notification, unread:false}})
}

const toggleMobileNavigation = () =>{
    showingNavigationDropdown.value = !showingNavigationDropdown.value
}

Echo.private(`App.Models.User.${page.props.auth.user.id}`)
    .notification((notification) => {
        console.log(notification);
        toast("Wow so easy !", {
            autoClose: 1000,
            position: toast.POSITION.TOP_RIGHT,
            type: toast.TYPE.SUCCESS,
            theme: 'colored'
        });

    });

onMounted(() => {
    window.addEventListener('open-modal', (event) => {
        const {hasOverlay} = event.detail;
        const {hasClose} = event.detail;
        openModal(hasOverlay, hasClose);
    });

    window.addEventListener('close-modal', (event) => {
        closeModal();
    });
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
                            <RepNavLink href="/dashboard" :active="page.url.startsWith('/dashboard')">
                                Dashboard
                            </RepNavLink>
                            <RepNavLink href="/profile" :active="page.url.startsWith('/profile')">
                                Profile
                            </RepNavLink>
                            <RepNavLink href="/quests" :active="page.url.startsWith('/quests')">
                                Quests
                            </RepNavLink>
                            <RepNavLink href="/hall-of-fame" :active="page.url.startsWith('/hall-of-fame')">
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
                        <div class="block lg:hidden flex items-center ml-3">
                            <button @click="toggleMobileNavigation()">
                                <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="8.57129" y="10.7143" width="22.8571" height="2.14286" rx="1.07143" fill="white"/>
                                    <rect x="8.57129" y="18.5714" width="22.8571" height="2.14286" rx="1.07143" fill="white"/>
                                    <rect x="8.57129" y="26.4286" width="22.8571" height="2.14286" rx="1.07143" fill="white"/>
                                </svg>
                            </button>
                        </div>



                    </div>
                </div>
            </div>

            <!-- notifications SideBar -->
            <NotificationsSidebar
                v-if="isNotificationBarOpen"
                :notifications="notificationArray"
                @closeNotificationBar="closeNotificationBar"
                @fetchMoreNofitications="fetchMoreNofitications"
                @markAllNotificationsAsRead="markAllNotificationsAsRead"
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
                                <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="25.3286" height="2.81428" rx="1.40714" transform="matrix(0.706618 0.707596 -0.706618 0.707596 15.5347 13.6607)" fill="white"/>
                                    <rect width="25.3286" height="2.81428" rx="1.40714" transform="matrix(0.706618 -0.707596 0.706618 0.707596 13.6597 31.4968)" fill="white"/>
                                </svg>

                            </button>
                        </div>
                    </div>
                    <div class="w-full h-[calc(100%-100px)] flex flex-col items-center justify-center">
                        <RepNavLink href="/dashboard"><span class="text-[31px] leading-[47px] font-medium">Dashboard</span></RepNavLink>
                        <RepNavLink href="/profile"><span class="text-[31px] leading-[47px] font-medium">Profile</span></RepNavLink>
                        <RepNavLink href="/quests"><span class="text-[31px] leading-[47px] font-medium">Quests</span></RepNavLink>
                        <RepNavLink href="/hall-of-fame"><span class="text-[31px] leading-[47px] font-medium">Hall of fame</span></RepNavLink>
                    </div>
                </div>
            </div>
        </nav>

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div class="max-w-7xl mx-auto px-6 lg:px-8 pb-16">
                <slot/>
            </div>
        </main>
    </div>
</template>
