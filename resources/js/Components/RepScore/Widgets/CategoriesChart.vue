<script setup>
import RepCategoriesChart from "@/Components/RepScore/RepCategoriesChart.vue";

const props = defineProps({
    chartData: Array,
    userCount: Number
});
</script>

<template>
    <div class="bg-[#1B1B1B] border-[#353535] border rounded">
        <div class="p-4 sm:p-6 lg:p-8">
            <h2 class="text-white text-lg mb-4">Users by Categories</h2>
            <RepCategoriesChart :data="chartData" :userCount="userCount"/>
        </div>
    </div>
</template>
