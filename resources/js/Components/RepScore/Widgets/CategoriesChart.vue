<script setup>
import RepCategoriesChart from "@/Components/RepScore/RepCategoriesChart.vue";

const props = defineProps({
    chartData: Array,
    userCount: Number
});
</script>

<template>
    <div class="w-1/3 bg-[#1B1B1B] border-[#353535] border rounded mr-4">
        <div class="p-8">
            <h2 class="text-white text-lg mb-4">Users by Categories</h2>
            <RepCategoriesChart :data="chartData" :userCount="userCount"/>
        </div>
    </div>
</template>
