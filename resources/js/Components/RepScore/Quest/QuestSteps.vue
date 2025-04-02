<template>
  <div class="w-full lg:w-64 xl:w-72 border-r border-[#333] bg-[#1D1D1D]">
    <div class="p-4 border-b border-[#333]">
      <h2 class="text-base font-medium flex items-center">
        <span>Quest Steps</span>
        <span class="ml-auto text-xs text-[#A0A0A0]">
          {{ completedSteps }}/{{ totalSteps }} completed
        </span>
      </h2>
    </div>

    <!-- Steps List -->
    <div class="overflow-y-auto max-h-[calc(100vh-20rem)] lg:max-h-[calc(100vh-15rem)]">
      <div
        v-for="(step, index) in steps"
        :key="step.step_id"
        :class="[
          'border-b border-[#333] transition-colors',
          activeStep && activeStep === step.step_id ? 'bg-[#262626]' : 'hover:bg-[#222222]',
          (isExpired && step.status === 'not_started')  ? 'opacity-60' : '',
          isStepAfterNextAvailable(index) ? 'opacity-60' : '',
        ]"
      >
        <button
          @click="handleStepClick(step, index)"
          :disabled="(isExpired && step.status === 'not_started') || isStepAfterNextAvailable(index)"
          class="w-full text-left p-4 focus:outline-none focus:ring-1 focus:ring-[#F5841F]/50 focus:ring-inset"
        >
          <div class="flex items-start">
            <div
              :class="[
                'flex-shrink-0 flex h-6 w-6 items-center justify-center rounded-full mr-3',
                getStepStatusColor(step.status, activeStep && activeStep === step.step_id),
              ]"
            >
              <template v-if="getStepStatusIcon(step.status) === 'check-circle'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
              </template>
              <template v-else-if="getStepStatusIcon(step.status) === 'hourglass'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 22h14"></path>
                  <path d="M5 2h14"></path>
                  <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V2"></path>
                  <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"></path>
                </svg>
              </template>
              <template v-else-if="getStepStatusIcon(step.status) === 'lock'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
              </template>
              <template v-else-if="getStepStatusIcon(step.status) === 'thumbs-down'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"></path>
                </svg>
              </template>
              <template v-else>
                <span class="text-xs">{{ index + 1 }}</span>
              </template>
            </div>

            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between">
                <h3
                  :class="[
                    'font-medium truncate',
                    step.status === 'completed'
                      ? 'text-green-500'
                      : step.status === 'pending' || step.status === 'autopending'
                        ? 'text-yellow-500'
                        : step.locked
                          ? 'text-blue-500'
                          : step.status === 'rejected'
                            ? 'text-red-600'
                            : activeStep && activeStep === step.step_id
                              ? 'text-white'
                              : 'text-[#E0E0E0]',
                  ]"
                >
                  {{ step.title }}
                </h3>

                <div v-if="step.status !== 'not_started'" class="ml-2 flex-shrink-0">
                  <span
                    v-if="getStepStatusBadge(step.status)"
                    :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold', getStepStatusBadge(step.status).color]"
                  >
                    {{ getStepStatusBadge(step.status).text }}
                  </span>
                </div>
              </div>

              <p class="mt-1 text-xs text-[#A0A0A0] line-clamp-2">{{ step.description }}</p>

              <div v-if="step.locked && step.lock_time_remaining" class="mt-1 flex items-center text-xs text-red-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Unlocks in: {{ step.lock_time_remaining }}</span>
              </div>
            </div>
          </div>
        </button>
      </div>
    </div>

    <!-- Expiration Notice -->
    <div v-if="isExpired" class="p-3 bg-red-500/10 border-t border-red-500/30">
      <div class="flex items-center text-red-400 text-xs">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
          <line x1="12" y1="9" x2="12" y2="13"></line>
          <line x1="12" y1="17" x2="12.01" y2="17"></line>
        </svg>
        <span>This quest has expired</span>
      </div>
    </div>

    <!-- Category Points -->
    <div class="p-4 border-t border-[#333]">
      <h3 class="text-sm font-medium mb-2">Points by Category:</h3>
      <div class="space-y-2">
        <div
          v-for="category in categories"
          :key="category.name"
          class="flex items-center justify-between bg-[#262626] rounded-md p-2"
        >
          <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path v-if="category.icon === 'shield'" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              <template v-else-if="category.icon === 'award'">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </template>
              <template v-else-if="category.icon === 'users'">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </template>
              <circle v-else cx="12" cy="12" r="10"></circle>
            </svg>
            <span class="text-xs">{{ category.name }}</span>
          </div>
          <span class="text-xs font-medium">+{{ category.points }} pts</span>
        </div>
      </div>
    </div>

    <!-- Team Info Section - Visible on all resolutions -->
    <div v-if="isTeamQuest" class="p-4 border-t border-[#333]">
      <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-medium">Team: {{ teamName }}</h3>
        <span class="bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full">
          {{ teamMembers.length }}/{{ maxTeamMembers || 5 }}
        </span>
      </div>

      <!-- Team Members -->
      <div class="mb-3">
        <div class="flex -space-x-2 overflow-hidden mb-2">
          <div
            v-for="(member, index) in teamMembers"
            :key="index"
            class="inline-block h-8 w-8 rounded-full ring-2 ring-[#1D1D1D]"
            :style="{ backgroundColor: member.color || '#F5841F' }"
          >
            <img :src="member.avatar || '/placeholder.svg'" :alt="member.name" class="h-full w-full rounded-full object-cover" />
          </div>
          <button
            v-if="!showInviteForm && teamMembers.length < (maxTeamMembers || 5)"
            @click="$emit('toggle-invite-form')"
            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#262626] ring-2 ring-[#1D1D1D] text-xs text-[#A0A0A0] hover:bg-[#333] hover:text-white"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
          </button>
        </div>
      </div>

      <!-- Pending Invitations -->
      <div v-if="pendingInvitations.length > 0" class="mb-3 p-3 bg-[#262626] rounded-md">
        <h4 class="text-xs font-medium mb-2 flex items-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
          </svg>
          Pending Invitations
        </h4>
        <div class="space-y-2">
          <div
            v-for="(invite, index) in pendingInvitations"
            :key="index"
            class="flex items-center justify-between bg-[#1B1B1B] rounded-md p-2"
          >
            <span class="text-xs truncate max-w-[150px]">@{{ invite.username }}</span>
            <div class="flex items-center">
              <span class="text-xs text-[#A0A0A0] mr-2">{{ invite.sent }}</span>
              <button class="text-red-400 hover:text-red-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Invite Form -->
      <div v-if="showInviteForm" class="p-3 bg-[#262626] rounded-md">
        <div class="flex items-center justify-between mb-2">
          <h4 class="text-xs font-medium">Invite Team Member</h4>
          <button @click="$emit('toggle-invite-form')" class="text-[#A0A0A0] hover:text-white">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>
        <div class="flex">
          <div class="flex-1 relative">
            <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#A0A0A0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="4"></circle>
              <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
            </svg>
            <input
              type="text"
              :value="inviteUsername"
              @input="updateInviteUsername"
              placeholder="username.apex"
              class="w-full bg-[#1B1B1B] border border-[#333] rounded-l-md pl-7 pr-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-[#F5841F]"
            />
          </div>
          <button
            @click="sendInvite"
            class="bg-[#F5841F] text-white rounded-r-md px-2 py-1.5 text-xs"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="22" y1="2" x2="11" y2="13"></line>
              <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
            </svg>
          </button>
        </div>
      </div>

      <button
        v-if="!showInviteForm && teamMembers.length < (maxTeamMembers || 5)"
        @click="$emit('toggle-invite-form')"
        class="w-full py-1.5 rounded-md border border-blue-500 text-blue-400 text-xs hover:bg-blue-500/10 transition-colors flex items-center justify-center mt-3"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="8.5" cy="7" r="4"></circle>
          <line x1="20" y1="8" x2="20" y2="14"></line>
          <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        Invite Team Member
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  steps: {
    type: Array,
    required: true
  },
  activeStep: {
    type: [Number, String, null],
    required: false,
    default: null
  },
  isExpired: {
    type: Boolean,
    default: false
  },
  completedSteps: {
    type: Number,
    default: 0
  },
  totalSteps: {
    type: Number,
    default: 0
  },
  categories: {
    type: Array,
    default: () => []
  },
  isTeamQuest: {
    type: Boolean,
    default: false
  },
  teamName: {
    type: String,
    default: "Team Quest"
  },
  maxTeamMembers: {
    type: Number,
    default: 5
  },
  teamMembers: {
    type: Array,
    default: () => []
  },
  pendingInvitations: {
    type: Array,
    default: () => []
  },
  showInviteForm: {
    type: Boolean,
    default: false
  },
  inviteUsername: {
    type: String,
    default: ""
  }
});

