<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
const page = usePage();

const buttonText = ref('Share Referral Link');

const copyReferralLink = () => {
    if(!page.props.referralLink) {
        console.error('Referral link is not valid!');
        return;
    }
    navigator.clipboard.writeText(page.props.referralLink).then(() => {
        const defaultText = buttonText.value;
        buttonText.value = 'Link copied to clipboard!';

        setTimeout(() => {
            buttonText.value = defaultText;
        }, 2000);
    });
}
</script>
<template>
    <div class="p-[24px] bg-neutral-800 rounded-lg border border-neutral-700 flex flex-col justify-between gap-2">
        <div>
            <h3 class="text-xl font-bold text-[#fff]">Referral Rewards</h3>
            <p class="text-sm text-neutral-400">Points earned from your network</p>
        </div>
        <div class="grid grid-cols-2 gap-2">

            <div class="col-span-2 bg-zinc-800 rounded-lg border border-neutral-700 p-[12px] text-center">
                <div class="text-2xl font-bold">{{ page.props.referralPoints }}</div>
                <div class="text-sm text-neutral-400">Referral Points</div>
            </div>
            
            <div class="col-span-1 bg-zinc-800 rounded-lg border border-neutral-700 p-[12px] text-center">
                <div class="text-2xl font-bold">{{ page.props.totalReferrals }}</div>
                <div class="text-sm text-neutral-400">Total Referrals</div>
            </div>
            <div class="col-span-1 bg-zinc-800 rounded-lg border border-neutral-700 p-[12px] text-center">
                <div class="text-2xl font-bold">{{ page.props.activeUsers }}</div>
                <div class="text-sm text-neutral-400">Active Users</div>
            </div>
        </div>
        
        <button v-if="page.props.referralLink" @click="copyReferralLink" class="inline-block bg-red-500 rounded-md text-black font-medium py-[8px] px-[16px] text-center text-md">{{ buttonText }}</button>
        <!-- phantom div -->
        <div v-else class="w-full h-3 text-neutral-400 text-sm text-center"></div>
        
    </div>
</template>