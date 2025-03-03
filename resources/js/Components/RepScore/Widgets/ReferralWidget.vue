<script setup>
import {ref} from "vue";


const props = defineProps({
    referralLink: {
        type: String,
        required: true,
    },
    preferredCategory: Object,
});

const referralLinkText = ref(props.referralLink);

function copyToClipboard() {
    navigator.clipboard.writeText(props.referralLink).then(() => {
        referralLinkText.value = 'Link copied to clipboard!';
        setTimeout(() => {

            referralLinkText.value = props.referralLink;
        }, 2000);
    });
}
</script>


<template>
    <div class="bg-[#262626] p-4 sm:p-6  rounded-sm flex flex-col justify-between"
         :style="{
                background: `radial-gradient(circle at 0% 25%, rgba(${preferredCategory.color_rgb}, 0.45) 0%, #1B1B1B 50%)`,
    }">
        <div>
            <div>
                <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M8.7375 31.5L12.225 20.1L3 13.5H14.4L18 1.5L21.6 13.5H33L23.775 20.1L27.2625 31.5L18 24.45L8.7375 31.5Z"
                        fill="#F25041"/>
                </svg>
            </div>
            <div class="text-xl font-bold mb-2 mt-4">Start Earning Rewards!</div>
            <p class="font-secondary mb-4 mt-6">Unlock the full potential of your network. Share your referral link and
                earn
                rewards!</p>
        </div>
        <div>
            <div class="text-[#A1B3A0] mt-4 text-sm">Referral Link</div>
            <div class=" mt-3 bg-[#1B1B1B] flex items-center justify-between px-4 py-2 rounded-lg w-full border border-[#333333]">
                <span class="text-sm truncate pr-5">{{ referralLinkText }}</span>
                <button
                    class="text-red-500 font-bold text-lg hover:text-red-400 focus:outline-none"
                    @click="copyToClipboard"
                >
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M6.00049 5H14.0005C14.5528 5 15.0005 5.44772 15.0005 6V7H17.0005V6C17.0005 4.34315 15.6573 3 14.0005 3H6.00049C4.34363 3 3.00049 4.34315 3.00049 6V14C3.00049 15.6569 4.34363 17 6.00049 17H7.00049V15H6.00049C5.4482 15 5.00049 14.5523 5.00049 14V6C5.00049 5.44772 5.4482 5 6.00049 5Z"
                            fill="#F25041"/>
                        <path fill-rule="evenodd" clip-rule="evenodd"
                              d="M18.0005 9H10.0005C9.4482 9 9.00049 9.44772 9.00049 10V18C9.00049 18.5523 9.4482 19 10.0005 19H18.0005C18.5528 19 19.0005 18.5523 19.0005 18V10C19.0005 9.44772 18.5528 9 18.0005 9ZM10.0005 7C8.34363 7 7.00049 8.34315 7.00049 10V18C7.00049 19.6569 8.34363 21 10.0005 21H18.0005C19.6573 21 21.0005 19.6569 21.0005 18V10C21.0005 8.34315 19.6573 7 18.0005 7H10.0005Z"
                              fill="#F25041"/>
                    </svg>

                </button>
            </div>
        </div>
    </div>
</template>


<style>
/* Add any additional styling if needed */
</style>
