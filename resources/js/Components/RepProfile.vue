<script setup>
import {ref, computed, watch, onMounted, provide} from 'vue';
import {usePage, router, Link} from '@inertiajs/vue3';
import RepChart from "@/Components/RepChart.vue";
import useCategoryColors from '@/Composables/useCategoryColors';
import Avatar from "@/Components/RepScore/Avatar.vue";
import ProgressBar from '@/Components/ProgressBar.vue';
import useDimension from '@/Composables/useDimension';
import FollowButton from './RepScore/FollowButton.vue';
import SocialAndCountry from './RepScore/Profile/components/SocialAndCountry.vue';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { register } from 'swiper/element/bundle';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import { Stars, Globe } from 'lucide-vue-next';
import backgroundImage from '../../assets/rep-score/afns-bg.webp';

const {width} = useDimension()

const page = usePage();
const reputationScoreCategories = ref(page.props.repScoreCategories);
const {getCategoryColors} = useCategoryColors();

const hoveredSectionIndex = ref(null);
const showSecondRow = ref(false);

const props = defineProps({
    pageData: Object
});

const isLoadingProfileData = ref(false);

const user = computed(() => props.pageData.user);
const profile = computed(() => props.pageData.user.profile || {});

/** Determining preferredRole (1,2,3,4).
 * @dev If the user.id of this profile page is the id of the user viewing the page, 
 * use preferredRole from from page.props.auth. Otherwsie, use preferredRole data (might be cached on the server).
 * */
const preferredRole = computed(()=>{
    if(props.pageData.user.id === page.props.auth.user.id){
        return page.props.auth.user.profile.preferredRole;
    }
    return props.pageData.user.profile.preferredRole
})

const scores = computed(() => props.pageData.scores);
const profileData = computed(() => props.pageData); // For legacy properties like quests, rank etc.

const totalScore = computed(() => {
    // Prefer stored total_score from backend (kept in DB and used by leaderboard)
    const dbScoreRaw = user.value && user.value.total_score !== undefined ? user.value.total_score : null;

    if (dbScoreRaw !== null) {
        const dbScoreNumber = typeof dbScoreRaw === 'number' ? dbScoreRaw : parseFloat(dbScoreRaw);
        if (!Number.isNaN(dbScoreNumber)) {
            return dbScoreNumber;
        }
    }

    // Fallback to locally computed average from ACTIVE category scores only
    const activeIds = new Set((reputationScoreCategories.value || []).map(c => Number(c.id)));
    const scoreValues = Object.entries(scores.value || {})
        .filter(([categoryId]) => activeIds.has(Number(categoryId)))
        .map(([, value]) => value);

    if (scoreValues.length === 0) return 0;

    const sumOfScores = scoreValues.reduce((acc, score) => acc + score, 0);
    return sumOfScores / scoreValues.length;
});

const handleUnhoverSection = () => {
    hoveredSectionIndex.value = null;
};

