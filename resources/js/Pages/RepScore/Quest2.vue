    <script setup>
    import { Head, Link, usePage, router } from '@inertiajs/vue3';
    import RepScoreLayoutFullMenu from '@/Layouts/RepScoreLayoutFullMenu.vue';
    import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
    import Avatar from "@/Components/RepScore/Avatar.vue";
    import CollapsibleFilterSection from "@/Components/RepScore/CollapsibleFilterSection.vue";
    import Slider from '@vueform/slider'
    import '@vueform/slider/themes/default.css'
    import QuestCard from "@/Components/RepScore/QuestCard.vue";
    import { TransitionGroup } from 'vue';
    import DailyStreakWidget from "@/Components/RepScore/DailyStreakWidget.vue";
    import NoQuestsState from "@/Components/RepScore/NoQuestsState.vue";
    import useDimension from '@/Composables/useDimension';
    import FilterChip from './Quest2/components/FilterChip.vue';
    import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
    import SortByOptionsMobile from './Quest2/components/SortByOptionsMobile.vue';
    import { toast } from 'vue3-toastify';
    
    const page = usePage()
    const categories = page.props.repScoreCategories;

    const props = defineProps({
        quests: Object,
        filters: Object,
        filterOptions: Object,
        streakData: Object,
    });

    // Reactive array for displayed quests
    const displayedQuests = ref(props.quests);
    const hoveredQuestWithDependents = ref(null);

    const { width } = useDimension(100)
    const lgTailwindScreenSize = 1024; // tailwind md screen size px
    const isMobileScreenWidth = computed(()=> width.value < lgTailwindScreenSize)

    // View type state
    const isMobileFiltersOpen = ref(false)
    const isMobileSortBoxOpen = ref(false)
    const viewType = ref(!isMobileScreenWidth.value ? 'grid' : 'list'); // 'grid' or 'list'

    // Forcing list view on smaller, mobile screens
    watch(isMobileScreenWidth, ()=> {
        if(isMobileScreenWidth && viewType.value === 'grid') {
            viewType.value = 'list'
        }
    })
    
    // Category color of the logged in user
    const reputationScoreCategoryColor = computed(() => {
        const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
        return selectedCategory.id === 1 ? '#F25041' : selectedCategory.color;
    });

    const preferredGender = computed(() => page.props.auth.user.profile?.['preferredGender'] ?? 'masculine');
    
    // Computing the class to apply for the slider. 
    // Changes bg color to red, green, orange, blue, depending on selected category of logged in user
    const sliderClass = computed(()=>{
        const selectedCategory = page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1 ]
        switch (selectedCategory.id) {
            case 1:
                return 'slider-red'
            case 2:
                // Code to execute if variable equals value2
                return 'slider-green'
            case 3:
                return 'slider-orange'
            case 4:
                return 'slider-orange'
            // use default red color if something goes wrong
            default:
                return 'slider-red'
        }
    })
    
    function scrollToTop(){
        window.scrollTo({top:0, behavior:'instant'})
    }

    // Grid configuration
    const layout = ref([]);
    const colNum = ref(3);
    const rowHeight = ref(290);
    const margin = ref([24, 24]);
    const isDraggable = ref(false);
    const isResizable = ref(false);
    const responsive = ref(true);
    const breakpoints = { lg: 1200, md: 996, sm: 768, xs: 480, xxs: 0 };
    const cols = { lg: 3, md: 2, sm: 2, xs: 1, xxs: 1 };

    // Calculate initial layout
    const calculateLayout = (quests) => {
        return quests.map((quest, index) => ({
            x: index % colNum.value,
            y: Math.floor(index / colNum.value),
            w: 1,
            h: 1,
            i: quest.id.toString(),
            quest: quest
        }));
    };

    // Watch for quests changes
    watch(() => props.quests, (newQuests) => {
        displayedQuests.value = newQuests;
    }, { deep: true });

    // Handle quest expansion
    const handleQuestExpand = (quest, isExpanding) => {
        if (isExpanding && quest.dependent_quests) {
            // Add necessary properties to dependent quests
            const dependentQuestsWithProps = quest.dependent_quests.map(dq => ({
                ...dq,
                activities: dq.activities || quest.activities,
                isDependentQuest: true,
                parentQuest: quest,
                parentId: quest.id // Add parent ID for tracking
            }));

            // Find the index of the current quest
            const currentIndex = displayedQuests.value.data.findIndex(q => q.id === quest.id);
            if (currentIndex !== -1) {
                // Insert dependent quests after the current quest
                const newQuests = [...displayedQuests.value.data];
                newQuests.splice(currentIndex + 1, 0, ...dependentQuestsWithProps);
                displayedQuests.value = {
                    ...displayedQuests.value,
                    data: newQuests
                };
            }
        } else {
            // Remove only dependent quests that belong to this parent
            displayedQuests.value = {
                ...displayedQuests.value,
                data: displayedQuests.value.data.filter(q =>
                    !q.isDependentQuest || (q.isDependentQuest && q.parentId !== quest.id)
                )
            };
        }
    };

    // Add method to handle quest hover
    const handleQuestHover = (quest, isHovering) => {
        if (quest.dependent_quests?.length > 0) {
            hoveredQuestWithDependents.value = isHovering ? quest : null;
        }
    };

    // Computed to check if a quest should be dimmed
    const shouldDimQuest = (quest) => {
        if (!hoveredQuestWithDependents.value) return false;

        // Don't dim the hovered quest
        if (quest.id === hoveredQuestWithDependents.value.id) return false;

        // Don't dim its dependent quests
        if (quest.parentId === hoveredQuestWithDependents.value.id) return false;

        // Dim all other quests
        return true;
    };

    // Filter submission
    function applyFilters() {
        const params = {
            search: search.value,
            categories: selectedCategories.value,
            activities: selectedActivities.value,
            questTypes: selectedQuestTypes.value,
            statuses: selectedStatuses.value,
            labels: selectedLabels.value,
            min_points: selectedPoints.value[0],
            max_points: selectedPoints.value[1],
            step_count: selectedStepCount.value,
            sort: selectedSort.value,
        };

        router.get(route('rep.quests-all'), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onSuccess: (page) => {
                displayedQuests.value = page.props.quests;
            }
        });
    }

    // Filter state
    const search = ref(props.filters.search || '');
    const selectedCategories = ref(props.filters.categories || []);
    const selectedActivities = ref(props.filters.activities || []);
    const selectedQuestTypes = ref(props.filters.questTypes || []);
    const selectedStatuses = ref(props.filters.statuses || []);
    const selectedLabels = ref(props.filters.labels || []);
    const selectedStepCount = ref(props.filters.step_count || []);
    const selectedPoints = ref([props.filters.min_points || 0, props.filters.max_points || props.filterOptions.max_points || 0]);
    
    // Reset Filters, and close mobile filter sidebar
    const resetAndCloseFilters = () => {
        selectedCategories.value=[];
        selectedActivities.value=[];
        selectedQuestTypes.value = [];
        selectedStatuses.value=[];
        selectedLabels.value=[];
        selectedStepCount.value=[];
        selectedPoints.value=[0, props.filterOptions.max_points || 0];
        
        isMobileFiltersOpen.value = false;
        scrollToTop()
    }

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
    watch(selectedQuestTypes, () => applyFilters(), { deep: true });
    watch(selectedStatuses, () => applyFilters(), { deep: true });
    watch(selectedLabels, () => applyFilters(), { deep: true });
    watch(selectedStepCount, () => applyFilters(), { deep: true });
    watch(selectedPoints, () => applyFilters(), { deep: true });
    watch()

    // Sorting
    const sortOptions = [
        { value: 'newest', label: 'Newest First' },
        { value: 'points_asc', label: 'Points (Low to High)' },
        { value: 'points_desc', label: 'Points (High to Low)' },
    ];
    const selectedSort = ref('newest'); // Always default to newest

    // Add state for streak claim status
    const isClaimingStreak = ref(false); // To prevent double clicks

    // Handle daily streak claim
    const handleDailyStreakClaim = () => {
        // Check directly against the prop value
        if (!props.streakData.canClaim || isClaimingStreak.value) return;

        isClaimingStreak.value = true;
        router.post(route('rep.claim-streak'), {}, {
            preserveScroll: true,
            onSuccess: (page) => {
                console.log('Claim request successful, page props received:', page.props);
                console.log('Flash messages:', page.props.flash);
                
                // Handle success messages
                if (page.props.flash?.success) {
                    console.log('Showing success toast:', page.props.flash.success);
                    toast.success(page.props.flash.success, {
                        theme: 'dark',
                        position: 'top-right',
                        autoClose: 4000,
                        hideProgressBar: false,
                        closeOnClick: true,
                        pauseOnHover: true,
                    });
                }
                
                // Handle milestone reward messages
                if (page.props.flash?.milestone) {
                    console.log('Showing milestone toast:', page.props.flash.milestone);
                    toast.success(`🎉 ${page.props.flash.milestone}`, {
                        theme: 'dark',
                        position: 'top-right',
                        autoClose: 6000,
                        hideProgressBar: false,
                        closeOnClick: true,
                        pauseOnHover: true,
                        style: {
                            background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            fontSize: '16px'
                        }
                    });
                } else {
                    console.log('No milestone flash message found');
                }
                
                // Show error toast if no messages were shown
                if (!page.props.flash?.success && !page.props.flash?.milestone) {
                    toast.info('Daily streak claimed successfully!', {
                        theme: 'dark',
                        position: 'top-right',
                        autoClose: 3000,
                    });
                }
            },
            onError: (errors) => {
                console.error('Error claiming daily streak:', errors);
                toast.error('Failed to claim daily streak. Please try again.', {
                    theme: 'dark',
                    position: 'top-right',
                    autoClose: 4000,
                    hideProgressBar: false,
                    closeOnClick: true,
                    pauseOnHover: true,
                });
            },
            onFinish: () => {
                isClaimingStreak.value = false;
            },
        });
    };

    // Animation handlers
    const onBeforeLeave = (el) => {
        const rect = el.getBoundingClientRect();
        el.style.position = 'absolute';
        el.style.top = rect.top + 'px';
        el.style.left = rect.left + 'px';
        el.style.width = rect.width + 'px';
        el.style.height = rect.height + 'px';
        el.style.transform = 'none';
        el.style.transition = 'none';
        el.style.zIndex = '1';
    };

    const onLeave = (el, done) => {
        const parentId = el.dataset.parentId;

        if (parentId) {
            // Find parent element
            const parentEl = document.querySelector(`[data-quest-id="${parentId}"]`);
            if (parentEl) {
                const parentRect = parentEl.getBoundingClientRect();
                const currentRect = el.getBoundingClientRect();

                // Calculate the difference in position
                const dx = parentRect.left - currentRect.left;
                const dy = parentRect.top - currentRect.top;

                requestAnimationFrame(() => {
                    el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                    el.style.transform = `translate(${dx}px, ${dy}px) scale(0.8)`;
                    el.style.opacity = '0';
                });
            }
        } else {
            requestAnimationFrame(() => {
                el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                el.style.transform = 'scale(0.8)';
                el.style.opacity = '0';
            });
        }

        el.addEventListener('transitionend', done, { once: true });
    };

    const onEnter = (el, done) => {
        const parentId = el.dataset.parentId;

        if (parentId) {
            // Find parent element
            const parentEl = document.querySelector(`[data-quest-id="${parentId}"]`);
            if (parentEl) {
                const parentRect = parentEl.getBoundingClientRect();
                const finalRect = el.getBoundingClientRect();

                // Calculate the starting position relative to the parent
                const dx = parentRect.left - finalRect.left;
                const dy = parentRect.top - finalRect.top;

                // Set initial position
                el.style.opacity = '0';
                el.style.transform = `translate(${dx}px, ${dy}px) scale(0.8)`;
                el.style.transition = 'none';

                requestAnimationFrame(() => {
                    el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                    el.style.transform = 'none';
                    el.style.opacity = '1';
                });
            }
        } else {
            el.style.opacity = '0';
            el.style.transform = 'scale(0.8)';
            el.style.transition = 'none';

            requestAnimationFrame(() => {
                el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                el.style.transform = 'none';
                el.style.opacity = '1';
            });
        }

        el.addEventListener('transitionend', done, { once: true });
    };

    // Add computed property for empty quests state
    const hasNoQuests = computed(() => !displayedQuests.value.data || displayedQuests.value.data.length === 0);

    // Add methods for NoQuestsState component
    const handleCreateQuest = () => {
        router.get(route('rep.quests.create'));
    };

    const handleRefreshQuests = () => {
        router.get(route('rep.quests-all'), {
            preserveState: true,
            preserveScroll: true,
            replace: true
        });
    };

      // Format questType name
    const formatQuestTypeName = (questType) => {
        if (!questType) return '';
        if (questType === 'partner_quest') return 'Partner Quest';
        return questType.charAt(0).toUpperCase() + questType.slice(1).replace('_', ' ');
    };

    // Helper function to format status names for display
    const formatStatusName = (status) => {
        if (!status) return '';
        if (status === 'not_started') return 'Not Started';
        if (status === 'expired') return 'Expired';
        // Add other specific cases if needed, e.g., 'rejected' -> 'Rejected'
        return status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
    };

    console.log('Pagination data:', {
        currentPage: props.quests.meta.current_page,
        links: props.quests.links
    });

