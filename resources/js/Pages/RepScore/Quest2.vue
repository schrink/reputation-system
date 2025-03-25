<script setup>
import {Head, Link, usePage, router} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from '@/Layouts/RepScoreLayoutFullMenu.vue';
import {ref, computed, watch, onMounted, onBeforeUnmount, nextTick} from 'vue';
import Avatar from "@/Components/RepScore/Avatar.vue";
import CollapsibleFilterSection from "@/Components/RepScore/CollapsibleFilterSection.vue";
import Slider from '@vueform/slider'
import '@vueform/slider/themes/default.css'
import QuestCard from "@/Components/RepScore/QuestCard.vue";
import Isotope from 'isotope-layout';

const props = defineProps({
    quests: Object,
    filters: Object,
    filterOptions: Object,
});

// Isotope grid reference
const gridRef = ref(null);
const isotopeInstance = ref(null);
const questGridElement = ref(null);
const isotopeInitialized = ref(false);

// Initialize Isotope after DOM is loaded
onMounted(() => {
    // Use a short delay to ensure DOM is fully rendered
    setTimeout(() => {
        initIsotope();
        
        // Set animation delay for each card
        setCardAnimationDelays();
    }, 100);
});

// Set custom animation delays for each card
const setCardAnimationDelays = () => {
    if (!questGridElement.value) return;
    
    const cards = questGridElement.value.querySelectorAll('.quest-card-wrapper');
    cards.forEach((card, index) => {
        card.style.setProperty('--item-index', index);
    });
};

// Initialize Isotope function
const initIsotope = () => {
    if (!questGridElement.value) return;
    
    // Destroy existing instance if it exists
    if (isotopeInstance.value) {
        isotopeInstance.value.destroy();
    }
    
    // Create new Isotope instance
    isotopeInstance.value = new Isotope(questGridElement.value, {
        itemSelector: '.quest-card-wrapper',
        percentPosition: true,
        layoutMode: 'fitRows',
        transitionDuration: '0.4s',
        stagger: 30,
        hiddenStyle: {
            opacity: 0,
            transform: 'scale(0.9) translateY(20px)'
        },
        visibleStyle: {
            opacity: 1,
            transform: 'scale(1) translateY(0)'
        },
        fitRows: {
            gutter: 24
        }
    });
    
    isotopeInitialized.value = true;
    
    // Force a layout to ensure all items are positioned correctly
    setTimeout(() => {
        if (isotopeInstance.value) {
            isotopeInstance.value.layout();
        }
    }, 100);
};

// Clean up Isotope instance when component is unmounted
onBeforeUnmount(() => {
    if (isotopeInstance.value) {
        isotopeInstance.value.destroy();
    }
});

// Watch for changes to quests data
watch(() => props.quests.data, (newQuests, oldQuests) => {
    if (!isotopeInitialized.value) return;
    
    // Short delay to ensure DOM has updated with new cards
    setTimeout(() => {
        if (isotopeInstance.value) {
            isotopeInstance.value.reloadItems();
            isotopeInstance.value.arrange({
                transitionDuration: '0.6s'
            });
            
            // Reset animation delays
            setCardAnimationDelays();
        } else {
            initIsotope();
        }
    }, 100);
}, { deep: true });

// Filter state
const search = ref(props.filters.search || '');
const selectedCategories = ref(props.filters.categories || []);
const selectedActivities = ref(props.filters.activities || []);
const selectedStatuses = ref(props.filters.statuses || []);
const selectedLabels = ref(props.filters.labels || []);
const selectedStepCount = ref(props.filters.step_count || []);
const selectedPoints = ref([props.filters.min_points || 0, props.filters.max_points || 1000]);

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Debounced filter application
const debouncedApplyFilters = debounce(() => {
    applyFilters();
}, 300); // 300ms delay

// Watch for changes in all filters
watch(search, () => debouncedApplyFilters());
watch(selectedCategories, () => applyFilters(), { deep: true });
watch(selectedActivities, () => applyFilters(), { deep: true });
watch(selectedStatuses, () => applyFilters(), { deep: true });
watch(selectedLabels, () => applyFilters(), { deep: true });
watch(selectedStepCount, () => applyFilters(), { deep: true });
watch(selectedPoints, () => applyFilters(), { deep: true });

// Sorting
const sortOptions = [
{value: 'newest', label: 'Newest First'},
{value: 'points_asc', label: 'Points (Low to High)'},
{value: 'points_desc', label: 'Points (High to Low)'},
];
const selectedSort = ref('newest'); // Always default to newest

