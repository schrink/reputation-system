<script setup>
import {ref, computed, watch, onMounted, provide} from 'vue';
import {usePage, router, Link, Head} from '@inertiajs/vue3';
import RepChart from "@/Components/RepChart.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from "@/Components/RepScore/Avatar.vue";
import ProgressBar from '@/Components/ProgressBar.vue';
import ProfileButton from "@/Components/RepButton.vue";
import useDimension from '@/Composables/useDimension';
import FollowButton from './RepScore/FollowButton.vue';
import SocialAndCountry from './RepScore/Profile/components/SocialAndCountry.vue';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { register } from 'swiper/element/bundle';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import backgroundImage from '../../assets/rep-score/afns-bg.webp';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";

const {width} = useDimension()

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

// Profile data loading state
const isLoadingProfileData = ref(false);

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

const walletAddress = ref(
    props.user.account_type === 'social' ? 'Social Account' : props.user.formatted_address
);

function copyWalletAddress() {
    // Don't copy anything for social users without wallet
    if (props.user.account_type === 'social' && !props.user.wallet_address) {
        return;
    }
    
    navigator.clipboard.writeText(props.user.wallet_address).then(() => {
        walletAddress.value = 'Copied to clipboard';
        setTimeout(() => {
            walletAddress.value = props.user.account_type === 'social' ? 'Social Account' : props.user.formatted_address;
        }, 2000);
    });
}

onMounted(() => {
    const completedQuestsSliderEl = document.querySelector('#completed-quests-swiper-container');

    if (completedQuestsSliderEl) {
        const swiperParams = {
            slidesPerView: 1.1,
            spaceBetween:20,
            breakpoints: {
                580: {
                    slidesPerView: 1.2,
                    spaceBetween:20
                },
                750: {
                    slidesPerView: 2.2,
                    spaceBetween:20
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween:20
                },
            },
            pagination:true,
            injectStyles:[`.swiper-pagination-bullet {background-color:rgb(79,78,78)}`]
        };
        Object.assign(completedQuestsSliderEl, swiperParams);
        completedQuestsSliderEl.initialize();
    }

    // Auto-load profile sections after a short delay instead of waiting for intersection
    setTimeout(() => {
        // Check if we have minimal data and need to load full profile data
        if ((!props.profileData.quests || !props.profileData.quests.data || props.profileData.quests.data.length === 0) ||
            (!props.profileData.last3Completed || props.profileData.last3Completed.length === 0) ||
            !props.profileData.totalUsers || !props.profileData.userRank) {
            
            console.log('Auto-loading profile data...');
            isLoadingProfileData.value = true;
            
            router.reload({ 
                only: ['profileData'],
                onSuccess: () => {
                    console.log('Profile data loaded successfully');
                    isLoadingProfileData.value = false;
                },
                onError: (errors) => {
                    console.error('Error loading profile data:', errors);
                    isLoadingProfileData.value = false;
                }
            });
        }
    }, 500);
    
    // Debug logging
    console.log('RepProfile mounted', {
        profileData: props.profileData,
        questsData: props.profileData?.quests?.data,
        questsLength: props.profileData?.quests?.data?.length,
        last3Completed: props.profileData?.last3Completed?.length,
        totalUsers: props.profileData?.totalUsers,
        userRank: props.profileData?.userRank
    });
});

provide('backgroundImage', backgroundImage);

register();
</script>


