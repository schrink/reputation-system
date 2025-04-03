<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Head } from '@inertiajs/vue3';
import ApplicationMark from "@/Components/ApplicationMark.vue";

// Add any other Apex Fusion specific components
// import RepButton from "@/Components/RepButton.vue";

const title = "404 - Page Not Found";
const glitchEffect = ref(false);
const canvasRef = ref(null);
const gridRef = ref(null);
const coordinates = ref([]);
const jokeState = ref(0);
const foundItems = ref([]);
const scanningGrid = ref(Array(9).fill(false));
const recoveryProgress = ref(0);
const scanningActive = ref(false);

const possibleItems = [
    { name: "Reality Fragment", color: "text-purple-400" },
    { name: "404 Error Cookie", color: "text-yellow-400" },
    { name: "Lost Pixel Cluster", color: "text-blue-400" },
    { name: "Quantum Data Shard", color: "text-green-400" },
    { name: "Void Memory Cache", color: "text-red-400" },
    { name: "Digital Artifact", color: "text-orange-400" },
    { name: "Corrupted Byte", color: "text-pink-400" },
    { name: "Missing Link", color: "text-indigo-400" },
    { name: "Page Not Found Note", color: "text-teal-400" },
];

const possibleJokes = [
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "The page was last seen on Ethereum. It's waiting for gas fees to drop before returning.", color: "text-gray-400" },
            { text: "Current status: Stuck in a blockchain with 404 confirmations needed.", color: "text-gray-400" },
            { text: "ERROR: Smart contract executing 'find_page()' ran out of gas.", color: "text-orange-400" },
            { text: "Expected return: After the next crypto bull run (or when someone pays the ransom in Bitcoin).", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "The page is currently installing one of 347 critical updates (13% complete).", color: "text-gray-400" },
            { text: "It's been preparing to restart for approximately 7 hours.", color: "text-gray-400" },
            { text: "ERROR: INSIGNIFICANT.DLL missing. DRIVER_IRQL_NOT_LESS_OR_EQUAL (or as we call it, Tuesday).", color: "text-orange-400" },
            { text: "Expected return: Please do not turn off your dimension. Maybe try again in Safe Mode?", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "Neural analysis detected this page was hallucinated by an AI model.", color: "text-gray-400" },
            { text: "The model exceeded its token limit while trying to generate the page content.", color: "text-gray-400" },
            { text: "ERROR: Prompt engineering required to recover page fragments.", color: "text-orange-400" },
            { text: "Expected return: Would you like a verbose, yet oddly non-specific response instead?", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "Your page has been converted into an NFT and sold for 0.0001 ETH.", color: "text-gray-400" },
            { text: "Current owner: Anonymous wallet beginning with 0xdEaD.", color: "text-gray-400" },
            { text: "ERROR: Decentralized voting to return your page failed due to lack of quorum.", color: "text-orange-400" },
            { text: "Expected return: Once web3 finally delivers on its promises (any day now).", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "This page has been innovatively redesigned as premium content.", color: "text-gray-400" },
            { text: "It's now 0.3mm thinner and requires a proprietary browser extension.", color: "text-gray-400" },
            { text: "ERROR: Your current hardware is not supported for this page rendering.", color: "text-orange-400" },
            { text: "Expected return: With the PRO MAX version (starting at $1,999).", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "Your page is undergoing peer review before being deployed to Cardano.", color: "text-gray-400" },
            { text: "The academic verification process is currently in phase 3 of 157.", color: "text-gray-400" },
            { text: "ERROR: Unexpected delay in Vasil hard fork consensus.", color: "text-orange-400" },
            { text: "Expected return: Soon™ (Developers assure us it's worth the wait).", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "$ find / -name 'your_page.html'", color: "text-gray-400" },
            { text: "Permission denied. Are you running as sudo?", color: "text-gray-400" },
            { text: "ERROR: Segmentation fault (core dumped). Did you read the man pages?", color: "text-orange-400" },
            { text: "Expected return: Have you tried 'apt-get update && apt-get upgrade' yet?", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "Your page has been spotted as a low-resolution avatar in the virtual realm.", color: "text-gray-400" },
            { text: "It's currently attending a virtual meeting that could've been an email.", color: "text-gray-400" },
            { text: "ERROR: Insufficient polygons to render page content.", color: "text-orange-400" },
            { text: "Expected return: Once we figure out what virtual reality is actually for.", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "Question: Where is my page? [closed as duplicate]", color: "text-gray-400" },
            { text: "Marked as duplicate of 'Where are my socks after laundry?'", color: "text-gray-400" },
            { text: "ERROR: This query has been downvoted for lack of minimal reproducible example.", color: "text-orange-400" },
            { text: "Last comment: 'I found a workaround but won't share how I did it. Solved!'", color: "text-blue-400" }
        ]
    },
    {
        title: "SYSTEM REPORT:",
        lines: [
            { text: "There is no page. The page is only in your mind.", color: "text-gray-400" },
            { text: "Tracing glitches in the system... anomaly detected in sector 404.", color: "text-gray-400" },
            { text: "ERROR: Something has been changed. Déjà vu detected.", color: "text-orange-400" },
            { text: "Would you like the blue pill (go home) or the red pill (keep searching)?", color: "text-blue-400" }
        ]
    }
];

