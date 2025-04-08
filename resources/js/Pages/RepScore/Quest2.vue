<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from '@/Layouts/RepScoreLayoutFullMenu.vue';
import { ref, computed, watch } from 'vue';
import Avatar from "@/Components/RepScore/Avatar.vue";
import CollapsibleFilterSection from "@/Components/RepScore/CollapsibleFilterSection.vue";
import Slider from '@vueform/slider'
import '@vueform/slider/themes/default.css'
import QuestCard from "@/Components/RepScore/QuestCard.vue";
import { TransitionGroup } from 'vue';
import NoQuestsState from "@/Components/RepScore/NoQuestsState.vue";

const props = defineProps({
    quests: Object,
    filters: Object,
    filterOptions: Object,
    streakData: Object,
});

const viewType = ref('grid');
const hoveredQuestWithDependents = ref(null);
const insertedDependentQuests = ref([]);

// Filters
const search = ref(props.filters.search || '');
const selectedCategories = ref(props.filters.categories || []);
const selectedActivities = ref(props.filters.activities || []);
const selectedStatuses = ref(props.filters.statuses || []);
const selectedLabels = ref(props.filters.labels || []);
const selectedStepCount = ref(props.filters.step_count || []);
const selectedPoints = ref([props.filters.min_points || 0, props.filters.max_points || props.filterOptions.max_points || 0]);
const selectedSort = ref(props.filters.sort || 'newest');

// Computed: merge quests with inserted dependents
const combinedQuests = computed(() => {
    const base = [...props.quests.data];
    if (!insertedDependentQuests.value.length) return base;

    const withDependents = [];
    base.forEach(quest => {
        withDependents.push(quest);
        const dependents = insertedDependentQuests.value.filter(d => d.parentId === quest.id);
        if (dependents.length) withDependents.push(...dependents);
    });
    return withDependents;
});

