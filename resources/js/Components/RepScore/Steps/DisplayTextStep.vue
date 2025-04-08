<template>
    <div class="bg-[#262626] p-6 rounded-lg" :key="step.step_id">
        <h2 class="text-2xl font-mono mb-4">{{ step.title }}</h2>
        <div class="prose prose-invert mx-auto" v-html="formattedDescription"></div>
        <div class="flex flex-col items-center justify-center h-16" v-if="step.status !== 'completed'">
            <RepPrimaryButton
                
                @click="executeAction"
                :disabled="actionExecuted"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
               Continue
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, computed, watch} from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage} from '@inertiajs/vue3';
import axios from 'axios';

import useCategoryColors from '@/Composables/useCategoryColors';

const {getCategoryColors} = useCategoryColors();

const $page = usePage();

const props = defineProps({
    step: {
        type: Object,
        required: true
    }
});

const emit = defineEmits(['stepCompleted']);

const actionExecuted = ref(false);

const formattedDescription = computed(() => {
    if (!props.step?.script_params?.[0]?.attributes?.description) {
        return '';
    }
    
    let content = props.step.script_params[0].attributes.description;
    
    // Find blockquotes in the Trix content
    const quoteRegex = /<blockquote>(.*?)<\/blockquote>/gs;
    
    // Replace blockquotes with our custom InfoQuote styling
    content = content.replace(quoteRegex, (match, quote) => {
        return `<div class="mt-6 mb-10 p-3 w-full bg-[#1D1D1D] rounded-md border border-[#333] flex items-between">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-info h-5 w-5 text-[#F5841F] mr-3 mt-0.5 flex-shrink-0">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M12 16v-4"></path>
                <path d="M12 8h.01"></path>
            </svg>
            <p class="text-base quote-box">${quote}</p>
        </div>`;
    });
    
    return content;
});

watch(() => props.step, () => {
    actionExecuted.value = false;
}, { deep: true });

const executeAction = async () => {
    try {
        const response = await axios.post('/api/quests/verify', {
            verifier_type: props.step.script_params[0].layout,
            step_id: props.step.step_id,
        });

        if (response.data.status === 'completed') {
            actionExecuted.value = true;
            emit('stepCompleted'); // Emit to notify parent
        } else {
            alert('Action was rejected.');
        }
    } catch (error) {
        console.error('Error executing action:', error);
    }
};
</script>

<style>
.quote-box em {
    font-style: normal !important; 
}
</style>
