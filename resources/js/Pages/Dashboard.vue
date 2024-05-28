<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Faucet from '@/Components/Faucet.vue';
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Faucet
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 ">
                <div class="overflow-hidden shadow-xl sm:rounded-lg pb-12">
                    <Faucet />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
