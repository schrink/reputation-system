<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto">{{ step.description }}</div>

        <p class="text-center w-2/3 pb-4 m-auto text-slate-300">{{ currentDescription }}</p>
        <div class="flex flex-col items-center justify-center h-40">
            <RepPrimaryButton
                @click="executeAction"
                :disabled="actionExecuted"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                {{ actionExecuted ? `${actionName} Executed` : actionName }}
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, computed, watch} from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage} from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue3-toastify';

import useCategoryColors from '@/Composables/useCategoryColors';

const {getCategoryColors} = useCategoryColors();

const $page = usePage();

const props = defineProps({
    step: Object
});

const emit = defineEmits(['stepCompleted']);

const actionExecuted = ref(false);
const scriptParams = props.step.script_params[0];
const currentDescription = computed(() => scriptParams.attributes.description);
const actionName = computed(() => scriptParams.attributes.action_name);

watch(() => props.step, () => {
    actionExecuted.value = false;
});
const executeAction = async () => {
    try {
        const response = await axios.post('/api/quests/verify', {
            verifier_type: scriptParams.layout,
            script_path: props.step.script_path,
            step_id: props.step.step_id,
        });

        if (response.data.status === 'completed') {
            actionExecuted.value = true;
            
            // Check if handler returned a redirect URL
            if (response.data.redirect_url) {
                window.location.href = response.data.redirect_url;
                return;
            }
            
            emit('stepCompleted'); // Emit to notify parent
        } else {
            console.log('Quest step not completed:', response.data);
            toast.info('Quest step verification failed. Please try again or check requirements.', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    } catch (error) {
        console.error('Error executing action:', error);
    }
};
</script>
