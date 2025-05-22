<script>
export default {
    props: {
        imgSrc:{
            type:String,
            required: false
        },
        imgBackground:{
            type:String,
            required: false
        },
        textContent: {
            type: String,
            required: true
        },
        removeFilterMethod: {
            type: Function,
            required: true
        }
    }
}
</script>
<template>
    <div class="flex items-center justify-between border border-[#353535] text-[14px] rounded-full px-[12px] py-[6px]">
        <div v-if="imgSrc" class="w-[24px] h-[24px] overflow-hidden rounded-full mr-[10px]" :style="`background-color: ${imgBackground}`">
            <img :src="imgSrc" class="w-[24px] h-[24px] pt-[3px] object-contain">
        </div>
        <span>{{ textContent }}</span>
        <button @click="removeFilterMethod" class="ml-[10px]">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="8" cy="8" r="8" fill="#A1B3A0"/>
                <path d="M4.8 12L4 11.2L7.2 8L4 4.8L4.8 4L8 7.2L11.2 4L12 4.8L8.8 8L12 11.2L11.2 12L8 8.8L4.8 12Z" fill="#161616"/>
            </svg>
        </button>
    </div>
</template>