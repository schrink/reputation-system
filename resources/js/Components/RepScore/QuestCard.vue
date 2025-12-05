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
    UnlockIcon,
    LockIcon,
    Clock,
    CheckCircle
} from 'lucide-vue-next';
import Avatar from "@/Components/RepScore/Avatar.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import { Link } from '@inertiajs/vue3';
import { formatDistanceToNow, isBefore, parseISO } from 'date-fns';

const props = defineProps({
    quest: {
        type: Object,
        required: true
    },
    preferredGender: {
        type: String,
    },
    gridRef: {
        type: Object,
        default: null
    },
    allQuests: {
        type: Array,
        default: () => []
    },
    viewType: {
        type: String,
        default: 'grid'
    },
    index: {
        type: Number,
        default: 0
    }
});

const emit = defineEmits(['expand', 'hover']);
const { getCategoryColors } = useCategoryColors();

// Get the dominant category from quest activities
const dominantCategory = computed(() => {
    if (!props.quest.activities || props.quest.activities.length === 0) {
        // If this is a dependent quest, use parent's category
        if (props.quest.isDependentQuest && props.quest.parentQuest?.activities) {
            return props.quest.parentQuest.activities.reduce((max, current) =>
                current.points > max.points ? current : max
                , props.quest.parentQuest.activities[0]);
        }
        return null;
    }
    return props.quest.activities.reduce((max, current) =>
        current.points > max.points ? current : max
        , props.quest.activities[0]);
});

