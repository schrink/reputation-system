<script setup>
import {ref, onMounted, inject} from 'vue';
import {Head, Link, usePage} from '@inertiajs/vue3';
import Wallet from "@/Components/Wallet.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import RepNavLink from "@/Components/RepNavLink.vue";
import NotificationOpenButton from '@/Components/RepScore/Buttons/NotificationOpenButton.vue';
import NotificationsSidebar from '@/Components/Notifications/NotificationsSidebar.vue';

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
const openNotificationBar = () => isNotificationBarOpen.value = true; // click on the 
const closeNotificationBar = () => isNotificationBarOpen.value = false; // emit from NotificationsSidebar.vue

const notificationArray = ref([
    {
        title:"Profile Updated 1",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:true,
    },
    {
        title:"Profile Updated 2",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
    {
        title:"Profile Updated 3",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:true,
    },
    {
        title:"Profile Updated 4",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
    {
        title:"Profile Updated 4",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
    {
        title:"Profile Updated 4",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
    {
        title:"Profile Updated 4",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
    {
        title:"Profile Updated 5",
        imageSrc:'https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg',
        timePassed:'2m',
        message:'Your personal details were saved successfully. You\'re all set!',
        ctaText:"View Profile",
        ctaUrl:"/some-url-here",
        unread:false,
    },
])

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


        <nav class="relative z-10">
            <div class="mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center">
                            <Link href="/" class="flex items-center hover:text-rep_primary_accent">
                                <ApplicationMark class="block h-5 w-auto"/>
                                <span class="ml-3 text-sm font-mono">Reputation System</span>
                            </Link>
                        </div>


                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ml-6">

                        <!-- Navigation Links -->
                        <div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex font-secondary text-sm">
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
                        <!-- Authentication Links -->
                        <div class="cursor-pointer flex items-center ml-3">
                            <NotificationOpenButton 
                                :hasUndreadNotifications="false"
                                @click="openNotificationBar" 
                            />
                        </div>
                        <!-- using hidden instead of v-if for smooth display of images etc -->
                        <NotificationsSidebar
                            :class="isNotificationBarOpen === false && 'invisible'" 
                            @closeNotificationBar="closeNotificationBar"
                            :notifications="notificationArray"
                        />

                    </div>
                </div>
            </div>

            <!-- Responsive Navigation Menu -->
            <div :class="{ 'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown }"
                 class="sm:hidden">
                <div class="pt-2 pb-3 space-y-1">
                    <RepNavLink href="/dashboard" :active="page.url.startsWith('/dashboard')">Dashboard</RepNavLink>
                    <RepNavLink href="/profile" :active="page.url.startsWith('/profile')">Profile</RepNavLink>
                    <RepNavLink href="/quests" :active="page.url.startsWith('/quests')">Quests</RepNavLink>
                    <RepNavLink href="/hall-of-fame" :active="page.url.startsWith('/hall-of-fame')">Hall of Fame
                    </RepNavLink>
                </div>
            </div>
        </nav>

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 pb-16">
                <slot/>
            </div>
        </main>
    </div>
</template>
