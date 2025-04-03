<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Head } from '@inertiajs/vue3';
import ApplicationMark from "@/Components/ApplicationMark.vue";

const title = "403 - Forbidden";
const glitchEffect = ref(false);
const canvasRef = ref(null);
const gridRef = ref(null);
const coordinates = ref([]);

// Generate random coordinates for the background effect
onMounted(() => {
    const canvas = canvasRef.value;
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    // Matrix rain effect
    const fontSize = 14;
    const columns = Math.floor(canvas.width / fontSize);
    const drops = Array(columns).fill(0);
    const chars = "403アクセス禁止権限がありませんセキュリティ違反検出";

    const draw = () => {
        ctx.fillStyle = "rgba(0, 0, 0, 0.05)";
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        ctx.fillStyle = "#0F0";
        ctx.font = `${fontSize}px monospace`;

        for (let i = 0; i < drops.length; i++) {
            const text = chars[Math.floor(Math.random() * chars.length)];
            ctx.fillText(text, i * fontSize, drops[i] * fontSize);

            if (drops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                drops[i] = 0;
            }
            drops[i]++;
        }
    };

    // Generate random coordinates
    for (let i = 0; i < 20; i++) {
        coordinates.value.push({
            x: Math.random() * 100,
            y: Math.random() * 100,
            delay: i * 0.1
        });
    }

    const interval = setInterval(draw, 33);

    // Glitch effect interval
    const glitchInterval = setInterval(() => {
        glitchEffect.value = true;
        setTimeout(() => glitchEffect.value = false, 200);
    }, 3000);

    // Cleanup
    onBeforeUnmount(() => {
        clearInterval(interval);
        clearInterval(glitchInterval);
    });
});

// Role colors from LandingPage
const roleColors = {
    citizen: '#F25041',
    sentinel: '#F5841F',
    mason: '#077368',
    senator: '#1087C9'
};
</script>

