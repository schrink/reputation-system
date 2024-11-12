<script setup>

import {onMounted} from "vue"
// import {Head} from '@inertiajs/vue3';
import heroImageUrl from '../../../assets/landingpage/hero-image.webp'
import heroMobileImageUrl from '../../../assets/landingpage/hero-mobile.webp'
import macbookDemo from '../../../assets/landingpage/macbook.webp'

// role images
import citizenImgUrl from '../../../assets/landingpage/roles/citizen.webp'
import masonImgUrl from '../../../assets/landingpage/roles/mason.webp'
import senatorImgUrl from '../../../assets/landingpage/roles/senator.webp'
import sentinelImgUrl from '../../../assets/landingpage/roles/sentinel.webp'

// steps images
import step1 from '../../../assets/landingpage/steps/1.webp'
import step2 from '../../../assets/landingpage/steps/2.webp'
import step3 from '../../../assets/landingpage/steps/3.webp'
import step4 from '../../../assets/landingpage/steps/4.webp'

const props = defineProps({
    repSysFAQ: {
        type: Array
    },
});

const repSysFAQ = props.repSysFAQ

const userSignupReady = false; // set to true when the button "sign up" or "start" should be accessible to users. Until then it says "coming soon"
const startBuildingLink = '#' // the link the "sign up" or "start" button with lead users, when enabled - AKA userSignupReady const is "true" only).

onMounted(()=>{
    // swiper element
    const stepsSliderEl = document.querySelector('swiper-container');
    const rolesSliderEl = document.querySelector('#role-slider-container');

    // swiper parameters
    const swiperParams = {
        slidesPerView: 1.3,
        breakpoints: {
            580:{
                slidesPerView:1.3
            },
            640: {
                slidesPerView: 2.3,
            },
            1024: {
                slidesPerView: 4,
            },
        },
        // This could be used to have slider scroll as user scrolls down, and release when all slides end
        /* mousewheel: { enabled: true, releaseOnEdges: true }, */
    };

    Object.assign(stepsSliderEl, swiperParams);
    Object.assign(rolesSliderEl, swiperParams);
    stepsSliderEl.initialize();
    rolesSliderEl.initialize();
})

function hexToRgba(hex, opacity) {
  // Remove the '#' if it's there
  hex = hex.replace('#', '');

  // Parse the r, g, b values from the hex string
  const r = parseInt(hex.substring(0, 2), 16);
  const g = parseInt(hex.substring(2, 4), 16);
  const b = parseInt(hex.substring(4, 6), 16);

  // Return the rgba string with the specified opacity
  return `rgba(${r}, ${g}, ${b}, ${opacity})`;
}


// Used to open and close FAQ section answers
function toggleAnswer(index){ 
    const questions = document.querySelectorAll('.answerBox')
    questions.forEach((questionBox, boxIndex)=>{
        if(boxIndex !== index) {
            questionBox.style.height = '0px'
        } else {
            questionBox.style.height = questionBox.style.height === '0px' ? questionBox.scrollHeight + 'px' : '0px'
        }
    })
}

const roles = [
    {
        title:'Citizen',
        imgUrl:citizenImgUrl,
        backgroundColor:'#F25041',
        description:'Citizen are individuals who hold or stake AP3X token and actively engage with the Apex Fusion network and its decentralized applications.',
        attributes:['Delegators','Community Members','Artists','Make Transactions','Traders','Using dApps, DeFi','OnChain Activities'],
        commingSoon:false
    },
    {
        title:'Sentinel',
        imgUrl:sentinelImgUrl,
        backgroundColor:'#F5841F',
        description:'Become a technical contributor for Apex Fusion providing technical contributions to drive innovation and advancement.',
        attributes:['Validators','Network developers','SPO','Tooling providers','OnChain Activities'],
        commingSoon:false
    },
    {
        title:'Mason',
        imgUrl:masonImgUrl,
        backgroundColor:'#077368',
        description:'Empower change as an Apex Fusion Ambassador! Share your impactful content through our dashboard and elevate your influence today.',
        attributes:['Ecosystem Partners','Developers','Companies','Entrepeneurs'],
        commingSoon:false
    },
    {
        title:'Senator',
        imgUrl:senatorImgUrl,
        backgroundColor:'#1087C9',
        description:'Citizen are individuals who hold or stake AP3X token and actively engage with the Apex Fusion network and its decentralized applications.',
        attributes:['Participate in decisions','Vote','Governance'],
        commingSoon:true
    }
]

const howItWorksSteps = [
    { title:'Choose Your Role', description:'Choose between Citizen, Sentinel, Mason or Senator',imgUrl: step1},
    { title:'Engage', description:'Participate in activities that build your reputation.',imgUrl: step2},
    { title:'Earn Reputation', description:'Track your progress and access rewards.',imgUrl: step3},
    { title:'Unlock Rewards', description:'Enjoy benefits tied to your reputation status.',imgUrl: step4}
]

</script>