// Filtering
const applyFilters = () => {
    insertedDependentQuests.value = [];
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

    router.get(route('rep.quests-all'), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

function debounce(func, wait) {
    let timeout;
    return function (...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func(...args), wait);
    };
}
const debouncedApplyFilters = debounce(applyFilters, 300);

// Watchers
watch(search, debouncedApplyFilters);
watch(selectedCategories, applyFilters, { deep: true });
watch(selectedActivities, applyFilters, { deep: true });
watch(selectedStatuses, applyFilters, { deep: true });
watch(selectedLabels, applyFilters, { deep: true });
watch(selectedStepCount, applyFilters, { deep: true });
watch(selectedPoints, applyFilters, { deep: true });

// Quest Expansion
const handleQuestExpand = (quest, isExpanding) => {
    if (isExpanding && quest.dependent_quests) {
        const dependents = quest.dependent_quests.map(dq => ({
            ...dq,
            activities: dq.activities || quest.activities,
            isDependentQuest: true,
            parentQuest: quest,
            parentId: quest.id,
        }));

        insertedDependentQuests.value = insertedDependentQuests.value
            .filter(q => q.parentId !== quest.id)
            .concat(dependents);
    } else {
        insertedDependentQuests.value = insertedDependentQuests.value.filter(q => q.parentId !== quest.id);
    }
};

// Hover logic
const handleQuestHover = (quest, isHovering) => {
    if (quest.dependent_quests?.length > 0) {
        hoveredQuestWithDependents.value = isHovering ? quest : null;
    }
};

const shouldDimQuest = (quest) => {
    const hovered = hoveredQuestWithDependents.value;
    if (!hovered) return false;
    return quest.id !== hovered.id && quest.parentId !== hovered.id;
};

// Pagination-safe computed
const hasNoQuests = computed(() => !props.quests.data || props.quests.data.length === 0);

// Status formatting
const formatStatusName = (status) => {
    if (!status) return '';
    if (status === 'not_started') return 'Not Started';
    return status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
};

// Navigation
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
</script>

<template>
    <RepScoreLayoutFullMenu>
        <Head title="Quests" />

        <div class="max-w-7xl mx-auto p-6 font-secondary">
            <h1 class="text-4xl">Your Quests</h1>

            <!-- Filters (Search, Sort, View) -->
            <div class="flex items-center gap-4 mt-12">
                <div class="flex-1 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-2">
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                             viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                        </svg>
                    </span>
                    <input
                        type="text"
                        v-model="search"
                        placeholder="Search by title, activity, category, or status..."
                        class="w-full bg-background_rep text-white rounded border p-2 pl-8 placeholder:text-rep_ash"
                    />
                </div>

                <div class="flex items-center space-x-2">
                    <span class="text-sm text-gray-300">Sort by</span>
                    <select v-model="selectedSort" @change="applyFilters" class="bg-background_rep text-white rounded p-2">
                        <option value="newest">Newest First</option>
                        <option value="points_asc">Points (Low to High)</option>
                        <option value="points_desc">Points (High to Low)</option>
                    </select>
                </div>

                <div class="flex items-center space-x-2">
                    <span class="text-sm text-gray-300">View</span>
                    <button @click="viewType = 'grid'" :class="{'bg-[#313131]': viewType === 'grid'}"
                            class="text-white rounded p-2">🔲</button>
                    <button @click="viewType = 'list'" :class="{'bg-[#313131]': viewType === 'list'}"
                            class="text-white rounded p-2">📋</button>
                </div>
            </div>

            <!-- Filters Sidebar -->
            <div class="flex gap-8 mt-4">
                <div class="w-64 shrink-0">
                    <CollapsibleFilterSection title="Categories">
                        <div v-for="(category, index) in filterOptions.categories" :key="category" class="text-gray-300 mb-1">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" v-model="selectedCategories" :value="category" />
                                <Avatar :size="24" :category-id="index" />
                                <span>{{ category }}</span>
                            </label>
                        </div>
                    </CollapsibleFilterSection>

                    <!-- Add other filter sections (Activities, Statuses, Labels, Step Count, Points) similarly -->
                </div>

                <!-- Main Quest Grid/List -->
                <div class="flex-1">
                    <Transition name="fade-view" mode="out-in">
                        <template v-if="hasNoQuests">
                            <NoQuestsState @create="handleCreateQuest" @refresh="handleRefreshQuests" />
                        </template>
                        <template v-else>
                            <Transition name="fade-layout" mode="out-in">
                                <TransitionGroup
                                    :key="viewType"
                                    tag="div"
                                    :class="{'quest-grid': viewType === 'grid', 'quest-list': viewType === 'list'}"
                                >
                                    <div
                                        v-for="(quest, index) in combinedQuests"
                                        :key="quest.id"
                                        :data-parent-id="quest.parentId"
                                        :data-quest-id="quest.id"
                                        :class="[viewType === 'grid' ? 'quest-item' : 'quest-list-item', { 'dimmed': shouldDimQuest(quest) }]"
                                    >
                                        <QuestCard
                                            :quest="quest"
                                            :view-type="viewType"
                                            :index="index"
                                            @expand="(isExpanding) => handleQuestExpand(quest, isExpanding)"
                                            @hover="(isHovering) => handleQuestHover(quest, isHovering)"
                                        />
                                    </div>
                                </TransitionGroup>
                            </Transition>

                            <!-- Pagination -->
                            <div v-if="props.quests.meta?.last_page > 1" class="flex justify-center items-center mt-8 space-x-2">
                                <Link v-if="props.quests.links.prev" :href="props.quests.links.prev" preserve-scroll preserve-state replace class="px-3 py-1 text-white rounded hover:bg-[#2a2a2a]">
                                    Previous
                                </Link>
                                <span class="bg-[#313131] text-rep_orange font-semibold rounded-full w-8 h-8 flex items-center justify-center">
                                    {{ props.quests.meta.current_page }}
                                </span>
                                <Link v-if="props.quests.links.next" :href="props.quests.links.next" preserve-scroll preserve-state replace class="px-3 py-1 text-white rounded hover:bg-[#2a2a2a]">
                                    Next
                                </Link>
                            </div>
                        </template>
                    </Transition>
                </div>
            </div>
        </div>
    </RepScoreLayoutFullMenu>
</template>

<style scoped>
.quest-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
.quest-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.quest-item,
.quest-list-item {
    position: relative;
    transition: filter 0.3s ease;
}
.quest-item.dimmed,
.quest-list-item.dimmed {
    filter: brightness(0.5);
}
.fade-view-enter-active,
.fade-view-leave-active,
.fade-layout-enter-active,
.fade-layout-leave-active {
    transition: opacity 0.3s ease;
}
.fade-view-enter-from,
.fade-view-leave-to,
.fade-layout-enter-from,
.fade-layout-leave-to {
    opacity: 0;
}
</style>