<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Faucet from '@/Components/Faucet.vue';
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <div class="w-[60%] mx-auto mt-10">
                <h2 class="text-primary font-semibold font-brand text-3xl   leading-tight text-center mb-10">
                    Apex faucet
                </h2>
                <p class="text-center">The <span class="text-tertiary">Apex Faucet</span> is a tool for developers to
                    obtain testnet APEX tokens exclusively on the Prime
                    network, allowing them to test and debug decentralized applications or protocols before deploying
                    them on the Apex Fusion mainnet, which requires real APEX tokens. </p>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 ">
                <div class="overflow-hidden  sm:rounded-lg pb-12">
                    <Faucet/>
                </div>
            </div>
        </div>

        <div
            class="prose dark:prose-invert max-w-4xl mx-auto sm:px-6 lg:px-8 mb-20 shadow-xl  rounded-lg form-border p-10 w-[90%] m-auto">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                FAQ
            </h2>
            <dl>
                <dt>What is a testnet token?</dt>
                <dd>A testnet token is a token used on the test network to simulate real-world transactions and
                    interactions without using actual APEX tokens. They help developers test and debug applications
                    before deploying them on the mainnet.
                </dd>
                <dt>How does it work?</dt>
                <dd>Simply enter your address on Prime, and you will receive <span class="text-tertiary">100 test APEX tokens</span>.
                </dd>

                <dt>What is the daily limit for unregistered users?</dt>
                <dd>Unregistered users can receive up to 100 test APEX tokens <span class="text-tertiary">per day</span>.
                </dd>

                <dt>Can registered users receive more tokens?</dt>
                <dd>Yes, registered users can request test tokens up to <span
                    class="text-tertiary">5 times per hour</span>.
                </dd>

                <dt>Is test delegation available for stake pool operators?</dt>
                <dd>Yes, if you are a <span class="text-tertiary">Stake Pool Operator</span>, you can test your stake
                    pool's behavior on the testnet by
                    requesting a delegation. Enter your stake pool ID and the amount you want to delegate. This can be
                    done only once.
                </dd>

                <dt>How can I get my test tokens on other networks like Vector?</dt>
                <dd>Get tokens on Prime using the faucet and then use the bridge to move them to other networks.</dd>

                <dt>The faucet confirmed that it sent me test tokens, but I still have not received them. Why is that?
                </dt>
                <dd>The time it takes for you to receive your test tokens may vary. Please wait, and if you still do not
                    receive them, try requesting again.
                </dd>
            </dl>
        </div>
    </AppLayout>
</template>
