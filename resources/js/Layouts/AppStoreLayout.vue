<script setup>
import {ref, computed} from 'vue';
import {Head, Link, usePage} from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import NavLink from '@/Components/NavLink.vue';

const props = defineProps({
    title: String
});

const page = usePage();
const showingNavigationDropdown = ref(false);

// Add pencil icon to title when in local environment
const computedTitle = computed(() => {
    const isLocal = import.meta.env.VITE_APP_ENV === 'local';
    return isLocal ? `🧪 ${props.title}` : props.title;
});
</script>

<template>
    <div>
        <Head :title="computedTitle"/>

        <nav class="border-b border-gray-100">
            <div class="mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="shrink-0 flex items-center">
                            <Link href="/" class="flex items-center">
                                <ApplicationMark class="block h-9 w-auto"/>
                                <span class="ml-3 text-xl font-semibold text-gray-800">App Store</span>
                            </Link>
                        </div>

                        <!-- Navigation Links -->
                        <div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
                            <NavLink href="/" :active="page.url === '/'">
                                Apps
                            </NavLink>
                            <NavLink href="/highlights" :active="page.url.startsWith('/highlights')">
                                Highlights
                            </NavLink>
                            <NavLink href="/coming-soon" :active="page.url.startsWith('/coming-soon')">
                                Coming Soon
                            </NavLink>

                            <NavLink href="/submit" :active="page.url.startsWith('/submit')">
                                Submit
                            </NavLink>
                        </div>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ml-6">
                        <!-- Authentication Links -->
                        <div class="ml-3 relative">
                            <Link href="/profile" class="text-gray-600 hover:text-gray-800">
                                {{ page.props.auth.user.name }}
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Responsive Navigation Menu -->
            <div :class="{ 'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown }"
                 class="sm:hidden">
                <div class="pt-2 pb-3 space-y-1">
                    <NavLink href="/apps" :active="page.url.startsWith('/apps')">Apps</NavLink>
                    <NavLink href="/highlights" :active="page.url.startsWith('/highlights')">Highlights</NavLink>
                    <NavLink href="/coming-soon" :active="page.url.startsWith('/coming-soon')">Coming Soon</NavLink>
                    <NavLink href="/submit" :active="page.url.startsWith('/submit')">Submit</NavLink>
                </div>
            </div>
        </nav>

        <main class="py-6 bg-white">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <slot/>
            </div>
        </main>
    </div>
</template>
