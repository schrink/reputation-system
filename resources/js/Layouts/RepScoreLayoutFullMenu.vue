<script setup>
import { ref, onMounted, inject, onUnmounted, computed, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WalletDesktop from "@/Components/Wallet/WalletDesktop/WalletDesktop.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import RepNavLink from "@/Components/RepNavLink.vue";
import NotificationOpenButton from '@/Components/RepScore/Buttons/NotificationOpenButton.vue';
import NotificationsBox from '@/Components/RepScore/Notifications/NotificationsBox.vue';
import { toast } from 'vue3-toastify';
import NotificationItem from "@/Components/RepScore/Notifications/components/NotificationItem.vue";
import axios from 'axios';
import MobileBottomNav from '@/Components/RepScore/Navigation/MobileBottomNav.vue';
import WalletDropdownMobile from '@/Components/Wallet/WalletMobile/WalletDropdownMobile.vue';
import WalletTriggerMobile from '@/Components/Wallet/WalletMobile/WalletTriggerMobile.vue';
import { useAppKitAccount } from "@reown/appkit/vue";
// import RepdropBanner from '@/Components/RepScore/Widgets/RepdropBanner.vue';
import { useWalletHandler } from '../Components/Wallet/WalletHandler.js';
const {showDropdown, toggleWalletDropdown } = useWalletHandler()

const accountData = useAppKitAccount();

const page = usePage();


/** Setting :root variable '--nav-link-btn-color' based on user's selected category. 
 * To be used across desktop and mobile navigation.  
 * Citizen is assigned less saturated red color for nav item, other categories take up default assigned color.
 * */
const reputationScoreCategoryColor = computed(() => {
    const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
    return selectedCategory.id === 1 ? '#F25041' : selectedCategory.color;
});

document.documentElement.style.setProperty('--nav-link-btn-color', reputationScoreCategoryColor.value);

watch(reputationScoreCategoryColor, () => {
    document.documentElement.style.setProperty('--nav-link-btn-color', reputationScoreCategoryColor.value);
});


/* if passed to repScoreLayoutFullMenu.vue and set to true
the padding set around the container will be removed.
From there the developer should add padding manually to all child elements found in <slot/> of this component, as necessary. */
const { removeContainerPadding, removeContainerMaxWidth } = defineProps({
    removeContainerPadding: {
        type: Boolean,
        required: false
    },
    removeContainerMaxWidth: {
        type:Boolean,
        required: false
    }
})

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
const perPage = 10;
const notificationsLoading = ref(false);
const allLoaded = ref(false);
const refreshNotifications = async (page = 1) => {
    if (notificationsLoading.value || allLoaded.value) return;

    notificationsLoading.value = true;
    try {
        const response = await axios.get('/api/notifications', {
            params: { page, per_page: perPage },
        });

        // console.log(response.data)

        if (response.data.data.length > 0) {
            // Filter out notifications already present in the array
            const newNotifications = response.data.data.filter(newNotif =>
                !notificationArray.value.some(existingNotif => existingNotif.id === newNotif.id)
            );

            notificationArray.value.push(...newNotifications);
            currentPage.value = page;

            /**
             * if less notifications were fetched than the expected perPage amount, example:
             * 1, 2, or 3 are fetched instead of the expected perPage of 4, we indicate there are no more older notifications to load.
             * NOTE: This does not handle situation where the last 4 (or perPage amount) are fetched, and there are no more after that.
             */
            if(response.data.data.length < perPage){
                allLoaded.value = true; // No more notifications to load
            }
        } else {
            allLoaded.value = true; // No more notifications to load
        }
    } catch (error) {
        console.error('Failed to fetch notifications', error);
    } finally {
        notificationsLoading.value = false;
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
        notificationArray.value = notificationArray.value.map(notification => {
            if (notification.read_at) return notification

            return { ...notification, read_at: Date.now() }
        })
        // marking all loically stored notifications as read
        // --- 

        refreshNotifications(); // retrieving new notifications
    } catch (error) {
        console.error('Failed to mark notifications as read', error);
    }
};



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
        const { hasOverlay } = event.detail;
        const { hasClose } = event.detail;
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

// Hide/show header on scroll direction
const isNavHidden = ref(false);
let lastScrollY = 0;

const handleScroll = () => {
    const currentY = window.scrollY || window.pageYOffset;
    // Always show nav if within 40px of the top
    if (currentY <= 150) {
        if (isNavHidden.value) isNavHidden.value = false;
    } else if (currentY > lastScrollY) {
        // scrolling down
        if (!isNavHidden.value) isNavHidden.value = true;
    } else {
        // scrolling up
        if (isNavHidden.value) isNavHidden.value = false;
    }
    lastScrollY = currentY;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});