const emit = defineEmits([
  'set-active-step',
  'toggle-invite-form',
  'update-invite-username',
  'send-invite'
]);

const getStepStatusIcon = (status) => {
  switch (status) {
    case "completed":
      return 'check-circle';
    case "pending":
    case "autopending":
      return 'hourglass';
    case "locked":
      return 'lock';
    case "rejected":
      return 'thumbs-down';
    default:
      return 'number';
  }
};

const getStepStatusColor = (status, isActive) => {
  if (isNextStepToComplete(status) && status === 'not_started') return "bg-[#F5841F] text-white";
  //if (isActive) return "bg-[#F5841F] text-white";

  switch (status) {
    case "completed":
      return "bg-green-500 text-white";
    case "pending":
    case "autopending":
      return "bg-yellow-500 text-white";
    case "locked":
      return "bg-blue-500 text-white";
    case "rejected":
      return "bg-red-600 text-white";
    default:
      return "bg-[#3A3A3A] text-[#A0A0A0]";
  }
};

const lastCompletedStepIndex = computed(() => {
  for (let i = props.steps.length - 1; i >= 0; i--) {
    if (props.steps[i].status === 'completed') {
      return i;
    }
  }
  return -1;
});

const isNextStepToComplete = (status) => {
  const nextStepIndex = lastCompletedStepIndex.value + 1;
  const currentStepIndex = props.steps.findIndex(step => step.status === status);
  return currentStepIndex === nextStepIndex && status !== 'completed';
};

const isStepAfterNextAvailable = (currentIndex) => {
  const nextAvailableIndex = lastCompletedStepIndex.value + 1;
  return currentIndex > nextAvailableIndex;
};

const getStepStatusBadge = (status) => {
  switch (status) {
    case "completed":
      return { color: "border-green-500 text-green-500", text: "Completed" };
    case "pending":
    case "autopending":
      return { color: "border-yellow-500 text-yellow-500", text: "Pending" };
    case "locked":
      return { color: "border-blue-500 text-blue-500", text: "Locked" };
    case "rejected":
      return { color: "border-red-600 text-red-600", text: "Rejected" };
    default:
      return null;
  }
};

const handleStepClick = (step, index) => {
  if ((props.isExpired && step.status === "not_started")) {
    return;
  }
  emit('set-active-step', step.step_id);
};

const updateInviteUsername = (e) => {
  emit('update-invite-username', e.target.value);
};

const sendInvite = () => {
  emit('send-invite');
};
</script>
