<script setup>
import {ref, computed, watch} from 'vue';
import {usePage, router, Link} from '@inertiajs/vue3';
import RepChart from "@/Components/RepChart.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from "@/Components/RepScore/Avatar.vue";
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";

const page = usePage();
const reputationScoreCategories = ref(page.props.repScoreCategories);
const {getCategoryColors} = useCategoryColors();

const hoveredSectionIndex = ref(null);

const handleHoverSection = (index) => {
    hoveredSectionIndex.value = index;
};

const props = defineProps({
    user: Object,
    default: {},
    scores: Object,
    profileData: Object
});


const totalScore = computed(() => {
    const scoreValues = Object.values(props.scores);

    // If there are no scores, return 0 to avoid division by zero
    if (scoreValues.length === 0) return 0;

    // Calculate the average score
    const sumOfScores = scoreValues.reduce((acc, score) => acc + score, 0);
    return sumOfScores / scoreValues.length;
});

const handleUnhoverSection = () => {
    hoveredSectionIndex.value = null;
};

const editingBio = ref(false);
const errors = ref({});
let profile;
let user;
if (!props.user) {
    profile = computed(() => page.props.auth.user.profile || {});
    user = computed(() => page.props.auth.user || {});
} else {
    profile = computed(() => props.user.profile || {});
    user = computed(() => props.user || {});
}


const bio = ref(profile.value.bio ?? '');

function toggleEditingBio() {
    editingBio.value = !editingBio.value;
}

function darkenAndDesaturateColor(hex, darkenPercent, desaturatePercent) {
    // Convert hex to HSL
    const hsl = hexToHSL(hex);
    // Decrease lightness by darkenPercent and decrease saturation by desaturatePercent
    hsl.l = Math.max(0, hsl.l - darkenPercent);  // Darken by decreasing lightness
    hsl.s = Math.max(0, hsl.s - desaturatePercent);  // Desaturate by decreasing saturation
    // Convert HSL back to hex
    return hslToHex(hsl.h, hsl.s, hsl.l);
}

// Convert hex color to HSL
function hexToHSL(H) {
    let r = 0, g = 0, b = 0;
    if (H.length == 4) {
        r = parseInt(H[1] + H[1], 16);
        g = parseInt(H[2] + H[2], 16);
        b = parseInt(H[3] + H[3], 16);
    } else if (H.length == 7) {
        r = parseInt(H[1] + H[2], 16);
        g = parseInt(H[3] + H[4], 16);
        b = parseInt(H[5] + H[6], 16);
    }
    r /= 255;
    g /= 255;
    b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    let h = 0, s = 0, l = (max + min) / 2;
    if (max != min) {
        const d = max - min;
        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
        switch (max) {
            case r:
                h = (g - b) / d + (g < b ? 6 : 0);
                break;
            case g:
                h = (b - r) / d + 2;
                break;
            case b:
                h = (r - g) / d + 4;
                break;
        }
        h /= 6;
    }
    return {h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100)};
}