</script>

<template>
    <div :style="{ backgroundImage: `url(${backgroundImage})` }" class=" bg-[#161616] bg-repeat bg-top min-h-screen">


        <!-- <RepdropBanner /> -->
        <nav class="fixed-header z-[999]" :class="{ 'nav-hidden': isNavHidden }">
            <div class="mx-auto px-4 sm:px-6 lg:px-8 bg-[#161616] bg-opacity-95">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center">
                            <Link href="/" class="flex items-center text-white homeNavLinkItem px-2 py-2 transition duration-150 ease-in-out">
                                <ApplicationMark class="block h-5 w-auto" />
                                <span class="block ml-3 text-sm font-mono">Reputation System</span>
                            </Link>
                        </div>
                    </div>

                    <div class="flex items-center ml-6">

                        <!-- Desktop Navigation Links -->
                        <div class="hidden lg:-my-px lg:ml-10 lg:flex font-secondary text-sm">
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
                            <!-- <RepNavLink :href="route('rep.airdrop')" :active="page.url.startsWith('/repdrop')">
                                Repdrop
                            </RepNavLink> -->
                        </div>


                        <div class="flex items-center">
                            <div class="order-2 lg:order-1 ml-3" >
                                <!-- Wallet - desktop icon and wallet dropdown -->
                                <WalletDesktop class="hidden sm:block" :reputationScoreCategoryColor="reputationScoreCategoryColor"/>

                                <!-- Wallet - trigger icon. Only relevant for mobile screens. Used to toggle visibility of <WalletDropdownMobile/> -->
                                <WalletTriggerMobile @click="toggleWalletDropdown" class="block sm:hidden" />
                            </div>

                            <!-- Notifications Links -->
                            <NotificationOpenButton class="order-1 lg:order-2 cursor-pointer flex items-center ml-3"
                                :hasUndreadNotifications="hasUnreadNotifications" @click="openNotificationBar" 
                            />
                        </div>
                        
                    </div>
                </div>
            </div>
            
            <!-- notifications SideBar -->
            <NotificationsBox v-if="isNotificationBarOpen" :notifications="notificationArray"
            @closeNotificationBar="closeNotificationBar" @fetchMoreNofitications="fetchMoreNofitications"
            :allLoaded="allLoaded"/>
        </nav>
        <!-- spacer to offset fixed nav height -->
        <div class="h-16"></div>
        
        <!-- Wallet dropdown. Visibility toggled by the WalletTriggerMobile.vue toggler  -->
        <WalletDropdownMobile
            v-if="showDropdown"
            :user="page.props.auth.user" 
            :accountData="accountData"
            :reputationScoreCategoryColor="reputationScoreCategoryColor"
        />

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div class="pb-24" :class="{
                'max-w-7xl mx-auto': !removeContainerMaxWidth,
                'px-4 sm:px-6 lg:px-8': !removeContainerPadding
            }">
                <slot />
            </div>
        </main>

        <!-- mobile navigation - fixed to bottom  -->
        <MobileBottomNav class="lg:hidden"/>

    </div>
</template>

<style>
.Toastify__toast-body {
    padding: 0;
    margin: 0;
}

.homeNavLinkItem:hover {
    color: var(--nav-link-btn-color);
}

/* Fixed header with hide/show animation */
.fixed-header {
    position: sticky;
    top: 0;
    left: 0;
    right: 0;
    background: transparent;
    transform: translateY(0);
    transition: transform 0.25s ease-in-out, background-color 0.25s ease-in-out;
}

.fixed-header.nav-hidden {
    transform: translateY(-100%);
}
</style>
