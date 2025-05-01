<script setup>
import { ref } from 'vue'
import { CalendarIcon, AwardIcon, UserPlusIcon, MailIcon } from 'lucide-vue-next'
import { useAppKit, useAppKitAccount } from "@reown/appkit/vue"; 
import axios from 'axios';

const email = ref('')
const activeTab = ref('wallet') // Default to wallet connection tab
const emailStatus = ref({ success: false, error: null, loading: false });

const connectWallet = () => {
  // This would be replaced with actual MetaMask connection logic
  // using libraries like ethers.js or web3.js
  alert('MetaMask connection would be initiated here')
}

const submitEmail = async () => {
  emailStatus.value = { success: false, error: null, loading: true };
  if (!email.value || !email.value.includes('@')) {
    emailStatus.value = { success: false, error: 'Please enter a valid email address', loading: false };
    return
  }
  
  try {
    const response = await axios.post('/api/rep-score/event-voucher/subscribe', {
      email: email.value
    });
    emailStatus.value = { success: true, error: null, loading: false };
    email.value = ''
  } catch (error) {
    let errorMessage = 'An error occurred. Please try again.';
    if (error.response && error.response.data && error.response.data.errors && error.response.data.errors.email) {
      errorMessage = error.response.data.errors.email[0];
    } else if (error.response && error.response.data && error.response.data.message) {
        errorMessage = error.response.data.message;
    }
    emailStatus.value = { success: false, error: errorMessage, loading: false };
  }
}
</script>

