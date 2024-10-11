<script setup>
import {ref, nextTick} from 'vue';
import RepBadgeDisplay from './RepBadgeDisplay.vue';

const props = defineProps({
    quest: Object,
    index: Number,
});

const expanded = ref(false);
const expansionPanel = ref(null);


const claim = (() => {
    const modalContent = `
    <h2 class="text-3xl font-secondary">Claim your<br>Quest Reward</h2>
    <p class="mt-4 text-gray-400">This is a custom message from the quest component.</p>
  `;
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: true, hasClose: true,
            modalContent,
        },
    }));
});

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
</script>

<template>
    <div class="bg-[#1B1B1B] p-4 mb-2 rounded-lg border border-[#333] font-secondary">
        <!-- Quest Header -->
        <div class="flex justify-between items-center cursor-pointer" @click="toggleExpand">
            <div class="flex items-center space-x-4 font-secondary">
                <div
                    class="flex items-center justify-center w-6 h-6 text-white rounded-full">
                    {{ index + 1 }}
                </div>
                <div>
                    <h3 class="text-base text-white">{{ quest.title }}</h3>
                </div>
            </div>
            <div class="flex items-center text-sm space-x-8">
                <span>{{ quest.points }} pts</span>
                <p>{{ quest.steps.length }} steps</p>
                <!-- SVG Icon -->
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    :class="[
                        'w-6 h-6 ml-4 transition-transform duration-300',
                        expanded ? 'rotate-180 text-primary' : 'rotate-0 text-white'
                    ]"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
            </div>
        </div>

        <!-- Expandable Section -->
        <transition @enter="enter" @leave="leave">
            <div
                v-show="expanded"
                ref="expansionPanel"
                class="mt-4 p-4 rounded-lg overflow-hidden"
            >
                <!-- badge -->

                <div class="mb-4">
                    <RepBadgeDisplay :badge-data="quest.badge"/>
                </div>
                <div class="flex justify-between mb-4 items-start space-x-8">
                    <p class="text-gray-300 w-full">{{ quest.description }}</p>
                    <div class="flex flex-col text-sm justify-start items-center space-y-4">
                        <div class="flex justify-center">
                            <h3 class="mr-1 font-secondary">Activity</h3>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                 stroke="currentColor"
                                 class="size-5 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/>
                            </svg>


                        </div>
                        <div class="rounded-3xl h-6 flex justify-center items-center px-4 py-0 text-xs font-mono"
                             :style="{
                                background: '#1d59a3',
                            }">{{ quest.activity_name }}
                        </div>
                    </div>
                    <div class="flex flex-col text-sm justify-start items-center space-y-4">
                        <div class="flex justify-center">
                            <h3 class="mr-1 font-secondary">Category</h3>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                 stroke="currentColor"
                                 class="size-5 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/>
                            </svg>

                        </div>
                        <div class="rounded-3xl h-6 flex justify-center items-center px-4 py-0 text-xs font-mono"
                             :style="{
                                background: quest.category.color,
                            }">{{ quest.category.name }}
                        </div>
                    </div>
                </div>
                <!-- Steps -->
                <div class="text-base font-secondary text-[#A1B3A0] mb-4 mt-8">
                    Steps:
                </div>
                <div class="p-6 py-0 bg-[#262626] rounded-lg ">
                    <div
                        v-for="(step, stepIndex) in quest.steps"
                        :key="stepIndex"
                        class="relative flex items-center py-6">
                        <!-- Connector Lines -->
                        <!-- Top Connector Line -->
                        <div
                            v-if="stepIndex !== 0"
                            class="absolute left-3 w-[2px] border-l border-dashed border-white/40"
                            :style="{ top: '0', bottom: '50%' }"
                        ></div>

                        <!-- Bottom Connector Line -->
                        <div
                            v-if="stepIndex !== quest.steps.length - 1"
                            class="absolute left-3 w-[2px] border-l border-dashed border-white/40 my-[2px] "
                            :style="{ top: '50%', bottom: '0' }"
                        ></div>

                        <!-- Step Number -->
                        <div
                            class="flex items-center justify-center w-6 h-6 bg-[#F5841F] text-white font-bold rounded-full z-10"
                        >
                            {{ stepIndex + 1 }}
                        </div>

                        <!-- Step Content -->
                        <div class="ml-4 flex justify-between items-center w-full">
                            <!-- Step Title -->
                            <span class="text-gray-200">{{ step.title }}</span>

                            <!-- Claim Button -->
                            <button @click="claim"
                                    class="border border-primary hover:bg-rep_primary transition-all text-white text-sm font-mono px-8 py-1 ">
                                Claim
                            </button>
                            <!-- Conditional rendering of modal content slot -->
<!--                            <template v-if="isModalOpen" #modal-content>-->
<!--                                <slot name="modal-content"></slot>-->
<!--                            </template>-->
                        </div>
                        <div
                            class="absolute bottom-0 h-px bg-[#353535]"
                            style="left: 40px; right: 0;"
                        ></div>
                    </div>
                </div>
            </div>
        </transition>


    </div>


</template>


<style scoped>
.rotate-180 {
    transform: rotate(180deg);
}

.rotate-0 {
    transform: rotate(0deg);
}

.transition-transform {
    transition: transform 0.3s ease;
}
</style>