// Filter submission
function applyFilters() {
    const params = {
        search: search.value,
        categories: selectedCategories.value,
        activities: selectedActivities.value,
        statuses: selectedStatuses.value,
        labels: selectedLabels.value,
        min_points: selectedPoints.value[0],
        max_points: selectedPoints.value[1],
        step_count: selectedStepCount.value,
        sort: selectedSort.value,
    };
    
    // First hide all items with animation before sending the request
    if (isotopeInstance.value) {
        // Add a fadeOut class to all items that will be removed
        const currentItems = questGridElement.value.querySelectorAll('.quest-card-wrapper');
        currentItems.forEach(item => {
            item.classList.add('isotope-hidden');
        });
        
        // Wait for the animation to complete before making the request
        setTimeout(() => {
            router.get(route('quests2.index'), params, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onSuccess: () => {
                    // Need to wait for Vue to render the new items before initializing Isotope
                    setTimeout(() => {
                        if (isotopeInstance.value) {
                            isotopeInstance.value.destroy();
                        }
                        initIsotope();
                        
                        // Force another layout after a brief delay to catch any late updates
                        setTimeout(() => {
                            if (isotopeInstance.value) {
                                isotopeInstance.value.layout();
                            }
                        }, 300);
                    }, 100);
                }
            });
        }, 400); // Match this to your desired exit animation duration
    } else {
        // If no Isotope instance, just make the request
        router.get(route('quests2.index'), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true
        });
    }
}
</script>

<template>
    <RepScoreLayoutFullMenu>
        <Head title="Quests"/>
        
        <div class=" min-h-screen  max-w-7xl mx-auto  p-6">
            
            <h1 class="text-4xl">Your Quests</h1>
            
            <div class="flex items-center gap-4 mt-12">
                <!-- Search bar -->
                <div class="flex-1 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-2">
                        <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                        class="w-4 h-4"
                        >
                        <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                        />
                    </svg>
                </span>
                <input
                type="text"
                v-model="search"
                placeholder="Search by title, activity, category, or status..."
                class="w-full bg-background_rep text-white rounded border p-2 pl-8"
                />
            </div>
            
            <!-- Sort by -->
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-300">Sort by</span>
                <select
                v-model="selectedSort"
                @change="applyFilters"
                class="bg-background_rep text-white rounded p-2">
                <option
                v-for="option in sortOptions"
                :value="option.value"
                :key="option.value"
                >
                {{ option.label }}
            </option>
        </select>
    </div>
    
    <!-- View buttons -->
    <div class="flex items-center space-x-2">
        <span class="text-sm text-gray-300">View</span>
        <button class="bg-[#353535] text-white rounded p-2">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                d="M0 7.11111V0H7.11111V7.11111H0ZM0 16V8.88889H7.11111V16H0ZM8.88889 7.11111V0H16V7.11111H8.88889ZM8.88889 16V8.88889H16V16H8.88889Z"
                fill="white"/>
            </svg>
            
        </button>
        <button class="bg-gray-800  rounded p-2">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                d="M0.999512 17.2001V13.6H4.59958V17.2001H0.999512ZM6.39961 17.2001V13.6H18.9998V17.2001H6.39961ZM0.999512 11.8V8.1999H4.59958V11.8H0.999512ZM6.39961 11.8V8.1999H18.9998V11.8H6.39961ZM0.999512 6.39987V2.7998H4.59958V6.39987H0.999512ZM6.39961 6.39987V2.7998H18.9998V6.39987H6.39961Z"
                fill="#5F6368"/>
            </svg>
            
        </button>
    </div>
</div>

<h2 class="text-xl font-semibold mt-8 text-white ">Filter by:</h2>
<div class="flex gap-8 mt-4">
    
    <!-- Filters Sidebar -->
    <div class="w-64 shrink-0 rounded-lg shadow-lg" style="height: fit-content;">
        
        
        <!-- Categories -->
        <div class="mb-6">
            <CollapsibleFilterSection title="Categories">
                
                <div
                v-for="(category, index) in filterOptions.categories"
                :key="category"
                class="text-gray-300 mb-1"
                >
                <label class="inline-flex items-center gap-2">
                    <input
                    type="checkbox"
                    v-model="selectedCategories"
                    :value="category"
                    class=""
                    >
                    <Avatar :size="24" :category-id="index"/>
                    <span>{{ category }}</span>
                </label>
            </div>
        </CollapsibleFilterSection>
    </div>
    
    <!-- Activities (Quest Type) -->
    <div class="mb-6">
        <CollapsibleFilterSection title="Activities">
            <div
            v-for="activity in filterOptions.activities"
            :key="activity"
            class="text-gray-300 mb-1"
            >
            <label class="inline-flex items-center gap-2">
                <input
                type="checkbox"
                v-model="selectedActivities"
                :value="activity"
                class=""
                >
                <span>{{ activity }}</span>
            </label>
        </div>
    </CollapsibleFilterSection>
