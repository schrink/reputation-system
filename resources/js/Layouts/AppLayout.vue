<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import NavButton from '@/Components/NavButton.vue';
import NavButtonMegaMenu from '@/Components/NavButtonMegaMenu.vue';
import NavLinkMegaMenu from '@/Components/NavLinkMegaMenu.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';

const props = defineProps({
    title: String
});

const page = usePage()
const menu = computed(() => page.props.mainMenu)
const currentRoute = computed(() => page.url)

// Add pencil icon to title when in local environment
const computedTitle = computed(() => {
    const isLocal = import.meta.env.VITE_APP_ENV === 'local';
    return isLocal ? `🧪 ${props.title}` : props.title;
});

const showingNavigationDropdown = ref(false);

const switchToTeam = (team) => {
    router.put(route('current-team.update'), {
        team_id: team.id,
    }, {
        preserveState: false,
    });
};

const logout = () => {
    router.post(route('logout'));
};

// desktop mega menu code
const firstLevelMegaMenu = ref([]); // if empty, mega menu is closed
const secondLevelMegaMenu = ref([]);
const thirdLevelMegaMenu = ref([]);

const openMegaMenu = (item) => {
    firstLevelMegaMenu.value = item.children
}

const closeMegaMenu = () => {
    if (firstLevelMegaMenu.value.length > 0) firstLevelMegaMenu.value = [];
    if (secondLevelMegaMenu.value.length > 0) secondLevelMegaMenu.value = [];
    clearThirdLevelMegaMenu()
}

const setSecondLevelMegaMenu = (subItem) => {
    secondLevelMegaMenu.value = subItem.children
}

const setThirdLevelMegaMenu = (subItem) => {
    thirdLevelMegaMenu.value = subItem.children
}

const clearThirdLevelMegaMenu = () => {
    if (thirdLevelMegaMenu.value.length > 0) thirdLevelMegaMenu.value = [];
}

// responsive mobile mega menu nav
const openFirstSubmenuIds = ref([]) // if -1, means it the submenu is closed
const openSecondSubmenuIds = ref([])
const openThirdSubmenuIds = ref([])

const toggleSubmenuIdsArray = (submenuIdsArray, id) => {
    if(submenuIdsArray.includes(id)){
        const index = submenuIdsArray.findIndex((value) => value === id)
        return submenuIdsArray.splice(index, 1)
    }
    return submenuIdsArray.push(id)
}
</script>

