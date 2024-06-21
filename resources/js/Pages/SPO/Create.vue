<script setup>

import AppLayout from '@/Layouts/AppLayout.vue';
import CreateSPOMetadata from '@/Pages/SPO/Partials/CreateSPOMetadata.vue';
import SectionBorder from "@/Components/SectionBorder.vue";
</script>

<template>
    <AppLayout title="Stake Pool Operators">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Stake Pool Metadata Generator
            </h2>
        </template>

        <div>
            <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
                <div>
                    <CreateSPOMetadata :spo="$page.props.spo" />

<!--                    <SectionBorder />-->
                </div>
            </div>
        </div>
    </AppLayout>

</template>