<template>
   <!--  <Head>
        <title>Reputation Score</title>
    </Head> -->
    <div class="bg-[#161616]">

        <!-- hero -->
        <section class='bg-landing bg-cover bg-center relative'>

            <!-- navigation -->
            <nav class='relative' style="z-index:22">
                <div class='max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3'>
                    <a href="#" class='text-white hover:text-rep_primary transition-colors'>
                        <svg width="221" height="24" viewBox="0 0 221 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                            <path d="M23.9571 11.7284C23.885 11.5147 23.731 11.3384 23.529 11.2382C23.3269 11.138 23.0933 11.1221 22.8796 11.1941L12.8497 14.5751V8.89216L17.8402 7.2269L17.8605 7.21936C17.8771 7.21333 17.8929 7.2073 17.908 7.20052L17.9419 7.1847C17.9556 7.17868 17.9689 7.17188 17.9818 7.16435L18.0195 7.1425L18.0512 7.12142L18.0926 7.09129L18.1175 7.07167C18.1318 7.05962 18.1453 7.04681 18.1589 7.034L18.1725 7.02197L18.1792 7.01365C18.1921 7.00084 18.2041 6.9873 18.2162 6.97373L18.2373 6.94886C18.2471 6.93681 18.2554 6.92402 18.2644 6.91196C18.2734 6.8999 18.2802 6.89007 18.287 6.87877C18.2938 6.86747 18.2998 6.85768 18.3058 6.84713C18.3119 6.83658 18.3217 6.82002 18.3292 6.8057L18.3428 6.77708C18.3495 6.76201 18.3563 6.74691 18.3624 6.73109C18.3684 6.71526 18.3699 6.70926 18.3737 6.69871C18.3774 6.68816 18.3842 6.66932 18.3887 6.655C18.3932 6.64068 18.3955 6.6271 18.3985 6.61354C18.4015 6.59997 18.4045 6.58869 18.4068 6.57663C18.4091 6.56458 18.4121 6.54273 18.4143 6.52615C18.4166 6.50958 18.4143 6.50655 18.4143 6.49676C18.4143 6.48696 18.4143 6.46061 18.4143 6.44252C18.4143 6.42444 18.4143 6.42368 18.4143 6.41464C18.4143 6.40559 18.4143 6.38073 18.4143 6.36416C18.4143 6.34758 18.4143 6.34152 18.4143 6.33097C18.4143 6.32042 18.4143 6.30237 18.4083 6.28881C18.4023 6.27524 18.4038 6.26015 18.4008 6.24583C18.3978 6.23152 18.3955 6.22325 18.3932 6.21195C18.391 6.20064 18.3842 6.17801 18.3789 6.16143C18.3786 6.15792 18.3786 6.15442 18.3789 6.15091L18.3714 6.13281C18.3654 6.11548 18.3593 6.09892 18.3518 6.08159L18.3382 6.05219L18.3156 6.00775L18.2953 5.97383L18.2719 5.9384C18.2636 5.92561 18.2545 5.9133 18.2448 5.90149C18.2379 5.89145 18.2304 5.88189 18.2222 5.87287C18.2116 5.86006 18.1996 5.84725 18.1883 5.83519L18.1732 5.8186L12.6018 0.247166C12.5822 0.228328 12.5611 0.209492 12.54 0.192161C12.5189 0.17483 12.5204 0.177105 12.5106 0.16957C12.5008 0.162035 12.4858 0.150706 12.473 0.142418L12.4368 0.120563L12.4014 0.0994809C12.3893 0.0926993 12.3773 0.0874071 12.3645 0.081379L12.326 0.0640498C12.314 0.0587752 12.3019 0.0550313 12.2899 0.0505102L12.2477 0.0354253L12.2115 0.0263744L12.167 0.0158518C12.1535 0.0158518 12.1399 0.0113057 12.1264 0.00904519C12.1128 0.00678466 12.0985 0.00453738 12.0842 0.00378388C12.0607 0.00102611 12.037 -0.000217564 12.0133 3.10521e-05H11.9885C11.9648 -0.000217564 11.9411 0.00102611 11.9176 0.00378388C11.9033 0.00378388 11.8898 0.00377063 11.8754 0.00904519C11.8611 0.0143197 11.8483 0.0128377 11.8347 0.0158518L11.7903 0.0263744L11.7541 0.0354253L11.7119 0.0505102C11.6999 0.0550313 11.6878 0.0587752 11.6758 0.0640498C11.6637 0.0693244 11.6501 0.075351 11.6373 0.081379C11.6245 0.0874071 11.6125 0.0926993 11.6004 0.0994809L11.565 0.120563L11.5288 0.142418C11.516 0.150706 11.504 0.160528 11.4911 0.16957C11.4783 0.178612 11.4716 0.183872 11.4618 0.192161C11.452 0.200449 11.4196 0.228328 11.4 0.247166C11.3804 0.266757 11.3623 0.287842 11.345 0.30894C11.3276 0.330038 11.3299 0.329314 11.3224 0.33911C11.3148 0.348905 11.3035 0.363203 11.2952 0.376012C11.2869 0.388822 11.2802 0.400142 11.2726 0.412952C11.2651 0.425762 11.2583 0.435554 11.2523 0.44761C11.2463 0.459667 11.2402 0.472476 11.2342 0.485286C11.2282 0.498095 11.2221 0.510152 11.2169 0.522961C11.2116 0.535771 11.2071 0.547827 11.2026 0.560637L11.1882 0.601329C11.1882 0.614139 11.1822 0.626931 11.1784 0.63974C11.1747 0.65255 11.1709 0.667624 11.1686 0.681941C11.1664 0.696258 11.1634 0.711334 11.1619 0.72565C11.1604 0.739967 11.1573 0.751252 11.1558 0.764062C11.1558 0.791188 11.1521 0.81832 11.1521 0.845446V7.6662L0.581161 11.1934C0.475198 11.2287 0.377236 11.2846 0.292876 11.3578C0.208516 11.431 0.139412 11.5201 0.0895161 11.62C0.0396203 11.72 0.00991373 11.8287 0.00208866 11.9402C-0.00573641 12.0516 0.00847358 12.1634 0.0439122 12.2694C0.100229 12.4387 0.20841 12.586 0.353118 12.6904C0.497827 12.7948 0.671722 12.851 0.850162 12.8511C0.939901 12.8514 1.02913 12.8376 1.11464 12.8104L11.1468 9.46255V15.1463L6.19627 16.8146L6.18196 16.8206L6.1262 16.8424L6.10133 16.8545C6.08475 16.862 6.06818 16.8703 6.05236 16.8793L6.02372 16.8967L5.98303 16.9223L5.95063 16.9464L5.91823 16.9728L5.88432 17.0029L5.86624 17.0195L5.85644 17.0308C5.84589 17.0413 5.83685 17.0519 5.82706 17.0632C5.81726 17.0745 5.80822 17.085 5.79918 17.0963L5.77883 17.1242C5.76829 17.1378 5.75849 17.1521 5.74945 17.1657L5.73664 17.1883C5.72684 17.2049 5.71704 17.2214 5.70876 17.2388C5.70529 17.2451 5.70227 17.2516 5.69971 17.2583C5.6906 17.2762 5.68255 17.2946 5.67561 17.3134L5.66731 17.336C5.66128 17.3533 5.65526 17.3714 5.64998 17.3895C5.64471 17.4076 5.64471 17.4106 5.64245 17.4204C5.64019 17.4302 5.63491 17.452 5.6319 17.4678C5.6291 17.481 5.62709 17.4943 5.62587 17.5078C5.62587 17.5213 5.62587 17.5341 5.6206 17.5469C5.61532 17.5598 5.6206 17.5779 5.6206 17.5929C5.6206 17.608 5.6206 17.617 5.6206 17.6291V17.6743C5.6206 17.6871 5.6206 17.6999 5.6206 17.7127C5.6206 17.7255 5.6206 17.7391 5.62663 17.7519C5.63265 17.7647 5.63114 17.7821 5.63416 17.7971C5.63717 17.8122 5.63944 17.819 5.64245 17.8295C5.64546 17.8401 5.65149 17.8642 5.65677 17.8815C5.65643 17.8853 5.65643 17.8891 5.65677 17.8928L5.66581 17.9162C5.67033 17.9275 5.6741 17.9396 5.67937 17.9509C5.68465 17.9622 5.69293 17.9817 5.70047 17.9968C5.708 18.0119 5.70725 18.0119 5.71102 18.0187C5.72307 18.0413 5.73588 18.0631 5.74945 18.0842L5.76 18.0993C5.7717 18.1167 5.78428 18.1336 5.79767 18.1498L5.80897 18.1648C5.82404 18.1829 5.83987 18.2002 5.85644 18.2168L5.86096 18.2221L5.86775 18.2289L5.87227 18.2326L11.3902 23.7514C11.4098 23.7709 11.4309 23.789 11.452 23.8071L11.4821 23.829C11.4939 23.8387 11.5062 23.8477 11.519 23.8561L11.5552 23.8787C11.5673 23.8855 11.5786 23.893 11.5906 23.899C11.6027 23.9051 11.6155 23.9119 11.6283 23.9179L11.666 23.9352L11.7036 23.9487L11.7443 23.9631L11.782 23.9729L11.825 23.9834L11.8694 23.9902L11.9071 23.9955C11.9349 23.9985 11.9628 24 11.9907 24C12.0189 24 12.0471 23.9985 12.0751 23.9955L12.1128 23.9902L12.1572 23.9834L12.2002 23.9729L12.2379 23.9631L12.2786 23.9487L12.3162 23.9352L12.3539 23.9179C12.3667 23.9119 12.3795 23.9058 12.3916 23.899C12.4036 23.8923 12.4149 23.8855 12.427 23.8787L12.4632 23.8561C12.476 23.8477 12.4883 23.8387 12.5001 23.829L12.5302 23.8071C12.5513 23.789 12.5724 23.7709 12.592 23.7514C12.6109 23.7318 12.6297 23.7114 12.647 23.6895C12.6553 23.6798 12.6621 23.67 12.6696 23.6594C12.6772 23.6489 12.6885 23.6353 12.6968 23.6225C12.705 23.6097 12.7118 23.5984 12.7194 23.5863C12.7269 23.5742 12.7337 23.563 12.7397 23.5516C12.7457 23.5403 12.7518 23.526 12.7578 23.5132C12.7638 23.5004 12.7698 23.4884 12.7751 23.4763C12.7804 23.4642 12.7849 23.4507 12.7894 23.4386C12.794 23.4266 12.7992 23.4115 12.8038 23.3972C12.8083 23.3829 12.8098 23.3723 12.8135 23.3595C12.8173 23.3467 12.8211 23.3309 12.8233 23.3166C12.8263 23.3021 12.8286 23.2875 12.8301 23.2729C12.8301 23.2601 12.8346 23.2472 12.8362 23.2344C12.8362 23.2073 12.8362 23.1809 12.8362 23.1538V16.3685L23.4093 12.8044C23.5162 12.7701 23.6153 12.715 23.7008 12.6423C23.7863 12.5696 23.8566 12.4806 23.9075 12.3806C23.9584 12.2805 23.989 12.1714 23.9975 12.0594C24.0061 11.9475 23.9923 11.835 23.9571 11.7284ZM12.8497 2.90177L15.9971 6.0484L12.8497 7.09883V2.90177ZM11.1491 21.099L8.0416 17.9915L11.1491 16.9434V21.099Z" fill="currentColor"/>
                            <path d="M36.336 17L39.332 7.06H41.068L44.064 17H42.65L41.908 14.438H38.492L37.75 17H36.336ZM38.856 13.178H41.544L40.2 8.586L38.856 13.178ZM45.4865 19.1V9.552H46.7465L46.7605 10.742C47.1945 9.86 47.9925 9.384 49.0145 9.384C51.1285 9.384 52.1225 11.176 52.1225 13.276C52.1225 15.376 51.1285 17.168 49.0145 17.168C48.0625 17.168 47.2365 16.734 46.8305 16.006V19.1H45.4865ZM48.7905 15.922C49.9945 15.922 50.7225 14.942 50.7225 13.276C50.7225 11.61 49.9945 10.63 48.7905 10.63C47.5865 10.63 46.8305 11.54 46.8305 13.276C46.8305 15.012 47.5725 15.922 48.7905 15.922ZM57.0871 17.168C54.9871 17.168 53.6571 15.642 53.6571 13.276C53.6571 10.91 54.9871 9.384 57.0451 9.384C58.9771 9.384 60.3911 10.77 60.3911 13.304V13.654H55.0571C55.1551 15.166 55.9111 15.922 57.0871 15.922C57.9971 15.922 58.5851 15.46 58.8371 14.732L60.2651 14.844C59.8451 16.216 58.6971 17.168 57.0871 17.168ZM58.9351 12.576C58.8091 11.26 58.0671 10.63 57.0451 10.63C55.9811 10.63 55.2671 11.302 55.0711 12.576H58.9351ZM61.8556 17L64.5856 13.178L61.9956 9.552H63.5776L65.3976 12.212L67.1756 9.552H68.7856L66.2096 13.206L68.9116 17H67.3296L65.3976 14.144L63.4656 17H61.8556ZM78.9107 17V7.06H82.0047C84.1047 7.06 85.3927 8.194 85.3927 10.028C85.3927 11.204 84.6647 12.072 83.7687 12.394C84.7347 12.576 85.1547 13.122 85.2527 14.172L85.5047 17H84.1047L83.8807 14.368C83.7967 13.444 83.3207 13.066 82.2007 13.066H80.2827V17H78.9107ZM81.9767 11.778C83.2367 11.778 83.9647 11.148 83.9647 10.07C83.9647 8.992 83.2367 8.348 81.9767 8.348H80.2827V11.778H81.9767ZM90.6652 17.168C88.5652 17.168 87.2352 15.642 87.2352 13.276C87.2352 10.91 88.5652 9.384 90.6232 9.384C92.5552 9.384 93.9692 10.77 93.9692 13.304V13.654H88.6352C88.7332 15.166 89.4892 15.922 90.6652 15.922C91.5752 15.922 92.1632 15.46 92.4152 14.732L93.8432 14.844C93.4232 16.216 92.2752 17.168 90.6652 17.168ZM92.5132 12.576C92.3872 11.26 91.6452 10.63 90.6232 10.63C89.5592 10.63 88.8452 11.302 88.6492 12.576H92.5132ZM95.8537 19.1V9.552H97.1137L97.1277 10.742C97.5617 9.86 98.3597 9.384 99.3817 9.384C101.496 9.384 102.49 11.176 102.49 13.276C102.49 15.376 101.496 17.168 99.3817 17.168C98.4297 17.168 97.6037 16.734 97.1977 16.006V19.1H95.8537ZM99.1577 15.922C100.362 15.922 101.09 14.942 101.09 13.276C101.09 11.61 100.362 10.63 99.1577 10.63C97.9537 10.63 97.1977 11.54 97.1977 13.276C97.1977 15.012 97.9397 15.922 99.1577 15.922ZM106.726 17.168C105.312 17.168 104.388 16.146 104.388 14.368V9.552H105.732V14.004C105.732 15.39 106.208 16.006 107.16 16.006C108.238 16.006 108.896 15.264 108.896 13.962V9.552H110.24V17H108.98L108.966 15.81C108.56 16.692 107.776 17.168 106.726 17.168ZM116.815 17C115.317 17 114.603 16.314 114.603 14.858V10.714H112.223V9.552H114.603V7.634H115.933V9.552H118.887V10.714H115.933V14.816C115.933 15.516 116.255 15.838 116.913 15.838H118.887V17H116.815ZM123.165 17.168C121.779 17.168 120.673 16.356 120.673 15.11C120.673 13.85 121.457 13.192 122.997 12.884L125.433 12.38C125.433 11.204 124.887 10.63 123.893 10.63C122.913 10.63 122.409 11.064 122.213 11.862L120.813 11.764C121.093 10.336 122.185 9.384 123.893 9.384C125.727 9.384 126.763 10.532 126.763 12.436V15.376C126.763 15.726 126.903 15.838 127.225 15.838H127.673V17C127.561 17.014 127.281 17.042 127.029 17.042C126.189 17.042 125.685 16.692 125.531 15.936C125.139 16.664 124.229 17.168 123.165 17.168ZM123.319 16.006C124.691 16.006 125.433 15.236 125.433 14.074V13.472L123.291 13.906C122.395 14.074 122.073 14.424 122.073 14.998C122.073 15.642 122.521 16.006 123.319 16.006ZM133.604 17C132.106 17 131.392 16.314 131.392 14.858V10.714H129.012V9.552H131.392V7.634H132.722V9.552H135.676V10.714H132.722V14.816C132.722 15.516 133.044 15.838 133.702 15.838H135.676V17H133.604ZM137.798 17V15.838H140.752V10.714H137.938V9.552H142.096V15.838H144.63V17H137.798ZM140.654 8.46V7.032H142.054V8.46H140.654ZM149.329 17.168C147.257 17.168 145.899 15.656 145.899 13.276C145.899 10.896 147.257 9.384 149.329 9.384C151.387 9.384 152.759 10.896 152.759 13.276C152.759 15.656 151.387 17.168 149.329 17.168ZM149.329 15.922C150.603 15.922 151.345 14.928 151.345 13.276C151.345 11.624 150.603 10.63 149.329 10.63C148.041 10.63 147.313 11.624 147.313 13.276C147.313 14.928 148.041 15.922 149.329 15.922ZM154.839 17V9.552H156.057L156.099 10.896C156.477 9.86 157.345 9.384 158.339 9.384C160.005 9.384 160.803 10.602 160.803 12.198V17H159.459V12.576C159.459 11.246 159.039 10.546 158.003 10.546C156.939 10.546 156.183 11.26 156.183 12.604V17H154.839ZM174.653 17.224C172.497 17.224 171.083 15.824 170.915 13.794L172.329 13.696C172.525 15.11 173.365 15.922 174.681 15.922C175.983 15.922 176.683 15.39 176.683 14.48C176.683 13.57 176.193 13.08 174.065 12.492C171.993 11.932 171.139 11.218 171.139 9.692C171.139 8.012 172.427 6.836 174.485 6.836C176.515 6.836 177.719 8.18 177.943 10.028L176.529 10.112C176.375 8.964 175.703 8.138 174.457 8.138C173.295 8.138 172.567 8.74 172.567 9.636C172.567 10.532 173.071 10.868 174.821 11.344C177.229 11.988 178.111 12.856 178.111 14.522C178.111 16.104 176.711 17.224 174.653 17.224ZM180.527 19.1V17.938H181.437C181.941 17.938 182.165 17.798 182.305 17.434L182.557 16.776H182.123L179.407 9.552H180.863L183.005 15.516L185.007 9.552H186.463L183.495 17.84C183.187 18.722 182.613 19.1 181.577 19.1H180.527ZM191.442 17.168C189.482 17.168 188.306 16.062 188.194 14.662L189.58 14.578C189.72 15.418 190.336 15.922 191.442 15.922C192.464 15.922 193.038 15.642 193.038 15.04C193.038 14.452 192.73 14.2 191.19 13.92C189.048 13.528 188.376 12.87 188.376 11.666C188.376 10.364 189.398 9.384 191.232 9.384C193.136 9.384 194.088 10.518 194.298 11.806L192.912 11.89C192.758 11.148 192.184 10.63 191.232 10.63C190.224 10.63 189.748 11.078 189.748 11.652C189.748 12.352 190.238 12.576 191.582 12.814C193.78 13.206 194.41 13.794 194.41 15.04C194.41 16.37 193.164 17.168 191.442 17.168ZM200.76 17C199.262 17 198.548 16.314 198.548 14.858V10.714H196.168V9.552H198.548V7.634H199.878V9.552H202.832V10.714H199.878V14.816C199.878 15.516 200.2 15.838 200.858 15.838H202.832V17H200.76ZM208.189 17.168C206.089 17.168 204.759 15.642 204.759 13.276C204.759 10.91 206.089 9.384 208.147 9.384C210.079 9.384 211.493 10.77 211.493 13.304V13.654H206.159C206.257 15.166 207.013 15.922 208.189 15.922C209.099 15.922 209.687 15.46 209.939 14.732L211.367 14.844C210.947 16.216 209.799 17.168 208.189 17.168ZM210.037 12.576C209.911 11.26 209.169 10.63 208.147 10.63C207.083 10.63 206.369 11.302 206.173 12.576H210.037ZM212.789 17V9.552H213.979L214.021 10.63C214.287 9.846 214.819 9.384 215.505 9.384C216.261 9.384 216.709 9.874 216.905 10.826C217.157 9.93 217.703 9.384 218.487 9.384C219.677 9.384 220.181 10.182 220.181 12.072V17H218.851V12.24C218.851 10.994 218.599 10.546 218.067 10.546C217.521 10.546 217.157 11.078 217.157 12.254V17H215.813V12.24C215.813 11.036 215.603 10.546 215.029 10.546C214.483 10.546 214.119 11.078 214.119 12.254V17H212.789Z" fill="currentColor"/>
                        </svg>
                    </a>
                    <ul class="flex font-secondary text-[14px]">
                        <li><a class="px-4 p-2 inline-block text-white hover:text-[#F25041] transition-colors hidden md:block" href="#how-it-works">How it works</a></li>
                        <li><a class="px-4 p-2 inline-block text-white hover:text-[#F25041] transition-colors hidden md:block" href="#features">Features</a></li>
                        <li><a class="px-4 p-2 inline-block text-white hover:text-[#F25041] transition-colors hidden md:block" href="#categories">Categories</a></li>
                        <li><a class="px-4 p-2 inline-block text-white hover:text-[#F25041] transition-colors hidden md:block" href="#faq">FAQ</a></li>
                        <li v-if="userSignupReady === true"><a class="px-4 p-2 inline-block text-white rounded-md border border-rep_primary hover:bg-rep_primary hover:saturate-150 transition-colors" :href="startBuildingLink">Sign Up</a></li>
                    </ul>
                </div>
            </nav>

            <div class="max-w-7xl mx-auto text-white">
                <div class="flex items-center min-h-screen">
                    <div class="md:w-1/2">
                        <div class='relative z-10'>
                            <h1 class="text-6xl text-left mb-[40px] mt-[120px] md:mt-0 px-4 sm:px-6 lg:px-8">
                                Activity brings credibility
                            </h1>
                            <p class="mt-8 text-white font-secondary md:max-w-[450px] text-2xl mb-[56px] px-4 sm:px-6 lg:px-8">
                                Enhance your blockchain experience with a dynamic, privacy-focused reputation system.
                            </p>

                            <img class='block md:hidden' :src="heroMobileImageUrl" alt="">

                            <div class='md:block flex justify-center translate-y-[-140%] md:translate-y-0 px-4 sm:px-6 lg:px-8'>
                                <a v-if="userSignupReady" :href="startBuildingLink" class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block"
                                >
                                    Start Building Your Reputation
                                </a>
                                <div v-else class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block">
                                    Coming soon
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute w-full h-full inset-0 overflow-hidden">
                    <img :src="heroImageUrl" alt="Cyberpunk Scene" class="object-contain relative w-full h-full pt-[80px] md:right-[-160px] bottom-0 hidden md:block"/>
                </div>
            </div>
        </section>
        
        <!-- section 2 -->
        <section class='bg-lines bg-cover bg-center pt-[100px] gradient-red'>
            <div class="sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen flex flex-col lg:flex-row lg:items-center">
                    <div class="lg:w-1/2 lg:order-1 order-2 lg:mt-0 mt-[60px]">
                        <img class="lg:float-right lg:max-w-[900px] mr-[0px] px-4 md:px-0" :src="macbookDemo" loading="lazy" alt="Apex Fusion Repusation System Demo">
                    </div>
                    <div class="lg:w-1/2 lg:order-2 order-1 z-10">
                        <div class='lg:max-w-[454px] lg:ml-[30px]'>
                            <h3 class="text-4xl text-left px-4 md:px-0">
                                Maximize Your Potential with the Reputation Score
                            </h3>
                            <p class="mt-8 text-white font-secondary mt-[32px] px-4 md:px-0">
                                The Reputation Score measures your contributions and influence within the Apex Fusion community. By participating in quests and engaging with others, you can build a profile that showcases your expertise and commitment, highlighting your achievements and value to the community.
                            </p>
                            <div class='px-4 md:px-0'>
                                <ul class="list-disc pl-5 mt-[40px]">
                                    <li>Build trust across platforms</li>
                                    <li>Unlock exclusive benefits</li>
                                    <li>Protect your privacy</li>
                                </ul>
                            </div>
                            <div class='text-center lg:text-left px-4 md:px-0'>
                                <a v-if="userSignupReady" :href="startBuildingLink" class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg 
                                    rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block"
                                >
                                    Start Building Your Reputation
                                </a>
                                <div v-else class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg 
                                rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block">
                                    Coming soon
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 3 -->
        <section id="how-it-works">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white pt-[100px] pb-[110px] min-h-screen">
                <h3 class="text-4xl text-center">How it works?</h3>
                <swiper-container init="false" class='mt-16'>

                    <swiper-slide v-for="(step, index) in  howItWorksSteps" :key='index' class='px-4 pt-20'>
                        <h4 class="relative">
                            <span class="text-2xl font-bold">{{ step.title }}</span>
                            <span 
                                class="step-number absolute bottom-0 font-secondary leading-none left-0 
                                    text-[120px] text-semibold leading-[100px]">
                                0{{(index+1) }}
                            </span>
                        </h4>
                        <p class='min-h-[50px]'>{{ step.description}}</p>
                        <div class='mt-[30px] flex justify-end'>
                            <svg xmlns="http://www.w3.org/2000/svg" width="132" height="21" viewBox="0 0 132 21" fill="none">
                                <path d="M0 10.357L131.001 10.357" stroke="white" stroke-opacity="0.1" stroke-width="0.863095"/>
                                <path d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z" fill="white" fill-opacity="0.1"/>
                                <path d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z" fill="white" fill-opacity="0.6"/>
                            </svg>
                        </div>
                        <div class='mt-[34px] rounded-md w-full'>
                            <img class='w-full h-full object-contain' :src="step.imgUrl" loading="lazy" alt="Apex Res System Wallet Connect">
                        </div>
                    </swiper-slide>

                </swiper-container>
                <div class='text-center'>
                    <a v-if="userSignupReady" :href="startBuildingLink" class="px-8 py-4 mt-[64px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block">
                            Start Building Your Reputation
                    </a>
                    <div v-else class="px-8 py-4 mt-[64px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block">
                            Coming soon
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 4 -->
        <section class='bg-landing bg-cover bg-center gradient-red' id='features'>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen pt-[100px] pb-[180px] relative z-10">
                    <h3 class="text-4xl text-center pb-[80px]">
                        Key Features
                    </h3>

                    <div class="grid grid-cols-12 gap-[24px] text-center">
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="api_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                                    <path id="Vector" d="M21.9997 25.6667L18.333 22L21.9997 18.3334L25.6663 22L21.9997 25.6667ZM18.1038 14.8959L13.5205 10.3125L21.9997 1.83337L30.4788 10.3125L25.8955 14.8959L21.9997 11L18.1038 14.8959ZM10.3122 30.4792L1.83301 22L10.3122 13.5209L14.8955 18.1042L10.9997 22L14.8955 25.8959L10.3122 30.4792ZM33.6872 30.4792L29.1038 25.8959L32.9997 22L29.1038 18.1042L33.6872 13.5209L42.1663 22L33.6872 30.4792ZM21.9997 42.1667L13.5205 33.6875L18.1038 29.1042L21.9997 33L25.8955 29.1042L30.4788 33.6875L21.9997 42.1667Z" fill="#F25041"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Cross-Platform Integration via API</h4>
                            <p class='text-base md:text-left'>Universal Reputation System. Seamless integration and consistent trust metrics.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="award_star_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M16.6376 29.7917L22.0001 26.5375L27.3626 29.7917L25.9418 23.6958L30.7084 19.5708L24.4293 19.0667L22.0001 13.2917L19.5709 19.0667L13.2918 19.5708L18.0584 23.6958L16.6376 29.7917ZM22.0001 42.7167L15.8584 36.6667H7.33345V28.1417L1.28345 22L7.33345 15.8583V7.33333H15.8584L22.0001 1.28333L28.1418 7.33333H36.6668V15.8583L42.7168 22L36.6668 28.1417V36.6667H28.1418L22.0001 42.7167Z" fill="#F5841F"/>
                                </g>
                            </svg>

                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Dynamic Reputation and Conditional Perks</h4>
                            <p class='text-base md:text-left'>Reputation decay and real-time benefits.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="verified_user_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M20.0747 28.5083L30.433 18.15L27.8205 15.5375L20.0747 23.2833L16.2247 19.4333L13.6122 22.0458L20.0747 28.5083ZM21.9997 40.3333C17.7525 39.2638 14.2462 36.827 11.4809 33.0229C8.71565 29.2187 7.33301 24.9944 7.33301 20.35V9.16663L21.9997 3.66663L36.6663 9.16663V20.35C36.6663 24.9944 35.2837 29.2187 32.5184 33.0229C29.7531 36.827 26.2469 39.2638 21.9997 40.3333Z" fill="#A1B3A0"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Privacy-Focused Solutions</h4>
                            <p class='text-base md:text-left'>Zero-knowledge proofs for secure interactions.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="view_in_ar_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                                    <path id="Vector" d="M20.167 35.7041L11.0003 30.4333C10.4198 30.0972 9.96908 29.6465 9.64824 29.0812C9.32741 28.5159 9.16699 27.9125 9.16699 27.2708V16.7291C9.16699 16.0875 9.32741 15.484 9.64824 14.9187C9.96908 14.3534 10.4198 13.9027 11.0003 13.5666L20.167 8.29579C20.7475 7.95968 21.3587 7.79163 22.0003 7.79163C22.642 7.79163 23.2531 7.95968 23.8337 8.29579L33.0003 13.5666C33.5809 13.9027 34.0316 14.3534 34.3524 14.9187C34.6732 15.484 34.8337 16.0875 34.8337 16.7291V27.2708C34.8337 27.9125 34.6732 28.5159 34.3524 29.0812C34.0316 29.6465 33.5809 30.0972 33.0003 30.4333L23.8337 35.7041C23.2531 36.0402 22.642 36.2083 22.0003 36.2083C21.3587 36.2083 20.7475 36.0402 20.167 35.7041ZM3.66699 12.8333V7.33329C3.66699 6.32496 4.02602 5.46176 4.74408 4.74371C5.46213 4.02565 6.32533 3.66663 7.33366 3.66663H12.8337V7.33329H7.33366V12.8333H3.66699ZM12.8337 40.3333H7.33366C6.32533 40.3333 5.46213 39.9743 4.74408 39.2562C4.02602 38.5382 3.66699 37.675 3.66699 36.6666V31.1666H7.33366V36.6666H12.8337V40.3333ZM31.167 40.3333V36.6666H36.667V31.1666H40.3337V36.6666C40.3337 37.675 39.9746 38.5382 39.2566 39.2562C38.5385 39.9743 37.6753 40.3333 36.667 40.3333H31.167ZM36.667 12.8333V7.33329H31.167V3.66663H36.667C37.6753 3.66663 38.5385 4.02565 39.2566 4.74371C39.9746 5.46176 40.3337 6.32496 40.3337 7.33329V12.8333H36.667ZM14.7587 15.6291L12.8337 16.7291V18.7916L20.167 23.0541V31.4875L22.0003 32.5416L23.8337 31.4875V23.0541L31.167 18.7916V16.7291L29.242 15.6291L22.0003 19.8916L14.7587 15.6291Z" fill="#1087C9"/>
                                </g>
                            </svg>

                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">NFT and SBT-Backed Reputation</h4>
                            <p class='text-base md:text-left'>Earn digital badges and showcase achievements.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="emoji_events_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M12.8333 38.5V34.8333H20.1667V29.15C18.6694 28.8139 17.3326 28.1799 16.1562 27.2479C14.9799 26.316 14.1167 25.1472 13.5667 23.7417C11.275 23.4667 9.35764 22.466 7.81458 20.7396C6.27153 19.0132 5.5 16.9889 5.5 14.6667V12.8333C5.5 11.825 5.85903 10.9618 6.57708 10.2438C7.29514 9.52569 8.15833 9.16667 9.16667 9.16667H12.8333V5.5H31.1667V9.16667H34.8333C35.8417 9.16667 36.7049 9.52569 37.4229 10.2438C38.141 10.9618 38.5 11.825 38.5 12.8333V14.6667C38.5 16.9889 37.7285 19.0132 36.1854 20.7396C34.6424 22.466 32.725 23.4667 30.4333 23.7417C29.8833 25.1472 29.0201 26.316 27.8438 27.2479C26.6674 28.1799 25.3306 28.8139 23.8333 29.15V34.8333H31.1667V38.5H12.8333ZM12.8333 19.8V12.8333H9.16667V14.6667C9.16667 15.8278 9.50278 16.8743 10.175 17.8063C10.8472 18.7382 11.7333 19.4028 12.8333 19.8ZM31.1667 19.8C32.2667 19.4028 33.1528 18.7382 33.825 17.8063C34.4972 16.8743 34.8333 15.8278 34.8333 14.6667V12.8333H31.1667V19.8Z" fill="#077368"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Seasonal Challenges and AI Insights</h4>
                            <p class='text-base md:text-left'>Participate in competitions and leverage analytics for growth.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 5 -->
        <section id='categories' class='pb-20 gradient-red'>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen">
                    <div class="text-center pt-[100px] pb-[80px]">
                        <h3 class="text-4xl">
                            Categories & Roles
                        </h3>
                        <p class="mt-[40px] max-w-[686px] mx-auto">Choosing your role helps customize your experience, ensuring you receive quests that are more relevant to your interests and skills.</p>
                    </div>
                    

                    <swiper-container init="false" id='role-slider-container'>
                        <swiper-slide v-for="(role,index) in roles" :key="index" class="p-[10px] xl:p-[32px]">
                            <!-- shown from lg size and above -->
                            <div class='desktop-role hidden lg:block'>
                                <!-- h4 always rendered, but shown for index 1 and 3 only below md size. For 0 and 2 always shown -->
                                <h4
                                    class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mb-[24px] text-center"
                                    :class="index%2 === 1 && 'block md:hidden'"    
                                    :style="`background-color:${role.backgroundColor}`">{{ role.title }}
                                </h4>

                                    <div class="rounded-sm border border-[#2E2E2E] bg-[#1B1B1B] relative min-h-[320px]">
                                        <div v-if="role.commingSoon === true" class='absolute top-0 left-0 w-full' style="z-index:2">
                                            <div  class='text-center mx-2 mt-2 p-2' :style="`background-color:${hexToRgba(role.backgroundColor, 0.25)};`">Coming soon</div>
                                        </div>
                                        <img 
                                            class='mx-auto w-full h-full min-h-[320px] object-cover inline-block'
                                            :src="role.imgUrl"
                                            loading="lazy"
                                            :alt="`Apex Rep System ${role.title}`"
                                            :style="role.commingSoon === true && 'filter:grayscale(100%)'"
                                            >
                                        
                                        <div class='absolute inset-0 hover:opacity-100 opacity-0 transition-opacity bg-[#1B1B1B] bg-opacity-90 p-4 font-secondary text-[12px] flex flex-col justify-between' style="z-index:3">
                                            <p>{{ role.description }}</p>
                                            
                                            <div class='flex gap-1 flex-wrap justify-start mt-3'>
                                                <span v-for="(attribute,index) in role.attributes" :key="index" class='bg-black text-white p-2 opacity-100 rounded-md'>{{ attribute }}</span>
                                            </div>
                                        </div>
                                    </div>
                                
                                <!-- bottom heading shown for index 1 and 3, but shown only from md size and above. Below it will use the h4 from above. -->
                                <h4 v-if="index%2 === 1"
                                    class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mt-[24px] text-center hidden md:block"     
                                    :style="`background-color:${role.backgroundColor}`">{{ role.title }}
                                </h4>
                            </div>

                            <!-- shown on below lg -->
                            <div class='mobile-role block lg:hidden'>
                                <div class="rounded-sm border border-[#2E2E2E] bg-[#1B1B1B] relative min-h-[320px]">
                                    <div v-if="role.commingSoon === true" class='absolute top-0 left-0 w-full' style="z-index:2">
                                        <div  class='text-center mx-2 mt-2 p-2' :style="`background-color:${hexToRgba(role.backgroundColor, 0.25)};`">Coming soon</div>
                                    </div>
                                    <div class='relative'>
                                        <img 
                                            class='mx-auto w-full h-full min-h-[320px] object-cover inline-block'
                                            :src="role.imgUrl" 
                                            loading="lazy"
                                            :alt="`Apex Rep System ${role.title}`"
                                            :style="role.commingSoon === true && 'filter:grayscale(100%)'"
                                        >
                                        <div class="absolute bottom-0 w-full ">
                                            <h4
                                                class="text-2xl font-medium rounded-md font-mono uppercase py-[8px] text-center mx-6 translate-y-2/4"     
                                                :style="`background-color:${role.backgroundColor}`">{{ role.title }}
                                            </h4>
                                        </div>
                                    </div>
                                    
                                    <div class='bg-[#1B1B1B] p-4 font-secondary text-[12px] flex flex-col justify-start pt-14 min-h-[270px]'>
                                        <p>{{ role.description }}</p>
                                        
                                        <div class='flex gap-1 flex-wrap justify-start mt-8'>
                                            <span v-for="(attribute,index) in role.attributes" :key="index" class='bg-black text-white p-2 opacity-100 rounded-md'>{{ attribute }}</span>
                                        </div>
                                    </div>
                                </div>
                                
                            </div>
                        </swiper-slide>
                    </swiper-container>
                </div>
            </div>
        </section>
        
        <!-- section 6 - FAQ -->
        <section v-if="repSysFAQ && repSysFAQ.length > 0" id='faq' style="background: linear-gradient(180deg, #161616 54.3%, #262626 100%);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen font-secondary">
                    <div class="text-center pt-[100px] pb-[80px]">
                        <h3 class="text-4xl">
                            Frequently Asked Questions
                        </h3>
                    </div>
                    
                    <div class="max-w-[800px] mx-auto p-4">
                        <div
                            v-for="(faq, index) in repSysFAQ"
                            :key="index"
                            class="last:border-b border-t border-gray-300 pt-3"
                        >
                            <button
                                @click="toggleAnswer(index)"
                                class="flex justify-between items-center w-full text-left font-extrabold text-[18px]"
                            >
                                <span class="text-lg font-semibold">{{ faq.question }}</span>
                                <svg
                                    class="w-5 h-5 transition-transform duration-200"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                class="answerBox overflow-hidden mt-3 font-regular transition-height duration-200 px-3"
                                style="height:0px"
                            >
                                {{ faq.answer }}
                                <div class='h-4'></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section final -->
        <section class='bg-lines bg-cover bg-center pt-[100px]'>
            <div class="text-white">
                <div class="min-h-screen lg:flex lg:items-center">
                    <div class="lg:w-1/2">
                        <div class='lg:float-right lg:max-w-[454px] lg:mr-[30px] px-4 lg:px-0'>
                            <h3 class="text-6xl text-left">
                                Activity brings credibility
                            </h3>
                            <p class="mt-8 text-white font-secondary mt-[32px] text-2xl">
                                Enhance your blockchain experience with a dynamic, privacy-focused reputation system.
                            </p>
                            
                            <!-- desktop button -->
                            <a v-if="userSignupReady" :href="startBuildingLink" class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg 
                                rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase
                                hidden lg:inline-block"
                            >
                                Start Building Your Reputation
                            </a>
                            <div v-else class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg 
                                rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase
                                hidden lg:inline-block"
                            >
                                Coming soon
                            </div>
                        </div>
                    </div>
                    <div class="lg:w-1/2 overflow-hidden mt-0 mt-8">
                        <img class='lg:min-w-[900px] px-4 lg:px-0' :src="macbookDemo" alt="Apex Fusion Repusation System Demo">
                    </div>

                    <!-- mobile button -->
                    <div class='mx-2 block lg:hidden mt-8 text-center'>
                        <a v-if="userSignupReady" :href="startBuildingLink" class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary 
                            hover:saturate-150 transition uppercase"
                            >
                            Start Building Your Reputation
                        </a>
                        <div v-else class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary 
                            hover:saturate-150 transition uppercase inline-block"
                            >
                            Coming soon
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <footer class="pt-24 pb-12 lg:pb-3">
            <div class="max-w-7xl mx-auto flex flex-col lg:flex-row gap-y-6 lg:gap-y-0 justify-between items-center px-4">
                <a href="https://apexfusion.org" class='text-white hover:text-rep_primary transition-colors' target='_blank'>
                    <svg width="129" height="24" viewBox="0 0 129 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M23.9571 11.7284C23.885 11.5147 23.731 11.3384 23.529 11.2382C23.3269 11.138 23.0933 11.1221 22.8796 11.1941L12.8497 14.5751V8.89216L17.8402 7.2269L17.8605 7.21936C17.8771 7.21333 17.8929 7.2073 17.908 7.20052L17.9419 7.1847C17.9556 7.17868 17.9689 7.17188 17.9818 7.16435L18.0195 7.1425L18.0512 7.12142L18.0926 7.09129L18.1175 7.07167C18.1318 7.05962 18.1453 7.04681 18.1589 7.034L18.1725 7.02197L18.1792 7.01365C18.1921 7.00084 18.2041 6.9873 18.2162 6.97373L18.2373 6.94886C18.2471 6.93681 18.2554 6.92402 18.2644 6.91196C18.2734 6.8999 18.2802 6.89007 18.287 6.87877C18.2938 6.86747 18.2998 6.85768 18.3058 6.84713C18.3119 6.83658 18.3217 6.82002 18.3292 6.8057L18.3428 6.77708C18.3495 6.76201 18.3563 6.74691 18.3624 6.73109C18.3684 6.71526 18.3699 6.70926 18.3737 6.69871C18.3774 6.68816 18.3842 6.66932 18.3887 6.655C18.3932 6.64068 18.3955 6.6271 18.3985 6.61354C18.4015 6.59997 18.4045 6.58869 18.4068 6.57663C18.4091 6.56458 18.4121 6.54273 18.4143 6.52615C18.4166 6.50958 18.4143 6.50655 18.4143 6.49676C18.4143 6.48696 18.4143 6.46061 18.4143 6.44252C18.4143 6.42444 18.4143 6.42368 18.4143 6.41464C18.4143 6.40559 18.4143 6.38073 18.4143 6.36416C18.4143 6.34758 18.4143 6.34152 18.4143 6.33097C18.4143 6.32042 18.4143 6.30237 18.4083 6.28881C18.4023 6.27524 18.4038 6.26015 18.4008 6.24583C18.3978 6.23152 18.3955 6.22325 18.3932 6.21195C18.391 6.20064 18.3842 6.17801 18.3789 6.16143C18.3786 6.15792 18.3786 6.15442 18.3789 6.15091L18.3714 6.13281C18.3654 6.11548 18.3593 6.09892 18.3518 6.08159L18.3382 6.05219L18.3156 6.00775L18.2953 5.97383L18.2719 5.9384C18.2636 5.92561 18.2545 5.9133 18.2448 5.90149C18.2379 5.89145 18.2304 5.88189 18.2222 5.87287C18.2116 5.86006 18.1996 5.84725 18.1883 5.83519L18.1732 5.8186L12.6018 0.247166C12.5822 0.228328 12.5611 0.209492 12.54 0.192161C12.5189 0.17483 12.5204 0.177105 12.5106 0.16957C12.5008 0.162035 12.4858 0.150706 12.473 0.142418L12.4368 0.120563L12.4014 0.0994809C12.3893 0.0926993 12.3773 0.0874071 12.3645 0.081379L12.326 0.0640498C12.314 0.0587752 12.3019 0.0550313 12.2899 0.0505102L12.2477 0.0354253L12.2115 0.0263744L12.167 0.0158518C12.1535 0.0158518 12.1399 0.0113057 12.1264 0.00904519C12.1128 0.00678466 12.0985 0.00453738 12.0842 0.00378388C12.0607 0.00102611 12.037 -0.000217564 12.0133 3.10521e-05H11.9885C11.9648 -0.000217564 11.9411 0.00102611 11.9176 0.00378388C11.9033 0.00378388 11.8898 0.00377063 11.8754 0.00904519C11.8611 0.0143197 11.8483 0.0128377 11.8347 0.0158518L11.7903 0.0263744L11.7541 0.0354253L11.7119 0.0505102C11.6999 0.0550313 11.6878 0.0587752 11.6758 0.0640498C11.6637 0.0693244 11.6501 0.075351 11.6373 0.081379C11.6245 0.0874071 11.6125 0.0926993 11.6004 0.0994809L11.565 0.120563L11.5288 0.142418C11.516 0.150706 11.504 0.160528 11.4911 0.16957C11.4783 0.178612 11.4716 0.183872 11.4618 0.192161C11.452 0.200449 11.4196 0.228328 11.4 0.247166C11.3804 0.266757 11.3623 0.287842 11.345 0.30894C11.3276 0.330038 11.3299 0.329314 11.3224 0.33911C11.3148 0.348905 11.3035 0.363203 11.2952 0.376012C11.2869 0.388822 11.2802 0.400142 11.2726 0.412952C11.2651 0.425762 11.2583 0.435554 11.2523 0.44761C11.2463 0.459667 11.2402 0.472476 11.2342 0.485286C11.2282 0.498095 11.2221 0.510152 11.2169 0.522961C11.2116 0.535771 11.2071 0.547827 11.2026 0.560637L11.1882 0.601329C11.1882 0.614139 11.1822 0.626931 11.1784 0.63974C11.1747 0.65255 11.1709 0.667624 11.1686 0.681941C11.1664 0.696258 11.1634 0.711334 11.1619 0.72565C11.1604 0.739967 11.1573 0.751252 11.1558 0.764062C11.1558 0.791188 11.1521 0.81832 11.1521 0.845446V7.6662L0.581161 11.1934C0.475198 11.2287 0.377236 11.2846 0.292876 11.3578C0.208516 11.431 0.139412 11.5201 0.0895161 11.62C0.0396203 11.72 0.00991373 11.8287 0.00208866 11.9402C-0.00573641 12.0516 0.00847358 12.1634 0.0439122 12.2694C0.100229 12.4387 0.20841 12.586 0.353118 12.6904C0.497827 12.7948 0.671722 12.851 0.850162 12.8511C0.939901 12.8514 1.02913 12.8376 1.11464 12.8104L11.1468 9.46255V15.1463L6.19627 16.8146L6.18196 16.8206L6.1262 16.8424L6.10133 16.8545C6.08475 16.862 6.06818 16.8703 6.05236 16.8793L6.02372 16.8967L5.98303 16.9223L5.95063 16.9464L5.91823 16.9728L5.88432 17.0029L5.86624 17.0195L5.85644 17.0308C5.84589 17.0413 5.83685 17.0519 5.82706 17.0632C5.81726 17.0745 5.80822 17.085 5.79918 17.0963L5.77883 17.1242C5.76829 17.1378 5.75849 17.1521 5.74945 17.1657L5.73664 17.1883C5.72684 17.2049 5.71704 17.2214 5.70876 17.2388C5.70529 17.2451 5.70227 17.2516 5.69971 17.2583C5.6906 17.2762 5.68255 17.2946 5.67561 17.3134L5.66731 17.336C5.66128 17.3533 5.65526 17.3714 5.64998 17.3895C5.64471 17.4076 5.64471 17.4106 5.64245 17.4204C5.64019 17.4302 5.63491 17.452 5.6319 17.4678C5.6291 17.481 5.62709 17.4943 5.62587 17.5078C5.62587 17.5213 5.62587 17.5341 5.6206 17.5469C5.61532 17.5598 5.6206 17.5779 5.6206 17.5929C5.6206 17.608 5.6206 17.617 5.6206 17.6291V17.6743C5.6206 17.6871 5.6206 17.6999 5.6206 17.7127C5.6206 17.7255 5.6206 17.7391 5.62663 17.7519C5.63265 17.7647 5.63114 17.7821 5.63416 17.7971C5.63717 17.8122 5.63944 17.819 5.64245 17.8295C5.64546 17.8401 5.65149 17.8642 5.65677 17.8815C5.65643 17.8853 5.65643 17.8891 5.65677 17.8928L5.66581 17.9162C5.67033 17.9275 5.6741 17.9396 5.67937 17.9509C5.68465 17.9622 5.69293 17.9817 5.70047 17.9968C5.708 18.0119 5.70725 18.0119 5.71102 18.0187C5.72307 18.0413 5.73588 18.0631 5.74945 18.0842L5.76 18.0993C5.7717 18.1167 5.78428 18.1336 5.79767 18.1498L5.80897 18.1648C5.82404 18.1829 5.83987 18.2002 5.85644 18.2168L5.86096 18.2221L5.86775 18.2289L5.87227 18.2326L11.3902 23.7514C11.4098 23.7709 11.4309 23.789 11.452 23.8071L11.4821 23.829C11.4939 23.8387 11.5062 23.8477 11.519 23.8561L11.5552 23.8787C11.5673 23.8855 11.5786 23.893 11.5906 23.899C11.6027 23.9051 11.6155 23.9119 11.6283 23.9179L11.666 23.9352L11.7036 23.9487L11.7443 23.9631L11.782 23.9729L11.825 23.9834L11.8694 23.9902L11.9071 23.9955C11.9349 23.9985 11.9628 24 11.9907 24C12.0189 24 12.0471 23.9985 12.0751 23.9955L12.1128 23.9902L12.1572 23.9834L12.2002 23.9729L12.2379 23.9631L12.2786 23.9487L12.3162 23.9352L12.3539 23.9179C12.3667 23.9119 12.3795 23.9058 12.3916 23.899C12.4036 23.8923 12.4149 23.8855 12.427 23.8787L12.4632 23.8561C12.476 23.8477 12.4883 23.8387 12.5001 23.829L12.5302 23.8071C12.5513 23.789 12.5724 23.7709 12.592 23.7514C12.6109 23.7318 12.6297 23.7114 12.647 23.6895C12.6553 23.6798 12.6621 23.67 12.6696 23.6594C12.6772 23.6489 12.6885 23.6353 12.6968 23.6225C12.705 23.6097 12.7118 23.5984 12.7194 23.5863C12.7269 23.5742 12.7337 23.563 12.7397 23.5516C12.7457 23.5403 12.7518 23.526 12.7578 23.5132C12.7638 23.5004 12.7698 23.4884 12.7751 23.4763C12.7804 23.4642 12.7849 23.4507 12.7894 23.4386C12.794 23.4266 12.7992 23.4115 12.8038 23.3972C12.8083 23.3829 12.8098 23.3723 12.8135 23.3595C12.8173 23.3467 12.8211 23.3309 12.8233 23.3166C12.8263 23.3021 12.8286 23.2875 12.8301 23.2729C12.8301 23.2601 12.8346 23.2472 12.8362 23.2344C12.8362 23.2073 12.8362 23.1809 12.8362 23.1538V16.3685L23.4093 12.8044C23.5162 12.7701 23.6153 12.715 23.7008 12.6423C23.7863 12.5696 23.8566 12.4806 23.9075 12.3806C23.9584 12.2805 23.989 12.1714 23.9975 12.0594C24.0061 11.9475 23.9923 11.835 23.9571 11.7284ZM12.8497 2.90177L15.9971 6.0484L12.8497 7.09883V2.90177ZM11.1491 21.099L8.0416 17.9915L11.1491 16.9434V21.099Z" fill="currentColor"/>
                        <path d="M36.336 17L39.332 7.06H41.068L44.064 17H42.65L41.908 14.438H38.492L37.75 17H36.336ZM38.856 13.178H41.544L40.2 8.586L38.856 13.178ZM45.4865 19.1V9.552H46.7465L46.7605 10.742C47.1945 9.86 47.9925 9.384 49.0145 9.384C51.1285 9.384 52.1225 11.176 52.1225 13.276C52.1225 15.376 51.1285 17.168 49.0145 17.168C48.0625 17.168 47.2365 16.734 46.8305 16.006V19.1H45.4865ZM48.7905 15.922C49.9945 15.922 50.7225 14.942 50.7225 13.276C50.7225 11.61 49.9945 10.63 48.7905 10.63C47.5865 10.63 46.8305 11.54 46.8305 13.276C46.8305 15.012 47.5725 15.922 48.7905 15.922ZM57.0871 17.168C54.9871 17.168 53.6571 15.642 53.6571 13.276C53.6571 10.91 54.9871 9.384 57.0451 9.384C58.9771 9.384 60.3911 10.77 60.3911 13.304V13.654H55.0571C55.1551 15.166 55.9111 15.922 57.0871 15.922C57.9971 15.922 58.5851 15.46 58.8371 14.732L60.2651 14.844C59.8451 16.216 58.6971 17.168 57.0871 17.168ZM58.9351 12.576C58.8091 11.26 58.0671 10.63 57.0451 10.63C55.9811 10.63 55.2671 11.302 55.0711 12.576H58.9351ZM61.8556 17L64.5856 13.178L61.9956 9.552H63.5776L65.3976 12.212L67.1756 9.552H68.7856L66.2096 13.206L68.9116 17H67.3296L65.3976 14.144L63.4656 17H61.8556ZM79.3447 17V7.06H85.5607V8.348H80.7167V11.498H85.3087V12.772H80.7167V17H79.3447ZM89.9372 17.168C88.5232 17.168 87.5992 16.146 87.5992 14.368V9.552H88.9432V14.004C88.9432 15.39 89.4192 16.006 90.3712 16.006C91.4492 16.006 92.1072 15.264 92.1072 13.962V9.552H93.4512V17H92.1912L92.1772 15.81C91.7712 16.692 90.9872 17.168 89.9372 17.168ZM99.1017 17.168C97.1417 17.168 95.9657 16.062 95.8537 14.662L97.2397 14.578C97.3797 15.418 97.9957 15.922 99.1017 15.922C100.124 15.922 100.698 15.642 100.698 15.04C100.698 14.452 100.39 14.2 98.8497 13.92C96.7077 13.528 96.0357 12.87 96.0357 11.666C96.0357 10.364 97.0577 9.384 98.8917 9.384C100.796 9.384 101.748 10.518 101.958 11.806L100.572 11.89C100.418 11.148 99.8437 10.63 98.8917 10.63C97.8837 10.63 97.4077 11.078 97.4077 11.652C97.4077 12.352 97.8977 12.576 99.2417 12.814C101.44 13.206 102.07 13.794 102.07 15.04C102.07 16.37 100.824 17.168 99.1017 17.168ZM104.22 17V15.838H107.174V10.714H104.36V9.552H108.518V15.838H111.052V17H104.22ZM107.076 8.46V7.032H108.476V8.46H107.076ZM115.751 17.168C113.679 17.168 112.321 15.656 112.321 13.276C112.321 10.896 113.679 9.384 115.751 9.384C117.809 9.384 119.181 10.896 119.181 13.276C119.181 15.656 117.809 17.168 115.751 17.168ZM115.751 15.922C117.025 15.922 117.767 14.928 117.767 13.276C117.767 11.624 117.025 10.63 115.751 10.63C114.463 10.63 113.735 11.624 113.735 13.276C113.735 14.928 114.463 15.922 115.751 15.922ZM121.261 17V9.552H122.479L122.521 10.896C122.899 9.86 123.767 9.384 124.761 9.384C126.427 9.384 127.225 10.602 127.225 12.198V17H125.881V12.576C125.881 11.246 125.461 10.546 124.425 10.546C123.361 10.546 122.605 11.26 122.605 12.604V17H121.261Z" fill="currentColor"/>
                    </svg>
                </a>
    
                <p class="font-secondary">&copy; 2024 Apex Fusion Reputation System. All Rights Reserved. </p>
                <div class="flex justify-end items-center gap-x-2">
                    <a href="x.com/apexfusion" target='_blank'>
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_4644_773)"/>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M13.4931 10.1621H9.22217L14.286 16.8158L9.5461 22.3974H11.7361L15.321 18.1759L18.5042 22.3586H22.7751L17.5642 15.5116L17.5734 15.5234L22.0601 10.2398H19.8701L16.5382 14.1635L13.4931 10.1621ZM11.5796 11.3274H12.9092L20.4177 21.1933H19.0881L11.5796 11.3274Z" fill="white"/>
                            <defs>
                            <linearGradient id="paint0_linear_4644_773" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#524D4D"/>
                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                            </linearGradient>
                            </defs>
                        </svg>
    
                    </a>
                    <a href="https://discord.com/invite/2nSBGyvjpZ" target='_blank'>
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_4644_776)"/>
                            <path d="M21.554 10.8159C20.5185 10.3314 19.4112 9.9793 18.2537 9.77881C18.1115 10.0358 17.9454 10.3815 17.8309 10.6566C16.6004 10.4715 15.3812 10.4715 14.1732 10.6566C14.0588 10.3815 13.8889 10.0358 13.7455 9.77881C12.5866 9.9793 11.4781 10.3327 10.4426 10.8185C8.35396 13.9747 7.78776 17.0525 8.07086 20.0867C9.45617 21.1212 10.7987 21.7496 12.1186 22.1608C12.4444 21.7123 12.7351 21.2356 12.9855 20.7331C12.5086 20.5519 12.0519 20.3283 11.6203 20.0687C11.7348 19.9839 11.8468 19.8952 11.955 19.8039C14.5872 21.0351 17.4471 21.0351 20.0479 19.8039C20.1574 19.8952 20.2693 19.9839 20.3826 20.0687C19.9497 20.3296 19.4918 20.5532 19.0149 20.7344C19.2653 21.2356 19.5547 21.7136 19.8818 22.1621C21.203 21.7509 22.5467 21.1225 23.932 20.0867C24.2642 16.5693 23.3646 13.5198 21.554 10.8159ZM13.3441 18.2207C12.5539 18.2207 11.9059 17.483 11.9059 16.5848C11.9059 15.6865 12.5401 14.9475 13.3441 14.9475C14.1481 14.9475 14.7961 15.6852 14.7822 16.5848C14.7835 17.483 14.1481 18.2207 13.3441 18.2207ZM18.6588 18.2207C17.8687 18.2207 17.2207 17.483 17.2207 16.5848C17.2207 15.6865 17.8548 14.9475 18.6588 14.9475C19.4628 14.9475 20.1108 15.6852 20.097 16.5848C20.097 17.483 19.4628 18.2207 18.6588 18.2207Z" fill="white"/>
                            <defs>
                            <linearGradient id="paint0_linear_4644_776" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#524D4D"/>
                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                            </linearGradient>
                            </defs>
                        </svg>
                    </a>
                    <a href="https://t.me/apexfusion" target='_blank'>
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_4644_782)"/>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M21.0113 10.0783C21.176 10.009 21.3563 9.98506 21.5335 10.0091C21.7106 10.0331 21.878 10.1041 22.0184 10.2148C22.1587 10.3254 22.2669 10.4717 22.3315 10.6384C22.3961 10.805 22.4149 10.9859 22.3859 11.1623L20.8739 20.3336C20.7273 21.2183 19.7566 21.7256 18.9453 21.285C18.2666 20.9163 17.2586 20.3483 16.3519 19.7556C15.8986 19.459 14.5099 18.509 14.6806 17.833C14.8273 17.255 17.1606 15.083 18.4939 13.7916C19.0173 13.2843 18.7786 12.9916 18.1606 13.4583C16.6259 14.617 14.1619 16.379 13.3473 16.875C12.6286 17.3123 12.2539 17.387 11.8059 17.3123C10.9886 17.1763 10.2306 16.9656 9.61193 16.709C8.77593 16.3623 8.81659 15.213 9.61126 14.8783L21.0113 10.0783Z" fill="white"/>
                            <defs>
                            <linearGradient id="paint0_linear_4644_782" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#524D4D"/>
                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                            </linearGradient>
                            </defs>
                        </svg>
                    </a>
                    <a href="https://www.linkedin.com/company/apexfusioncore" target="_blank">
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_4644_786)"/>
                            <path d="M20.6667 10C21.0203 10 21.3594 10.1405 21.6095 10.3905C21.8595 10.6406 22 10.9797 22 11.3333V20.6667C22 21.0203 21.8595 21.3594 21.6095 21.6095C21.3594 21.8595 21.0203 22 20.6667 22H11.3333C10.9797 22 10.6406 21.8595 10.3905 21.6095C10.1405 21.3594 10 21.0203 10 20.6667V11.3333C10 10.9797 10.1405 10.6406 10.3905 10.3905C10.6406 10.1405 10.9797 10 11.3333 10H20.6667ZM20.3333 20.3333V16.8C20.3333 16.2236 20.1044 15.6708 19.6968 15.2632C19.2892 14.8556 18.7364 14.6267 18.16 14.6267C17.5933 14.6267 16.9333 14.9733 16.6133 15.4933V14.7533H14.7533V20.3333H16.6133V17.0467C16.6133 16.5333 17.0267 16.1133 17.54 16.1133C17.7875 16.1133 18.0249 16.2117 18.2 16.3867C18.375 16.5617 18.4733 16.7991 18.4733 17.0467V20.3333H20.3333ZM12.5867 13.7067C12.8837 13.7067 13.1686 13.5887 13.3786 13.3786C13.5887 13.1686 13.7067 12.8837 13.7067 12.5867C13.7067 11.9667 13.2067 11.46 12.5867 11.46C12.2879 11.46 12.0013 11.5787 11.79 11.79C11.5787 12.0013 11.46 12.2879 11.46 12.5867C11.46 13.2067 11.9667 13.7067 12.5867 13.7067ZM13.5133 20.3333V14.7533H11.6667V20.3333H13.5133Z" fill="white"/>
                            <defs>
                            <linearGradient id="paint0_linear_4644_786" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#524D4D"/>
                            <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                            </linearGradient>
                            </defs>
                        </svg>
                    </a>
    
                    <!-- <a href="#">link</a> -->
                </div>
            </div>
        </footer>
    </div>
    
</template>

<style scoped>
.image-container {
    position: relative;
}

.image-container::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgb(22, 22, 22) 85%);
}

.step-number {
    color: transparent;
    font-weight: 500;
    -webkit-text-stroke: 1px rgba(161, 179, 160, 0.10);
}

.gradient-red {
    position: relative;
}

.gradient-red::after {
    content:'';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(27,27,27,0) 51%, rgba(27,27,27,0) 88%, rgba(252,0,0,0.08) 100%);
}

html {
    scroll-behavior: smooth;
}
</style>