<template>
    <div class="px-0 md:px-8 bg-[#161616]">
        <div class="relative md:border-t border-1 mt-[130px] rounded-sm p-4 sm:p-6 pb-24"
            :style="width >= 768 && {
                boxShadow:  `0 -24px 54px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.49)`,
                borderColor: getCategoryColors(profile['preferredRole']).color,
            }"
        >
            <!-- buttons shown on desktop only for follow/ profile settings -->
            <div v-if="page.props.auth.user.id != user.id" class="absolute right-0 top-0 translate-y-[-115%] w-[119px] hidden md:block">
                <FollowButton :initialIsFollowed="page.props.isFollowing" :userId="page.props.user.id" classes="px-5 py-2"/>
            </div>
            <!-- Edit Icon -->
            <div v-if="page.props.auth.user.id == user.id"
                class="hidden md:block text-[#5F6368] hover:text-white cursor-pointer absolute right-[20px] top-[20px] z-10"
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
                class="hidden md:block absolute md:right-0 left-0 md:left-[unset] md:top-[70px] top-[230px] w-[300px] h-[300px] sm:w-[420px] sm:h-[420px] md:w-[450px] md:h-[450px] rounded-full z-0 "
                :style="{
                    background: `radial-gradient(circle at 60% 45%, rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.45) 0%, #161616 50%)`,
                }"
            ></div>

            <!-- Avatar -->
            <div class="absolute flex justify-center left-[50%] translate-x-[-50%] md:left-[30px] md:translate-x-0 top-[-90px] rounded-full w-[180px] h-[180px] border border-1 border-[#524D4D]">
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
                <div class="text-center md:text-left mt-2">
                    <div v-if="user.profile.show_on_profile_name">
                        <h2 class="text-3xl font-mono font-bold break-words md:break-normal">{{ user.name }}</h2>
                        <h3 class="text-xl font-mono font-bold mt-2 break-words md:break-normal">{{ user.afns }}.apex</h3>
                    </div>
                    <h2 v-else class="text-3xl font-mono font-bold mt-2 break-words md:break-normal">{{ user.afns }}.apex</h2>
                </div>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-end">
                    <div class="w-full md:w-2/3 flex flex-col md:flex-row justify-between items-start md:items-end pr-0 md:pr-8">
                        <div class="w-full">
                            <div class="flex items-center justify-center md:justify-start space-x-2 mt-2">
                                <p 
                                    class="text-white font-mono text-sm"
                                    :class="{ 'cursor-pointer hover:text-gray-300 transition-colors': user.wallet_address }"
                                    @click="user.wallet_address != 'Not connected' ? copyWalletAddress() : null"
                                >
                                    {{ walletAddress }}
                                </p>
                                <!-- Copy Wallet Address Icon - only show if user has wallet address -->
                                <svg
                                    v-if="user.wallet_address != 'Not connected' && user.wallet_address"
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
                                class="flex items-center justify-center md:justify-start space-x-2 mt-2"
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

                            <!-- social accounts + country -->
                            <SocialAndCountry class="hidden md:block md:mt-1" :user="props.user"/>
                        </div>

                        <div class="flex w-full space-x-4 justify-center md:justify-start items-start md:items-end h-full mt-4 md:mt-0">
                            <div class="flex flex-row md:flex-col md:justify-end space-x-2 md:space-x-0">
                                <div class="text-[#5F6368]">Followers</div>
                                <div class="text-white">{{ profileData.follow.followers }}</div>
                            </div>
                            <div class="flex flex-row md:flex-col md:justify-end space-x-2 md:space-x-0">
                                <div class="text-[#5F6368]">Following</div>
                                <div class="text-white">{{ profileData.follow.following }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="w-full md:w-auto text-center md:text-right text-[87px] font-medium font-secondary m-0 p-0 leading-none mt-4 md:mt-0">
                        {{ totalScore.toFixed(1) }}
                    </div>
                </div>
            </div>

            <!-- About and Rank Sections -->
            <!-- <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-5 mt-8"> -->
            <div class="grid grid-cols-12 mt-8 gap-5">
                <!-- About Section -->
                <div class="relative bg-[#1b1b1b] border border-[#353535] p-4 sm:p-6  rounded-sm w-full col-span-12 md:col-span-8 md:min-h-[260px]">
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
                    <p v-else class="text-md font-secondary mt-4" style="overflow-wrap: break-word; word-break: break-word;">
                        <span v-if="bio">{{ bio }}</span>
                        <span v-else class="text-[#5F6368]">
                            {{ page.props.auth.user.id == user.id ?  "No bio? Let's hear your story!" : "This user hasn't added a bio."}}
                        </span>
                    </p>
                </div>

                <!-- Rank Section -->
                <div class="relative bg-[#1b1b1b] border border-[#353535] rounded-sm w-full col-span-12 md:col-span-4 min-h-60">
                    <div class="absolute bottom-0 z-0">
                        <Avatar :size="180" :category-id="profile['preferredRole']" :score="props.profileData.preferredCategoryScore" :background="false"/>
                    </div>

                    <div id="profile-section-stats" class="relative z-10 p-4 sm:p-6  flex justify-end">
                        <div>
                            <span class="text-[#A1B3A0] mr-2">Rank</span>
                            <template v-if="isLoadingProfileData && (!profileData.userRank || !profileData.totalUsers)">
                                <span class="animate-pulse text-gray-400">#-/-</span>
                            </template>
                            <template v-else>
                                <span>#{{ profileData.userRank || 0 }}</span>
                                <span class="text-[#A1B3A0]">/{{ profileData.totalUsers || 0 }}</span>
                            </template>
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

            <!-- buttons shown on mobile for follow/ profile settings -->
            <div class="block md:hidden mb-10 mt-5">
                <!-- social accounts + country -->
                <SocialAndCountry class="mb-4" :user="props.user"/>

                <Link v-if="page.props.auth.user.id == user.id" href="/profile/edit" class="mx-auto inline-block border border-[#F25041] hover:bg-[#F25041] transition rounded-md w-full text-center text-[15px] p-3">
                    Profile Settings
                </Link>
                <FollowButton v-else :initialIsFollowed="page.props.isFollowing" :userId="page.props.user.id" />
            </div>

            <!-- Score and Achievements Sections -->
            <div class="grid grid-cols-12 gap-5 mt-5 h-auto lg:min-h-[310px]">
                <!-- Total Score Chart -->
                <div class="bg-[#1b1b1b] border border-[#353535] p-4 sm:p-6  rounded-sm w-full col-span-12 lg:col-span-4 mt-0 h-full z-0">
                    <div class="flex justify-start">
                        <h3 class="mr-1 font-secondary">Average Score</h3>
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
                <div class="hidden lg:grid grid-cols-12 w-full col-span-12 lg:col-span-4 gap-3 h-full" style="height: auto;">
                    <div
                        v-for="(category, index) in reputationScoreCategories"
                        :key="category.id"
                        class="relative bg-[#262626] p-4 sm:p-6  rounded-sm col-span-6 row-span-1 bg-[#1b1b1b] border border-[#353535]"
                        :style="{
                            background: hoveredSectionIndex === index? 
                                darkenAndDesaturateColor(category.color, 10, 40)
                                : '#1b1b1b',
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
                <div id="profile-section-achievements" class="flex flex-col bg-[#1b1b1b] rounded-sm w-full col-span-12 lg:col-span-4 min-h-60 p-4 sm:p-6 bg-[#1b1b1b] border border-[#353535]">
                    <div class="flex justify-between mb-4">
                        <h2 class="text-sm">Achievements</h2>
                        <Link
                            v-if="profileData.quests && profileData.quests.data && profileData.quests.data.length > 0"
                            :href="`/profile/${user.afns}/achievements`"
                            class="text-sm rep-profile-page-link"
                        >
                            View All
                        </Link>
                    </div>
                    
                    <!-- Debug info -->
                    <div class="text-xs text-gray-500 mb-2" v-if="page.props.auth.user.id == user.id">
                        Debug: quests={{ profileData.quests ? 'exists' : 'null' }}, 
                        data={{ profileData.quests?.data ? 'exists' : 'null' }}, 
                        length={{ profileData.quests?.data?.length || 0 }},
                        loading={{ isLoadingProfileData }}
                    </div>
                    
                    <!-- if there are some achievements -->
                    <template v-if="profileData.quests && profileData.quests.data && profileData.quests.data.length > 0">
                        <div class="grid grid-cols-12 gap-y-4 ">
                            <img 
                                v-for="(quest, index) in profileData.quests.data.slice(0, 15)" :key="index" 
                                :src="quest.badge?.image_urls['medium']" alt=""
                                class="inline-block col-span-6 min-[400px]:col-span-4 sm:col-span-3 md:col-span-2 lg:col-span-4 xl:col-span-3 mx-auto w-[100px] h-[100px] lg:w-[66px] lg:h-[66px] border border-[#1B1B1B] rounded-full bg-black flex justify-center items-center"
                                :style="{boxShadow: `0 -5px 30px -16px rgba(${getCategoryColors(profile['preferredRole']).color_rgb}, 0.7)`}"
                            />
                        </div>
                    </template>
                    <!-- Loading state for achievements - only show when actually loading -->
                    <template v-else-if="isLoadingProfileData">
                        <div class="text-center flex flex-col justify-center h-full">
                            <div class="animate-pulse text-gray-400">Loading achievements...</div>
                        </div>
                    </template>
                    <!-- if there are no achievements have been made -->
                    <template v-else>
                        <div class="text-center flex flex-col justify-center h-full">
                            <div class="flex flex-col items-center">
                                <svg width="58" height="67" viewBox="0 0 58 67" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M1.01543 16.3934C1.03878 15.3929 1.05212 14.9693 1.22221 14.5691C1.3792 14.2045 1.62449 13.8847 1.93594 13.6386C2.26945 13.3718 2.74305 13.2317 3.85699 12.9115C12.0381 10.5402 19.8657 6.6648 26.9729 2.01892C27.4399 1.71542 27.7767 1.4953 28.0535 1.35189C28.261 1.22481 28.4856 1.12821 28.7206 1.06506C29.0722 0.978313 29.4396 0.978313 29.7912 1.06506C30.0261 1.12821 30.2508 1.22481 30.4582 1.35189C30.735 1.50864 31.0719 1.72876 31.5388 2.01892C38.656 6.6648 46.4736 10.5402 54.6547 12.9115C55.7687 13.2451 56.2356 13.3718 56.5758 13.6386C56.8872 13.8847 57.1325 14.2045 57.2895 14.5691C57.4596 14.9693 57.473 15.3862 57.4963 16.3934C57.613 21.7097 57.1828 33.1259 52.2468 43.1614C46.1568 55.5382 35.2608 62.9189 30.9418 65.4803C30.5829 65.7327 30.1836 65.9222 29.7611 66.0406C29.4301 66.0985 29.0916 66.0985 28.7606 66.0406C28.3392 65.922 27.9411 65.7325 27.5833 65.4803C23.2476 62.9189 12.365 55.5382 6.27498 43.1614C1.33228 33.1259 0.898702 21.7097 1.01543 16.3934Z" fill="#353535" stroke="black" stroke-width="0.667032" stroke-linecap="round"/>
                                    <path d="M3.86747 18.4073C3.86747 17.4068 3.89752 16.9866 4.06428 16.5863C4.22081 16.2215 4.46479 15.9007 4.77467 15.6525C5.10818 15.3857 5.58178 15.2423 6.69906 14.9121C13.8663 12.8009 20.7067 9.40909 26.9701 5.35354C27.4404 5.05004 27.7806 4.82992 28.0574 4.68651C28.2641 4.55876 28.489 4.46317 28.7244 4.40302C29.0733 4.31293 29.4394 4.31293 29.7883 4.40302C30.0238 4.46317 30.2487 4.55876 30.4554 4.68651C30.7355 4.84326 31.0724 5.06338 31.5426 5.35354C37.7994 9.40909 44.6498 12.8009 51.817 14.9121C52.931 15.2456 53.3979 15.3857 53.7414 15.6525C54.0504 15.9008 54.2933 16.2216 54.4485 16.5863C54.6186 16.9866 54.6286 17.4035 54.6452 18.4073C54.7286 23.31 54.2651 33.3388 49.9193 42.177C44.5297 53.1363 34.9445 59.7433 30.939 62.1413C30.5845 62.395 30.1883 62.5846 29.7683 62.7016C29.4375 62.7616 29.0986 62.7616 28.7678 62.7016C29.3467 62.5848 27.9494 62.3951 27.5938 62.1413C23.5916 59.7433 14.0064 53.1363 8.61344 42.177C4.24772 33.3388 3.78743 23.31 3.86747 18.4073Z" fill="#2B2B2B" stroke="black" stroke-width="0.667032" stroke-linecap="round"/>
                                    <path d="M21.8375 22.5V19.8375H36.1625V22.5V22.8375H36.5H39.5C40.2348 22.8375 40.8554 23.0952 41.3801 23.6199C41.9048 24.1446 42.1625 24.7652 42.1625 25.5V27C42.1625 28.8173 41.5616 30.3934 40.3546 31.7438C39.1466 33.0953 37.653 33.8747 35.8598 34.0899L35.6593 34.114L35.5857 34.302C35.1573 35.3967 34.4871 36.304 33.5717 37.0292C32.6499 37.7595 31.6027 38.2566 30.4261 38.5207L30.1625 38.5799V38.85V43.5V43.8375H30.5H36.1625V46.1625H21.8375V43.8375H27.5H27.8375V43.5V38.85V38.5799L27.5739 38.5207C26.3973 38.2566 25.3501 37.7595 24.4283 37.0292C23.5129 36.304 22.8427 35.3967 22.4143 34.302L22.3407 34.114L22.1402 34.0899C20.347 33.8747 18.8534 33.0953 17.6454 31.7438C16.4384 30.3934 15.8375 28.8173 15.8375 27V25.5C15.8375 24.7652 16.0952 24.1446 16.6199 23.6199C17.1446 23.0952 17.7652 22.8375 18.5 22.8375H21.5H21.8375V22.5ZM21.3854 31.5174L21.8375 31.6807V31.2V25.5V25.1625H21.5H18.5H18.1625V25.5V27C18.1625 28.0201 18.4594 28.9456 19.0513 29.7662C19.6418 30.5848 20.4227 31.1698 21.3854 31.5174ZM33.8375 22.5V22.1625H33.5H24.5H24.1625V22.5V31.5C24.1625 32.8385 24.6348 33.9871 25.5739 34.9261C26.5129 35.8652 27.6615 36.3375 29 36.3375C30.3385 36.3375 31.4871 35.8652 32.4261 34.9261C33.3652 33.9871 33.8375 32.8385 33.8375 31.5V22.5ZM36.1625 31.2V31.6807L36.6146 31.5174C37.5773 31.1698 38.3582 30.5848 38.9487 29.7662C39.5407 28.9456 39.8375 28.0201 39.8375 27V25.5V25.1625H39.5H36.5H36.1625V25.5V31.2Z" fill="#A1B3A0" stroke="#161616" stroke-width="0.675"/>
                                </svg>
                            </div>
                            
                            <h3 class="text-[20px]">No Achievements Yet</h3>
                            <p class="mt-3 mx-auto max-w-[313px]" v-if="page.props.auth.user.id == user.id">Start completing quests to earn your first badge and unlock exciting rewards!</p>
                            <Link href="/quests" class="mx-auto mt-6 inline-block border border-[#F25041] hover:bg-[#F25041] transition rounded-sm w-full max-w-[330px] text-[15px] p-3" v-if="page.props.auth.user.id == user.id">Explore Quests</Link>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Completed Quests -->
            <div id="profile-section-quests" class="mt-8">
                <!-- Debug info -->
                <div class="text-xs text-gray-500 mb-2" v-if="page.props.auth.user.id == user.id">
                    Debug Quests: last3Completed={{ profileData.last3Completed ? 'exists' : 'null' }}, 
                    length={{ profileData.last3Completed?.length || 0 }},
                    loading={{ isLoadingProfileData }}
                </div>
                
                <!-- if there are completed quests -->
                <template v-if="profileData.last3Completed && profileData.last3Completed.length > 0">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-white text-lg font-bold">Completed Quests</h2>
                        <Link href="/quests" class="text-sm rep-profile-page-link"  v-if="page.props.auth.user.id == user.id">Explore Quests</Link>
                    </div>
                    <swiper-container id="completed-quests-swiper-container" init='false'>
                        <swiper-slide
                            v-for="(quest, index) in profileData.last3Completed.slice(0, 3)" :key="index"
                            class="w-full border border-[#353535] rounded-sm p-4 sm:p-6 mb-10 flex flex-col justify-between"
                            :style="{
                                background: `linear-gradient(to bottom, #1B1B1B, rgba(${getCategoryColors(quest.points[0].reputation_score_category_id).color_rgb}, 0.5))`,
                                height:'auto'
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
                                    {{ quest.steps }} step<span v-if="quest.steps > 1">s</span>
                                </p>
                            </div>
                        </swiper-slide>
                    </swiper-container>
                </template>
                <!-- Loading state for quests -->
                <template v-else-if="isLoadingProfileData">
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-sm flex items-center justify-center">
                        <div class="text-gray-400">Loading completed quests...</div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bg-highlight {
    transition: background-color 0.3s ease;
}

.rep-profile-page-link {
    color: var(--nav-link-btn-color);
}
.rep-profile-page-link:hover {
    filter: brightness(120%);
}

</style>
