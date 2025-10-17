<template>
    <div class="bg-[#F25041] px-3 md:px-4 py-2 shadow-md">
        <div class="max-w-8xl mx-auto px-6 lg:px-8">
            <span class="text-black font-regular text-sm text-base leading-relaxed drop-shadow-sm">
                <span class="font-semibold">Repdrop:</span> We are introducing our first <span class="font-semibold">Reputation System Drop</span> — where tokens aren't given, they're <span class="italic">unlocked through your reputation</span>.
                <a :href="route('rep.airdrop')" class="underline transition-all duration-200 text-black hover:text-[#3a2820]">
                    How it works
                </a>
            </span>
        </div>
    </div>
</template>

<script>
export default {
    name: 'RepdropBanner'
}
</script>