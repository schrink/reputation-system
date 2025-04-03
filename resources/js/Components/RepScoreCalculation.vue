<script setup>
import { Link } from '@inertiajs/vue3';
</script>


<template>
    <h1 class="text-4xl leading-none font-medium">Understanding Your Reputation Score</h1>
    <Link :href="route('rep.profile')">Back</Link>

    <!-- box -->
    <div class="bg-[#1B1B1B] p-16">
        <p class="text-lg leading-none font-medium mb-8">
            Your Reputation Score is a combination of your base score and the points you earn from completing quests.
        </p>

        <!-- formula box -->
        <div class="bg-[#262626] rounded-md p-6 mb-10">
            <h3 class="text-lg leading-none font-medium mb-8">Formula</h3>
            <div class="grid grid-cols-12">
                <div class="border border-green-500 col-span-6">
                    <img src="" alt="">
                </div>
                <div class="col-span-6 border border-green-500">
                    <ul class="text-sm leading-5 font-medium list-disc list-outside ml-4">
                        <li>Every user starts with a base score of 1.</li>
                        <li>
                            You earn points (X) from completing quests, and these points contribute to your total
                            reputation.
                        </li>
                        <li>The more you engage with the system, the higher your score can grow.</li>
                        <li>Your points are amplified based on your activity.</li>
                        <li>
                            To avoid your score growing too quickly, we also stabilize it, ensuring a balanced increase over
                            time.
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- calculate your score box -->
        <div class="bg-[#262626] rounded-md p-6 mb-10">
            <div class="grid grid-cols-12">
                <!-- slider -->
                <div class="border border-blue-500 col-span-8 p-6">
                    <h3 class="text-lg leading-none font-medium mb-8">Calculate your score</h3>

                </div>

                <div class="border border-blue-500 col-span-4 p-6">
                    <div class="text-xs leading-none font-medium text-center uppercase tracking-wider opacity-60 font-mono mb-8">
                        Your Reputation Score
                    </div>
                    <div class="text-4xl leading-none font-semibold text-center uppercase tracking-wider">
                        4.8
                    </div>
                </div>
            </div>
        </div>

        <!-- Reputation Score Growth box -->
        <div class="bg-[#262626] rounded-md p-6 mb-10">
            <div class="grid grid-cols-12">
                
                <div class="col-span-8 border border-red-500 p-6">
                    <h3 class="text-lg leading-none font-medium mb-8">Reputation Score Growth</h3>
                    TODO - graph goes here
                </div>

                <div class="col-span-4 border border-red-500 p-6">
                    <!-- TODO - add image from src -->
                    <img src="" alt="">
                </div>

                <div class="col-span-8 border border-red-500 p-6">
                    <p class="text-sm leading-5 font-medium">
                        The score grows rapidly at first, giving new users a sense of progress.
                    </p>
                    <p class="text-sm leading-5 font-medium">
                        As you earn more points, the growth slows down and approaches a maximum value of 10.
                    </p>
                    <p class="text-sm leading-5 font-medium">
                        The total score displayed in the center of the chart is the average of the scores from the three
                        categories: Sentinel, Mason, and Citizen. Each segment represents a specific category's
                        contribution to the overall score. The total score is derived by summing up the individual
                        category scores and then dividing by three.
                    </p>
                </div>

                <div class="col-span-4 border border-red-500 p-6">
                    <!-- TODO - add image pie chart from src -->
                    <img src="" alt="">
                </div>
            </div>
        </div>
    </div>

    <Link :href="route('rep.profile')">Go Back</Link>
</template>
