<script setup>
    import { defineEmits } from 'vue';
    import { Link } from '@inertiajs/vue3';
    const emit = defineEmits(['closePopup']);

    const closePopup = () => emit('closePopup');
    
</script>

<template>
    <div class="fixed top-0 left-0 w-full h-[100vh] bg-black bg-opacity-40 z-[1000] flex items-center justify-center px-4">
        <div class="border border-[#2F2F2F] rounded-sm w-[840px] max-w-[840px] h-[520px] bg-[#1B1B1B] p-[48px] flex flex-col justify-between">
            <!-- First row -->
            <div class="flex justify-between items-center">
                <!-- @todo style, color implement based on role-->
                <div class="inline-block p-[12px]">
                    NEW & IMPROVED
                </div>
                <!-- @todo style -->
                <button @click="closePopup">Close</button>
            </div>

            <!-- Content -->
            <div>
                <h3 class="max-w-[440px] text-[36px] font-600">Scoring System Update</h3>
                <p class="max-w-[407px]">Your existing scores have been recalculated using the new formula. Most users will see an increase in their reputation score, and the system now provides a more accurate representation of your contributions to the community.</p>
            </div>

            <!-- Buttons -->
            <div>
                <button @click="closePopup">
                    Got it, thanks!
                </button>

                <Link href="/score-calculation">
                    Learn more
                </Link>
            </div>
        </div>
    </div>
</template>