// Card styles based on category and type
const cardStyles = computed(() => {
    const categoryColor = dominantCategory.value ? getCategoryColors(dominantCategory.value.reputation_score_category_id) : null;

    // If it's a dependent quest, use gray gradient
    if (props.quest.isDependentQuest) {
        return {
            background: 'linear-gradient(to bottom, #1B1B1B, rgb(43, 43, 43))',
            iconBackground: 'rgb(43, 43, 43)',
            arrowColor: 'rgb(43, 43, 43)'
        };
    }

    return {
        background: categoryColor ?
            `linear-gradient(to bottom, #1B1B1B 60%, rgba(${categoryColor.color_rgb},0.8) 200%)` :
            'bg-gradient-to-br from-gray-900 to-gray-950',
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

// Add computed property for visible dependent quests
const visibleDependentQuests = computed(() => {
    if (!props.quest.dependent_quests) return [];
    return props.quest.dependent_quests.slice(0, 2);
});

// Add computed property for additional quests count
const additionalQuestsCount = computed(() => {
    if (!props.quest.dependent_quests) return 0;
    return Math.max(0, props.quest.dependent_quests.length - 2);
});

// Add computed property for locked dependents
const hasLockedDependents = computed(() => {
    // Check if quest has dependent quests
    if (!props.quest.dependent_quests?.length) {
        return false;
    }


    // Consider a quest as having locked dependents if it has any dependents
    // and is not a dependent quest itself
    return !props.quest.isDependentQuest && props.quest.dependent_quests.length > 0;
});

// Only show stacked cards if this is not a dependent quest and we're not expanded
const shouldShowStackedCards = computed(() => {
    return hasUnlockables.value && !isExpanded.value && !props.quest.isDependentQuest;
});

// Check if the quest is interactive (not locked and not a dependent quest)
const isInteractive = computed(() => {
    return !props.quest.isDependentQuest && props.quest.status !== 'locked';
});

const isExpanded = ref(false);
const cardElement = ref(null);

const toggleExpand = () => {
    // Only allow interaction if the card is interactive
    if (!isInteractive.value) return;

    isExpanded.value = !isExpanded.value;
    emit('expand', isExpanded.value);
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

// Reset expanded state when component is unmounted
onBeforeUnmount(() => {
    isExpanded.value = false;
    emit('expand', false);

    // Trigger a layout update when a card is removed
    if (props.gridRef && typeof props.gridRef.layout === 'function') {
        props.gridRef.layout();
    }
});

// Computed property for display status
const displayStatus = computed(() => {
    if (!props.quest.status || props.quest.status === 'new') return 'Not Started'; // Assuming 'new' means not started
    if (props.quest.status === 'not_started') return 'Not Started';
    return props.quest.status.charAt(0).toUpperCase() + props.quest.status.slice(1).replace('_', ' ');
});

// Computed property for relative expiry time
const expiryRelativeTime = computed(() => {
    if (!props.quest.expires_at) return null;
    
    try {
        const expiryDate = typeof props.quest.expires_at === 'string' 
            ? parseISO(props.quest.expires_at)
            : new Date(props.quest.expires_at);
        
        // Check if the quest is expired
        if (isBefore(expiryDate, new Date())) {
            return 'Expired';
        }
        
        // Format relative time
        const relativeTime = formatDistanceToNow(expiryDate, { addSuffix: false });
        return `Expires in ${relativeTime}`;
    } catch (error) {
        console.error('Error formatting expiry date:', error);
        return null;
    }
});

// Computed property to check if quest is expiring soon (within 7 days)
const isExpiringSoon = computed(() => {
    if (!props.quest.expires_at) return false;
    
    try {
        const expiryDate = typeof props.quest.expires_at === 'string' 
            ? parseISO(props.quest.expires_at)
            : new Date(props.quest.expires_at);
        
        const now = new Date();
        const sevenDaysFromNow = new Date(now.getTime() + (7 * 24 * 60 * 60 * 1000));
        
        return expiryDate > now && expiryDate <= sevenDaysFromNow;
    } catch (error) {
        return false;
    }
});

</script>

<template>
    <div ref="cardElement" class="quest-card-wrapper" :class="{
        'expanded': isExpanded,
        'dependent-quest': props.quest.isDependentQuest,
        'locked': props.quest.status === 'locked',
        'interactive': isInteractive,
        'has-locked-dependents': hasLockedDependents,
        'list-view': props.viewType === 'list'
    }">
        <!-- Main Card with hover handlers -->
        <div class="quest-main-card" @mouseenter="() => { toggleExpand(); emit('hover', true); }"
            @mouseleave="() => { toggleExpand(); emit('hover', false); }">
            <!-- Stacked Cards Effect -->
            <div class="stacked-cards">
                <!-- Main Card -->
                <div class="card main-card" :class="{ 'list-card': props.viewType === 'list' }"
                    :style="props.viewType === 'grid' ? { background: cardStyles.background } : {}">
                    <!-- Lock Overlay for Locked Status -->
                    <div v-if="quest.status === 'locked'" class="lock-overlay">
                        <Lock class="w-8 h-8 text-white/80" />
                    </div>

                    <template v-if="props.viewType === 'grid'">
                        <!-- Grid View Content -->
                        <!-- Activity Tags -->
                        <div class="absolute top-2 right-2 flex flex-col items-end gap-1">
                            <div v-if="quest.partner !== null" class="bg-[#313131] text-xs text-white px-2 py-1 rounded whitespace-nowrap">Partner Quest</div>
                            <div v-for="activity in quest.activities" :key="activity.id"
                                class="bg-[#313131] text-xs text-white px-2 py-1 rounded whitespace-nowrap">
                                {{ activity.name }}
                            </div>
                        </div>

                        <!-- Badge -->
                        <div class="flex items-center gap-2 mb-3 mt-8">
                            <!-- Display partner badge if partner is populated -->
                            <img v-if="quest.partner !== null && quest.partner.logo_image":src="'/storage/'+ quest.partner.logo_image" alt="Badge Icon"
                                class="w-16 h-16 object-contain rounded-sm bg-background" />
                            
                            <!-- ...or apply designated badge -->
                            <img v-else-if="quest.badge?.image_urls?.medium" :src="quest.badge.image_urls.medium" alt="Badge Icon"
                                class="w-16 h-16 rounded-full bg-background" />
                            
                            <!-- ...or use fallback badge when no images are available -->
                            <div v-else class="w-16 h-16 rounded-full bg-gray-600 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                </svg>
                            </div>
                        </div>

                        <p v-if="quest.partner !== null" class="text-[13px]">{{ quest.partner.name }}</p>
                        <!-- Title -->
                        <h3 class="text-white font-medium text-base mb-1 min-h-[3rem] line-clamp-2">{{ quest.title }}
                        </h3>

                        <!-- Expiring Soon Notice (moved here from footer) -->
                        <div v-if="isExpiringSoon" class="mb-2">
                            <div class="px-2 py-1 text-xs rounded flex items-center gap-1 bg-orange-500/30 text-white w-fit">
                                <Clock class="w-3 h-3 text-white" />
                                {{ expiryRelativeTime }}
                            </div>
                        </div>

                        <!-- Step indicator -->
                        <div class="text-white/60 text-xs mt-auto mb-3">{{ quest.steps_count }} {{ quest.steps_count > 1
                            ? 'Steps' : 'Step' }}</div>

                        <hr class="w-full border-t border-[#161616]/50 mb-3">

                        <!-- Footer -->
                        <div class="flex items-center justify-between">
                            <!-- Status or Points -->
                            <div class="flex items-center gap-1">
                                <div v-if="quest.isDependentQuest"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 bg-red-500/20 text-red-400">
                                    <Lock class="w-3 h-3" />
                                    Locked
                                </div>
                                <div v-else-if="quest.is_expired"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 bg-red-500/20 text-red-400">
                                    <AlertTriangle class="w-3 h-3" />
                                    Expired
                                </div>
                                <div v-else-if="quest.status === 'pending'"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 capitalize bg-yellow-500/20 text-yellow-400">
                                    <AlertTriangle class="w-3 h-3" />
                                    {{ displayStatus }}
                                </div>
                                <div v-else-if="quest.status === 'locked'"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 capitalize bg-red-500/20 text-red-400">
                                    <Lock class="w-3 h-3" />
                                    {{ displayStatus }}
                                </div>
                                <div v-else-if="quest.status === 'completed'"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 capitalize bg-green-500/20 text-green-400">
                                    <CheckCircle class="w-3 h-3" />
                                    {{ displayStatus }}
                                </div>
                                <div v-else-if="quest.revoked && quest.can_retry"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 capitalize bg-orange-500/20 text-orange-400">
                                    <AlertTriangle class="w-3 h-3" />
                                    Revoked - Can Retry
                                </div>
                                <div v-else-if="quest.revoked"
                                    class="px-2 py-0.5 text-xs rounded flex items-center gap-1 capitalize bg-red-500/20 text-red-400">
                                    <AlertTriangle class="w-3 h-3" />
                                    Revoked
                                </div>
                                <div v-else class="flex items-center gap-3">
                                    <div class="flex items-center gap-1" v-for="(activity, ind) in quest.activities"
                                        :key="ind">
                                        <Avatar :category-id="activity.reputation_score_category_id" :preferred-gender="preferredGender" :size="20" />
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
                            <div v-else class="text-white">
                                <ArrowRight
                                    class="w-4 h-4 transition-transform duration-200 ease-in-out group-hover:translate-x-1 text-white" />
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <!-- List View Content -->
                        <div class="flex items-center w-full h-full gap-4 relative list-view-content"
                            style="background: #1B1B1B; border: 1px solid; border-color: #353535; border-radius: 4px;"
                            :style="{
                                'border-left-color': `rgb(${getCategoryColors(dominantCategory?.reputation_score_category_id).color_rgb})`
                            }">




                            <!-- Content Container -->
                            <div class="flex flex-col pl-12 pr-6 py-8 flex-grow">
                                <div>
                                    <!-- Order Number -->
                                    <div class="absolute left-[18px] text-rep_ash">
                                        {{ String(props.index + 1).padStart(2, '0') }}
                                    </div>
                                    
                                    <!-- Conditionally adding "partner quest" card for partner quests -->
                                    <div v-if="quest.partner !== null" class="absolute top-0 right-0 inline-block bg-[#313131] text-xs text-white px-3 py-1.5 whitespace-nowrap inline-block">Partner Quest</div>
                                    <!-- Title -->
                                    <h3 class="text-white font-secondary text-base mb-2">{{ quest.title }}</h3>
                                    
                                    <!-- Expiring Soon Notice (moved here for list view) -->
                                    <div v-if="isExpiringSoon" class="mb-2">
                                        <div class="px-2 py-1 text-xs rounded flex items-center gap-1 bg-orange-500/30 text-white w-fit">
                                            <Clock class="w-3 h-3 text-white" />
                                            {{ expiryRelativeTime }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Activity Tags, Step Count, and Status -->
                                <div class="flex flex-wrap items-center gap-4 mt-2">
                                    <div class="flex flex-wrap gap-2">
                                        <div v-for="activity in quest.activities" :key="activity.id"
                                            class="bg-[#313131] text-xs text-white px-3 py-1.5 rounded-sm whitespace-nowrap">
                                            {{ activity.name }}
                                        </div>
                                        <!-- Expired Status Badge for List View -->
                                        <div v-if="quest.is_expired"
                                            class="px-2 py-1.5 text-xs rounded-sm flex items-center gap-1 bg-red-500/20 text-red-400">
                                            <AlertTriangle class="w-3 h-3" />
                                            Expired
                                        </div>
                                    </div>
                                    <div class="text-rep_ash text-xs">
                                        {{ quest.steps_count }} {{ quest.steps_count > 1 ? 'Steps' : 'Step' }}
                                    </div>
                                </div>

                                <!-- @todo hidden on below md: . Make into own component -->
                                <div class="md:hidden flex items-center justify-end gap-6 mt-4">
                                    <div class="flex items-center gap-1" v-for="(activity, ind) in quest.activities"
                                        :key="ind">
                                        <div class="flex items-center gap-2 text-xs">
                                            <Avatar :category-id="activity.reputation_score_category_id" :size="20" :preferred-gender="preferredGender" />
                                            <span class="text-white">{{ activity?.points }}pt</span>
                                        </div>
                                    </div>
                                    <!-- Arrow -->
                                    <div class="text-white">
                                        <ArrowRight
                                            class="w-6 h-6 transition-transform duration-200 ease-in-out group-hover:translate-x-1" />
                                    </div>
                                </div>
                            </div>

                            <!-- Points -->
                            <div class="hidden md:flex items-center gap-6 pr-6">
                                <!-- @todo - visible md: and above. Maybe make own component. -->
                                <div class="flex items-center gap-1" v-for="(activity, ind) in quest.activities"
                                    :key="ind">
                                    <div class="flex items-center gap-2 text-xs">
                                        <Avatar :category-id="activity.reputation_score_category_id" :preferred-gender="preferredGender" :size="32" />
                                        <span class="text-white">{{ activity?.points }}pt</span>
                                    </div>
                                </div>

                                <!-- Arrow -->
                                <div class="text-white">
                                    <ArrowRight
                                        class="w-6 h-6 transition-transform duration-200 ease-in-out group-hover:translate-x-1" />
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Link to quest details -->
            <Link v-if="isInteractive" :href="route('rep.quests-one', quest.id)" class="absolute inset-0 z-10">
            </Link>
        </div>

        <!-- Stacked cards container (moved outside main card) -->
        <div v-if="shouldShowStackedCards && props.viewType === 'grid'" class="unlockable-cards-container"
            :class="{ 'is-expanded': isExpanded }">
            <div v-for="(dependentQuest, index) in visibleDependentQuests" :key="dependentQuest.id"
                class="unlockable-card" :class="`stack-${index + 1}`" :style="{
                    background: cardStyles.background,
                    zIndex: visibleDependentQuests.length - index
                }">
                <!-- Darkening Overlay -->
                <div :class="`darkening-overlay stack-${index + 1}`"></div>

                <!-- Large Lock Icon for Locked Dependent Quests -->
                <div v-if="dependentQuest.status === 'locked'"
                    class="absolute inset-0 flex items-center justify-center z-10">
                    <div class="relative">
                        <div class="absolute inset-0 -m-8 bg-black/40 blur-xl rounded-full"></div>
                        <LockIcon class="w-16 h-16 text-white/90 relative z-10" />
                    </div>
                </div>

                <div class="flex h-full items-center justify-center relative z-[1]"
                    :class="{ 'opacity-50': dependentQuest.status === 'locked' }">
                    <div class="flex flex-col items-center gap-3">
                        <img v-if="dependentQuest.badge?.image_urls?.small" :src="dependentQuest.badge.image_urls.small" class="w-12 h-12 rounded-full"
                            alt="Unlockable badge" />
                        <!-- Fallback badge for dependent quests -->
                        <div v-else class="w-12 h-12 rounded-full bg-gray-600 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                            </svg>
                        </div>
                        <div class="text-white text-xs flex items-center gap-1">
                            <UnlockIcon class="w-3 h-3" />
                            <span>{{ dependentQuest.title }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional quests indicator -->
            <div v-if="additionalQuestsCount > 0" class="unlockable-card stack-more"
                :style="{ background: cardStyles.background }">
                <div class="darkening-overlay stack-more"></div>
                <div class="flex h-full items-center justify-center relative z-[1]">
                    <div class="text-white text-lg font-semibold flex items-center gap-2">
                        <UnlockIcon class="w-5 h-5" />
                        <span>+{{ additionalQuestsCount }} more</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.quest-card-wrapper {
    width: 100%;
    height: 100%;
    transition: all 0.3s ease;
    position: relative;
}

/* Add transition for opacity */
:deep(.quest-card-wrapper) {
    transition: opacity 0.3s ease;
}

/* Global styles for quest grid */
:deep(.quest-grid) {
    position: relative;
}

:deep(.quest-grid .quest-item) {
    transition: opacity 0.3s ease;
}

/* When a card with locked dependents is hovered, dim other cards */
.quest-card-wrapper.has-locked-dependents:hover {
    opacity: 1;
    z-index: 2;
}

/* Target all other quest items when a card with locked dependents is hovered */
.quest-card-wrapper.has-locked-dependents:hover~ :deep(.quest-item),
:deep(.quest-grid:has(.quest-card-wrapper.has-locked-dependents:hover) .quest-item:not(:has(.quest-card-wrapper.has-locked-dependents:hover)):not(:has(.quest-card-wrapper.dependent-quest))) {
    opacity: 0.7;
}

/* Keep dependent quests at full opacity */
:deep(.quest-grid:has(.quest-card-wrapper.has-locked-dependents:hover) .quest-item:has(.quest-card-wrapper.dependent-quest)) {
    opacity: 1;
}

.quest-card-wrapper.locked {
    pointer-events: none;
    cursor: not-allowed;
}

.quest-card-wrapper.locked .unlockable-card {
    opacity: 0.5;
}

.quest-card-wrapper.expanded .unlockable-card {
    opacity: 0;
    pointer-events: none;
    transform: none !important;
}

.quest-card-wrapper:not(.interactive) {
    pointer-events: none;
}

.quest-main-card {
    position: relative;
    height: 100%;
    width: 100%;
    cursor: pointer;
    border-radius: 0.5rem;
    overflow: visible;
    z-index: 20;
    /* Ensure main card is above stacked cards */
}

.stacked-cards {
    position: relative;
    width: 100%;
    height: 100%;
}

.card {
    position: relative;
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    padding: 1rem;
    display: flex;
    flex-direction: column;
}

.main-card {
    z-index: 10;
    position: relative;
}

.unlockable-cards-container {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 10;
    pointer-events: none;
    transition: all 0.3s ease;
}

.unlockable-cards-container.is-expanded {
    opacity: 0;
    transform: translateY(10px);
}

.unlockable-card {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    padding: 1rem;
    transform-origin: center center;
    transition: all 0.3s ease;
    pointer-events: none;
}

/* Stacking positions */
.unlockable-card.stack-1 {
    transform: translate(8px, 8px);
    z-index: 5;
}

.unlockable-card.stack-2 {
    transform: translate(16px, 16px);
    z-index: 4;
}

.unlockable-card.stack-3 {
    transform: translate(24px, 24px);
    z-index: 3;
}

.unlockable-card.stack-4 {
    transform: translate(32px, 32px);
    z-index: 2;
}

.unlockable-card.stack-5 {
    transform: translate(40px, 40px);
    z-index: 1;
}

/* Darkening overlays */
.darkening-overlay {
    position: absolute;
    inset: 0;
    border-radius: 0.5rem;
    pointer-events: none;
}

.darkening-overlay.stack-1 {
    background: rgba(0, 0, 0, 0.2);
}

.darkening-overlay.stack-2 {
    background: rgba(0, 0, 0, 0.3);
}

.darkening-overlay.stack-3 {
    background: rgba(0, 0, 0, 0.4);
}

.darkening-overlay.stack-4 {
    background: rgba(0, 0, 0, 0.5);
}

.darkening-overlay.stack-5 {
    background: rgba(0, 0, 0, 0.6);
}

/* Lock overlay styles */
.lock-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 0.5rem;
    z-index: 5;
}

/* Ensure the lock overlay doesn't interfere with hover effects */
.quest-card-wrapper:hover .unlockable-card .lock-overlay {
    transform: none;
}

.quest-card-wrapper.dependent-quest {
    opacity: 1;
    transform: none;
}

/* Ensure the card fills the grid item */
.card {
    height: 100%;
}

/* Debug indicator */
.debug-indicator {
    position: absolute;
    top: -20px;
    left: 0;
    background: red;
    color: white;
    padding: 2px 6px;
    font-size: 10px;
    border-radius: 4px;
    z-index: 100;
}

.unlockable-card.stack-more {
    transform: translate(24px, 24px);
    z-index: 1;
    background: rgba(0, 0, 0, 0.8) !important;
}

.darkening-overlay.stack-more {
    background: rgba(0, 0, 0, 0.4);
}

/* List view styles */
.quest-card-wrapper.list-view {
    min-height: 140px;
}

.quest-card-wrapper.list-view .quest-main-card {
    min-height: 140px;
}

.quest-card-wrapper.list-view .card {
    min-height: 140px;
    padding: 0;
}

.quest-card-wrapper.list-view .main-card {
    border-radius: 0;
    background: #111111 !important;
}

.quest-card-wrapper.list-view .list-view-content {
    min-height: 140px;
}

.quest-card-wrapper.list-view:hover .list-view-content {
    background: #232323 !important;
}
</style>