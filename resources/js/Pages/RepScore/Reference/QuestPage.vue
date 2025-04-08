<template>
  <div class="min-h-screen bg-[#121212] text-white">
    <!-- Main Content -->
    <main class="mx-auto max-w-7xl px-4 sm:px-6 py-4 sm:py-8">
      <!-- Main Quest Container -->
      <div class="rounded-lg border border-[#333] bg-[#1B1B1B] shadow-lg shadow-[#F5841F]/10 overflow-hidden">
        <!-- Quest Banner -->
        <quest-banner 
          :show-video="showVideo" 
          @toggle-video="showVideo = !showVideo" 
        />

        <!-- Quest Header Section -->
        <quest-header 
          :is-team-quest="isTeamQuest" 
          :completion-percentage="completionPercentage"
          :completed-steps="completedSteps"
          :total-steps="totalSteps"
          :show-mobile-info="showMobileInfo"
          @toggle-mobile-info="showMobileInfo = !showMobileInfo"
          :categories="categories"
        />

        <!-- Badge Award Preview -->
        <quest-reward />

        <!-- Main Quest Content Area -->
        <div class="flex flex-col lg:flex-row">
          <!-- Left Side - Steps Navigation -->
          <quest-steps 
            :steps="steps" 
            :active-step="activeStep" 
            :is-expired="isExpired"
            :completed-steps="completedSteps"
            :total-steps="totalSteps"
            :categories="categories"
            :is-team-quest="isTeamQuest"
            :team-members="teamMembers"
            :pending-invitations="pendingInvitations"
            :show-invite-form="showInviteForm"
            :invite-username="inviteUsername"
            @set-active-step="setActiveStep"
            @toggle-invite-form="showInviteForm = !showInviteForm"
            @update-invite-username="inviteUsername = $event"
            @send-invite="handleSendInvite"
          />

          <!-- Right Side - Step Content -->
          <quest-content 
            :active-step="activeStep" 
            :steps="steps"
            :is-expired="isExpired"
            :selected-answer="selectedAnswer"
            @set-selected-answer="selectedAnswer = $event"
            @set-active-step="setActiveStep"
            @submit-answer="handleSubmitAnswer"
            @submit-verification="handleSubmitVerification"
            @claim-reward="handleClaimReward"
            ref="stepContentRef"
          />

          <!-- Right Sidebar - Desktop Only -->
          <quest-sidebar 
            :is-team-quest="isTeamQuest"
            :team-members="teamMembers"
            :pending-invitations="pendingInvitations"
            :invite-username="inviteUsername"
            :show-video="showVideo"
            @toggle-video="showVideo = !showVideo"
            @update-invite-username="inviteUsername = $event"
            @send-invite="handleSendInvite"
          />
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import QuestBanner from './QuestBanner.vue';
import QuestHeader from './QuestHeader.vue';
import QuestReward from './QuestReward.vue';
import QuestSteps from './QuestSteps.vue';
import QuestContent from './QuestContent.vue';
import QuestSidebar from './QuestSidebar.vue';

// State
const activeStep = ref(1);
const showVideo = ref(false);
const isExpired = ref(false);
const isTeamQuest = ref(true);
const selectedAnswer = ref(null);
const showMobileInfo = ref(false);
const showInviteForm = ref(false);
const inviteUsername = ref("");
const stepContentRef = ref(null);

// Quest categories with points
const categories = [
  { name: "Blockchain", points: 25, icon: "shield" },
  { name: "Education", points: 15, icon: "award" },
  { name: "Community", points: 10, icon: "users" },
];

// Team members
const teamMembers = [
  { name: "sail-admin.apex", role: "Team Leader", avatar: "/placeholder.svg?height=28&width=28", color: "#D95900" },
  { name: "crypto_wizard.apex", role: "Member", avatar: "/placeholder.svg?height=28&width=28", color: "#3B82F6" },
  { name: "blockchain_dev.apex", role: "Member", avatar: "/placeholder.svg?height=28&width=28", color: "#10B981" },
];

// Pending invitations
const pendingInvitations = [
  { username: "developer.apex", sent: "2 days ago" },
  { username: "blockchain.expert.apex", sent: "1 day ago" },
];

// Steps data
const steps = [
  {
    id: 1,
    title: "Introduction",
    description:
      "Learn about the basics of the Apex Fusion network and its core components. This step introduces you to the fundamental concepts that you'll need to understand before proceeding to the quiz.",
    status: "completed",
    completedDate: "April 1, 2025",
  },
  {
    id: 2,
    title: "Quiz Time!",
    description:
      "Test your knowledge about the Apex Fusion network and its key features. This quiz will evaluate your understanding of how the network enables seamless integration of Ethereum Virtual Machine (EVM)-based decentralized applications and services.",
    status: "not-started",
  },
  {
    id: 3,
    title: "Social Media Task",
    description:
      "Share your experience with the Apex Fusion network on your social media platforms. This helps spread awareness about the network and its capabilities.",
    status: "pending",
  },
  {
    id: 4,
    title: "Advanced Challenge",
    description:
      "Complete a more challenging task to demonstrate your deep understanding of the Apex Fusion network and its applications.",
    status: "locked",
    lockTimeRemaining: "23h 13m 55s",
  },
  {
    id: 5,
    title: "Community Contribution",
    description:
      "Contribute to the Apex Fusion community by participating in discussions or helping other users with their questions.",
    status: "rejected",
  },
];

// Computed values
const completedSteps = computed(() => steps.filter(step => step.status === "completed").length);
const totalSteps = computed(() => steps.length);
const completionPercentage = computed(() => Math.round((completedSteps.value / totalSteps.value) * 100));

// Methods
const setActiveStep = (stepId) => {
  activeStep.value = stepId;
  
  // Only scroll on mobile screens
  if (window.innerWidth < 1024) {
    // Wait a tiny bit for the state to update
    setTimeout(() => {
      stepContentRef.value?.$el.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });
    }, 100);
  }
};

const handleSendInvite = () => {
  if (inviteUsername.value.trim()) {
    // Format username if needed
    let formattedUsername = inviteUsername.value.trim();
    if (!formattedUsername.includes(".apex")) {
      formattedUsername += ".apex";
    }

    // In a real app, this would send the invitation
    alert(`Invitation sent to ${formattedUsername}`);
    inviteUsername.value = "";
    showInviteForm.value = false;
  }
};

const handleSubmitAnswer = () => {
  // Show the locked modal/drawer to demonstrate the locked state
  alert("Answer submitted - would show locked modal");
};

const handleSubmitVerification = () => {
  // Show the pending verification modal/drawer
  alert("Verification submitted - would show pending modal");
};

const handleClaimReward = () => {
  // Show the reward claimed modal/drawer
  alert("Reward claimed - would show reward modal");
};
</script>

