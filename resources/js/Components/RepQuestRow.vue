<script setup>
import {ref, nextTick, computed, onMounted} from 'vue';
import RepBadgeDisplay from './RepBadgeDisplay.vue';
import Avatar from "@/Components/RepScore/Avatar.vue";

const props = defineProps({
    quest: Object,
    index: Number,
    isPreview: Boolean,
    selected: Boolean,
    locked: Boolean,
});

const emit = defineEmits(['openModal']);
const expanded = ref(false);
const expansionPanel = ref(null);

const uniqueCategories = computed(() => {
    const categories = props.quest.activities.map(activity => activity.category);

    // Filter for unique categories based on their IDs
    return categories.filter((category, index, self) =>
        index === self.findIndex(c => c.id === category.id)
    );
});

onMounted(() => {

    if (props.selected) {
        nextTick(() => {
            expansionPanel.value.scrollIntoView({behavior: 'smooth'});
        });

        setTimeout(() => {
            expanded.value = true;
        }, 1000);
    }
});
const claim = (stepIndex) => {
    emit('openModal', props.quest, stepIndex);
};

const toggleExpand = () => {
    expanded.value = !expanded.value;
};

const enter = (el, done) => {
    el.style.height = '0';
    el.style.opacity = '0';
    nextTick(() => {
        el.style.transition = 'height 0.3s ease, opacity 0.3s ease';
        el.style.height = el.scrollHeight + 'px';
        el.style.opacity = '1';
    });
    el.addEventListener('transitionend', function handler() {
        el.style.height = 'auto';
        el.removeEventListener('transitionend', handler);
        done();
    });
};

const leave = (el, done) => {
    el.style.height = el.scrollHeight + 'px';
    el.style.opacity = '1';
    nextTick(() => {
        el.style.transition = 'height 0.3s ease, opacity 0.01s ease';
        el.style.height = '0';
        el.style.opacity = '0';
    });
    el.addEventListener('transitionend', done);
};

// Computed property to find the first incomplete step
const firstIncompleteStepIndex = computed(() => {
    if (props.isPreview) {
        return 0;
    }
    return props.quest.steps.findIndex(step => step.status !== 'completed');
});

// Computed property to determine the class for the step title
const stepTitleClass = (step) => {
    return (step.status === 'completed' && !props.isPreview) ? 'line-through' : '';
};

const questTitleClass = (quest) => {
    return (quest.completed === true && !props.isPreview) ? 'line-through' : '';
};
</script>

<template>
    <div class="bg-[#1B1B1B] p-4 mb-2 rounded-lg border border-[#333] font-secondary">
        <!-- Quest Header -->
        <div class="flex justify-between items-center cursor-pointer" @click="toggleExpand">
            <div class="flex items-center space-x-2 sm:space-x-4 font-secondary">
                <div class="flex items-center justify-center w-6 h-6 text-white rounded-full">
                    {{ parseInt(props.index) + 1 }}
                </div>
                <div>
                    <h3 class="text-base text-white"><span :class="questTitleClass(quest)">{{ quest.title }}</span></h3>
                    <div class="flex flex-wrap justify-start gap-2 mt-2">
                        <div v-for="activity in quest.activities" class="flex md:hidden items-center">
                            <div class="w-[24px] h-[24px] rounded-full overflow-hidden flex items-right justify-center"
                                :style="{ backgroundColor: activity.category.color }">
                                <Avatar :category-id="activity.category.id" :size="24"/>
                            </div>
                            <div class="min-w-[67px] text-right">{{ activity.points }} pts</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end text-sm space-x-5 min-w-[120px]">
                <div v-for="activity in quest.activities" class="hidden md:flex items-center">
                    <div class="w-10 h-10 rounded-full overflow-hidden flex items-right justify-center pt-1"
                         :style="{ backgroundColor: activity.category.color }">
                        <Avatar fetchpriority="high" :category-id="activity.category.id" :size="40"/>
                    </div>
                    <div class="min-w-[67px] text-right">{{ activity.points }} pts</div>
                </div>
                <p>{{ quest.steps?.length }} steps</p>
                <!-- SVG Icon -->
                <svg xmlns="http://www.w3.org/2000/svg"
                     :class="['w-6 h-6 ml-4 transition-transform duration-300', expanded ? 'rotate-180 text-primary' : 'rotate-0 text-white']"
                     fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
            </div>
        </div>

        <!-- Expandable Section -->
        <transition @enter="enter" @leave="leave">
            <div v-show="expanded" ref="expansionPanel" class="mt-4 p-4 rounded-lg overflow-hidden">
                <!-- badge -->
                <div class="mb-4 flex flex-col sm:flex-row justify-between">
                    <div class="flex justify-center">
                        <RepBadgeDisplay :badge-data="quest.badge" :size="`medium`"
                                         :animations="{ mouseenter: 'highlightBadge' }"/>
                    </div>
                    <div class="flex items-center justify-center sm:justify-start">
                        <div class="bg-[#262626] p-2 rounded">
                            <div class="text-sm">Activities</div>
                            <div>
                                <span class="text-sm font-bold">{{
                                        quest.activities.map(activity => activity.name).join(', ')
                                    }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-between mb-4 items-start space-x-8">
                    <p class="text-gray-300 w-full">{{ quest.description }}</p>
                </div>
                <!-- Steps -->
                <div class="text-base font-secondary text-[#A1B3A0] mb-4 mt-8">
                    Steps:
                </div>
                <div class="p-6 py-0 bg-[#262626] rounded-lg">
                    <div v-for="(step, stepIndex) in quest.steps" :key="stepIndex"
                         class="relative flex items-center py-6">
                        <!-- Connector Lines -->
                        <!-- Top Connector Line -->
                        <div v-if="stepIndex !== 0"
                             class="absolute left-3 w-[2px] border-l border-dashed border-white/40"
                             :style="{ top: '0', bottom: '50%' }"></div>
                        <!-- Bottom Connector Line -->
                        <div v-if="stepIndex !== quest.steps.length - 1"
                             class="absolute left-3 w-[2px] border-l border-dashed border-white/40 my-[2px]"
                             :style="{ top: '50%', bottom: '0' }"></div>
                        <!-- Step Number -->
                        <div>
                            <div
                                class="flex items-center justify-center w-6 h-6 bg-[#F5841F] text-white font-bold rounded-full relative z-10">
                                {{ stepIndex + 1 }}
                            </div>
                        </div>
                        <!-- Step Content -->
                        <div class="ml-4 flex flex-col sm:flex-row justify-between items-center w-full">
                            <!-- Step Title -->
                            <span :class="stepTitleClass(step)" class="text-gray-200">{{ step.title }}</span>
                            <!-- Claim Button -->
                            <button v-if="(stepIndex === firstIncompleteStepIndex && !locked) || isPreview"
                                    @click="claim(stepIndex)"
                                    class="border border-primary hover:bg-rep_primary transition-all text-white text-sm font-mono px-8 py-1 w-full sm:w-auto mt-2 sm:mt-0">
                                Claim
                            </button>
                        </div>
                        <div class="absolute bottom-0 h-px bg-[#353535]" style="left: 40px; right: 0;"></div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>
