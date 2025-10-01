<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import RepScoreLayout from '@/Layouts/RepScoreLayout.vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';

const step = ref('choose'); // 'choose', 'wallet-connect', 'limited'

const connectFullWallet = () => {
    step.value = 'wallet-connect';
};

const openWalletModal = () => {
    console.log('🔘 User clicked wallet connect on social onboarding');
    window.userClickedWallet = true; // Mark that user explicitly clicked wallet
    
    // Access AppKit from window since it's global
    if (window.appKit) {
        window.appKit.open();
    }
};

const continueLimited = async () => {
    step.value = 'limited';
    
    // Update user status to indicate they chose limited access
    try {
        await axios.post('/update-social-status', {
            status: 'social_limited'
        });
        
        // Redirect to role selection first
        router.visit('/select-role');
    } catch (error) {
        console.error('Failed to update social status:', error);
        // Still redirect to role selection even if status update fails
        router.visit('/select-role');
    }
};

const proceedWithWallet = async () => {
    // Call backend to link connected wallet with social account
    try {
        const response = await axios.post('/link-wallet-to-social', {
            // wallet_address will be obtained from AppKit
        });
        
        if (response.data.success) {
            router.visit('/name-service');
        }
    } catch (error) {
        console.error('Failed to link wallet:', error);
    }
};
</script>

<template>
    <RepScoreLayout>
        <Head title="Complete Your Account Setup" />
        
        <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
            <div class="max-w-md w-full space-y-8">
                <!-- Choose Step -->
                <div v-if="step === 'choose'" class="text-center">
                    <div class="mx-auto h-24 w-24 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                        <svg class="h-12 w-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    
                    <h2 class="text-3xl font-extrabold text-gray-900 mb-4">
                        Complete Your Setup
                    </h2>
                    
                    <p class="text-gray-600 mb-8">
                        Choose how you'd like to use Apex Fusion Reputation System
                    </p>
                    
                    <!-- Full Access Option -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6 mb-4 hover:border-blue-300 transition-colors">
                        <div class="flex items-center mb-4">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-900">Full Access (Recommended)</h3>
                        </div>
                        
                        <div class="text-left mb-4">
                            <p class="text-sm text-gray-600 mb-2">Connect your wallet to unlock:</p>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• AFNS registration (your unique identity)</li>
                                <li>• Blockchain identity generation</li>
                                <li>• Full reputation score tracking</li>
                                <li>• Complete quest verification</li>
                                <li>• All community features</li>
                            </ul>
                        </div>
                        
                        <RepPrimaryButton @click="connectFullWallet" class="w-full">
                            Connect Wallet
                        </RepPrimaryButton>
                    </div>
                    
                    <!-- Limited Access Option -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center mr-3">
                                <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-900">Continue for Now</h3>
                        </div>
                        
                        <div class="text-left mb-4">
                            <p class="text-sm text-gray-600 mb-2">Limited access includes:</p>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• Browse quests and community content</li>
                                <li>• Local progress tracking</li>
                                <li>• Basic profile features</li>
                            </ul>
                            <p class="text-xs text-blue-600 mt-2">
                                💡 You can connect your wallet later to unlock full features
                            </p>
                        </div>
                        
                        <button 
                            @click="continueLimited"
                            class="w-full border border-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-50 transition-colors"
                        >
                            Continue with Limited Access
                        </button>
                    </div>
                </div>
                
                <!-- Wallet Connect Step -->
                <div v-if="step === 'wallet-connect'" class="text-center">
                    <div class="mx-auto h-24 w-24 bg-green-100 rounded-full flex items-center justify-center mb-6">
                        <svg class="h-12 w-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    
                    <h2 class="text-3xl font-extrabold text-gray-900 mb-4">
                        Connect Your Wallet
                    </h2>
                    
                    <p class="text-gray-600 mb-8">
                        Connect your wallet to link it with your social account and unlock all features.
                    </p>
                    
                    <RepPrimaryButton @click="openWalletModal" class="mb-4">
                        Open Wallet Selection
                    </RepPrimaryButton>
                    
                    <button 
                        @click="step = 'choose'"
                        class="block w-full text-center text-gray-500 hover:text-gray-700"
                    >
                        ← Back to options
                    </button>
                </div>
                
                <!-- Limited Step -->
                <div v-if="step === 'limited'" class="text-center">
                    <div class="mx-auto h-24 w-24 bg-yellow-100 rounded-full flex items-center justify-center mb-6">
                        <svg class="h-12 w-12 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    
                    <h2 class="text-3xl font-extrabold text-gray-900 mb-4">
                        Almost Ready!
                    </h2>
                    
                    <p class="text-gray-600 mb-8">
                        You're set up with limited access. You can always connect your wallet later from your dashboard to unlock full features.
                    </p>
                    
                    <RepPrimaryButton @click="router.visit('/select-role')" class="mb-4">
                        Continue to Role Selection
                    </RepPrimaryButton>
                </div>
            </div>
        </div>
    </RepScoreLayout>
</template> 