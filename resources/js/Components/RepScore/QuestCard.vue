<script setup>
import { computed, ref, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { 
    ArrowRight, 
    User, 
    Video, 
    Lock, 
    AlertTriangle, 
    MessageCircle, 
    Twitter, 
    Database, 
    Code,
    UnlockIcon
} from 'lucide-vue-next';
import Avatar from "@/Components/RepScore/Avatar.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import { Link } from '@inertiajs/vue3';
import Isotope from 'isotope-layout';

const props = defineProps({
    quest: {
        type: Object,
        required: true
    },
    gridRef: {
        type: Object,
        default: null
    }
});

const {getCategoryColors} = useCategoryColors();

// Get the dominant category from quest activities
const dominantCategory = computed(() => {
    if (!props.quest.activities || props.quest.activities.length === 0) return null;
    return props.quest.activities.reduce((max, current) => 
    current.points > max.points ? current : max
    , props.quest.activities[0]);
});

// Card styles based on category and type
const cardStyles = computed(() => {
    const categoryColor = dominantCategory.value ? getCategoryColors(dominantCategory.value.reputation_score_category_id) : null;
    
    return {
        background: categoryColor ? 
        `linear-gradient(to bottom, #1B1B1B, rgba(${categoryColor.color_rgb}, 0.5))` : 
        'bg-gradient-to-br from-gray-900/80 to-gray-950',
        iconBackground: categoryColor ? 
        `rgb(${categoryColor.color_rgb})` : 
        'bg-gray-500',
        arrowColor: categoryColor ? 
        `rgb(${categoryColor.color_rgb})` : 
        'rgb(156, 163, 175)'
    };
});

// For dependency stack visuals
const hasDependencies = computed(() => {
    return props.quest.dependencies && props.quest.dependencies.length > 0;
});

// For unlockable quests stack visuals and animation
const hasUnlockables = computed(() => {
    return props.quest.dependent_quests && props.quest.dependent_quests.length > 0;
});

const isExpanded = ref(false);
const cardElement = ref(null);

const toggleExpand = () => {
    isExpanded.value = !isExpanded.value;
    
    // Use a more reliable method to trigger Isotope layout
    setTimeout(() => {
        if (props.gridRef) {
            if (typeof props.gridRef.layout === 'function') {
                props.gridRef.layout();
            } else if (typeof props.gridRef.arrange === 'function') {
                props.gridRef.arrange({
                    transitionDuration: '0.4s'
                });
            }
        }
    }, 50); // Slightly longer delay to ensure DOM has updated
};

// Get icon based on quest type
const getIcon = (type) => {
    const icons = {
        'social-media': MessageCircle,
        'network-activity': Database,
        'stake-pool-operator': Database,
        'dapp-development': Code,
        'apex-learn': Video,
        'quiz': AlertTriangle,
    };
    return icons[type] || AlertTriangle;
};

// Handle component mounting
onMounted(() => {
    // Allow time for the card to be properly rendered
    setTimeout(() => {
        if (props.gridRef && typeof props.gridRef.layout === 'function') {
            props.gridRef.layout();
        }
    }, 50);
});

// Clean up when component is unmounted
onBeforeUnmount(() => {
    isExpanded.value = false;
    
    // Trigger a layout update when a card is removed
    if (props.gridRef && typeof props.gridRef.layout === 'function') {
        props.gridRef.layout();
    }
});
</script>

<template>
    <div ref="cardElement" class="quest-card-wrapper" :class="{ 'expanded': isExpanded }">
        <!-- Main Card -->
        <div class="quest-main-card" @mouseenter="toggleExpand" @mouseleave="toggleExpand">
            <!-- Stacked Cards Effect (visible in grid) -->
            <div class="stacked-cards">
                <!-- Main Card -->
                <div 
                    class="card main-card"
                    :style="{ background: cardStyles.background }"
                >
                    <!-- Activity Tags -->
                    <div class="absolute top-2 right-2 flex flex-col items-end gap-1">
                        <div v-for="activity in quest.activities" :key="activity.id" class="bg-[#313131] text-xs text-white px-2 py-1 rounded whitespace-nowrap">
                            {{ activity.name }}
                        </div>
                    </div>
                    
                    <!-- Badge -->
                    <div class="flex items-center gap-2 mb-3 mt-8">
                        <img
                            :src="quest.badge?.image_urls?.medium"
                            alt="Badge Icon"
                            class="w-16 h-16 rounded-full bg-background"
                        />
                    </div>
                    
                    <!-- Title -->
                    <h3 class="text-white font-medium text-base mb-1 min-h-[3rem] line-clamp-2">{{ quest.title }}</h3>
                    
                    <!-- Step indicator -->
                    <div class="text-white/60 text-xs mt-auto mb-3">{{ quest.steps_count }} Step</div>
                    
                    <hr class="w-full border-t border-[#161616]/50 mb-3">
                    
                    <!-- Footer -->
                    <div class="flex items-center justify-between">
                        <!-- Status or Points -->
                        <div class="flex items-center gap-1">
                            <div 
                                v-if="quest.status !== 'new'" 
                                class="px-2 py-0.5 text-xs rounded flex items-center gap-1"
                                :class="quest.status === 'pending' ? 'bg-yellow-500/20 text-yellow-400' : quest.status === 'locked' ? 'bg-red-500/20 text-red-400' : 'bg-green-500/20 text-green-400'"
                            >
                                <Lock v-if="quest.status === 'locked'" class="w-3 h-3" />
                                <AlertTriangle v-else-if="quest.status === 'pending'" class="w-3 h-3" />
                                {{ quest.status }}
                            </div>
                            <div v-else class="flex items-center gap-3">
                                <div
                                    class="flex items-center gap-1"
                                    v-for="(activity, ind) in quest.activities"
                                    :key="ind"
                                >
                                    <Avatar 
                                        :category-id="activity.reputation_score_category_id"
                                        :size="20"
                                    />
                                    <span class="text-white text-xs">{{ activity?.points }}pt</span>
                                </div>
                            </div>
                        </div>

                        <!-- Unlockable indicator -->
                        <div v-if="hasUnlockables" class="flex items-center gap-1 text-green-400">
                            <UnlockIcon class="w-4 h-4" />
                            <span class="text-xs">{{ quest.dependent_quests.length }}</span>
                        </div>

                        <!-- Arrow -->
                        <div v-else class="text-white/70">
                            <ArrowRight 
                                class="w-4 h-4 transition-transform duration-200 ease-in-out group-hover:translate-x-1" 
                                :style="{ color: cardStyles.arrowColor }"
                            />
                        </div>
                    </div>
                </div>
                
                <!-- Unlockable Cards (stacked behind if present) -->
                <template v-if="hasUnlockables">
                    <div 
                        v-for="(dependentQuest, index) in quest.dependent_quests.slice(0, 3)" 
                        :key="dependentQuest.id"
                        class="card stacked-unlockable-card"
                        :class="`stack-${index+1}`"
                        :style="{
                            background: 'linear-gradient(to bottom, #1B1B1B, rgba(34, 197, 94, 0.2))',
                            zIndex: -1 - index
                        }"
                    >
                        <div class="flex h-full items-center justify-center">
                            <div class="flex flex-col items-center gap-3">
                                <img 
                                    :src="dependentQuest.badge?.image_urls?.small" 
                                    class="w-12 h-12 rounded-full" 
                                    alt="Unlockable badge"
                                />
                                <div class="text-green-400 text-xs flex items-center gap-1">
                                    <UnlockIcon class="w-3 h-3" />
                                    <span>{{ dependentQuest.title }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            
            <!-- Link to quest details -->
            <Link 
                :href="route('rep.quests', quest.id)"
                class="absolute inset-0 z-10"
            ></Link>
        </div>
        
    </div>
</template>

<style scoped>
.quest-card-wrapper {
    width: 100%;
    transition: all 0.4s ease-in-out;
    height: auto;
    margin-bottom: 30px;
}

.quest-main-card {
    position: relative;
    height: 290px;
    width: 100%;
    cursor: pointer;
    border-radius: 0.5rem;
    overflow: hidden;
}

.stacked-cards {
    position: relative;
    width: 100%;
    height: 100%;
}

.card {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease-in-out;
}

.stacked-unlockable-card {
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.main-card {
    z-index: 10;
}

.stack-1 {
    transform:  translateX(-5px) translateY(5px);
    transition: transform 0.3s ease-in-out;
}

.stack-2 {
    transform:  translateX(-10px) translateY(10px);
    transition: transform 0.3s ease-in-out;
}

.stack-3 {
    transform: translateX(-15px) translateY(15px);
    transition: transform 0.3s ease-in-out;
}

/* Isotope animation for dependent quests */
.dependent-quests {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
    height: 0;
    opacity: 0;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.dependent-quests.visible {
    opacity: 1;
    height: 160px;
    margin-bottom: 20px;
}

.dependent-quest-card {
    flex: 1;
    min-width: 150px;
    height: 160px;
    border-radius: 0.5rem;
    background-color: #1B1B1B;
    border: 1px solid rgba(34, 197, 94, 0.3);
    transition: all 0.3s ease-in-out;
    transform: translateY(20px);
    opacity: 0;
}

.dependent-quests.visible .dependent-quest-card {
    transform: translateY(0);
    opacity: 1;
    transition-delay: 0.1s;
}

/* Hover effects */
.quest-card-wrapper:hover .stacked-unlockable-card.stack-1 {
    transform: rotate(3deg) translateX(10px);
}

.quest-card-wrapper:hover .stacked-unlockable-card.stack-2 {
    transform: rotate(6deg) translateX(15px);
}

.quest-card-wrapper:hover .stacked-unlockable-card.stack-3 {
    transform: rotate(9deg) translateX(20px);
}

/* Ensure Isotope transitions are smooth */
.quest-card-wrapper {
    transition-property: transform, opacity;
    transition-duration: 0.4s;
}
</style> 