// Convert HSL to hex color
function hslToHex(h, s, l) {
    s /= 100;
    l /= 100;
    const C = (1 - Math.abs(2 * l - 1)) * s;
    const X = C * (1 - Math.abs((h / 60) % 2 - 1));
    const m = l - C / 2;
    let r = 0, g = 0, b = 0;
    if (0 <= h && h < 60) {
        r = C;
        g = X;
        b = 0;
    } else if (60 <= h && h < 120) {
        r = X;
        g = C;
        b = 0;
    } else if (120 <= h && h < 180) {
        r = 0;
        g = C;
        b = X;
    } else if (180 <= h && h < 240) {
        r = 0;
        g = X;
        b = C;
    } else if (240 <= h && h < 300) {
        r = X;
        g = 0;
        b = C;
    } else if (300 <= h && h < 360) {
        r = C;
        g = 0;
        b = X;
    }
    r = Math.round((r + m) * 255);
    g = Math.round((g + m) * 255);
    b = Math.round((b + m) * 255);
    return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1).toUpperCase()}`;
}


function saveBio() {
    errors.value = {};
    router.post('/profile', {bio: bio.value}, {
        onSuccess: () => {
            editingBio.value = false;
        },
        onError: (err) => {
            errors.value = err;
        }
    });
}

function cancelEditingBio() {
    bio.value = profile.value.bio ?? '';
    editingBio.value = false;
}

watch(() => profile.value.bio, (newBio) => {
    bio.value = newBio ?? '';
});

const chartData = computed(() => {
    return Object.entries(props.scores).map(([categoryId, score]) => {
        const categoryColor = getCategoryColors(categoryId);
        return {
            value: Number(score.toFixed(1)),
            name: categoryColor.name,
            itemStyle: {
                color: categoryColor.color,
            },
        };
    });
});

// Level calculation
const level = computed(() => {
    const score = props.profileData.preferredCategoryScore;
    if (score < 3) return 1;
    if (score < 5) return 2;
    if (score < 7) return 3;
    if (score < 9) return 4;
    return 5;
});


const referralLinkText = ref("Invite a friend");

function copyReferralLink() {
    navigator.clipboard.writeText(props.profileData.referralLink).then(() => {
        referralLinkText.value = 'Link copied to clipboard';
        setTimeout(() => {
            referralLinkText.value = 'Invite a friend';
        }, 2000);
    });
}

const walletAddress = ref(props.user.formatted_address);

function copyWalletAddress() {
    navigator.clipboard.writeText(props.user.wallet_address).then(() => {
        walletAddress.value = 'Copied to clipboard';
        setTimeout(() => {
            walletAddress.value = props.user.formatted_address;
        }, 2000);
    });
}
</script>


<template>
    <div
        class="relative bg-[#1B1B1B] border-t border-1 mt-[130px] rounded-sm p-4 sm:p-6 pb-24"
        :style="{
      boxShadow: `0 -24px 54px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.49)`,
      borderColor: getCategoryColors(profile['preferredRole']).color,
    }"
    >
        <!-- Edit Icon -->
        <div
            v-if="page.props.auth.user.id == user.id"
            class="text-[#5F6368] hover:text-white cursor-pointer absolute right-[20px] top-[20px] z-10"
        >
            <Link href="/profile/edit">
                <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <path
                        d="M9.25001 22L8.85001 18.8C8.63335 18.7167 8.42918 18.6167 8.23751 18.5C8.04585 18.3833 7.85835 18.2583 7.67501 18.125L4.70001 19.375L1.95001 14.625L4.52501 12.675C4.50835 12.5583 4.50001 12.4458 4.50001 12.3375V11.6625C4.50001 11.5542 4.50835 11.4417 4.52501 11.325L1.95001 9.375L4.70001 4.625L7.67501 5.875C7.85835 5.74167 8.05001 5.61667 8.25001 5.5C8.45001 5.38333 8.65001 5.28333 8.85001 5.2L9.25001 2H14.75L15.15 5.2C15.3667 5.28333 15.5708 5.38333 15.7625 5.5C15.9542 5.61667 16.1417 5.74167 16.325 5.875L19.3 4.625L22.05 9.375L19.475 11.325C19.4917 11.4417 19.5 11.5542 19.5 11.6625V12.3375C19.5 12.4458 19.4833 12.5583 19.45 12.675L22.025 14.625L19.275 19.375L16.325 18.125C16.1417 18.2583 15.95 18.3833 15.75 18.5C15.55 18.6167 15.35 18.7167 15.15 18.8L14.75 22H9.25001ZM12.05 15.5C13.0167 15.5 13.8417 15.1583 14.525 14.475C15.2083 13.7917 15.55 12.9667 15.55 12C15.55 11.0333 15.2083 10.2083 14.525 9.525C13.8417 8.84167 13.0167 8.5 12.05 8.5C11.0667 8.5 10.2375 8.84167 9.56251 9.525C8.88751 10.2083 8.55001 11.0333 8.55001 12C8.55001 12.9667 8.88751 13.7917 9.56251 14.475C10.2375 15.1583 11.0667 15.5 12.05 15.5Z"
                        fill="currentColor"
                    />
                </svg>
            </Link>
        </div>

        <!-- Background Circle -->
        <div
            class="absolute md:right-0 left-0 md:left-[unset] md:top-[70px] top-[230px] w-[300px] h-[300px] sm:w-[420px] sm:h-[420px] md:w-[450px] md:h-[450px] rounded-full z-0 "
            :style="{
        background: `radial-gradient(circle at 60% 45%, rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.45) 0%, #1B1B1B 50%)`,
      }"
        ></div>

        <!-- Avatar -->
        <div
            class="absolute flex justify-center left-4 md:left-[30px] top-[-90px] rounded-full w-[180px] h-[180px]  border border-1 border-[#524D4D]"
        >
            <Avatar :categoryId="profile['preferredRole']" :size="180" :score="props.profileData.preferredCategoryScore" :gradient="true"/>
            <div
                class=" absolute bottom-[-5px] rounded-3xl h-6 flex justify-center items-center px-4 py-0 text-xs font-mono mt-2 md:mt-0 z-100"
                :style="{
                  background: getCategoryColors(profile['preferredRole']).color,
                }"
            >
                {{ reputationScoreCategories[profile['preferredRole'] - 1].name }}
            </div>
        </div>


        <!-- Main Content -->
        <div class="mt-20 relative">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-end">
                <div
                    class="w-full md:w-2/3 flex flex-col md:flex-row justify-between items-start md:items-end pr-0 md:pr-8"
                >
                    <div>
                        <div class="flex flex-col md:flex-row md:items-center mb-6 pt-2">
                            <div v-if="user.profile.show_on_profile_name">
                                <h2 class="text-3xl font-mono font-bold mr-2 break-all md:break-normal">{{ user.name }}</h2>
                                <h3 class="text-xl font-mono font-bold mr-2 break-all md:break-normal">{{ user.afns }}.apex</h3>
                            </div>
                            <h2 v-else class="text-3xl font-mono font-bold mr-2 break-all md:break-normal">{{ user.afns }}.apex</h2>

                        </div>
                        <div class="flex items-center space-x-2">
                            <p class="text-white font-mono text-sm">{{ walletAddress }}</p>
                            <!-- Copy Wallet Address Icon -->
                            <svg
                                @click="copyWalletAddress"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                                class="size-4 cursor-pointer text-[#5F6368] hover:text-white transition-all"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5A3.375 3.375 0 0 0 6.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0 0 15 2.25h-1.5a2.251 2.251 0 0 0-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V16.5a9 9 0 0 0-9-9Z"
                                />
                            </svg>
                        </div>

                        <div
                            class="flex items-center space-x-2 mt-2"
                            v-if="user.id === page.props.auth.user.id"
                        >
                            <p class="text-white font-secondary text-sm">{{ referralLinkText }}</p>
                            <!-- Copy Referral Link Icon -->
                            <svg
                                @click="copyReferralLink"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                                class="size-4 cursor-pointer text-[#5F6368] hover:text-white transition-all"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5A3.375 3.375 0 0 0 6.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0 0 15 2.25h-1.5a2.251 2.251 0 0 0-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V16.5a9 9 0 0 0-9-9Z"
                                />
                            </svg>
                        </div>

                        <div class="flex space-x-1 mt-4 items-center">
                            <!-- Social Accounts -->
                            <div v-if="user.social_accounts.length > 0">
                                <div v-for="(account, key) in user.social_accounts" :key="key" class="mr-2">
                                    <img
                                        :src="`/social-networks/${account.provider}.svg`"
                                        class="mr-1"
                                        alt=""
                                    />
                                </div>
                            </div>
                            <div v-if="user.profile.show_on_profile_email">
                                <a :href="'mailto:' + user.email"><img
                                    :src="`/social-networks/email.svg`"
                                    class="mr-1"
                                    alt=""
                                /></a>
                            </div>

                            <!-- Country -->
                            <span class="w-1"></span>
                            <svg
                                v-if="user.profile['country'] && user.profile.show_on_profile_country"
                                width="16"
                                height="16"
                                viewBox="0 0 16 16"
                                fill="none"
                                xmlns="http://www.w3.org/2000/svg"
                            >
                                <path
                                    d="M7.99996 8.00016C8.36663 8.00016 8.68052 7.86961 8.94163 7.6085C9.20274 7.34738 9.33329 7.0335 9.33329 6.66683C9.33329 6.30016 9.20274 5.98627 8.94163 5.72516C8.68052 5.46405 8.36663 5.3335 7.99996 5.3335C7.63329 5.3335 7.3194 5.46405 7.05829 5.72516C6.79718 5.98627 6.66663 6.30016 6.66663 6.66683C6.66663 7.0335 6.79718 7.34738 7.05829 7.6085C7.3194 7.86961 7.63329 8.00016 7.99996 8.00016ZM7.99996 14.6668C6.21107 13.1446 4.87496 11.7307 3.99163 10.4252C3.10829 9.11961 2.66663 7.91127 2.66663 6.80016C2.66663 5.1335 3.20274 3.80572 4.27496 2.81683C5.34718 1.82794 6.58885 1.3335 7.99996 1.3335C9.41107 1.3335 10.6527 1.82794 11.725 2.81683C12.7972 3.80572 13.3333 5.1335 13.3333 6.80016C13.3333 7.91127 12.8916 9.11961 12.0083 10.4252C11.125 11.7307 9.78885 13.1446 7.99996 14.6668Z"
                                    fill="white"
                                />
                            </svg>
                            <span v-if="user.profile['country'] && user.profile.show_on_profile_country">{{
                                    user.profile['country']
                                }}</span>

                        </div>
                    </div>

                    <div class="flex space-x-4 items-start md:items-end h-full mt-4 md:mt-0">
                        <div class="flex flex-col justify-end">
                            <div class="text-[#5F6368]">Followers</div>
                            <div class="text-white">{{ profileData.follow.followers }}</div>
                        </div>
                        <div>
                            <div class="text-[#5F6368]">Following</div>
                            <div class="text-white">{{ profileData.follow.following }}</div>
                        </div>
                    </div>
                </div>
                <div class="text-[87px] font-medium font-secondary m-0 p-0 leading-none mt-4 md:mt-0">
                    {{ totalScore.toFixed(1) }}
                </div>
            </div>
        </div>

        <!-- About and Rank Sections -->
        <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-5 mt-8">
            <!-- About Section -->
            <div class="relative bg-[#262626] p-4 sm:p-6  rounded-sm w-full md:w-2/3 min-h-[260px]">
                <!-- Edit Icon -->
                <svg
                    v-if="user.id === page.props.auth.user.id"
                    @click="toggleEditingBio"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                    class="size-5 absolute right-[18px] top-[18px] text-[#5F6368] hover:text-white cursor-pointer transition-all"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"
                    />
                </svg>

                <h2 class="text-xl font-secondary font-medium">About</h2>

                <div v-if="editingBio">
          <textarea
              v-model="bio"
              class="text-md font-secondary mt-4 w-full bg-transparent border border-gray-500 rounded-sm p-2 text-white"
              :style="{ borderColor: getCategoryColors(profile['preferredRole']).color }"
              rows="4"
          ></textarea>
                    <div v-if="errors.bio" class="text-red-500 mt-1">
                        {{ errors.bio }}
                    </div>
                    <div class="mt-2 flex space-x-2">
                        <button
                            @click="saveBio"
                            class="px-4 py-2 text-white rounded hover:bg-opacity-80 transition"
                            :style="{ background: getCategoryColors(profile['preferredRole']).color }"
                        >
                            Save
                        </button>
                        <button
                            @click="cancelEditingBio"
                            class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition"
                        >
                            Cancel
                        </button>
                    </div>
                </div>
                <p v-else class="text-md font-secondary mt-4"
                   style="overflow-wrap: break-word; word-break: break-word;">{{ bio || 'No bio' }}</p>
            </div>

            <!-- Rank Section -->
            <div
                class="relative bg-[#262626] rounded-sm w-full md:w-1/3 min-h-60"
                style="background-color: rgba(38, 38, 38 , 0.4)"
            >
                <div class="absolute bottom-0 z-0">
                    <Avatar :size="180" :category-id="profile['preferredRole']" :score="props.profileData.preferredCategoryScore" :background="false"/>
                </div>

                <div class="relative z-10 p-4 sm:p-6  flex justify-end">
                    <div>
                        <span class="text-[#A1B3A0] mr-2">Rank</span>
                        <span>#{{ profileData.userRank }}</span>
                        <span class="text-[#A1B3A0]">/{{ profileData.totalUsers }}</span>
                    </div>
                </div>

                <div class="z-10 relative bottom-0 mt-[80px] text-base p-4 sm:p-6 ">
                    <div class="flex justify-between mb-2">
                        <span>{{ reputationScoreCategories[profile['preferredRole'] - 1].name }}</span>
                        <span>Level {{ level }}<span class="opacity-50">/5</span></span>
                    </div>
                    <ProgressBar
                        :level="level"
                        :maxLevel="5"
                        :color="getCategoryColors(profile['preferredRole']).color"
                    />
                </div>
            </div>
        </div>

        <!-- Score and Achievements Sections -->
        <div
            class="flex flex-col lg:flex-row mt-8 h-auto lg:min-h-[310px] items-stretch space-y-5 lg:space-y-0 lg:space-x-5"
        >
            <!-- Total Score Chart -->
            <div class="bg-[#262626] p-4 sm:p-6  rounded-sm w-full lg:w-1/3 mt-0 h-full z-0">
                <div class="flex justify-start">
                    <h3 class="mr-1 font-secondary">Total Score</h3>
                    <!-- Info Icon -->
                    <!-- <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                        class="size-5 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"
                        />
                    </svg> -->
                </div>
                <RepChart
                    :data="chartData"
                    :totalScore="totalScore"
                    @hover-section="handleHoverSection"
                    @unhover-section="handleUnhoverSection"
                />
            </div>

            <!-- Category Scores -->
            <div class="hidden lg:grid grid-cols-12 w-full lg:w-1/3 gap-2 h-full pr-0 lg:pr-[8px]" style="height: auto;">
                <div
                    v-for="(category, index) in reputationScoreCategories"
                    :key="category.id"
                    class="relative bg-[#262626] p-4 sm:p-6  rounded-sm col-span-6 row-span-1"
                    :style="{
                        background: hoveredSectionIndex === index? 
                            darkenAndDesaturateColor(category.color, 10, 40)
                            : '#262626',
                    }"
                >
                    <div class="flex items-center text-white">
                        <span class="w-2 h-2 rounded-full block mr-2"
                            :style="{ background: category.color }"
                        ></span>
                        <span>{{ category.name }}</span>
                    </div>

                    <div class="flex justify-start items-center h-full">
                        <div class="text-white text-3xl font-mono">
                            {{ scores[category.id] ? scores[category.id].toFixed(1) : '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Achievements -->
            <div class="flex flex-col bg-[#262626] rounded-sm w-full lg:w-1/3 min-h-60 p-4 sm:p-6 ">
                <div class="flex justify-between mb-4">
                    <h2 class="text-sm">Achievements</h2>
                    <span
                        v-if="profileData.quests.data.length > 10"
                        :style="{ color: getCategoryColors(profile['preferredRole']).color }"
                        class="text-sm"
                    >
                        View All
                    </span>
                </div>
                <div v-if="profileData.quests.data.length > 0" class="flex flex-wrap mt-4 items-center">
                    <div v-for="(quest, index) in profileData.quests.data.slice(0, 15)" :key="index"
                        class="w-[66px] h-[66px] border border-[#1B1B1B] rounded-full bg-black ml-[-8px] flex justify-center items-center"
                        :style="{boxShadow: `0 -5px 30px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.7)`}"
                    >
                        <img :src="quest.badge?.image_urls['small']" alt=""/>
                    </div>
                </div>
                <div v-else>No achievements found. <Link href="/quests" class="text-[#F5841F] text-sm"  v-if="page.props.auth.user.id == user.id">Explore Quests</Link></div>
            </div>
        </div>

        <!-- Completed Quests -->
        <div class="mt-8">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-white text-lg font-bold">Completed Quests</h2>
                <Link href="/quests" class="text-[#F5841F] text-sm"  v-if="page.props.auth.user.id == user.id">Explore Quests</Link>
            </div>
            <div class="flex flex-col md:flex-row w-full space-y-5 md:space-y-0 md:space-x-4">
                <div
                    v-if="profileData.last3Completed.length > 0"
                    v-for="(quest, index) in profileData.last3Completed.slice(0, 3)" :key="index"
                    class="w-full md:w-1/2 lg:w-1/3 border border-[#353535] rounded-sm p-4 sm:p-6 "
                    :style="{
                        background: `linear-gradient(to bottom, #1B1B1B, rgba(${getCategoryColors(quest.points[0].reputation_score_category_id).color_rgb}, 0.5))`,
                    }"
                >
                    <div class="flex flex-col justify-center mb-8">
                        <div class="flex justify-between">
                            <img
                                :src="quest.badgeUrl"
                                alt="Badge Icon"
                                class="w-24 h-24 mr-4 bg-background rounded-full mb-8"
                            />
                            <div class="text-sm text-[#00B875] space-x-4 flex">
                                <svg
                                    width="24"
                                    height="24"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path d="M10 16.4L6 12.4L7.4 11L10 13.6L16.6 7L18 8.4L10 16.4Z" fill="#00B875"/>
                                </svg>
                                Completed
                            </div>
                        </div>
                        <h3 class="text-white text-2xl font-semibold min-h-32">{{ quest.questName }}</h3>
                    </div>
                    <div
                        class="flex items-center justify-between mb-8 p-3 rounded text-sm"
                        style="background: rgba(0, 0, 0, 0.4)"
                    >
                        <div class="flex space-x-2">
                            <div
                                class="flex items-center"
                                v-for="(point, ind) in quest.points"
                                :key="ind"
                            >
                                <Avatar
                                    :category-id="point.reputation_score_category_id"
                                    :size="30"
                                    class="mr-2"
                                />
                                <p class="text-white">{{ point.points }}pt</p>
                            </div>
                        </div>
                        <p class="text-white text-sm">
                            {{ quest.steps }} step<span v-if="quest.steps > 1"></span>
                        </p>
                    </div>
                </div>
                <div v-else>
                    No completed quests.
                    <Link href="/quests" class="text-[#F5841F] text-sm"  v-if="page.props.auth.user.id == user.id">Explore Quests</Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bg-highlight {
    transition: background-color 0.3s ease;
}
</style>