const editingBio = ref(false);
const errors = ref({});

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
    return Object.entries(scores.value).map(([categoryId, score]) => {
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

const chartDataLimited = computed(() => {
    // Limit to first 3 categories
    const limitedEntries = Object.entries(scores.value).slice(0, 3);
    return limitedEntries.map(([categoryId, score]) => {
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

const sortedCategories = computed(() => {
    return [...reputationScoreCategories.value].sort((a, b) => {
        const scoreA = scores.value[a.id] || 0;
        const scoreB = scores.value[b.id] || 0;
        return scoreB - scoreA; // Sort by highest score first
    });
});

function toggleSecondRow() {
    showSecondRow.value = !showSecondRow.value;
}

// Level calculation
const level = computed(() => {
    const score = profileData.value.preferredCategoryScore;
    if (score < 3) return 1;
    if (score < 5) return 2;
    if (score < 7) return 3;
    if (score < 9) return 4;
    return 5;
});

const referralLinkText = ref("Invite a friend");

function copyReferralLink() {
    navigator.clipboard.writeText(profileData.value.referralLink).then(() => {
        referralLinkText.value = 'Link copied to clipboard';
        setTimeout(() => {
            referralLinkText.value = 'Invite a friend';
        }, 2000);
    });
}

const walletAddress = ref(
    user.value.account_type === 'social' ? 'Social Account' : user.value.formatted_address
);

function copyWalletAddress() {
    // Don't copy anything for social users without wallet
    if (user.value.account_type === 'social' && !user.value.wallet_address) {
        return;
    }
    
    navigator.clipboard.writeText(user.value.wallet_address).then(() => {
        walletAddress.value = 'Copied to clipboard';
        setTimeout(() => {
            walletAddress.value = user.value.account_type === 'social' ? 'Social Account' : user.value.formatted_address;
        }, 2000);
    });
}

onMounted(() => {
    // Debug logging
    console.log('RepProfile mounted', {
        pageData: props.pageData,
        authFromPage: page.props.auth,
        authUser: page.props.auth?.user,
        pageProps: page.props
    });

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

    // Auto-load profile sections after a short delay
    setTimeout(() => {
        // Check if we need to load the full profile data by checking if scores are present
        if (!scores.value || Object.keys(scores.value).length === 0) {
            console.log('Auto-loading full profile data...');
            isLoadingProfileData.value = true;
            
            router.reload({ 
                only: ['pageData'],
                onSuccess: () => {
                    console.log('Full profile data loaded successfully.');
                    isLoadingProfileData.value = false;
                },
                onError: (errors) => {
                    console.error('Error loading full profile data:', errors);
                    isLoadingProfileData.value = false;
                }
            });
        }
    }, 500);
});

provide('backgroundImage', backgroundImage);

register();
</script>


<template>
    <div class="px-0 md:px-8 bg-[#161616]">
        <div class="relative border border-[#353535] border-1  mt-[130px] rounded-md p-4 sm:p-6 pb-24"
            :style="width >= 768 && {
                boxShadow: `0px -15px 20px -12px rgba(${getCategoryColors(preferredRole).color_rgb}, 0.49)`,
                borderTopColor: getCategoryColors(preferredRole).color,
            }"
        >
            <!-- buttons shown on desktop only for follow/ profile settings -->
            <div v-if="page.props.auth.user && page.props.auth.user.id != user.id" class="absolute right-0 top-0 translate-y-[-115%] w-[119px] hidden md:block">
                <FollowButton :initialIsFollowed="page.props.isFollowing" :userId="user.id" classes="px-5 py-2"/>
            </div>
            <!-- Profile Settings Button -->
            <div v-if="page.props.auth.user && page.props.auth.user.id == user.id"
                class="hidden md:block absolute right-[20px] top-[20px] z-10"
            >
                <Link 
                    href="/profile/edit"
                    class="inline-flex items-center px-4 py-2 border rounded-md text-sm font-medium text-white hover:bg-opacity-10 transition-all duration-200"
                    :style="{
                        borderColor: getCategoryColors(preferredRole).color,
                        backgroundColor: 'transparent'
                    }"
                    :onMouseEnter="(e) => e.target.style.backgroundColor = `rgba(${getCategoryColors(preferredRole).color_rgb}, 0.1)`"
                    :onMouseLeave="(e) => e.target.style.backgroundColor = 'transparent'"
                >
                    <svg
                        class="w-4 h-4 mr-2"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                        />
                    </svg>
                    Profile Settings
                </Link>
            </div>

            <!-- Background Circle -->

            <!-- Avatar -->
            <div class="absolute flex justify-center left-[50%] translate-x-[-50%] md:left-[30px] md:translate-x-0 top-[-90px] rounded-full w-[180px] h-[180px] border border-1 border-[#524D4D]">
                <Avatar :categoryId="preferredRole" :size="240" :override-size="180" :score="scores[preferredRole]" :gradient="true"/>
                <div
                    class=" absolute bottom-[-5px] rounded-3xl h-6 flex justify-center items-center px-4 py-0 text-xs font-mono mt-2 md:mt-0 z-100"
                    :style="{
                        background: getCategoryColors(preferredRole).color,
                    }"
                >
                    {{ reputationScoreCategories[preferredRole - 1].name }}
                </div>
            </div>


            <!-- Main Content -->
            <div class="mt-20 relative">
                <div class="text-center md:text-left mt-2">
                    <div v-if="user.name">
                        <h2 class="text-3xl font-mono font-bold break-words md:break-normal" data-matomo-mask="true">{{ user.name }}</h2>
                        <h3 class="text-xl font-mono font-bold mt-2 break-words md:break-normal" data-matomo-mask="true">{{ user.afns }}.apex</h3>
                    </div>
                    <h2 v-else class="text-3xl font-mono font-bold mt-2 break-words md:break-normal" data-matomo-mask="true">{{ user.afns }}.apex</h2>
                </div>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-end">
                    <div class="w-full md:w-2/3 flex flex-col md:flex-row justify-between items-start md:items-end pr-0 md:pr-8">
                        <div class="w-full">
                            <div class="flex items-center justify-center md:justify-start space-x-2 mt-2">
                                <p 
                                    class="text-white font-mono text-sm"
                                    :class="{ 'cursor-pointer hover:text-gray-300 transition-colors': user.wallet_address }"
                                    @click="user.wallet_address != 'Not connected' ? copyWalletAddress() : null"
                                    data-matomo-mask="true"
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
                                v-if="page.props.auth.user && user.id === page.props.auth.user.id"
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
                            <SocialAndCountry class="hidden md:block md:mt-1" :user="user"/>
                        </div>

            
                    </div>
                                         <div class="flex space-x-4 justify-center md:justify-end items-center h-full mt-4 md:mt-0 text-sm">
                        <div class="flex flex-row items-center space-x-2">
                            <div class="text-[#A1B3A0]">Followers</div>
                            <div class="text-white">{{ profileData.follow.followers }}</div>
                        </div>
                        <div class="flex flex-row items-center space-x-2">
                            <div class="text-[#A1B3A0]">Following</div>
                            <div class="text-white">{{ profileData.follow.following }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Summary and Average Reputation Score Widgets -->
            <div class="grid grid-cols-12 mt-8 gap-5">
                <!-- User Summary Widget -->
                <div class="col-span-12 md:col-span-8 bg-[#1b1b1b] rounded-md p-6 relative overflow-hidden">
                    
                    <div class="relative z-10">
                        <h2 class="text-xl font-medium text-white mb-6">User Summary</h2>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                            <!-- Left column -->
                            <div class="space-y-4">
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">Name:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ user.name || 'Not Set' }}</span>
                                </div>
                                
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">Email:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ user.email || 'Not Set' }}</span>
                                </div>
                                
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 100-16 8 8 0 000 16zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">AFNS Username:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ user.afns ? user.afns + '.apex' : 'Not Set' }}</span>
                                </div>
                            </div>
                            
                            <!-- Right column -->
                            <div class="space-y-4">
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">Member Since:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ user.created_at ? new Date(user.created_at).toLocaleDateString('en-GB') : 'Not Set' }}</span>
                                </div>
                                
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">Last Activity:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ user.last_login_date ? new Date(user.last_login_date).toLocaleDateString('en-GB') : 'Not Set' }}</span>
                                </div>
                                
                                <div class="flex items-center min-w-0">
                                    <svg class="w-4 h-4 mr-3 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span class="text-white min-w-fit mr-2 flex-shrink-0">Location:</span>
                                    <span class="text-[#A1B3A0] truncate" data-matomo-mask="true">{{ profile.country || 'Not Set' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Average Reputation Score Widget -->
                <div class="col-span-12 md:col-span-4 bg-[#1b1b1b] rounded-md p-6 relative overflow-hidden">
                    <!-- Background gradient effect -->
                    <div class="absolute inset-0" 
                         :style="{
                             background: `linear-gradient(135deg, rgba(${getCategoryColors(preferredRole).color_rgb}, 0.25) 0%, transparent 70%)`
                         }">
                    </div>
                    
                    <div class="relative z-10 h-full flex flex-col">
                        <div class="flex items-center justify-between mb-8">
                            <h2 class="text-xl font-medium text-white">Your Score</h2>
                            <Link :href="route('rep.score-calculation')" class="hover:opacity-80 flex gap-2 items-center" :style="{ color: getCategoryColors(preferredRole).color }">
                                <span>
                                    How it's calculated
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 10 10" fill="currentColor">
                                    <path d="M5.50195 9.5L4.45195 8.4125L7.11445 5.75H0.251953V4.25H7.11445L4.45195 1.5875L5.50195 0.5L10.002 5L5.50195 9.5Z"/>
                                </svg>
                            </Link>
                        </div>
                        
                        <div class="flex-1 flex flex-col justify-center">
                            <div class="text-6xl md:text-6xl font-light font-mono text-white mb-6" 
                                 :style="{ color: getCategoryColors(preferredRole).color }">
                                {{ totalScore.toFixed(1) }}
                            </div>
                            
                            <div>
                                <div class="text-[#A1B3A0] text-sm mb-1">Unique Quests Completed</div>
                                <div class="text-white text-2xl font-medium">{{ profileData.completedQuestsCount || 0 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- About and Rank Sections -->
            <!-- <div class="flex flex-col md:flex-row space-y-5 md:space-y-0 md:space-x-5 mt-8"> -->
            <div class="grid grid-cols-12 mt-8 gap-5">
                <!-- About Section -->
                <div class="relative bg-[#1b1b1b]  p-4 sm:p-6  rounded-md w-full col-span-12 md:col-span-8 md:min-h-[260px]">
                    <!-- Edit Icon -->
                    <svg
                        v-if="page.props.auth.user && user.id === page.props.auth.user.id"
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
                            class="text-md font-secondary mt-4 w-full bg-transparent border border-gray-500 rounded-md p-2 text-white"
                            :style="{ borderColor: getCategoryColors(preferredRole).color }"
                            rows="4"
                        ></textarea>
                        <div v-if="errors.bio" class="text-red-500 mt-1">
                            {{ errors.bio }}
                        </div>
                        <div class="mt-2 flex space-x-2">
                            <button
                                @click="saveBio"
                                class="px-4 py-2 text-white rounded hover:bg-opacity-80 transition"
                                :style="{ background: getCategoryColors(preferredRole).color }"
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
                        <span v-if="bio" data-matomo-mask="true">{{ bio }}</span>
                        <span v-else class="text-[#5F6368]">
                            {{ (page.props.auth.user && page.props.auth.user.id == user.id) ?  "No bio? Let's hear your story!" : "This user hasn't added a bio."}}
                        </span>
                    </p>
                </div>

                <!-- Rank Section -->
                <div class="relative bg-[#1b1b1b]  rounded-md w-full col-span-12 md:col-span-4 min-h-60">
                    <div class="absolute bottom-0 z-0">
                        <Avatar :size="240" :override-size="180" :category-id="preferredRole" :score="scores[preferredRole]" :background="false"/>
                    </div>

                    <div id="profile-section-stats" class="relative z-10 p-4 sm:p-6  flex justify-end">
                        <div>
                            <span class="text-[#A1B3A0] mr-2">Rank</span>
                            <template v-if="isLoadingProfileData && (!profileData.userRank || !profileData.totalUsers)">
                                <span class="animate-pulse text-gray-400">#-/-</span>
                            </template>
                            <template v-else>
                                <span data-matomo-mask="true">#{{ profileData.userRank || 0 }}</span>
                                <span class="text-[#A1B3A0]">/{{ profileData.totalUsers || 0 }}</span>
                            </template>
                        </div>
                    </div>

                    <div class="z-10 relative bottom-0 mt-[80px] text-base p-4 sm:p-6 ">
                        <div class="flex justify-between mb-2">
                            <span>{{ reputationScoreCategories[preferredRole - 1].name }}</span>
                            <span>Level {{ level }}<span class="opacity-50">/5</span></span>
                        </div>
                        <ProgressBar
                            :level="level"
                            :maxLevel="5"
                            :color="getCategoryColors(preferredRole).color"
                        />
                    </div>
                </div>
            </div>

            <!-- buttons shown on mobile for follow/ profile settings -->
            <div class="block md:hidden mb-10 mt-5">
                <!-- social accounts + country -->
                <SocialAndCountry class="mb-4" :user="user"/>

                <Link v-if="page.props.auth.user && page.props.auth.user.id == user.id" href="/profile/edit" class="mx-auto inline-block border border-[#F25041] hover:bg-[#F25041] transition rounded-md w-full text-center text-[15px] p-3">
                    Profile Settings
                </Link>
                <FollowButton v-else :initialIsFollowed="page.props.isFollowing" :userId="user.id" />
            </div>

            <!-- Score Calculations Section -->
            <div class="mt-8">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-white text-xl font-medium">Score Calculations</h2>
                    <Link
                        :href="`/profile/${user.afns || user.name + '-unreg'}/achievements`"
                        class="text-[#F25041] rep-profile-page-link text-sm"
                    >
                        See All Achievements
                    </Link>
                </div>

                <!-- Content Grid -->
                <div class="grid grid-cols-12 gap-6">
                    <!-- Average Score Chart (Left) -->
                    <div class="col-span-12 lg:col-span-4">
                        <div class="bg-[#1b1b1b] rounded-md p-6 h-full flex flex-col">
                            <h3 class="text-white text-lg font-medium mb-4">Average Score</h3>
                            <div class="flex-1">
                                <RepChart
                                    :data="chartDataLimited"
                                    :totalScore="totalScore"
                                    @hover-section="handleHoverSection"
                                    @unhover-section="handleUnhoverSection"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Score Details Table (Right) -->
                    <div class="col-span-12 lg:col-span-8">
                        <div class="bg-[#1b1b1b] rounded-md overflow-hidden">
                            <!-- Table Header -->
                            <div class="bg-[#2A2A2A] px-6 py-4">
                                <div class="grid grid-cols-12 gap-4">
                                    <div class="col-span-4 text-white text-sm font-normal">Category</div>
                                    <div class="col-span-2 text-white text-sm font-normal text-center">Quests</div>
                                    <div class="col-span-3 text-white text-sm font-normal text-center">Total points</div>
                                    <div class="col-span-3 text-white text-sm font-normal text-center">Avg Score</div>
                                </div>
                            </div>

                            <!-- Table Rows -->
                            <div v-if="isLoadingProfileData" class="text-center py-8 px-6">
                                <div class="animate-pulse text-gray-400">Loading score details...</div>
                            </div>
                            <div v-else class="py-4 space-y-4">
                                <div 
                                    v-for="category in reputationScoreCategories.slice(0, 3)" 
                                    :key="category.id"
                                    class="px-6 grid grid-cols-12 gap-4 items-center py-3 rounded-md"
                                >
                                    <!-- Category with icon -->
                                    <div class="col-span-4 flex items-center space-x-3">
                                        <Avatar :categoryId="category.id" :size="24" class="flex-shrink-0"/>
                                        <span class="text-white text-sm">{{ category.name }}</span>
                                    </div>
                                    
                                    <!-- Quests count -->
                                    <div class="col-span-2 text-center">
                                        <span class="text-white text-sm">
                                            {{ profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].questCount : '-' }}
                                        </span>
                                    </div>
                                    
                                    <!-- Total points -->
                                    <div class="col-span-3 text-center">
                                        <span class="text-white text-sm">
                                            {{ profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].totalPoints : '-' }}
                                        </span>
                                    </div>
                                    
                                    <!-- Average points -->
                                    <div class="col-span-3 text-center">
                                        <span class="text-white text-sm">
                                            {{ scores[category.id] ? scores[category.id].toFixed(1) : '-' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Details Section -->
            <div class="mt-8">
                <!-- First Row - Top 2 Categories by Score -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <div 
                        v-for="(category, index) in sortedCategories.slice(0, 2)" 
                        :key="category.id"
                        class="bg-[#1b1b1b] rounded-md p-6 flex flex-col h-full"
                    >
                        <!-- Category Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-3">
                                <Avatar :categoryId="category.id" :size="40" class="flex-shrink-0"/>
                                <span class="text-white text-lg font-medium">{{ category.name }}</span>
                            </div>
                            <div class="text-right">
                                <div 
                                    class="text-4xl font-light"
                                    :style="{ color: getCategoryColors(category.id).color }"
                                >
                                    {{ scores[category.id] ? scores[category.id].toFixed(1) : '1.0' }}
                                </div>
                            </div>
                        </div>

                        <!-- Calculation Info -->
                        <div class="mb-6 space-y-2 pb-4 border-b border-gray-600">
                            <div class="text-[#A1B3A0] text-sm">
                                <span class="text-[#A1B3A0]">Calculation Method:</span>
                                <span class="text-white ml-1">Total Category Points Converted to Score</span>
                            </div>
                            <div class="text-[#A1B3A0] text-sm">
                                <span class="text-[#A1B3A0]">Number of Quests:</span>
                                <span class="text-white ml-1">
                                    {{ profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].questCount : '0' }}
                                </span>
                            </div>
                        </div>

                        <!-- Activity Breakdown -->
                        <div class="mb-6 flex-1 flex flex-col">
                            <h4 class="text-white text-sm font-medium mb-4">Activity Breakdown:</h4>
                            
                            <!-- Header -->
                            <div class="grid grid-cols-12 gap-2 text-[#A1B3A0] text-xs mb-3">
                                <div class="col-span-6">Activity</div>
                                <div class="col-span-3 text-center">Quests</div>
                                <div class="col-span-3 text-right">Points</div>
                            </div>

                            <!--  Activities Breakdown -->
                            <div class="space-y-2">
                                <template v-if="profileData.categoryActivities && profileData.categoryActivities[category.id] && profileData.categoryActivities[category.id].length > 0">
                                    <div 
                                        v-for="activity in profileData.categoryActivities[category.id]" 
                                        :key="activity.activityId"
                                        class="grid grid-cols-12 gap-2 text-xs py-1"
                                    >
                                        <div class="col-span-6 text-white flex items-center">
                                            <!-- Special handling for Daily Streak -->
                                            <div v-if="activity.isVirtual && activity.activityName === 'Daily Streak'" class="flex items-center gap-2">
                                                <Stars class="w-4 h-4 text-orange-500" />
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                                <span class="text-xs text-gray-500">({{ activity.milestoneCount }} milestones)</span>
                                            </div>
                                            <!-- Special handling for Apex Universe -->
                                            <div v-else-if="activity.isVirtual && activity.activityName === 'Apex Universe'" class="flex items-center gap-2">
                                                <Globe class="w-4 h-4 text-blue-500" />
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                            </div>
                                            <!-- Regular activities -->
                                            <div v-else class="flex items-center">
                                                <div class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: getCategoryColors(category.id).color }"></div>
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                            </div>
                                        </div>
                                        <div class="col-span-3 text-center text-white">
                                            <!-- Special handling for Daily Streak -->
                                            <span v-if="activity.isVirtual && activity.activityName === 'Daily Streak'">
                                                {{ activity.questCount }} days
                                            </span>
                                            <!-- Regular activities -->
                                            <span v-else>
                                                {{ activity.questCount }}
                                            </span>
                                        </div>
                                        <div class="col-span-3 text-right text-white">
                                            {{ activity.totalPoints }}
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="grid grid-cols-12 gap-2 text-xs py-1">
                                        <div class="col-span-6 text-[#A1B3A0] flex items-center">
                                            <div class="w-2 h-2 rounded-full mr-2 bg-[#A1B3A0]"></div>
                                            No activities
                                        </div>
                                        <div class="col-span-3 text-center text-[#A1B3A0]">-</div>
                                        <div class="col-span-3 text-right text-[#A1B3A0]">-</div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Total Score -->
                        <div class="bg-[#2A2A2A] -mx-6 -mb-6 px-6 pt-4 pb-6 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-white">Total Points Sum:</span>
                                <span class="text-white">
                                    {{ profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].totalPoints : '0' }}
                                </span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-white">Score:</span>
                                <span class="text-white">{{ scores[category.id] ? scores[category.id].toFixed(1) : '1.0' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second Row - Remaining Categories (Expandable) -->
                <Transition
                    name="slide-down"
                    appear
                >
                    <div v-if="showSecondRow" class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                        <div 
                            v-for="(category, index) in sortedCategories.slice(2, 4)" 
                            :key="category.id"
                            class="bg-[#1b1b1b] rounded-md p-6 flex flex-col h-full"
                        >
                            <!-- Category Header -->
                            <div class="flex items-center justify-between mb-6">
                                <div class="flex items-center space-x-3">
                                    <Avatar :categoryId="category.id" :size="40" class="flex-shrink-0"/>
                                    <span class="text-white text-lg font-medium">{{ category.name }}</span>
                                </div>
                                <div class="text-right">
                                    <div 
                                        class="text-4xl font-light"
                                        :style="{ color: (!scores[category.id] || scores[category.id] === 0) ? '#A1B3A0' : getCategoryColors(category.id).color }"
                                    >
                                        {{ (!scores[category.id] || scores[category.id] === 0) ? '-' : scores[category.id].toFixed(1) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Calculation Info -->
                            <div class="mb-6 space-y-2 pb-4 border-b border-gray-600">
                                <div class="text-[#A1B3A0] text-sm">
                                    <span class="text-[#A1B3A0]">Calculation Method:</span>
                                    <span class="text-white ml-1">{{ (!scores[category.id] || scores[category.id] === 0) ? '-' : 'Total Category Points Converted to Score' }}</span>
                                </div>
                                <div class="text-[#A1B3A0] text-sm">
                                    <span class="text-[#A1B3A0]">Number of Quests:</span>
                                    <span class="text-white ml-1">
                                        {{ (!scores[category.id] || scores[category.id] === 0) ? '-' : (profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].questCount : '0') }}
                                    </span>
                                </div>
                            </div>

                            <!-- Activity Breakdown -->
                            <div class="mb-6 flex-1 flex flex-col">
                                <h4 class="text-white text-sm font-medium mb-4">Activity Breakdown:</h4>
                                
                                <!-- Header -->
                                <div class="grid grid-cols-12 gap-2 text-[#A1B3A0] text-xs mb-3">
                                    <div class="col-span-6">Activity</div>
                                    <div class="col-span-3 text-center">Quests</div>
                                    <div class="col-span-3 text-right">Points</div>
                                </div>

                                                        <!-- Activities -->
                            <div class="space-y-2">
                                <template v-if="!scores[category.id] || scores[category.id] === 0">
                                    <div class="grid grid-cols-12 gap-2 text-xs py-1">
                                        <div class="col-span-6 text-[#A1B3A0] flex items-center">
                                            <div class="w-2 h-2 rounded-full mr-2 bg-[#A1B3A0]"></div>
                                            Not active
                                        </div>
                                        <div class="col-span-3 text-center text-[#A1B3A0]">-</div>
                                        <div class="col-span-3 text-right text-[#A1B3A0]">-</div>
                                    </div>
                                </template>
                                <template v-else-if="profileData.categoryActivities && profileData.categoryActivities[category.id] && profileData.categoryActivities[category.id].length > 0">
                                    <div 
                                        v-for="activity in profileData.categoryActivities[category.id]" 
                                        :key="activity.activityId"
                                        class="grid grid-cols-12 gap-2 text-xs py-1"
                                    >
                                        <div class="col-span-6 text-white flex items-center">
                                            <!-- Special handling for Daily Streak -->
                                            <div v-if="activity.isVirtual && activity.activityName === 'Daily Streak'" class="flex items-center gap-2">
                                                <Stars class="w-4 h-4 text-orange-500" />
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                                <span class="text-xs text-gray-500">({{ activity.milestoneCount }} milestones)</span>
                                            </div>
                                            <!-- Special handling for Apex Universe -->
                                            <div v-else-if="activity.isVirtual && activity.activityName === 'Apex Universe'" class="flex items-center gap-2">
                                                <Globe class="w-4 h-4 text-blue-500" />
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                            </div>
                                            <!-- Regular activities -->
                                            <div v-else class="flex items-center">
                                                <div class="w-2 h-2 rounded-full mr-2" :style="{ backgroundColor: getCategoryColors(category.id).color }"></div>
                                                <span class="truncate" :title="activity.activityName">{{ activity.activityName }}</span>
                                            </div>
                                        </div>
                                        <div class="col-span-3 text-center text-white">
                                            <!-- Special handling for Daily Streak -->
                                            <span v-if="activity.isVirtual && activity.activityName === 'Daily Streak'">
                                                {{ activity.questCount }} days
                                            </span>
                                            <!-- Regular activities -->
                                            <span v-else>
                                                {{ activity.questCount }}
                                            </span>
                                        </div>
                                        <div class="col-span-3 text-right text-white">
                                            {{ activity.totalPoints }}
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="grid grid-cols-12 gap-2 text-xs py-1">
                                        <div class="col-span-6 text-[#A1B3A0] flex items-center">
                                            <div class="w-2 h-2 rounded-full mr-2 bg-[#A1B3A0]"></div>
                                            No activities
                                        </div>
                                        <div class="col-span-3 text-center text-[#A1B3A0]">-</div>
                                        <div class="col-span-3 text-right text-[#A1B3A0]">-</div>
                                    </div>
                                </template>
                            </div>
                            </div>

                            <!-- Total Score -->
                            <div class="bg-[#2A2A2A] -mx-6 -mb-6 px-6 pt-4 pb-6 space-y-2">
                                <div class="flex justify-between text-sm">
                                    <span class="text-white">Total Points Sum:</span>
                                    <span class="text-white">
                                        {{ (!scores[category.id] || scores[category.id] === 0) ? '-' : (profileData.categoryStats && profileData.categoryStats[category.id] ? profileData.categoryStats[category.id].totalPoints : '0') }}
                                    </span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-white">Score:</span>
                                    <span class="text-white">{{ (!scores[category.id] || scores[category.id] === 0) ? '-' : scores[category.id].toFixed(1) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </Transition>

                <!-- Show More Button -->
                <div class="text-center mb-6">
                    <button 
                        @click="toggleSecondRow"
                        class="text-[#A1B3A0] hover:text-white transition-colors text-sm font-medium flex items-center mx-auto"
                    >
                        {{ showSecondRow ? 'Show Less Categories' : 'Show More Categories' }}
                        <svg 
                            class="w-4 h-4 ml-2 transition-transform duration-200"
                            :class="{ 'rotate-180': showSecondRow }"
                            fill="none" 
                            stroke="currentColor" 
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Completed Quests -->
            <div id="profile-section-quests" class="mt-8">
                <!-- if there are completed quests -->
                <template v-if="profileData.last3Completed && profileData.last3Completed.length > 0">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-white text-lg font-bold">Completed Quests</h2>
                        <Link href="/quests" class="text-sm rep-profile-page-link"  v-if="page.props.auth.user && page.props.auth.user.id == user.id">Explore Quests</Link>
                    </div>
                    <swiper-container id="completed-quests-swiper-container" init='false'>
                        <swiper-slide
                            v-for="(quest, index) in profileData.last3Completed.slice(0, 3)" :key="index"
                            class="w-full  rounded-md p-4 sm:p-6 mb-10 flex flex-col justify-between"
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
                                            :size="146"
                                            :override-size="30"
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
                    <div class="w-full h-40 bg-[#1B1B1B] animate-pulse rounded-md flex items-center justify-center">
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


/* Slide down transition */
.slide-down-enter-active,
.slide-down-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

.slide-down-enter-from {
    opacity: 0;
    transform: translateY(-20px);
    max-height: 0;
}

.slide-down-enter-to {
    opacity: 1;
    transform: translateY(0);
    max-height: 1000px;
}

.slide-down-leave-from {
    opacity: 1;
    transform: translateY(0);
    max-height: 1000px;
}

.slide-down-leave-to {
    opacity: 0;
    transform: translateY(-20px);
    max-height: 0;
}

</style>
