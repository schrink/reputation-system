<script setup>
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import EventVoucher from '@/Components/RepScore/EventVoucher.vue';
import { Head } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>
<template>
    
    <Head>
        <title>Reputation Score</title>
    </Head>
    <div class="relative min-h-screen flex flex-col items-center justify-center overflow-hidden bg-[#121212]">
        <!-- Background image -->
        <div class="absolute inset-0 z-0">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0a0a0a]/95 via-[#0a0a0a]/85 to-[#0a0a0a]/70 z-10"></div>
            <img 
            src="https://hebbkx1anhila5yf.public.blob.vercel-storage.com/image-XZ1TE0uOnvNYZvhMqvVR1hVQCPkW33.png" 
            alt="Futuristic characters" 
            class="absolute top-0 right-0 h-full w-auto max-w-none object-cover object-right"
            />
        </div>
        <!-- Navigation Bar (Apex Fusion Style) -->
        <nav class="relative" style="z-index:22">
            <div class="max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3">
                <a href="/" class="text-white hover:text-rep_primary transition-colors flex items-center">
                    <ApplicationMark class="block h-5 w-auto"/>
                    <span class="ml-3 text-sm font-mono">Apex Fusion</span>
                </a>
                
    </div>
</nav>

<EventVoucher />

</div>
</template>