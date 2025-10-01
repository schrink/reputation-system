<script setup>
import { Head } from '@inertiajs/vue3';
import ApplicationMark from "@/Components/ApplicationMark.vue";

const props = defineProps({
    errorTypes: Array
});
</script>

<template>
    <div>
        <Head title="Error Page Testing" />
        
        <div class="bg-[#161616] min-h-screen">
            <!-- Navigation Bar (Apex Fusion Style) -->
            <nav class="relative" style="z-index:22">
                <div class="max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3">
                    <a href="/" class="text-white hover:text-rep_primary transition-colors flex items-center">
                        <ApplicationMark class="block h-5 w-auto" />
                        <span class="ml-3 text-sm font-mono">Apex Fusion Reputation System</span>
                    </a>
                    
                    <!-- Main nav links -->
                    <ul class="flex font-secondary text-[14px]">
                        <li>
                            <a class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
                            href="/">
                                Home
                            </a>
                        </li>
                        <li>
                            <a class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
                            href="/dashboard">
                                Dashboard
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <!-- Content -->
            <div class="relative flex items-center justify-center p-4">
                <!-- Main container -->
                <div class="relative bg-[#161616] border border-[#F25041]/30 rounded-lg overflow-hidden p-8 max-w-4xl w-full my-16">
                    <!-- Grid overlay -->
                    <div class="absolute inset-0 grid grid-cols-12 grid-rows-6 gap-px pointer-events-none">
                        <div v-for="i in 72" :key="i" class="border border-gray-800/20" />
                    </div>

                    <!-- Content -->
                    <div class="relative z-10 text-center py-8">
                        <h1 class="text-4xl font-bold text-[#F25041] font-secondary mb-8">APEX FUSION ERROR TESTING</h1>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl mx-auto">
                            <div v-for="errorType in errorTypes" :key="errorType.code" 
                                 class="p-6 rounded-lg border border-gray-700 hover:border-[#F25041]/50 transition-colors">
                                <h2 class="text-2xl font-bold text-white mb-4">{{ errorType.code }} - {{ errorType.name }}</h2>
                                
                                <div class="space-y-4">
                                    <!-- View rendered page directly -->
                                    <a :href="`/test/${errorType.code}`" 
                                       class="block w-full px-4 py-2 bg-[#F25041]/20 text-[#F25041] font-bold rounded-lg 
                                              hover:bg-[#F25041]/30 transition-colors">
                                        View rendered page
                                    </a>
                                    
                                    <!-- Trigger real error -->
                                    <a :href="`/errors/trigger/${errorType.code}`" 
                                       class="block w-full px-4 py-2 bg-gray-800 text-white font-bold rounded-lg 
                                              hover:bg-gray-700 transition-colors">
                                        Trigger real error
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- HUD elements -->
                    <div class="absolute inset-0 pointer-events-none">
                        <!-- Corner brackets -->
                        <div class="absolute top-0 left-0 w-16 h-16 border-t-2 border-l-2 border-[#F25041]"></div>
                        <div class="absolute top-0 right-0 w-16 h-16 border-t-2 border-r-2 border-[#F25041]"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 border-b-2 border-l-2 border-[#F25041]"></div>
                        <div class="absolute bottom-0 right-0 w-16 h-16 border-b-2 border-r-2 border-[#F25041]"></div>

                        <!-- Status indicators -->
                        <div class="absolute top-4 left-4 flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-[#F25041] animate-pulse"></div>
                            <span class="text-xs text-[#F25041]">TEST MODE</span>
                        </div>

                        <div class="absolute top-4 right-4 text-xs text-gray-500">
                            APEX-TEST-{{ Math.random().toString(16).slice(2, 8).toUpperCase() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template> 