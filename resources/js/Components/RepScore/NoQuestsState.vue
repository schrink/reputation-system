<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';


const props = defineProps({
    onRefresh: {
        type: Function,
        default: () => {}
    },
    onCreate: {
        type: Function,
        default: () => {}
    }
});

const isAnimating = ref(false);
const glitchEffect = ref(false);
const canvasRef = ref(null);
const gridRef = ref(null);

// Matrix-like digital rain effect
onMounted(() => {
    const canvas = canvasRef.value;
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const fontSize = 14;
    const columns = Math.floor(canvas.width / fontSize);

    // Array to store the y position of each column
    const drops = Array(columns).fill(0);

    // Characters to display
    const chars = "01アイウエオカキクケコサシスセソタチツテトナニヌネノハヒフヘホマミムメモヤユヨラリルレロワヲン";

    const draw = () => {
        // Semi-transparent black to create fade effect
        ctx.fillStyle = "rgba(0, 0, 0, 0.05)";
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        ctx.fillStyle = "#0F0"; // Green text
        ctx.font = `${fontSize}px monospace`;

        for (let i = 0; i < drops.length; i++) {
            // Random character
            const text = chars[Math.floor(Math.random() * chars.length)];

            // x = i * fontSize, y = drops[i] * fontSize
            ctx.fillText(text, i * fontSize, drops[i] * fontSize);

            // Randomly reset some drops to top
            if (drops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                drops[i] = 0;
            }

            // Increment y coordinate
            drops[i]++;
        }
    };

    const interval = setInterval(draw, 33);

    // Grid scan effect
    if (gridRef.value) {
        const scanLine = document.createElement('div');
        scanLine.className = 'absolute left-0 w-full h-[2px] bg-orange-500 opacity-50 z-10 pointer-events-none';
        scanLine.style.boxShadow = '0 0 10px 2px rgba(249, 115, 22, 0.7)';
        gridRef.value.appendChild(scanLine);

        let position = 0;
        const height = gridRef.value.clientHeight;

        const animateScanLine = () => {
            position = (position + 1) % height;
            scanLine.style.top = `${position}px`;
            requestAnimationFrame(animateScanLine);
        };

        animateScanLine();
    }

    // Trigger glitch animation
    const glitchInterval = setInterval(() => {
        glitchEffect.value = true;
        setTimeout(() => glitchEffect.value = false, 200);
    }, 5000);

    // Animation sequence
    const timer = setTimeout(() => {
        isAnimating.value = true;
    }, 1000);

    // Cleanup
    onBeforeUnmount(() => {
        clearInterval(interval);
        clearInterval(glitchInterval);
        clearTimeout(timer);
    });
});
</script>

<template>
    <div ref="gridRef" class="relative m-10 mt-0 font-secondary min-h-[500px] rounded-lg border border-background_rep bg-background_rep overflow-hidden">
        <!-- Canvas background -->
        <canvas ref="canvasRef" class="absolute top-0 left-0 w-full h-full opacity-20 pointer-events-none" />

        <!-- Grid lines -->
        <div class="absolute inset-0 grid grid-cols-12 grid-rows-6 gap-px pointer-events-none">
            <div v-for="i in 72" :key="i" class="border border-gray-800/20" />
        </div>

        <!-- Glitch elements -->
        <Transition>
            <template v-if="glitchEffect">
                <div class="absolute inset-0">
                    <div class="absolute inset-0 bg-red-500/10 z-10 transform -translate-x-1" />
                    <div class="absolute inset-0 bg-blue-500/10 z-10 transform translate-x-1" />
                </div>
            </template>
        </Transition>

        <!-- Central content -->
        <div class="absolute inset-0 flex flex-col items-center justify-center p-8 z-20">
            <!-- Icon container -->
            <div class="mb-8 relative">
                <div class="w-32 h-32 rounded-full bg-black border-4 border-orange-500 flex items-center justify-center relative overflow-hidden">
                    <div class="absolute inset-0 bg-gradient-to-b from-transparent via-orange-500/20 to-orange-500/10"></div>

                    <!-- Circular progress -->
                    <svg class="absolute inset-0" width="100%" height="100%" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="46" fill="none" stroke="#27272a" stroke-width="2" />
                        <circle 
                            cx="50" 
                            cy="50" 
                            r="46" 
                            fill="none" 
                            stroke="#f97316" 
                            stroke-width="2" 
                            stroke-linecap="round"
                            :stroke-dasharray="289.27"
                            :stroke-dashoffset="0"
                            class="transition-all duration-1000"
                        />
                    </svg>

                    <!-- Plus icon -->
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="animate-pulse">
                        <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="#f97316" stroke-width="2" />
                        <path d="M8 12H16" stroke="#f97316" stroke-width="2" stroke-linecap="round" />
                        <path d="M12 8V16" stroke="#f97316" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <!-- Tech elements around icon -->
                <div class="absolute -inset-4">
                    <div 
                        v-for="(angle, i) in [0, 45, 90, 135, 180, 225, 270, 315]" 
                        :key="i"
                        class="absolute w-2 h-2 bg-orange-500 animate-pulse"
                        :style="{
                            left: `calc(50% + ${Math.cos(angle * Math.PI / 180) * 72}px)`,
                            top: `calc(50% + ${Math.sin(angle * Math.PI / 180) * 72}px)`,
                            transform: 'translate(-50%, -50%)',
                            animationDelay: `${i * 100}ms`
                        }"
                    />
                </div>
            </div>

            <!-- Text content -->
            <div :class="['text-center', { 'animate-text-glitch': glitchEffect }]">
                <h3 class="text-3xl font-bold mb-2 text-orange-500 font-secondary">NO MORE QUESTS AVAILABLE</h3>
                <div class="h-1 w-32 bg-gradient-to-r from-transparent via-orange-500 to-transparent mx-auto mb-4"></div>
                <p class="text-gray-400 max-w-md mx-auto mb-8 font-mono">
                    System scan complete. No active quest data found in your profile. Initialize new quest parameters or refresh connection.
                </p>
            </div>


        </div>

        <!-- HUD elements -->
        <div class="absolute inset-0 pointer-events-none">
            <!-- Corner elements -->
            <div class="absolute top-0 left-0 w-16 h-16 border-t-2 border-l-2 border-orange-500"></div>
            <div class="absolute top-0 right-0 w-16 h-16 border-t-2 border-r-2 border-orange-500"></div>
            <div class="absolute bottom-0 left-0 w-16 h-16 border-b-2 border-l-2 border-orange-500"></div>
            <div class="absolute bottom-0 right-0 w-16 h-16 border-b-2 border-r-2 border-orange-500"></div>

            <!-- Status indicators -->
            <div class="absolute top-4 left-4 flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-green-500 animate-pulse"></div>
                <span class="text-xs text-green-500">SYSTEM ACTIVE</span>
            </div>

            <div class="absolute top-4 right-4 text-xs text-gray-500">
                ID: 7X-92A-F3 | SCAN COMPLETE
            </div>

            <div class="absolute bottom-4 left-4 text-xs text-gray-500">
                REPUTATION LEVEL: PENDING
            </div>

            <div class="absolute bottom-4 right-4 text-xs text-gray-500">
                SYSTEM v2.4.7
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes glitch {
    0% { transform: translate(0); }
    20% { transform: translate(-2px, 2px); }
    40% { transform: translate(-2px, -2px); }
    60% { transform: translate(2px, 2px); }
    80% { transform: translate(2px, -2px); }
    100% { transform: translate(0); }
}

.animate-glitch {
    animation: glitch 0.2s linear infinite;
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