const startScanning = () => {
    scanningActive.value = true;
    recoveryProgress.value = 0;
    const interval = setInterval(() => {
        recoveryProgress.value += Math.random() * 5;
        if (recoveryProgress.value >= 50) {
            clearInterval(interval);
            scanningActive.value = false;
            advanceJoke();
        }
    }, 200);
};

const addFoundItem = (gridIndex) => {
    if (scanningGrid.value[gridIndex]) return;
    
    scanningGrid.value[gridIndex] = true;
    const randomItem = possibleItems[Math.floor(Math.random() * possibleItems.length)];
    const timestamp = new Date().toLocaleTimeString();
    foundItems.value.push({ 
        ...randomItem, 
        timestamp,
        id: Date.now() 
    });
    
    recoveryProgress.value = Math.min(100, recoveryProgress.value + Math.random() * 15);
};

const advanceJoke = () => {
    if (jokeState.value === 0) {
        jokeState.value = 1;
    } else if (jokeState.value === 1 && recoveryProgress.value >= 50) {
        jokeState.value = 2;
    } else if (jokeState.value === 2) {
        jokeState.value = 3;
    }
};

const getRandomJoke = () => {
    return possibleJokes[Math.floor(Math.random() * possibleJokes.length)];
};

const currentJoke = ref(getRandomJoke());

