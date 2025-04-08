<script setup>
import {ref} from 'vue';

const props = defineProps({
    title: String,
});

const isOpen = ref(true);

function beforeEnter(el) {
    el.style.height = '0';
    el.style.overflow = 'hidden'; 
}

function enter(el) {
    el.style.height = el.scrollHeight + 'px';
}

function afterEnter(el) {
    el.style.height = 'auto';
    el.style.overflow = ''; 
}

function beforeLeave(el) {
    el.style.height = el.scrollHeight + 'px';
    el.style.overflow = 'hidden'; 
}

function leave(el) {
    void el.offsetHeight;
    el.style.height = '0';
}

function afterLeave(el) {
    el.style.height = 'auto';
    el.style.overflow = ''; 
}
</script>

<template>
    <hr class="border-b border-[#353535] mb-6">
    <div class="mb-6">
        <div class="cursor-pointer" @click="isOpen = !isOpen">
            <h4 class="text-white font-semibold mb-2 flex items-center">
                <svg
                    class="mr-3 ml-2 transform transition-transform duration-200"
                    :class="{ 'rotate-180': !isOpen }"
                    width="10"
                    height="5"
                    viewBox="0 0 10 5"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <path d="M10 5L0 5L5 5.96244e-08L10 5Z" fill="white"/>
                </svg>
                {{ title }}
            </h4>
        </div>

        <transition
            @before-enter="beforeEnter"
            @enter="enter"
            @after-enter="afterEnter"
            @before-leave="beforeLeave"
            @leave="leave"
            @after-leave="afterLeave"
        >
            <div v-show="isOpen" class="p-1 transition-all duration-300">
                <slot/>
            </div>
        </transition>
    </div>
</template>