<template>
    <div>

        <Head :title="computedTitle" />

        <Banner />

        <div class="min-h-screen bg-background relative">
            <nav class="bg-[#122931]  backdrop-blur-lg border-b border-gray-100 dark:border-gray-700 relative z-10">
                <!-- Primary Navigation Menu -->
                <div class="mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="shrink-0 flex items-center">
                                <Link tabindex="1":href="route('home')" @mouseenter="closeMegaMenu">
                                    <ApplicationMark class="block h-9 w-auto text-primary" />
                                </Link>
                            </div>

                            <!-- Mega menu - shown when hovering over button -->
                            <div class="mx-auto absolute top-[64px] left-0 bg-background h-min w-full border-b border-t border-gray-100 dark:border-gray-700 hidden xl:block"
                                @mouseleave="closeMegaMenu"
                                v-if="firstLevelMegaMenu.length > 0">
                                <div class="bg-white/5 xl:flex px-4 sm:px-6 lg:px-8">
                                    <!-- submenu 1 of mega menu -->
                                    <ul class="h-min w-1/3" @mouseenter="clearThirdLevelMegaMenu">
                                        <template v-for="subitem1 in firstLevelMegaMenu">
                                            <li v-if="subitem1.enabled">
                                                <NavButtonMegaMenu @mouseenter="setSecondLevelMegaMenu(subitem1)"
                                                    v-if="subitem1.type === 'text'">
                                                    {{ subitem1.name }}
                                                </NavButtonMegaMenu>
                                                <NavLinkMegaMenu :href="subitem1.value"
                                                    :target="subitem1.target"
                                                    :active="('/' + route().current() === subitem1.value) || (route().current() === 'docs.show' && subitem1.value === '/documentation') || (currentRoute === subitem1.value) || (currentRoute.startsWith(subitem1.value + '/'))"
                                                    v-else>
                                                    {{ subitem1.name }}
                                                </NavLinkMegaMenu>
                                            </li>
                                        </template>
                                    </ul>

                                    <!-- submenu 2 of mega menu. These are children menu items for items in submenu 1 from above -->
                                    <ul class="bg-white/10 h-min w-1/3 border-r-2 border-gray-600"
                                        v-if="secondLevelMegaMenu.length > 0">
                                        <template v-for="subitem2 in secondLevelMegaMenu">
                                            <li v-if="subitem2.enabled">
                                                <NavButtonMegaMenu v-if="subitem2.type === 'text'"
                                                    @mouseenter="setThirdLevelMegaMenu(subitem2)">
                                                    {{ subitem2.name }}
                                                </NavButtonMegaMenu>
                                                <NavLinkMegaMenu :href="subitem2.value"
                                                    :target="subitem2.target"
                                                    :active="('/' + route().current() === subitem2.value) || (route().current() === 'docs.show' && subitem2.value === '/documentation') || (currentRoute === subitem2.value) || (currentRoute.startsWith(subitem2.value + '/'))"
                                                    v-else>
                                                    {{ subitem2.name }}
                                                </NavLinkMegaMenu>
                                            </li>
                                        </template>
                                    </ul>

                                    <!-- submenu 3 of mega menu. These are children menu items for items in submenu 2 from above -->
                                    <ul class="bg-white/5 h-min w-1/3" v-if="thirdLevelMegaMenu.length > 0"
                                        @mouseleave="clearThirdLevelMegaMenu">
                                        <template v-for="subitem3 in thirdLevelMegaMenu">
                                            <li v-if="subitem3.enabled">
                                                <NavButtonMegaMenu v-if="subitem3.type === 'text'">
                                                    {{ subitem3.name }}
                                                </NavButtonMegaMenu>
                                                <NavLinkMegaMenu :href="subitem3.value"
                                                    :target="subitem3.target"
                                                    :active="('/' + route().current() === subitem3.value) || (route().current() === 'docs.show' && subitem3.value === '/documentation') || (currentRoute === subitem3.value) || (currentRoute.startsWith(subitem3.value + '/'))"
                                                    v-else>
                                                    {{ subitem3.name }}
                                                </NavLinkMegaMenu>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <!-- Navigation Links -->
                            <div class="hidden space-x-8 xl:-my-px xl:ms-10 xl:flex">


                                <template v-for="item in menu.menuItems">
                                    <NavButton @mouseenter="() => openMegaMenu(item)"
                                        v-if="item.enabled && item.type === 'text'">
                                        {{ item.name }}
                                    </NavButton>
                                    <NavLink :href="item.value"
                                        :active="('/' + route().current() === item.value) || (route().current() === 'docs.show' && item.value === '/documentation') || (currentRoute === item.value) || (currentRoute.startsWith(item.value + '/'))"
                                        @mouseenter="closeMegaMenu" v-else-if="item.enabled && item.target === '_self'">
                                        {{ item.name }}
                                    </NavLink>
                                    <a v-else-if="item.enabled && item.target === '_blank'"
                                        class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-200 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-700 focus:outline-none focus:text-gray-700 dark:focus:text-gray-300 focus:border-gray-300 dark:focus:border-gray-700 transition duration-150 ease-in-out"
                                        @mouseenter="closeMegaMenu" :href="item.value" target="_blank">{{ item.name
                                        }}</a>
                                </template>

                            </div>
                        </div>

                        <div class="hidden xl:flex xl:items-center xl:ms-6" @mouseenter="closeMegaMenu">
                            <div class="ms-3 relative">
                                <!-- Teams Dropdown -->
                                <Dropdown v-if="$page.props.jetstream.hasTeamFeatures" align="right" width="60">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button type="button"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none focus:bg-gray-50 dark:focus:bg-gray-700 active:bg-gray-50 dark:active:bg-gray-700 transition ease-in-out duration-150">
                                                {{ $page.props.auth.user.current_team.name }}

                                                <svg class="ms-2 -me-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                                    fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <div class="w-60">
                                            <!-- Team Management -->
                                            <div class="block px-4 py-2 text-xs text-gray-400">
                                                Manage Team
                                            </div>

                                            <!-- Team Settings -->
                                            <DropdownLink
                                                :href="route('teams.show', $page.props.auth.user.current_team)">
                                                Team Settings
                                            </DropdownLink>

                                            <DropdownLink v-if="$page.props.jetstream.canCreateTeams"
                                                :href="route('teams.create')">
                                                Create New Team
                                            </DropdownLink>

                                            <!-- Team Switcher -->
                                            <template v-if="$page.props.auth.user.all_teams.length > 1">
                                                <div class="border-t border-gray-200 dark:border-gray-600" />

                                                <div class="block px-4 py-2 text-xs text-gray-400">
                                                    Switch Teams
                                                </div>

                                                <template v-for="team in $page.props.auth.user.all_teams"
                                                    :key="team.id">
                                                    <form @submit.prevent="switchToTeam(team)">
                                                        <DropdownLink as="button">
                                                            <div class="flex items-center">
                                                                <svg v-if="team.id == $page.props.auth.user.current_team_id"
                                                                    class="me-2 h-5 w-5 text-green-400"
                                                                    xmlns="http://www.w3.org/2000/svg" fill="none"
                                                                    viewBox="0 0 24 24" stroke-width="1.5"
                                                                    stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>

                                                                <div>{{ team.name }}</div>
                                                            </div>
                                                        </DropdownLink>
                                                    </form>
                                                </template>
                                            </template>
                                        </div>
                                    </template>
                                </Dropdown>
                            </div>

                            <!-- Settings Dropdown -->
                            <div class="ms-3 relative">
                                <Dropdown align="right" width="48">
                                    <template #trigger v-if="$page.props.auth.user">
                                        <button v-if="$page.props.jetstream.managesProfilePhotos"
                                            class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                            <img class="h-8 w-8 rounded-full object-cover"
                                                :src="$page.props.auth.user.profile_photo_url"
                                                :alt="$page.props.auth.user.name">
                                        </button>

                                        <span v-else class="inline-flex rounded-md">
                                            <button type="button"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none focus:bg-gray-50 dark:focus:bg-gray-700 active:bg-gray-50 dark:active:bg-gray-700 transition ease-in-out duration-150">
                                                {{ $page.props.auth.user.name }}

                                                <svg class="ms-2 -me-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                                    fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #trigger v-else>
                                        <Link href="/login"
                                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-200 bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none focus:bg-gray-50 dark:focus:bg-gray-700 active:bg-gray-50 dark:active:bg-gray-700 transition ease-in-out duration-150">
                                        Login
                                        </Link>

                                        <Link href="/register"
                                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-primary bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none focus:bg-gray-50 dark:focus:bg-gray-700 active:bg-gray-50 dark:active:bg-gray-700 transition ease-in-out duration-150">
                                        Register
                                        </Link>
                                    </template>

                                    <template #content v-if="$page.props.auth.user">
                                        <!-- Account Management -->
                                        <div class="block px-4 py-2 text-xs text-gray-400">
                                            Manage Account
                                        </div>

                                        <DropdownLink :href="route('profile.show')">
                                            Profile
                                        </DropdownLink>

                                        <DropdownLink v-if="$page.props.jetstream.hasApiFeatures"
                                            :href="route('api-tokens.index')">
                                            API Tokens
                                        </DropdownLink>

                                        <div class="border-t border-gray-200 dark:border-gray-600" />

                                        <!-- Authentication -->
                                        <form @submit.prevent="logout">
                                            <DropdownLink as="button">
                                                Log Out
                                            </DropdownLink>
                                        </form>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center xl:hidden">
                            <button
                                class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out"
                                @click="showingNavigationDropdown = !showingNavigationDropdown">
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path
                                        :class="{ 'hidden': showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16" />
                                    <path
                                        :class="{ 'hidden': !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div :class="{ 'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown }"
                    class="xl:hidden">
                    <div class="pt-2 pb-3 space-y-1">
                        <!-- first level of links -->
                        <template v-for="item in menu.menuItems">
                            <ResponsiveNavLink :href="item.value" :target="item.target"
                                :active="('/' + route().current() === item.value) || (route().current() === 'docs.show' && item.value === '/documentation')"
                                v-if="item.enabled && item.type === 'static-url'">
                                {{ item.name }}
                            </ResponsiveNavLink>
                            
                            <ResponsiveNavLink
                                v-else-if="item.enabled && item.type === 'text'"
                                as="button" @click="() => toggleSubmenuIdsArray(openFirstSubmenuIds, item.id)">
                                <div class="flex justify-between w-full">
                                    <span>{{ item.name }}</span>
                                    <svg :class="openFirstSubmenuIds.includes(item.id) ? 'rotate-90' : 'rotate-0'"
                                        class="mr-3 transition-transform" width="20" height="20"
                                        viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                        <polygon points="40,20 70,50 40,80" fill="white" />
                                    </svg>
                                </div>
                            </ResponsiveNavLink>

                            <!-- second level of links -->
                            <template v-for="subitem1 in item.children">
                                <div v-if="openFirstSubmenuIds.includes(item.id)" class="pl-2">
                                    <ResponsiveNavLink :href="subitem1.value" :target="subitem1.target"
                                        :active="('/' + route().current() === subitem1.value) || (route().current() === 'docs.show' && subitem1.value === '/documentation')"
                                        v-if="subitem1.enabled && subitem1.type === 'static-url'">
                                        {{ subitem1.name }}
                                    </ResponsiveNavLink>


                                    <ResponsiveNavLink
                                        v-else-if="subitem1.enabled && subitem1.type === 'text'"
                                        as="button" @click="() => toggleSubmenuIdsArray(openSecondSubmenuIds, subitem1.id)">
                                        <div class="flex justify-between w-full">
                                            <span>{{ subitem1.name }}</span>
                                            <svg :class="openSecondSubmenuIds.includes(subitem1.id) ? 'rotate-90' : 'rotate-0'"
                                                class="mr-3 transition-transform" width="20" height="20"
                                                viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                                <polygon points="40,20 70,50 40,80" fill="white" />
                                            </svg>
                                        </div>
                                    </ResponsiveNavLink>

                                    <!-- third level of links -->
                                    <template v-for="subitem2 in subitem1.children">
                                        <div v-if="openSecondSubmenuIds.includes(subitem1.id)" class="pl-4">
                                            <ResponsiveNavLink :href="subitem2.value" :target="subitem2.target"
                                                :active="('/' + route().current() === subitem2.value) || (route().current() === 'docs.show' && subitem2.value === '/documentation')"
                                                v-if="subitem2.enabled && subitem2.type === 'static-url'">
                                                {{ subitem2.name }}
                                            </ResponsiveNavLink>

                                            <ResponsiveNavLink 
                                                v-else-if="subitem2.enabled && subitem2.type === 'text'"
                                                as="button"
                                                @click="() =>  toggleSubmenuIdsArray(openThirdSubmenuIds, subitem2.id)">
                                                <div class="flex justify-between w-full">
                                                    <span>{{ subitem2.name }}</span>
                                                    <svg :class="openThirdSubmenuIds.includes(subitem2.id) ? 'rotate-90' : 'rotate-0'"
                                                        class="mr-3 transition-transform" width="20"
                                                        height="20" viewBox="0 0 100 100"
                                                        xmlns="http://www.w3.org/2000/svg">
                                                        <polygon points="40,20 70,50 40,80" fill="white" />
                                                    </svg>
                                                </div>
                                            </ResponsiveNavLink>

                                            <!-- fourht and final level of links -->
                                            <template
                                                v-for="(subitem3, subItem3Index) in subitem2.children">
                                                <div v-if="openThirdSubmenuIds.includes(subitem2.id)" class="pl-6">
                                                    <ResponsiveNavLink :href="subitem3.value"
                                                        :target="subitem3.target"
                                                        :active="('/' + route().current() === subitem3.value) || (route().current() === 'docs.show' && subitem3.value === '/documentation')"
                                                        v-if="subitem3.enabled && subitem3.type === 'static-url'">
                                                        {{ subitem3.name }}
                                                    </ResponsiveNavLink>
                                                    <ResponsiveNavLink as="button"
                                                        v-else-if="subitem2.enabled && subitem2.type === 'text'"
                                                        @click="() => console.log(subItem3Index)">
                                                        {{ subitem3.name }}
                                                    </ResponsiveNavLink>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </template>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600" v-if="$page.props.auth.user">
                        <div class="flex items-center px-4">
                            <div v-if="$page.props.jetstream.managesProfilePhotos" class="shrink-0 me-3">
                                <img class="h-10 w-10 rounded-full object-cover"
                                    :src="$page.props.auth.user.profile_photo_url" :alt="$page.props.auth.user.name">
                            </div>

                            <div v-if="$page.props.auth.user">
                                <div class="font-medium text-base text-gray-800 dark:text-gray-200">
                                    {{ $page.props.auth.user.name }}
                                </div>
                                <div class="font-medium text-sm text-gray-500">
                                    {{ $page.props.auth.user.email }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.show')" :active="route().current('profile.show')">
                                Profile
                            </ResponsiveNavLink>

                            <ResponsiveNavLink v-if="$page.props.jetstream.hasApiFeatures"
                                :href="route('api-tokens.index')" :active="route().current('api-tokens.index')">
                                API Tokens
                            </ResponsiveNavLink>

                            <!-- Authentication -->
                            <form method="POST" @submit.prevent="logout">
                                <ResponsiveNavLink as="button">
                                    Log Out
                                </ResponsiveNavLink>
                            </form>

                            <!-- Team Management -->
                            <template v-if="$page.props.jetstream.hasTeamFeatures">
                                <div class="border-t border-gray-200 dark:border-gray-600" />

                                <div class="block px-4 py-2 text-xs text-gray-400">
                                    Manage Team
                                </div>

                                <!-- Team Settings -->
                                <ResponsiveNavLink :href="route('teams.show', $page.props.auth.user.current_team)"
                                    :active="route().current('teams.show')">
                                    Team Settings
                                </ResponsiveNavLink>

                                <ResponsiveNavLink v-if="$page.props.jetstream.canCreateTeams"
                                    :href="route('teams.create')" :active="route().current('teams.create')">
                                    Create New Team
                                </ResponsiveNavLink>

                                <!-- Team Switcher -->
                                <template v-if="$page.props.auth.user.all_teams.length > 1">
                                    <div class="border-t border-gray-200 dark:border-gray-600" />

                                    <div class="block px-4 py-2 text-xs text-gray-400">
                                        Switch Teams
                                    </div>

                                    <template v-for="team in $page.props.auth.user.all_teams" :key="team.id">
                                        <form @submit.prevent="switchToTeam(team)">
                                            <ResponsiveNavLink as="button">
                                                <div class="flex items-center">
                                                    <svg v-if="team.id == $page.props.auth.user.current_team_id"
                                                        class="me-2 h-5 w-5 text-green-400"
                                                        xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <div>{{ team.name }}</div>
                                                </div>
                                            </ResponsiveNavLink>
                                        </form>
                                    </template>
                                </template>
                            </template>
                        </div>
                    </div>
                    <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600" v-else>
                        <ResponsiveNavLink :href="route('login')" :active="route().current('login')">
                            Login
                        </ResponsiveNavLink>

                        <ResponsiveNavLink :href="route('register')" :active="route().current('register')">
                            Register
                        </ResponsiveNavLink>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header v-if="$slots.header" class="bg-background shadow">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>

        </div>
        <div class="bg-[#122931]">
            <footer class="max-w-7xl mx-auto footer-border px-6 lg:px-8 relative">
    
                <!-- socials -->
                <ul class="flex justify-center text-white font-medium text-xl gap-4 mt-6 z-50 relative">
                    <li>
                        <a href="https://twitter.com/apexfusion" target="_blank"
                            class="w-16 h-10 text-white rounded-lg flex justify-center items-center hover:contrast-50 transition-all">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_2465_17164)">
                                    <path
                                        d="M9.48938 6.775L15.3176 0H13.9364L8.87588 5.8825L4.83388 0H0.171875L6.28413 8.8955L0.171875 16H1.55313L6.89738 9.78788L11.1659 16H15.8279L9.489 6.775H9.48938ZM7.59763 8.97375L6.97825 8.088L2.05075 1.03975H4.17225L8.14863 6.728L8.76788 7.61375L13.937 15.0075H11.8158L7.59763 8.97412V8.97375Z"
                                        fill="currentColor" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_2465_17164">
                                        <rect width="16" height="16" fill="white" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.linkedin.com/company/apexfusioncore" target="_blank"
                            class="w-16 h-10 text-white rounded-lg flex justify-center items-center hover:contrast-50 transition-all">
                            <svg width="28" height="28" viewBox="0 0 22 22" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M17.4167 2.75C17.9029 2.75 18.3692 2.94315 18.713 3.28697C19.0568 3.63079 19.25 4.0971 19.25 4.58333V17.4167C19.25 17.9029 19.0568 18.3692 18.713 18.713C18.3692 19.0568 17.9029 19.25 17.4167 19.25H4.58333C4.0971 19.25 3.63079 19.0568 3.28697 18.713C2.94315 18.3692 2.75 17.9029 2.75 17.4167V4.58333C2.75 4.0971 2.94315 3.63079 3.28697 3.28697C3.63079 2.94315 4.0971 2.75 4.58333 2.75H17.4167ZM16.9583 16.9583V12.1C16.9583 11.3074 16.6435 10.5474 16.0831 9.98693C15.5227 9.42651 14.7626 9.11167 13.97 9.11167C13.1908 9.11167 12.2833 9.58833 11.8433 10.3033V9.28583H9.28583V16.9583H11.8433V12.4392C11.8433 11.7333 12.4117 11.1558 13.1175 11.1558C13.4579 11.1558 13.7843 11.291 14.025 11.5317C14.2656 11.7724 14.4008 12.0988 14.4008 12.4392V16.9583H16.9583ZM6.30667 7.84667C6.7151 7.84667 7.10681 7.68442 7.39561 7.39561C7.68442 7.10681 7.84667 6.7151 7.84667 6.30667C7.84667 5.45417 7.15917 4.7575 6.30667 4.7575C5.8958 4.7575 5.50177 4.92072 5.21124 5.21124C4.92072 5.50177 4.7575 5.8958 4.7575 6.30667C4.7575 7.15917 5.45417 7.84667 6.30667 7.84667ZM7.58083 16.9583V9.28583H5.04167V16.9583H7.58083Z"
                                    fill="currentColor" />
                            </svg>
                        </a>
                    </li>
                    <li>
                        <a href="https://t.me/apexfusion" target="_blank"
                            class="w-16 h-10 text-white rounded-lg flex justify-center items-center hover:contrast-50 transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 22 22">
                                <g clip-path="url(#clip0_2465_17157)">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M18.1297 4.0608C18.3563 3.96546 18.6042 3.93258 18.8478 3.96558C19.0913 3.99857 19.3215 4.09625 19.5145 4.24843C19.7075 4.40061 19.8562 4.60174 19.9451 4.83088C20.034 5.06002 20.0598 5.30879 20.0199 5.5513L17.9409 18.1619C17.7392 19.3783 16.4046 20.0759 15.289 19.47C14.3558 18.9631 12.9698 18.1821 11.7232 17.3671C11.0998 16.9592 9.19041 15.653 9.42507 14.7235C9.62674 13.9287 12.8351 10.9422 14.6684 9.16664C15.388 8.46905 15.0598 8.06664 14.2101 8.7083C12.0999 10.3015 8.71191 12.7242 7.59174 13.4062C6.60357 14.0076 6.08841 14.1102 5.47241 14.0076C4.34857 13.8206 3.30632 13.5309 2.45566 13.178C1.30616 12.7013 1.36207 11.121 2.45474 10.6608L18.1297 4.0608Z"
                                        fill="currentColor" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_2465_17157">
                                        <rect width="22" height="22" fill="white" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </a>
                    </li>
                    <li>
                        <a href="https://discord.com/invite/2nSBGyvjpZ" target="_blank"
                            class="w-16 h-10 text-white rounded-lg flex justify-center items-center hover:contrast-50 transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 22 22" fill="none">
                                <path d="M17.6644 4.88522C16.4453 4.31689 15.1253 3.90439 13.7503 3.66606C13.7382 3.66567 13.7262 3.66793 13.7151 3.67269C13.704 3.67744 13.6941 3.68456 13.6861 3.69356C13.5211 3.99606 13.3286 4.39022 13.2003 4.69272C11.7419 4.47272 10.2587 4.47272 8.80027 4.69272C8.67194 4.38106 8.47944 3.99606 8.30527 3.69356C8.2961 3.67522 8.2686 3.66606 8.2411 3.66606C6.8661 3.90439 5.55527 4.31689 4.32694 4.88522C4.31777 4.88522 4.3086 4.89439 4.29944 4.90356C1.8061 8.63439 1.1186 12.2644 1.45777 15.8577C1.45777 15.8761 1.46694 15.8944 1.48527 15.9036C3.13527 17.1136 4.7211 17.8469 6.2886 18.3327C6.3161 18.3419 6.3436 18.3327 6.35277 18.3144C6.71944 17.8102 7.04944 17.2786 7.3336 16.7194C7.35194 16.6827 7.3336 16.6461 7.29694 16.6369C6.77444 16.4352 6.27944 16.1969 5.7936 15.9219C5.75694 15.9036 5.75694 15.8486 5.78444 15.8211C5.88527 15.7477 5.9861 15.6652 6.08694 15.5919C6.10527 15.5736 6.13277 15.5736 6.1511 15.5827C9.30444 17.0219 12.7053 17.0219 15.8219 15.5827C15.8403 15.5736 15.8678 15.5736 15.8861 15.5919C15.9869 15.6744 16.0878 15.7477 16.1886 15.8302C16.2253 15.8577 16.2253 15.9127 16.1794 15.9311C15.7028 16.2152 15.1986 16.4444 14.6761 16.6461C14.6394 16.6552 14.6303 16.7011 14.6394 16.7286C14.9328 17.2877 15.2628 17.8194 15.6203 18.3236C15.6478 18.3327 15.6753 18.3419 15.7028 18.3327C17.2794 17.8469 18.8653 17.1136 20.5153 15.9036C20.5336 15.8944 20.5428 15.8761 20.5428 15.8577C20.9461 11.7052 19.8736 8.10272 17.7011 4.90356C17.6919 4.89439 17.6828 4.88522 17.6644 4.88522ZM7.81027 13.6669C6.8661 13.6669 6.07777 12.7961 6.07777 11.7236C6.07777 10.6511 6.84777 9.78022 7.81027 9.78022C8.78194 9.78022 9.55194 10.6602 9.54277 11.7236C9.54277 12.7961 8.77277 13.6669 7.81027 13.6669ZM14.1994 13.6669C13.2553 13.6669 12.4669 12.7961 12.4669 11.7236C12.4669 10.6511 13.2369 9.78022 14.1994 9.78022C15.1711 9.78022 15.9411 10.6602 15.9319 11.7236C15.9319 12.7961 15.1711 13.6669 14.1994 13.6669Z" fill="currentColor"/>
                            </svg>
                        </a>
                    </li>
                </ul>
    
                <!-- other footer elements -->
                <div class="flex flex-col md:flex-row text-sm md:justify-between justify-center items-center">
                    <div class="flex justify-center md:justify-between gap-x-3 py-5">
                        <a href="/privacy-policy" target="_blank" class="text-white hover:underline">Privacy policy</a>
                        <a href="/terms-of-service" target="_blank" class="text-white hover:underline">Terms of
                            service</a>
                    </div>
                    <div class="md:pt-0 pt-4">{{ new Date().getFullYear() }} Apex Fusion. All rights reserved.</div>
                </div>
            </footer>
        </div>
    </div>
</template>
