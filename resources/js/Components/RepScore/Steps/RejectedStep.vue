<template>
    <div class="flex flex-col items-center p-4 font-secondary">
        <div class="rounded-full bg-red-900 p-4 mb-8">
            <XCircleIcon class="text-white" />
        </div>
    
        <h2 class="text-2xl font-semibold mb-4">Step Rejected</h2>
        <p class="text-center text-lg mb-6">Unfortunately, this step was not approved. It seems you violated the rules of the quest. You will not be able to attempt this step again.</p>
        <div class="bg-[#1D1D1D] px-4 py-2 rounded-md border border-[#333] flex items-center">
            <AlertOctagonIcon class="text-red-500 mr-2" />
            <span class="text-lg font-mono text-red-500">Verification Major Violation</span>
        </div>

        <!-- Show appeal form only if there's no appeal yet -->
        <div class="w-full max-w-lg mt-8" v-if="!hasExistingAppeal && !appealSubmitted">
            <p class="text-center text-sm mb-6 text-slate-300">
                If you believe this decision was made in error, you can submit an appeal. Please explain your reasons clearly. Your request will be reviewed within 30 days.
            </p>
            
            <div class="bg-[#1D1D1D] p-4 rounded-md border border-[#333]">
                <textarea 
                    v-model="appealText"
                    class="w-full bg-[#262626] text-white rounded-md p-3 min-h-[120px] mb-4 font-mono text-sm"
                    placeholder="Explain why you think this rejection was a mistake..."
                    :disabled="isSubmitting"
                ></textarea>
                
                <div class="flex justify-end">
                    <button 
                        @click="submitAppeal"
                        :disabled="isSubmitting || !appealText.trim()"
                        class="bg-red-900 hover:bg-red-800 disabled:opacity-50 disabled:cursor-not-allowed text-white px-4 py-2 rounded-md flex items-center"
                    >
                        <SendIcon v-if="!isSubmitting" class="w-4 h-4 mr-2" />
                        <LoaderIcon v-else class="w-4 h-4 mr-2 animate-spin" />
                        {{ isSubmitting ? 'Submitting...' : 'Submit Appeal' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Show pending appeal status -->
        <div v-else-if="hasExistingAppeal && appealStatus === 'pending'" class="w-full max-w-lg mt-8 bg-[#1D1D1D] p-4 rounded-md border border-[#333]">
            <div class="flex items-center text-[#F5841F] mb-4">
                <ClockIcon class="w-5 h-5 mr-2" />
                <span class="text-sm">Appeal Under Review</span>
            </div>
            <p class="text-sm text-slate-300">
                Your appeal is currently being reviewed. You will be notified once a decision has been made.
            </p>
            <div class="mt-4 bg-[#262626] p-3 rounded border border-[#444] text-sm font-mono">
                {{ appealText }}
            </div>
        </div>

        <!-- Show approved appeal status -->
        <div v-else-if="hasExistingAppeal && appealStatus === 'approved'" class="w-full max-w-lg mt-8 bg-[#1D1D1D] p-4 rounded-md border border-[#333]">
            <div class="flex items-center text-green-500 mb-4">
                <CheckCircleIcon class="w-5 h-5 mr-2" />
                <span class="text-sm">Appeal Approved</span>
            </div>
            <p class="text-sm text-slate-300" v-if="adminResponse">
                {{ adminResponse }}
            </p>
            <p class="text-sm text-slate-300 mt-2">
                You can now proceed with the quest step again.
            </p>
        </div>

        <!-- Show rejected appeal status -->
        <div v-else-if="hasExistingAppeal && appealStatus === 'rejected'" class="w-full max-w-lg mt-8 bg-[#1D1D1D] p-4 rounded-md border border-[#333]">
            <div class="flex items-center text-red-500 mb-4">
                <XCircleIcon class="w-5 h-5 mr-2" />
                <span class="text-sm">Appeal Rejected</span>
            </div>
            <p class="text-sm text-slate-300" v-if="adminResponse">
                {{ adminResponse }}
            </p>
        </div>

        <!-- Show just submitted message -->
        <div v-else class="w-full max-w-lg mt-8 bg-[#1D1D1D] p-4 rounded-md border border-[#333]">
            <div class="flex items-center text-green-500 mb-4">
                <CheckCircleIcon class="w-5 h-5 mr-2" />
                <span class="text-sm">Appeal Submitted Successfully</span>
            </div>
            <p class="text-sm text-slate-300">
                Your appeal has been recorded and will be reviewed within 30 days. You will be notified of the decision.
            </p>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { XCircleIcon, AlertOctagonIcon, SendIcon, LoaderIcon, CheckCircleIcon, ClockIcon } from 'lucide-vue-next';
import axios from 'axios';

const props = defineProps({
    step: {
        type: Object,
        required: true
    }
});

const appealText = ref('');
const isSubmitting = ref(false);
const appealSubmitted = ref(false);

const hasExistingAppeal = computed(() => {
    return props.step.proofs?.appeal !== undefined;
});

const appealStatus = computed(() => {
    return props.step.proofs?.appeal?.status;
});

const adminResponse = computed(() => {
    return props.step.proofs?.appeal?.admin_response;
});

const submitAppeal = async () => {
    if (!appealText.value.trim()) return;
    
    isSubmitting.value = true;
    try {
        await axios.post(`/api/quests/steps/${props.step.step_id}/appeal`, {
            proofs: {
                appeal_text: appealText.value,
                appeal_date: new Date().toISOString()
            }
        });
        
        appealSubmitted.value = true;
    } catch (error) {
        console.error('Error submitting appeal:', error);
        alert('Failed to submit appeal. Please try again.');
    } finally {
        isSubmitting.value = false;
    }
};

const closeModal = () => {
    window.dispatchEvent(new CustomEvent('close-modal'));
}
</script>

<style scoped>
textarea:focus {
    outline: none;
    border: 1px solid #4B5563;
}
</style>
