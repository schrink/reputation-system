<script setup>
import { defineEmits } from 'vue';
    const emit = defineEmits();
    
    const closeNotificationBar = ()=>{
        emit('closeNotificationBar');
    }

    const props = defineProps({
        notifications:{
            type:Array,
            required:true
        }
    })

    console.log(props.notifications)
</script>

<style scoped>
    .notification[data-unread="true"] {
        box-sizing: content-box;
        border: 1px solid #F25041;
        border-left-width: 6px;
        border-right-width: 6px;
    }
    
    .notification:not([data-unread="true"]) {
        box-sizing: content-box;
        border: 1px solid #A1B3A04D;
    }
    
    .notification:not([data-unread="true"]) .notification-date-circle {
        display: none;
    }
</style>

<template>
    <div class="notifications-container max-w-[480px] fixed z-[30] top-0 right-0 bg-[#1B1B1B] px-6 py-8 text-white h-screen overflow-auto">
        <div class="flex justify-between items-center">
            <h2 class="text-[20px]">Notifications</h2>
            <button @click="closeNotificationBar" class="w-[26px] h-[26px] flex items-center cursor-pointer">
                <svg width="26" height="26" viewBox="0 0 26 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle opacity="0.69" cx="13" cy="13" r="12" fill="#262626" stroke="#A1B3A0" stroke-opacity="0.3"/>
                    <path d="M9.8 17L9 16.2L12.2 13L9 9.8L9.8 9L13 12.2L16.2 9L17 9.8L13.8 13L17 16.2L16.2 17L13 13.8L9.8 17Z" fill="white"/>
                </svg>
            </button>
        </div>

        
        <div class="mt-4 flex items-center justify-between">            
            <!-- button container -->
            <div class="flex space-x-1">
                <button class="p-[4px] px-[10px] text-[14px] font-medium rounded-lg bg-[#F2504166]">All</button>
                <button class="p-[4px] px-[10px] text-[14px] font-medium rounded-lg">Unread</button>
            </div>

            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 20C11.45 20 10.9792 19.8042 10.5875 19.4125C10.1958 19.0208 10 18.55 10 18C10 17.45 10.1958 16.9792 10.5875 16.5875C10.9792 16.1958 11.45 16 12 16C12.55 16 13.0208 16.1958 13.4125 16.5875C13.8042 16.9792 14 17.45 14 18C14 18.55 13.8042 19.0208 13.4125 19.4125C13.0208 19.8042 12.55 20 12 20ZM12 14C11.45 14 10.9792 13.8042 10.5875 13.4125C10.1958 13.0208 10 12.55 10 12C10 11.45 10.1958 10.9792 10.5875 10.5875C10.9792 10.1958 11.45 10 12 10C12.55 10 13.0208 10.1958 13.4125 10.5875C13.8042 10.9792 14 11.45 14 12C14 12.55 13.8042 13.0208 13.4125 13.4125C13.0208 13.8042 12.55 14 12 14ZM12 8C11.45 8 10.9792 7.80417 10.5875 7.4125C10.1958 7.02083 10 6.55 10 6C10 5.45 10.1958 4.97917 10.5875 4.5875C10.9792 4.19583 11.45 4 12 4C12.55 4 13.0208 4.19583 13.4125 4.5875C13.8042 4.97917 14 5.45 14 6C14 6.55 13.8042 7.02083 13.4125 7.4125C13.0208 7.80417 12.55 8 12 8Z" fill="#A1B3A0"/>
            </svg>
        </div>
        
        <!-- notifications container -->
        <div class="mt-3">
            <div class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                <span>New</span>
                <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
            </div>

            <!-- mew notification box -->
            <div data-unread="true" class="notification my-4 bg-[#262626] text-white p-4 rounded-lg shadow-lg">
                <div class="flex items-center space-x-2">
                    <div class="text-green-400 w-[24px] h-[24px] bg-[#000000] rounded-full overflow-hidden">
                        <img class="w-full h-full object-cover" src="https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg" alt="">
                    </div>
                    <h3 class="text-[16px] font-medium flex-1">Profile Updated</h3>
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-gray-400 block">2m</span>
                        <div class="w-[8px] h-[8px] bg-[#F25041] rounded-full"></div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] text-[#A1B3A0]">Your personal details were saved successfully. You're all set!</p>
                <a href="/some-url-here" class="mt-3 text-[#F25041] text-[12px] font-normal focus:outline-none">
                    View Profile
                </a href="/some-url-here">
            </div>
            
            <div data-unread="true" class="notification my-4 bg-[#262626] text-white p-4 rounded-lg shadow-lg">
                <div class="flex items-center space-x-2">
                    <div class="text-green-400 w-[24px] h-[24px] bg-[#000000] rounded-full overflow-hidden">
                        <img class="w-full h-full object-cover" src="https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg" alt="">
                    </div>
                    <h3 class="text-[16px] font-medium flex-1">Profile Updated</h3>
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-gray-400 block">2m</span>
                        <div class="notification-date-circle w-[8px] h-[8px] bg-[#F25041] rounded-full"></div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] text-[#A1B3A0]">Your personal details were saved successfully. You're all set!</p>
                <a href="/some-url-here" class="mt-3 text-[#F25041] text-[12px] font-normal focus:outline-none">
                    View Profile
                </a href="/some-url-here">
            </div>
        </div>

        <!-- earlier notifications container -->
        <div class="mt-3">
            <div class="flex items-center font-normal text-[12px] uppercase leading-[19px]">
                <span>Earlier</span>
                <div class="w-full h-[1px] bg-[#292929] ml-[10px]"></div>
            </div>

            <!-- notification box -->
            <div data-unread="false" class="notification my-4 bg-[#262626] text-white p-4 rounded-lg shadow-lg">
                <div class="flex items-center space-x-2">
                    <div class="text-green-400 w-[24px] h-[24px] bg-[#000000] rounded-full overflow-hidden">
                        <img class="w-full h-full object-cover" src="https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg" alt="">
                    </div>
                    <h3 class="text-[16px] font-medium flex-1">Profile Updated</h3>
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-gray-400 block">2m</span>
                        <div class="w-[8px] h-[8px] bg-[#F25041] rounded-full"></div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] text-[#A1B3A0]">Your personal details were saved successfully. You're all set!</p>
                <a href="/some-url-here" class="mt-3 text-[#F25041] text-[12px] font-normal focus:outline-none">
                    View Profile
                </a href="/some-url-here">
            </div>
            
            <div data-unread="false" class="notification my-4 bg-[#262626] text-white p-4 rounded-lg shadow-lg">
                <div class="flex items-center space-x-2">
                    <div class="text-green-400 w-[24px] h-[24px] bg-[#000000] rounded-full overflow-hidden">
                        <img class="w-full h-full object-cover" src="https://i.natgeofe.com/n/4f5aaece-3300-41a4-b2a8-ed2708a0a27c/domestic-dog_thumb_square.jpg" alt="">
                    </div>
                    <h3 class="text-[16px] font-medium flex-1">Profile Updated</h3>
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-gray-400 block">2m</span>
                        <div class="notification-date-circle w-[8px] h-[8px] bg-[#F25041] rounded-full"></div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] text-[#A1B3A0]">Your personal details were saved successfully. You're all set!</p>
                <a href="/some-url-here" class="mt-3 text-[#F25041] text-[12px] font-normal focus:outline-none">
                    View Profile
                </a href="/some-url-here">
            </div>
        </div>
        
        <button class="border border-[#F25041] rounded-s block w-full py-2 font-medium text-[14px] hover:bg-[#F25041]">See Previous notifications</button>
    </div>
</template>