<template>
    <div>
        <Head :title="title" />
        
        <div class="bg-[#161616] min-h-screen">
            <!-- Navigation Bar (Apex Fusion Style) -->
            <nav class="relative" style="z-index:22">
                <div class="max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3">
                    <a href="/" class="text-white hover:text-rep_primary transition-colors flex items-center">
                        <ApplicationMark class="block h-5 w-auto"/>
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
            
            <!-- 403 Content -->
            <div ref="gridRef" class="relative flex items-center justify-center p-4">
                <canvas ref="canvasRef" class="fixed top-0 left-0 w-full h-full opacity-20 pointer-events-none" />

                <!-- Main container -->
                <div class="relative bg-[#161616] border border-blue-500/30 rounded-lg overflow-hidden p-8 max-w-4xl w-full my-16">
                    <!-- Grid overlay -->
                    <div class="absolute inset-0 grid grid-cols-12 grid-rows-6 gap-px pointer-events-none">
                        <div v-for="i in 72" :key="i" class="border border-gray-800/20" />
                    </div>

                    <!-- Glitch effect -->
                    <div v-if="glitchEffect" class="absolute inset-0">
                        <div class="absolute inset-0 bg-blue-500/10 transform -translate-x-1" />
                        <div class="absolute inset-0 bg-red-500/10 transform translate-x-1" />
                    </div>

                    <!-- Content -->
                    <div class="relative z-10 text-center py-8">
                        <!-- Security icon -->
                        <div class="mx-auto w-24 h-24 mb-8 relative">
                            <svg class="w-full h-full text-blue-500" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z" />
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span class="text-3xl font-bold text-white font-mono">403</span>
                            </div>
                        </div>

                        <!-- Error message -->
                        <div :class="['space-y-4', { 'animate-text-glitch': glitchEffect }]">
                            <h1 class="text-4xl font-bold text-blue-500 font-secondary">ACCESS DENIED</h1>
                            <div class="h-1 w-32 bg-gradient-to-r from-transparent via-blue-500 to-transparent mx-auto"></div>
                            <p class="text-gray-400 max-w-2xl mx-auto font-mono">
                                Your security clearance is insufficient for accessing this sector of Apex Fusion. Security protocols have flagged this attempt.
                            </p>
                            
                            <!-- Security joke -->
                            <div class="mt-6 p-4 border border-dashed border-blue-500/50 rounded-lg max-w-xl mx-auto">
                                <div class="text-blue-400 font-bold mb-2 flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                    <span>BIOMETRIC VERIFICATION REQUIRED</span>
                                </div>
                                <p class="text-gray-300 text-sm mb-3">
                                    To proceed, please place your entire face against the screen for retinal scan.
                                </p>
                                <div class="w-32 h-32 mx-auto bg-blue-500/20 rounded-full border-2 border-blue-500/40 flex items-center justify-center relative">
                                    <svg class="w-16 h-16 text-blue-400" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-8 h-8 text-blue-300 opacity-75" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                    </svg>
                                </div>
                                <p class="text-xs text-gray-500 mt-3 italic">
                                    * Scanning may take 3-5 business days. Please maintain contact with screen until complete.
                                </p>
                            </div>
                        </div>

                        <!-- Roles badges - Apex Fusion specific -->
                        <div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-2xl mx-auto">
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.citizen + '33' }">
                                <div class="font-bold text-[#F25041]">Citizen</div>
                                <div class="text-xs text-gray-400">Clearance Denied</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.sentinel + '33' }">
                                <div class="font-bold text-[#F5841F]">Sentinel</div>
                                <div class="text-xs text-gray-400">Alert Triggered</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.mason + '33' }">
                                <div class="font-bold text-[#077368]">Mason</div>
                                <div class="text-xs text-gray-400">Access Restricted</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.senator + '33' }">
                                <div class="font-bold text-[#1087C9]">Senator</div>
                                <div class="text-xs text-gray-400">Verification Failed</div>
                            </div>
                        </div>

                        <!-- Action button -->
                        <a href="/" 
                            class="inline-block mt-8 px-8 py-3 bg-blue-500 text-black font-bold rounded-lg 
                                   hover:bg-blue-400 transition-colors relative overflow-hidden group">
                            <span class="relative z-10">RETURN TO AUTHORIZED AREA</span>
                            <div class="absolute inset-0 bg-gradient-to-r from-blue-400 to-blue-600 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
                        </a>
                    </div>

                    <!-- HUD elements -->
                    <div class="absolute inset-0 pointer-events-none">
                        <!-- Corner brackets -->
                        <div class="absolute top-0 left-0 w-16 h-16 border-t-2 border-l-2 border-blue-500"></div>
                        <div class="absolute top-0 right-0 w-16 h-16 border-t-2 border-r-2 border-blue-500"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 border-b-2 border-l-2 border-blue-500"></div>
                        <div class="absolute bottom-0 right-0 w-16 h-16 border-b-2 border-r-2 border-blue-500"></div>

                        <!-- Status indicators -->
                        <div class="absolute top-4 left-4 flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-blue-500 animate-pulse"></div>
                            <span class="text-xs text-blue-500">SECURITY ALERT</span>
                        </div>

                        <div class="absolute top-4 right-4 text-xs text-gray-500">
                            ALERT CODE: APEX-403-{{ Math.random().toString(16).slice(2, 8).toUpperCase() }}
                        </div>

                        <div class="absolute bottom-4 left-4 text-xs text-gray-500">
                            SECURITY PROTOCOL: ACTIVE
                        </div>

                        <div class="absolute bottom-4 right-4 text-xs text-gray-500">
                            ACCESS LEVEL: INSUFFICIENT
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(2); opacity: 0.5; }
}

@keyframes glitch {
    0% { transform: translate(0); }
    20% { transform: translate(-2px, 2px); }
    40% { transform: translate(-2px, -2px); }
    60% { transform: translate(2px, 2px); }
    80% { transform: translate(2px, -2px); }
    100% { transform: translate(0); }
}

.glitch-text {
    text-shadow: 
        0.05em 0 0 rgba(0, 0, 255, 0.75),
        -0.025em -0.05em 0 rgba(255, 255, 255, 0.75),
        0.025em 0.05em 0 rgba(0, 0, 255, 0.75);
    animation: glitch 500ms infinite;
}

@keyframes textGlitch {
    0% {
        opacity: 1;
        transform: translate(0);
        text-shadow: 0 0 0 transparent;
    }
    20% {
        opacity: 0.9;
        transform: translate(-2px, 2px);
        text-shadow: -2px 0 #0000ff, 2px 2px #ffffff;
    }
    40% {
        opacity: 0.8;
        transform: translate(-2px, -2px);
        text-shadow: 2px 0 #0000ff, -2px -2px #ffffff;
    }
    60% {
        opacity: 0.9;
        transform: translate(2px, 2px);
        text-shadow: 2px 0 #0000ff, -2px -2px #ffffff;
    }
    80% {
        opacity: 0.8;
        transform: translate(2px, -2px);
        text-shadow: -2px 0 #0000ff, 2px 2px #ffffff;
    }
    100% {
        opacity: 1;
        transform: translate(0);
        text-shadow: 0 0 0 transparent;
    }
}

.animate-text-glitch {
    animation: textGlitch 0.2s linear;
}
</style> 