</script>
    <template>
        <RepScoreLayoutFullMenu>
        
        <!-- Toast Container (ensure it's present) -->
        <div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>

            
            <Head title="Quests" />
            
            <!-- Mobile sort box. Only visible if on saller screen as overlay. -->
            <SortByOptionsMobile 
                v-if="isMobileScreenWidth && isMobileSortBoxOpen" 
                :sort-options="sortOptions"
                :selected-sort="selectedSort"
                :category-color="reputationScoreCategoryColor"
                @updateSelectedSort="(newValue)=> selectedSort = newValue"
                @closeSortByOptionsMobile="()=> isMobileSortBoxOpen = false"
            />

            <div class="min-h-screen max-w-7xl mx-auto font-secondary">
                <h1 class="text-4xl">Your Quests</h1>

                <div class="flex flex-col lg:flex-row items-center gap-4 mt-4 md:mt-12 mb-8">
                    <!-- Search bar -->
                    <!-- hide on mobile screens when the mobile filters sidebar is open. Othwerwise will always be shown -->
                    <div 
                        v-if="isMobileScreenWidth === false || isMobileFiltersOpen === false" 
                        class="flex-1 relative order-3 lg:order-[unset] w-full"
                    >
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input type="text" v-model="search"
                            placeholder="Search by title, activity, category, or status..."
                            class="w-full bg-background_rep text-white rounded border p-2 pl-8 placeholder:text-rep_ash" />
                    </div>

                    <!-- Sort by - Desktop view -->
                    <div v-if="isMobileScreenWidth === false"  class="flex items-center justify-end lg:justify-[unset] space-x-2 w-full lg:w-[unset]">
                        <span class="text-sm text-gray-300">Sort by</span>
                        <select v-model="selectedSort" @change="applyFilters"
                            class="bg-background_rep text-white rounded p-2">
                            <option v-for="option in sortOptions" :value="option.value" :key="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    
                    <!-- Sort by - Mobile view -->
                    <div v-if="isMobileScreenWidth && isMobileFiltersOpen === false" class="flex items-center justify-end lg:justify-[unset] space-x-[16px] w-full lg:w-[unset]">
                        <!-- Open Sort Box -->
                        <button 
                            @click="()=> isMobileSortBoxOpen = true" 
                            class="flex items-center justify-between text-[#A1B3A0] gap-[6px]"
                            :style="isMobileSortBoxOpen && `color: ${reputationScoreCategoryColor}`"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16">
                                <path d="M2 12V10.6667H6V12H2ZM2 8.66667V7.33333H10V8.66667H2ZM2 5.33333V4H14V5.33333H2Z" fill="currentCOlor"/>
                            </svg>
                            <span>Sort</span>
                        </button>

                        <!-- Open filters box -->
                        <button @click="()=> isMobileFiltersOpen = true" class="flex items-center justify-between text-[#A1B3A0] gap-[6px]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16">
                              <path d="M7.33333 14V10H8.66667V11.3333H14V12.6667H8.66667V14H7.33333ZM2 12.6667V11.3333H6V12.6667H2ZM4.66667 10V8.66667H2V7.33333H4.66667V6H6V10H4.66667ZM7.33333 8.66667V7.33333H14V8.66667H7.33333ZM10 6V2H11.3333V3.33333H14V4.66667H11.3333V6H10ZM2 4.66667V3.33333H8.66667V4.66667H2Z" fill="currentColor"/>
                            </svg>
                            <span>Filter</span>
                        </button>
                    </div>

                    <!-- View buttons -->
                    <div class="hidden lg:flex items-center space-x-2">
                        <span class="text-sm text-gray-300">View</span>
                        <button @click="viewType = 'grid'"
                            :class="{ 'bg-[#313131]': viewType === 'grid', 'bg-[#1b1b1b]': viewType === 'list' }"
                            class="text-white rounded p-2">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M0 7.11111V0H7.11111V7.11111H0ZM0 16V8.88889H7.11111V16H0ZM8.88889 7.11111V0H16V7.11111H8.88889ZM8.88889 16V8.88889H16V16H8.88889Z"
                                    :fill="viewType === 'grid' ? 'white' : '#5F6368'" />
                            </svg>
                        </button>
                        <button @click="viewType = 'list'"
                            :class="{ 'bg-[#313131]': viewType === 'list', 'bg-[#1b1b1b]': viewType === 'grid' }"
                            class="text-white rounded p-2">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M0.999512 17.2001V13.6H4.59958V17.2001H0.999512ZM6.39961 17.2001V13.6H18.9998V17.2001H6.39961ZM0.999512 11.8V8.1999H4.59958V11.8H0.999512ZM6.39961 11.8V8.1999H18.9998V11.8H6.39961ZM0.999512 6.39987V2.7998H4.59958V6.39987H0.999512ZM6.39961 6.39987V2.7998H18.9998V6.39987H6.39961Z"
                                    :fill="viewType === 'list' ? 'white' : '#5F6368'" />
                            </svg>
                        </button>
                    </div>

                    <!-- Applied filters. Visible on mobile sized screens, only when the filter sidebar is not open -->
                    <div
                        v-if="isMobileScreenWidth === true && isMobileFiltersOpen === false"
                        class="order-3 w-full flex justify-start flex-wrap gap-2"
                    >
                        
                        <!-- Selected categories -->                        
                        <FilterChip
                            v-for="selectedCategory in selectedCategories"
                            :textContent="selectedCategory"
                            :imgSrc="categories.find(category => category.name === selectedCategory).avatar"
                            :imgBackground="categories.find(category => category.name === selectedCategory).color"
                            :removeFilterMethod="()=> selectedCategories = selectedCategories.filter((cat)=> cat !== selectedCategory)"
                        />

                        <!-- selected activity -->
                        <FilterChip
                            v-for="selectedActivity in selectedActivities"
                            :textContent="selectedActivity" 
                            :removeFilterMethod="()=> selectedActivities = selectedActivities.filter((cat)=> cat !== selectedActivity)"
                        />
                        
                        <!-- selected activity -->
                        <FilterChip
                            v-for="questType in selectedQuestTypes"
                            :textContent="formatQuestTypeName(questType)" 
                            :removeFilterMethod="()=> selectedQuestTypes = selectedQuestTypes.filter((cat)=> cat !== questType)"
                        />

                        <!-- Selected status -->
                        <FilterChip
                            v-for="selectedStatus in selectedStatuses"
                            :textContent="formatStatusName(selectedStatus)" 
                            :removeFilterMethod="()=> selectedStatuses = selectedStatuses.filter((cat)=> cat !== selectedStatus)"
                        />

                        <!-- Selected label chip -->
                        <FilterChip
                            v-for="selectedLabel in selectedLabels"
                            :textContent="selectedLabel" 
                            :removeFilterMethod="()=> selectedLabels = selectedLabels.filter((cat)=> cat !== selectedLabel)"
                        />

                        <!-- Steps chip -->
                        <FilterChip
                            v-for="selectedStep in selectedStepCount"
                            :textContent="`${selectedStep} ${selectedStep == 1 ? 'step' : 'steps' }`" 
                            :removeFilterMethod="()=> selectedStepCount = selectedStepCount.filter((cat)=> cat !== selectedStep)"
                        />
                        
                        <!-- Min points chip -->
                        <FilterChip 
                            v-if="selectedPoints[0] > 0"
                            :textContent="`Min ${selectedPoints[0]}pt`" 
                            :removeFilterMethod="()=> selectedPoints[0] = 0"
                        />
                        <!-- Max points chip -->
                        <FilterChip 
                            v-if="selectedPoints[1] < props.filterOptions.max_points" 
                            :textContent="`Max ${selectedPoints[1]}pt`" 
                            :removeFilterMethod="()=> selectedPoints[1] = props.filterOptions.max_points || 0"
                        />

                    </div>
                </div>

                <div class="lg:flex gap-8 mt-4">
                    
                    <!-- Filters Sidebar -->
                    <div
                        class="block"
                        :class="[
                            {'w-64 shrink-0 rounded-lg shadow-lg': !isMobileScreenWidth },
                            {'w-full bg-[#161616] z-[22000]': isMobileScreenWidth },
                            {'hidden': isMobileScreenWidth && !isMobileFiltersOpen}
                        ]"
                        :style="{'height: fit-content': !isMobileScreenWidth }"
                    >
                        <div class="flex lg:block w-full justify-between items-center">
                            <div class="lg:hidden flex-1">
                                <button @click="()=> isMobileFiltersOpen = false">
                                    <div class="relative w-[16px] h-[16px]">
                                        <div class="absolute w-[2px] h-full bg-white transform rotate-45 top-0 left-1/2"></div>
                                        <div class="absolute w-[2px] h-full bg-white transform -rotate-45 top-0 left-1/2"></div>
                                    </div>
                                </button>
                            </div>

                            <h2 class="text-xl font-semibold text-white mb-3 flex-1 text-center lg:text-left">Filter by</h2>

                            <div class="lg:hidden flex-1 text-right">
                                <button 
                                    @click="resetAndCloseFilters"
                                    @mouseenter="(e)=>e.target.style.color= reputationScoreCategoryColor" 
                                    @mouseleave="(e)=>e.target.style.color=''" 
                                >
                                    Reset
                                </button>
                            </div>
                        </div>

                        <!-- Categories -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Categories">

                                <div v-for="(category, index) in filterOptions.categories" :key="category"
                                    class="text-gray-300 mb-1">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedCategories" :value="category" class="">
                                        <Avatar :size="24" :category-id="index" :preferred-gender="preferredGender" />
                                        <span>{{ category }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- Activities (Quest Type) -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Activities">
                                <div v-for="activity in filterOptions.activities" :key="activity"
                                    class="text-gray-300 mb-1">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedActivities" :value="activity" class="">
                                        <span>{{ activity }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- Quest type -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Quest Type">
                                <div v-for="(questType, index) in filterOptions.questTypes" :key="index+'q'" class="text-gray-300 mb-1">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedQuestTypes" :value="questType" class="">
                                        <!-- <input type="checkbox"> -->
                                        <span>{{ formatQuestTypeName(questType) }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- Statuses -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Status">
                                <div v-for="status in filterOptions.statuses" :key="status" class="text-gray-300 mb-1">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedStatuses" :value="status" class="">
                                        <span>{{ formatStatusName(status) }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- Points Range -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Points Range">
                                <div class="text-gray-300">
                                    <Slider v-model="selectedPoints" :min="0" :max="props.filterOptions.max_points || 0"
                                        :step="10" class="slider" :class="sliderClass" />
                                </div>

                            </CollapsibleFilterSection>
                        </div>

                        <!-- Labels (Types) -->
                        <div class="mb-6"  v-if="filterOptions.labels.length > 0">
                            <CollapsibleFilterSection title="Types">
                                <div v-for="label in filterOptions.labels" :key="label" class="text-gray-300 mb-1">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedLabels" :value="label" class="">
                                        <span>{{ label }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- Step Count -->
                        <div class="mb-6">
                            <CollapsibleFilterSection title="Step Count">
                                <div v-for="step_count in filterOptions.step_counts" :key="step_count"
                                    class="text-gray-300 mb-1 text-[var(--current-category-color)]">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" v-model="selectedStepCount" :value="step_count" class="">
                                        <span>{{ step_count }}</span>
                                    </label>
                                </div>
                            </CollapsibleFilterSection>
                        </div>

                        <!-- <button
                            @click="applyFilters"
                            class="w-full bg-green-600 hover:bg-green-500 text-white font-semibold py-2 rounded transition-colors"
                        >
                            Apply Filters
                        </button> -->
                        <RepPrimaryButton
                            v-if="isMobileScreenWidth"
                            class="w-full md:w-auto justify-center"
                            :color="reputationScoreCategoryColor"
                            @click="() =>{ isMobileFiltersOpen = false; scrollToTop(); }"
                        >
                            Show Results
                        </RepPrimaryButton>
                    </div>

                    <!-- Main Content -->
                    <!-- Always shown when on desktop screens. For mobile, only shown when filter sidebar is not open.  -->
                    <div v-if="isMobileScreenWidth === false || isMobileFiltersOpen === false"
                        class="flex-1"
                    >
                        <!-- Quest Grid/List -->
                        <div
                            :class="{ 'quest-grid-container': viewType === 'grid', 'quest-list-container': viewType === 'list' }">
                            <Transition name="fade-view" mode="out-in">
                                <template v-if="hasNoQuests">
                                    <NoQuestsState @create="handleCreateQuest" @refresh="handleRefreshQuests" />
                                </template>
                                <template v-else>
                                    <div> <!-- Wrapper div for the v-else content -->
                                        <!-- Daily Streak Widget -->
                                        <DailyStreakWidget class="mb-8" :current-streak="props.streakData.currentStreak"
                                            :category-color="reputationScoreCategoryColor"
                                            :longest-streak="props.streakData.longestStreak"
                                            :current-points="props.streakData.currentPoints"
                                            :progress-days="props.streakData.progressDays"
                                            :target-days="props.streakData.targetDays"
                                            :can-claim="props.streakData.canClaim" :is-claiming="isClaimingStreak"
                                            :widget-milestones="props.streakData.widgetMilestones"
                                            @claim="handleDailyStreakClaim" />

                                        <!-- Apply transition directly to the TransitionGroup -->
                                        <Transition name="fade-layout" mode="out-in" class="inline-block">
                                            <TransitionGroup :key="viewType" tag="div"
                                                :class="{ 'quest-grid': viewType === 'grid', 'quest-list': viewType === 'list' }"
                                                :css="false" @before-leave="onBeforeLeave" @leave="onLeave"
                                                @enter="onEnter">
                                                <div v-for="(quest, index) in displayedQuests.data" :key="quest.id"
                                                    :data-parent-id="quest.parentId" :data-quest-id="quest.id" :class="[
                                                        viewType === 'grid' ? 'quest-item' : 'quest-list-item',
                                                        { 'dimmed': shouldDimQuest(quest) }
                                                    ]">
                                                    <QuestCard :quest="quest" :gridRef="null" :view-type="viewType"
                                                        :index="index"
                                                        :preferred-gender="preferredGender"
                                                        @expand="(isExpanding) => handleQuestExpand(quest, isExpanding)"
                                                        @hover="(isHovering) => handleQuestHover(quest, isHovering)" />
                                                </div>
                                            </TransitionGroup>
                                        </Transition>

                                        <!-- Pagination -->
                                        <div v-if="props.quests.meta && props.quests.meta.last_page > 1"
                                            class="flex justify-center items-center mt-8 space-x-2">
                                            <Link v-if="props.quests.links.prev" :href="props.quests.links.prev"
                                                preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            Previous
                                            </Link>

                                            <Link v-if="props.quests.meta.current_page > 2"
                                                :href="props.quests.links.first" preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            1
                                            </Link>

                                            <span v-if="props.quests.meta.current_page > 3"
                                                class="text-gray-500">...</span>

                                            <Link v-if="props.quests.meta.current_page > 1"
                                                :href="props.quests.links.prev" preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            {{ props.quests.meta.current_page - 1 }}
                                            </Link>

                                            <span
                                                class="bg-[#313131] text-rep_orange font-semibold rounded-full w-8 h-8 flex items-center justify-center">
                                                {{ props.quests.meta.current_page }}
                                            </span>

                                            <Link v-if="props.quests.meta.current_page < props.quests.meta.last_page"
                                                :href="props.quests.links.next" preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            {{ props.quests.meta.current_page + 1 }}
                                            </Link>

                                            <span
                                                v-if="props.quests.meta.current_page < props.quests.meta.last_page - 2"
                                                class="text-gray-500">...</span>

                                            <Link
                                                v-if="props.quests.meta.current_page < props.quests.meta.last_page - 1"
                                                :href="props.quests.links.last" preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            {{ props.quests.meta.last_page }}
                                            </Link>

                                            <Link v-if="props.quests.links.next" :href="props.quests.links.next"
                                                preserve-scroll preserve-state replace
                                                class="px-3 py-1 rounded text-sm transition-colors duration-150 ease-in-out text-white hover:bg-[#2a2a2a]">
                                            Next
                                            </Link>
                                        </div>
                                    </div>
                                </template>
                            </Transition>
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

input[type="text"]:focus,
select:focus {
    --tw-ring-color: none !important;
    border-color: #f27b50;
}

/* Grid styles */
.quest-grid-container {
    position: relative;
    min-height: 400px;
}

.quest-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    width: 100%;
    margin: 0 auto;
    align-items: start;
}

.quest-item {
    height: 290px;
    position: relative;
    transform-origin: center center;
}

.quest-item.dimmed {
    filter: brightness(0.5);
    transition: filter 0.3s ease;
}

/* Responsive grid */
@media (max-width: 1024px) {
    .quest-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 640px) {
    .quest-grid {
        grid-template-columns: 1fr;
    }
}

.slider {
    --slider-height: 3px;
    margin-top: 38px;
    margin-bottom: 10px;
    overflow: visible !important;
}

/* Citizen */
.slider-red {
    --slider-bg: rgba(242, 80, 65, 0.2);
    --slider-connect-bg: #F25041;
    --slider-tooltip-bg: #F25041;
    --slider-handle-ring-color: #EF444430;
}

/* Mason */
.slider-green {
    --slider-bg: rgba(65, 242, 195, 0.113);
    --slider-connect-bg: #067368;
    --slider-tooltip-bg: #067368;
    --slider-handle-ring-color: #44efc730;
}

/* Sentinel */
.slider-orange {
    --slider-bg: rgba(242, 118, 65, 0.113);
    --slider-connect-bg: #F5841F;
    --slider-tooltip-bg: #F5841F;
    --slider-handle-ring-color: #ef834430;
}

/* Senator (when ready) */
.slider-blue {
    --slider-bg: rgba(65, 159, 242, 0.113);
    --slider-connect-bg: rgb(16, 135, 201);
    --slider-tooltip-bg: rgb(16, 135, 201);
    --slider-handle-ring-color: #449fef30;
}

/* List view styles */
.quest-list-container {
    position: relative;
    min-height: 400px;
}

.quest-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
    margin: 0 auto;
}

.quest-list-item {
    position: relative;
    transform-origin: center center;
    height: auto;
}

.quest-list-item.dimmed {
    filter: brightness(0.5);
    transition: filter 0.3s ease;
}

/* Fade transition for view switching (no quests vs quests) */
.fade-view-enter-active,
.fade-view-leave-active {
    transition: opacity 0.3s ease;
}

.fade-view-enter-from,
.fade-view-leave-to {
    opacity: 0;
}

/* Fade transition for layout switching (grid vs list) */
.fade-layout-enter-active,
.fade-layout-leave-active {
    transition: opacity 0.3s ease;
}

.fade-layout-enter-from,
.fade-layout-leave-to {
    opacity: 0;
}
</style>
