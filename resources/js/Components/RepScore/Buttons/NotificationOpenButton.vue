<script setup>
    const props = defineProps({
        // determines if there will be a red circle on the notification bell, 
        // indicating that there are unread notifications
        hasUndreadNotifications: {
            type: Boolean,
            required: true
        }, 
    });
</script>

<template>
    <button class="cursor-pointer">
            <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="0.5" y="0.5" width="39" height="39" rx="19.5" fill="#1B1B1B" fill-opacity="0.6" stroke="url(#paint0_linear_1536_5642)"/>
            <path d="M14.1667 25.8334C13.9306 25.8334 13.7326 25.7536 13.5729 25.5938C13.4132 25.4341 13.3333 25.2362 13.3333 25.0001C13.3333 24.764 13.4132 24.5661 13.5729 24.4063C13.7326 24.2466 13.9306 24.1667 14.1667 24.1667H15V18.3334C15 17.1806 15.3472 16.1563 16.0417 15.2605C16.7361 14.3647 17.6389 13.7779 18.75 13.5001V12.9167C18.75 12.5695 18.8715 12.2744 19.1146 12.0313C19.3576 11.7883 19.6528 11.6667 20 11.6667C20.3472 11.6667 20.6424 11.7883 20.8854 12.0313C21.1285 12.2744 21.25 12.5695 21.25 12.9167V13.5001C22.3611 13.7779 23.2639 14.3647 23.9583 15.2605C24.6528 16.1563 25 17.1806 25 18.3334V24.1667H25.8333C26.0695 24.1667 26.2674 24.2466 26.4271 24.4063C26.5868 24.5661 26.6667 24.764 26.6667 25.0001C26.6667 25.2362 26.5868 25.4341 26.4271 25.5938C26.2674 25.7536 26.0695 25.8334 25.8333 25.8334H14.1667ZM20 28.3334C19.5417 28.3334 19.1493 28.1702 18.8229 27.8438C18.4965 27.5174 18.3333 27.1251 18.3333 26.6667H21.6667C21.6667 27.1251 21.5035 27.5174 21.1771 27.8438C20.8507 28.1702 20.4583 28.3334 20 28.3334Z" fill="white"/>

            <circle v-if="hasUndreadNotifications" cx="26" cy="13" r="3.5" fill="#F25041" stroke="#051D26"/>

            <defs>
                <linearGradient id="paint0_linear_1536_5642" x1="20" y1="0" x2="20" y2="40" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#524D4D"/>
                    <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                </linearGradient>
            </defs>
        </svg>
    </button>
</template>