<template>
  <div class="relative min-h-screen flex items-center justify-center overflow-hidden bg-[#121212]">
    <!-- Background image -->
    <div class="absolute inset-0 z-0">
      <div class="absolute inset-0 bg-gradient-to-r from-[#0a0a0a]/95 via-[#0a0a0a]/85 to-[#0a0a0a]/70 z-10"></div>
      <img 
        src="https://hebbkx1anhila5yf.public.blob.vercel-storage.com/image-XZ1TE0uOnvNYZvhMqvVR1hVQCPkW33.png" 
        alt="Futuristic characters" 
        class="absolute top-0 right-0 h-full w-auto max-w-none object-cover object-right"
      />
    </div>

    <!-- Content container -->
    <div class="container mx-auto px-4 z-20 flex flex-col lg:flex-row items-center justify-between gap-10 py-10">
      <!-- Left side - Text content -->
      <div class="w-full lg:w-1/2 text-white">
        <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-[#ff5722]/20 text-[#ff5722] mb-6">
          <CalendarIcon class="w-4 h-4 mr-2" />
          TOKEN2049 Dubai Event
        </div>
        
        <h1 class="text-4xl md:text-5xl font-extrabold mb-6 bg-gradient-to-r from-white to-[#ff5722] bg-clip-text text-transparent">
          Activity brings credibility
        </h1>
        
        <p class="text-gray-400 text-lg mb-8 max-w-xl">
          Enhance your blockchain experience with a dynamic, privacy-focused Reputation System. As a TOKEN2049 Dubai participant, you're eligible for exclusive Reputation Points.
        </p>
      </div>
      
      <!-- Right side - Voucher redemption -->
      <div class="w-full lg:w-5/12 bg-[#0a0a0a]/90 backdrop-blur-sm p-8 rounded-xl border border-[#ff5722]/30 shadow-xl shadow-[#ff5722]/10">
        <div class="inline-flex items-center px-3 py-1 rounded-md text-sm font-medium bg-[#00b8a9]/10 text-[#00b8a9] mb-4">
          <AwardIcon class="w-4 h-4 mr-2" />
          2500 Reputation Points Included
        </div>
        
        <h2 class="text-2xl font-bold text-white mb-3">Claim Your TOKEN2049 Dubai Rewards</h2>
        <p class="text-gray-400 mb-6">Your QR code has been scanned. Choose how you'd like to proceed:</p>
        
        <!-- Option tabs -->
        <div class="flex mb-6 bg-[#1a1a1a] rounded-lg p-1">
          <button 
            @click="activeTab = 'wallet'" 
            :class="[
              'flex-1 py-3 px-4 rounded-md font-medium flex items-center justify-center gap-2 transition-all',
              activeTab === 'wallet' 
                ? 'bg-[#333333] text-white shadow-md' 
                : 'text-gray-400 hover:text-white'
            ]"
          >
            <UserPlusIcon class="w-5 h-5" :class="activeTab === 'wallet' ? 'text-[#ff5722]' : ''" />
            <span>Sign Up Now</span>
          </button>
          
          <button 
            @click="activeTab = 'email'" 
            :class="[
              'flex-1 py-3 px-4 rounded-md font-medium flex items-center justify-center gap-2 transition-all',
              activeTab === 'email' 
                ? 'bg-[#333333] text-white shadow-md' 
                : 'text-gray-400 hover:text-white'
            ]"
          >
            <MailIcon class="w-5 h-5" :class="activeTab === 'email' ? 'text-[#ff5722]' : ''" />
            <span>Remind Me Later</span>
          </button>
        </div>
        
        <!-- Option content -->
        <div class="bg-[#1a1a1a] rounded-lg p-6 min-h-[220px]">
          <!-- Wallet connection option -->
          <div v-if="activeTab === 'wallet'" class="space-y-4">
            <p class="text-gray-400 text-sm">
              Connect your wallet and instantly redeem your TOKEN2049 Dubai voucher
            </p>
            
            <div class="bg-[#f6851b]/10 border-l-2 border-[#f6851b] pl-3 py-2 text-sm text-gray-300">
              You'll need an Ethereum-compatible wallet like MetaMask to sign up for the Reputation System.
            </div>

            <appkit-connect-button label="Connect with MetaMask" class="w-full flex items-center justify-center gap-2  text-white rounded-md font-medium"/>
          </div>
          
          <!-- Email reminder option -->
          <div v-if="activeTab === 'email'" class="space-y-4">
            <p class="text-gray-400 text-sm">
              Leave your email and we'll send instructions to claim your rewards later
            </p>
            
            <input 
              v-model="email" 
              type="email" 
              placeholder="Enter your email address" 
              class="w-full bg-[#333333] border border-[#555555] rounded-md px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-[#ff5722]/50 focus:border-[#ff5722]"
              :disabled="emailStatus.loading"
            />
            
            <div v-if="emailStatus.error" class="text-red-500 text-sm mt-2">{{ emailStatus.error }}</div>
            <div v-if="emailStatus.success" class="text-green-500 text-sm mt-2">Thank you! We'll be in touch.</div>

            <button 
              @click="submitEmail" 
              class="w-full bg-[#ff5722] hover:bg-[#e64a19] text-white py-3 px-4 rounded-md font-medium transition-all hover:shadow-lg hover:shadow-[#ff5722]/20 hover:-translate-y-0.5 disabled:opacity-50 disabled:cursor-not-allowed"
              :disabled="emailStatus.loading"
            >
              {{ emailStatus.loading ? 'Sending...' : 'Send Me Instructions' }}
            </button>
          </div>
        </div>
        
        <!-- Quick switch suggestion -->
        <div class="mt-4 text-center text-sm text-gray-500">
          <template v-if="activeTab === 'wallet'">
            Not ready to connect your wallet? 
            <button @click="activeTab = 'email'" class="text-[#ff5722] hover:underline">
              Get a reminder instead
            </button>
          </template>
          <template v-else>
            Ready to claim your rewards now? 
            <button @click="activeTab = 'wallet'" class="text-[#ff5722] hover:underline">
              Connect your wallet
            </button>
          </template>
        </div>
      </div>
    </div>

    <!-- Decorative glows -->
    <div class="absolute w-[300px] h-[300px] rounded-full bg-[#ff5722]/10 blur-3xl -top-[100px] -left-[100px] z-0"></div>
    <div class="absolute w-[300px] h-[300px] rounded-full bg-[#00b8a9]/10 blur-3xl -bottom-[150px] right-[20%] z-0"></div>
  </div>
</template>

<style>
</style>

