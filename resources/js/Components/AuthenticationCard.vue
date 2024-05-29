<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-background">
        <div>
            <slot name="logo" />
        </div>

        <div class="w-full sm:max-w-2xl mt-6 px-6 py-4 form-background form-border  shadow-md overflow-hidden sm:rounded-lg">
            <slot />
        </div>
    </div>
</template>