const refreshJoke = () => {
    currentJoke.value = getRandomJoke();
};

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
    const chars = "404エラー見つかりませんでしたシステム停止中ご迷惑をおかけして申し訳ございません";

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
                        <span class="ml-3 text-sm font-mono">Apex Fusion</span>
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
            
            <!-- 404 Content -->
            <div ref="gridRef" class="relative flex items-center justify-center p-4">
                <canvas ref="canvasRef" class="fixed top-0 left-0 w-full h-full opacity-20 pointer-events-none" />

                <!-- Main container -->
                <div class="relative bg-[#161616] border border-orange-500/30 rounded-lg overflow-hidden p-8 max-w-4xl w-full my-16">
                    <!-- Grid overlay -->
                    <div class="absolute inset-0 grid grid-cols-12 grid-rows-6 gap-px pointer-events-none">
                        <div v-for="i in 72" :key="i" class="border border-gray-800/20" />
                    </div>

                    <!-- Glitch effect -->
                    <div v-if="glitchEffect" class="absolute inset-0">
                        <div class="absolute inset-0 bg-red-500/10 transform -translate-x-1" />
                        <div class="absolute inset-0 bg-blue-500/10 transform translate-x-1" />
                    </div>

                    <!-- Content -->
                    <div class="relative z-10 text-center py-8">
                        <!-- Error code -->
                        <div class="mb-8 relative inline-block">
                            <div class="text-9xl font-bold text-orange-500 font-mono glitch-text">
                                404
                            </div>
                            <div class="absolute -inset-4 opacity-50">
                                <div v-for="coord in coordinates" 
                                    :key="coord.x"
                                    class="absolute w-1 h-1 bg-orange-500"
                                    :style="{
                                        left: `${coord.x}%`,
                                        top: `${coord.y}%`,
                                        animation: `pulse 2s infinite ${coord.delay}s`
                                    }"
                                />
                            </div>
                        </div>

                        <!-- Error message -->
                        <div :class="['space-y-4', { 'animate-text-glitch': glitchEffect }]">
                            <h1 class="text-4xl font-bold text-orange-500 font-secondary">REALITY BREACH DETECTED</h1>
                            <div class="h-1 w-32 bg-gradient-to-r from-transparent via-orange-500 to-transparent mx-auto"></div>
                            <p class="text-gray-400 max-w-2xl mx-auto font-mono">
                                Target coordinates not found in Apex Fusion's dimensional planes. Reality mapping systems offline.
                            </p>
                            
                            <!-- Interactive 404 Game -->
                            <div class="mt-6 p-4 border border-dashed border-orange-500/50 rounded-lg max-w-xl mx-auto">
                                <div class="text-orange-400 font-bold mb-2">🎮 404 RECOVERY PROTOCOL</div>
                                
                                <div v-if="jokeState === 0">
                                    <p class="text-gray-300 text-sm mb-3">
                                        We detected fragments of the lost page scattered across the digital void. Would you like to attempt recovery?
                                    </p>
                                    <div class="flex justify-center space-x-4">
                                        <button @click="startScanning" 
                                                :disabled="scanningActive"
                                                class="px-4 py-2 bg-orange-500/30 text-orange-500 rounded-lg hover:bg-orange-500/50 transition-colors relative overflow-hidden">
                                            <span :class="{ 'opacity-0': scanningActive }">Initiate Recovery Sequence</span>
                                            <div v-if="scanningActive" class="absolute inset-0 flex items-center justify-center">
                                                <div class="animate-spin h-5 w-5 border-2 border-orange-500 rounded-full border-t-transparent"></div>
                                            </div>
                                        </button>
                                        <a href="/" class="px-4 py-2 bg-gray-500/30 text-gray-400 rounded-lg hover:bg-gray-500/50 transition-colors">
                                            Avoid the protocol
                                        </a>
                                    </div>
                                </div>
                                
                                <div v-else-if="jokeState === 1" class="text-center">
                                    <p class="text-gray-300 text-sm mb-3">
                                        Recovery in progress... Please click on the glitching areas to stabilize the quantum field.
                                    </p>
                                    <div class="grid grid-cols-3 gap-2 max-w-md mx-auto mb-4">
                                        <div v-for="(scanned, i) in scanningGrid" :key="i" 
                                             @click="addFoundItem(i)" 
                                             class="h-16 bg-gray-800/50 rounded flex items-center justify-center cursor-pointer hover:bg-gray-700/50 transition-all overflow-hidden relative"
                                             :class="{ 
                                                'animate-pulse': i % 3 === 1 && !scanned,
                                                'bg-blue-500/20': scanned
                                             }">
                                            <div v-if="!scanned">
                                                <span class="text-green-500 font-mono text-xs" v-if="i % 4 === 0">01101</span>
                                                <span class="text-red-500 font-mono text-xs" v-else-if="i % 3 === 0">ERROR</span>
                                                <span class="text-blue-500 font-mono text-xs" v-else-if="i % 2 === 0">404</span>
                                            </div>
                                            <div v-else class="text-blue-400">
                                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </div>
                                            <div v-if="!scanned" class="absolute inset-0 bg-gradient-to-r from-transparent via-white/10 to-transparent -translate-x-full animate-shimmer"/>
                                        </div>
                                    </div>
                                    <div class="mb-4 bg-gray-800/50 rounded-full h-2 overflow-hidden">
                                        <div class="h-full bg-orange-500 transition-all duration-1000" :style="{ width: recoveryProgress + '%' }" />
                                    </div>
                                    <button @click="advanceJoke" 
                                            :disabled="recoveryProgress < 50"
                                            :class="{
                                                'opacity-50 cursor-not-allowed': recoveryProgress < 50,
                                                'hover:bg-orange-500/50': recoveryProgress >= 50
                                            }"
                                            class="px-4 py-2 bg-orange-500/30 text-orange-500 rounded-lg transition-colors">
                                        Continue Recovery
                                    </button>
                                </div>
                                
                                <div v-else-if="jokeState === 2">
                                    <p class="text-gray-300 text-sm mb-3">
                                        Recovery partially successful! We found these fragments from the void:
                                    </p>
                                    <div class="bg-black/40 p-3 rounded-lg max-h-28 overflow-y-auto mb-3">
                                        <div v-if="foundItems.length === 0" class="text-gray-500 text-xs italic">
                                            No items recovered yet. Click the grid elements to find fragments.
                                        </div>
                                        <div v-for="(item, index) in foundItems" :key="index" 
                                             class="flex items-center justify-between mb-1 last:mb-0 px-2 py-1 rounded hover:bg-white/5">
                                            <div class="flex items-center">
                                                <span class="text-xs text-orange-400 mr-2">•</span>
                                                <span class="text-xs" :class="item.color">{{ item.name }}</span>
                                            </div>
                                            <span class="text-xs text-gray-500">{{ item.timestamp }}</span>
                                        </div>
                                    </div>
                                    <div class="flex justify-center space-x-4">
                                        <button @click="advanceJoke" class="px-4 py-2 bg-orange-500/30 text-orange-500 rounded-lg hover:bg-orange-500/50 transition-colors">
                                            Attempt Final Reconstruction
                                        </button>
                                        <button @click="addFoundItem" class="px-4 py-2 bg-green-500/30 text-green-500 rounded-lg hover:bg-green-500/50 transition-colors relative group">
                                            Find More Fragments
                                            <span class="absolute -top-2 -right-2 w-5 h-5 bg-green-500 rounded-full text-xs text-black flex items-center justify-center">
                                                {{ foundItems.length }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                                
                                <div v-else class="text-center">
                                    <p class="text-gray-300 text-sm mb-4">
                                        Final reconstruction analysis complete! After analyzing {{ foundItems.length }} fragments, we've discovered that...
                                    </p>
                                    <div class="bg-black/40 p-4 rounded-lg mb-4 text-left">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-green-400 font-mono text-xs">> {{ currentJoke.title }}</p>
                                            <button @click="refreshJoke" class="text-xs text-gray-500 hover:text-orange-500 transition-colors">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                            </button>
                                        </div>
                                        <p v-for="(line, index) in currentJoke.lines" :key="index" :class="[line.color, 'font-mono text-xs mb-2']">> {{ line.text }}</p>
                                    </div>
                                    <div class="flex justify-center space-x-4">
                                        <a href="/" class="px-4 py-2 bg-orange-500/30 text-orange-500 rounded-lg hover:bg-orange-500/50 transition-colors">
                                            Return to Our Dimension
                                        </a>
                                        <button @click="jokeState = 0; foundItems = []; scanningGrid = Array(9).fill(false); recoveryProgress = 0; refreshJoke();" 
                                                class="px-4 py-2 bg-blue-500/30 text-blue-500 rounded-lg hover:bg-blue-500/50 transition-colors">
                                            Try Another Recovery
                                        </button>
                                    </div>
                                </div>
                                
                                <p class="text-xs text-gray-500 mt-3 italic">
                                    * Recovery process is entirely fictional. Lost pages may actually be in the backseat of the developer's car along with their missing socks.
                                </p>
                            </div>
                        </div>

                        <!-- Roles badges - Apex Fusion specific -->
                        <div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-2xl mx-auto">
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.citizen + '33' }">
                                <div class="font-bold text-[#F25041]">Citizen</div>
                                <div class="text-xs text-gray-400">Access Denied</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.sentinel + '33' }">
                                <div class="font-bold text-[#F5841F]">Sentinel</div>
                                <div class="text-xs text-gray-400">Connection Lost</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.mason + '33' }">
                                <div class="font-bold text-[#077368]">Mason</div>
                                <div class="text-xs text-gray-400">Build Failed</div>
                            </div>
                            <div class="p-3 rounded-lg" :style="{ backgroundColor: roleColors.senator + '33' }">
                                <div class="font-bold text-[#1087C9]">Senator</div>
                                <div class="text-xs text-gray-400">Vote Interrupted</div>
                            </div>
                        </div>

                        <!-- Action button -->
                        <a href="/" 
                            class="inline-block mt-8 px-8 py-3 bg-orange-500 text-black font-bold rounded-lg 
                                   hover:bg-orange-400 transition-colors relative overflow-hidden group">
                            <span class="relative z-10">RETURN TO APEX FUSION</span>
                            <div class="absolute inset-0 bg-gradient-to-r from-orange-400 to-orange-600 transform scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></div>
                        </a>
                    </div>

                    <!-- HUD elements -->
                    <div class="absolute inset-0 pointer-events-none">
                        <!-- Corner brackets -->
                        <div class="absolute top-0 left-0 w-16 h-16 border-t-2 border-l-2 border-orange-500"></div>
                        <div class="absolute top-0 right-0 w-16 h-16 border-t-2 border-r-2 border-orange-500"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 border-b-2 border-l-2 border-orange-500"></div>
                        <div class="absolute bottom-0 right-0 w-16 h-16 border-b-2 border-r-2 border-orange-500"></div>

                        <!-- Status indicators -->
                        <div class="absolute top-4 left-4 flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-red-500 animate-pulse"></div>
                            <span class="text-xs text-red-500">SYSTEM ERROR</span>
                        </div>

                        <div class="absolute top-4 right-4 text-xs text-gray-500">
                            ERROR CODE: APEX-404-{{ Math.random().toString(16).slice(2, 8).toUpperCase() }}
                        </div>

                        <div class="absolute bottom-4 left-4 text-xs text-gray-500">
                            DIMENSIONAL COORDINATES: FUSION-NEXUS-VOID
                        </div>

                        <div class="absolute bottom-4 right-4 text-xs text-gray-500">
                            APEX ENGINE v3.4.4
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
        0.05em 0 0 rgba(255, 0, 0, 0.75),
        -0.025em -0.05em 0 rgba(0, 255, 0, 0.75),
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
        text-shadow: -2px 0 #ff0000, 2px 2px #00ff00;
    }
    40% {
        opacity: 0.8;
        transform: translate(-2px, -2px);
        text-shadow: 2px 0 #ff0000, -2px -2px #00ff00;
    }
    60% {
        opacity: 0.9;
        transform: translate(2px, 2px);
        text-shadow: 2px 0 #ff0000, -2px -2px #00ff00;
    }
    80% {
        opacity: 0.8;
        transform: translate(2px, -2px);
        text-shadow: -2px 0 #ff0000, 2px 2px #00ff00;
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