</div>

<!-- Statuses -->
<div class="mb-6">
    <CollapsibleFilterSection title="Status">
        <div
        v-for="status in filterOptions.statuses"
        :key="status"
        class="text-gray-300 mb-1"
        >
        <label class="inline-flex items-center gap-2">
            <input
            type="checkbox"
            v-model="selectedStatuses"
            :value="status"
            class=""
            >
            <span>{{ status }}</span>
        </label>
    </div>
</CollapsibleFilterSection>
</div>

<!-- Points Range -->
<div class="mb-6">
    <CollapsibleFilterSection title="Points Range">
        <div class="text-gray-300">
            <Slider v-model="selectedPoints" :min="0" :max="filterOptions.max_points" :step="10"
            
            class="slider-red"/>
        </div>
        
    </CollapsibleFilterSection>
</div>

<!-- Labels (Types) -->
<div class="mb-6">
    <CollapsibleFilterSection title="Types">
        <div
        v-for="label in filterOptions.labels"
        :key="label"
        class="text-gray-300 mb-1"
        >
        <label class="inline-flex items-center gap-2">
            <input
            type="checkbox"
            v-model="selectedLabels"
            :value="label"
            class=""
            >
            <span>{{ label }}</span>
        </label>
    </div>
</CollapsibleFilterSection>
</div>

<!-- Step Count -->
<div class="mb-6">
    <CollapsibleFilterSection title="Step Count">
        <div
        v-for="step_count in filterOptions.step_counts"
        :key="step_count"
        class="text-gray-300 mb-1 text-[var(--current-category-color)]"
        >
        <label class="inline-flex items-center gap-2">
            <input
            type="checkbox"
            v-model="selectedStepCount"
            :value="step_count"
            class=""
            >
            <span>{{ step_count }}</span>
        </label>
    </div>
</CollapsibleFilterSection>
</div>

<!--                    <button-->
<!--                        @click="applyFilters"-->
<!--                        class="w-full bg-green-600 hover:bg-green-500 text-white font-semibold py-2 rounded transition-colors"-->
<!--                    >-->
<!--                        Apply Filters-->
<!--                    </button>-->
</div>

<!-- Main Content -->
<div class="flex-1">
    <!-- Quest Grid -->
    <div ref="questGridElement" class="quest-grid">
        <QuestCard
            v-for="quest in quests.data"
            :key="quest.id"
            :quest="quest"
            :gridRef="isotopeInstance"
        />
    </div>
</div>
</div>
</div>
</RepScoreLayoutFullMenu>
</template>
<style scoped>

input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    width: 16px;
    height: 16px;
    border-radius: 0;
    outline: none;
    transition: background-color 0.2s;
    cursor: pointer;
    --tw-ring-color: none !important;
    border: 1px solid #353535;
    background-color: transparent;
}

input[type="checkbox"]:checked {
    background-color: #22c55e;
    border-color: #22c55e;
}

input[type="text"] {
    --tw-ring-color: none !important;
}

input[type="text"]:focus, select:focus {
    --tw-ring-color: none !important;
    border-color: #f27b50;
}

/* Isotope grid styles */
.quest-grid {
    width: 100%;
    margin: 0 auto;
    min-height: 400px; /* Ensure grid has height even when empty */
    position: relative;
}

.quest-grid:after {
    content: '';
    display: block;
    clear: both;
}

/* Transition effects */
.quest-card-wrapper {
    float: left;
    width: calc(33.333% - 16px);
    margin-bottom: 24px;
    transition: transform 0.5s, opacity 0.5s !important;
    position: relative;
    will-change: transform, opacity;
}

/* Enhanced animations for Isotope */
.quest-grid .quest-card-wrapper {
    opacity: 0;
    transform: scale(0.9) translateY(20px);
    animation: fadeInUp 0.6s forwards;
    animation-delay: calc(var(--item-index, 0) * 0.05s);
}

/* Exit animation class */
.isotope-hidden {
    animation: fadeOutDown 0.4s forwards !important;
}

@keyframes fadeOutDown {
    from {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
    to {
        opacity: 0;
        transform: scale(0.9) translateY(20px);
    }
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Responsive grid */
@media (max-width: 1024px) {
    .quest-card-wrapper {
        width: calc(50% - 12px);
    }
}

@media (max-width: 640px) {
    .quest-card-wrapper {
        width: 100%;
    }
}

.slider-red {
    --slider-height: 3px;
    margin-top: 38px;
    margin-bottom: 10px;
    overflow: visible !important;
    
    --slider-bg: rgba(242, 80, 65, 0.2);
    --slider-connect-bg: #F25041;
    --slider-tooltip-bg: #EF4444;
    --slider-handle-ring-color: #EF444430;
}
</style>
