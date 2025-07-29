<script setup>
const emit = defineEmits(['closeMetamaskBugPopup'])

const closePopup = () => {
    emit('closeMetamaskBugPopup')
}
</script>

<template>
    <transition name="popup-fade" appear>
        <!-- Overlay -->
        <div class="fixed top-0 left-0 w-full h-[100vh] bg-black bg-opacity-60 z-[1000] flex items-center justify-center px-2 sm:px-4">

            <transition name="popup-fade-2" appear>
                <!-- Modal -->
                <div class="border border-[#2F2F2F] rounded-md w-[840px] max-w-[840px] min-h-[520px] bg-[#1B1B1B] p-[32px] overflow-y-scroll" style="max-height: 80vh;position: relative;">    
                    <!-- ---------- Row 1 ----------  -->
                    <div>
                        <div class="text-right">
                            <button @click="closePopup" class="cursor-pointer hover:opacity-80">
                                <svg width="32" height="33" viewBox="0 0 32 33" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="16" cy="16.8311" r="16" fill="#262626"/>
                                    <g clip-path="url(#clip0_3372_8720)">
                                    <path d="M11.0218 23.0538L9.77734 21.8094L14.7551 16.8316L9.77734 11.8538L11.0218 10.6094L15.9996 15.5872L20.9773 10.6094L22.2218 11.8538L17.244 16.8316L22.2218 21.8094L20.9773 23.0538L15.9996 18.076L11.0218 23.0538Z" fill="white"/>
                                    </g>
                                    <defs>
                                    <clipPath id="clip0_3372_8720">
                                    <rect width="20" height="20" fill="white" transform="translate(6 6.83105)"/>
                                    </clipPath>
                                    </defs>
                                </svg>
                            </button>
                        </div>
                        
                        <!-- Row 2 -->
                        <div class="flex justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80" fill="none">
                                <mask id="mask0_3968_72" style="mask-type:luminance" maskUnits="userSpaceOnUse" x="0" y="0" width="80" height="80">
                                    <path d="M79.9991 0.0390015H0.0771484V79.961H79.9991V0.0390015Z" fill="white"/>
                                </mask>
                                <g mask="url(#mask0_3968_72)">
                                    <path d="M67.2786 68.0231L53.7846 64.0051L43.6083 70.0883L36.5085 70.0853L26.3262 64.0051L12.8382 68.0231L8.73535 54.1726L12.8382 38.8006L8.73535 25.8039L12.8382 9.69623L33.9144 22.2881H46.2024L67.2786 9.69623L71.3815 25.8039L67.2786 38.8006L71.3815 54.1726L67.2786 68.0231Z" fill="#FF5C16"/>
                                    <path d="M12.8408 9.69623L33.917 22.297L33.0788 30.9447L12.8408 9.69623Z" fill="#FF5C16"/>
                                    <path d="M26.3291 54.1786L35.6025 61.2427L26.3291 64.0051V54.1786Z" fill="#FF5C16"/>
                                    <path d="M34.8614 42.4995L33.0791 30.9506L21.6705 38.8034L21.6646 38.8006V38.8064L21.6998 46.8898L26.3262 42.4995H26.3292H34.8614Z" fill="#FF5C16"/>
                                    <path d="M67.2783 9.69623L46.2021 22.297L47.0374 30.9447L67.2783 9.69623Z" fill="#FF5C16"/>
                                    <path d="M53.79 54.1786L44.5166 61.2427L53.79 64.0051V54.1786Z" fill="#FF5C16"/>
                                    <path d="M58.4527 38.8064V38.8006L58.4497 38.8034L47.0411 30.9506L45.2588 42.4995H53.791L58.4204 46.8898L58.4527 38.8064Z" fill="#FF5C16"/>
                                    <path d="M26.3262 64.0048L12.8382 68.023L8.73535 54.1783H26.3262V64.0048Z" fill="#E34807"/>
                                    <path d="M34.8588 42.4966L37.4353 59.1922L33.8647 49.9093L21.6943 46.8899L26.3237 42.4966H34.8559H34.8588Z" fill="#E34807"/>
                                    <path d="M53.7905 64.0048L67.2785 68.023L71.3814 54.1783H53.7905V64.0048Z" fill="#E34807"/>
                                    <path d="M45.2571 42.4966L42.6807 59.1922L46.2512 49.9093L58.4216 46.8899L53.7893 42.4966H45.2571Z" fill="#E34807"/>
                                    <path d="M8.73535 54.1724L12.8382 38.8004H21.6616L21.6939 46.8867L33.8644 49.9062L37.4349 59.1891L35.5997 61.2336L26.3263 54.1695H8.73535V54.1724Z" fill="#FF8D5D"/>
                                    <path d="M71.3803 54.1724L67.2773 38.8004H58.454L58.4216 46.8867L46.2512 49.9062L42.6807 59.1891L44.516 61.2336L53.7893 54.1695H71.3803V54.1724Z" fill="#FF8D5D"/>
                                    <path d="M46.2025 22.2881H40.0585H33.9144L33.0791 30.9359L37.4349 59.1805H42.6819L47.0407 30.9359L46.2025 22.2881Z" fill="#FF8D5D"/>
                                    <path d="M12.8382 9.69623L8.73535 25.8039L12.8382 38.8006H21.6616L33.0762 30.9447L12.8382 9.69623Z" fill="#661800"/>
                                    <path d="M32.3087 45.8498H28.3116L26.1353 47.9829L33.8675 49.9004L32.3087 45.8469V45.8498Z" fill="#661800"/>
                                    <path d="M67.2785 9.69623L71.3814 25.8039L67.2785 38.8006H58.4551L47.0405 30.9447L67.2785 9.69623Z" fill="#661800"/>
                                    <path d="M47.8142 45.8498H51.8171L53.9936 47.9859L46.2524 49.9063L47.8142 45.8469V45.8498Z" fill="#661800"/>
                                    <path d="M43.6054 64.5783L44.5171 61.2398L42.6819 59.1953H37.4319L35.5967 61.2398L36.5084 64.5783" fill="#661800"/>
                                    <path d="M43.6052 64.5781V70.0911H36.5083V64.5781H43.6052Z" fill="#C0C4CD"/>
                                    <path d="M26.3291 63.9993L36.5142 70.0884V64.5754L35.6025 61.2369L26.3291 63.9993Z" fill="#E7EBF6"/>
                                    <path d="M53.7906 63.9993L43.6055 70.0884V64.5754L44.5172 61.2369L53.7906 63.9993Z" fill="#E7EBF6"/>
                                </g>
                            </svg>
                        </div>
                        
                        <h3>Possible MetaMask Mobile Login Issue</h3>

                        <div class="box box-info my-[20px]">
                            <h4>️⚠️ Problem</h4>
                            <p>
                                If you're logging in with MetaMask on mobile, you might not be redirected after signing in. The action goes through, but no confirmation appears.
                            </p>
                        </div>

                        <div class="box box-solution my-[20px]">
                            <h4>✅ How to fix it</h4>
                            <p class="extra-heading">Use MetaMask Browser</p>
                            <ol style="list-style-type: decimal; padding-left: 1.5em;">
                                <li>Open MetaMask app.</li>
                                <li>Tap the 4th icon (the browser).</li>
                                <li>Navigate to the Reputation System.</li>
                                <li>Tap Connect → Sign In.</li>
                            </ol>
                        </div>
                    </div>
                    

                    <!-- ---------- Row 3  ----------  -->
                    <div class="flex flex-col sm:flex-row items-center justify-start gap-2 mt-[20px] sm:mt-0">
                        <button
                            @click="closePopup"
                            class="w-full p-3 py-3 px-5 text-center rounded-[8px] bg-[#EE4946] hover:bg-opacity-80 transition-colors duration-200"
                            >
                            Got it!
                        </button>
                    </div>

                    <!-- Custom blur -->
                    <div class="hidden sm:block w-[574px] h-[574px] custom-blur"></div>
                </div>
            </transition>
        </div>
    </transition>
</template>

<style scoped>
/* box */
.box {
    padding: 16px;
    border-radius: 8px;
}

.box h4 {
    font-size: 16px;
    font-style: normal;
    font-weight: 700;
    line-height: 24px; /* 150% */
}

.box h4, .box p {
    margin-bottom: 12px;

}

.box p.extra-heading {
    font-weight: 600;
    line-height: 24px; /* 171.429% */
}

.box p, .box ol {
    font-size: 14px;
    font-style: normal;
    font-weight: 400;
    line-height: 18px; /* 128.571% */
}

.box.box-info {
    background-color: rgba(245, 132, 31, 0.20);
}
.box.box-solution {
    background-color: rgba(133, 133, 133, 0.20);
}

.custom-blur {
    border-radius: 574px;
    opacity: 0.8;
    filter: blur(23px);
    position: absolute;
    bottom: -287px;
    right: -287px;
    z-index: 0;
}

.popup-fade-enter-active, .popup-fade-leave-active {
    transition: opacity 0.6s;
}
.popup-fade-enter-from, .popup-fade-leave-to {
    opacity: 0;
}
.popup-fade-enter-to, .popup-fade-leave-from {
    opacity: 1;
}

.popup-fade-2-enter-active, .popup-fade-2-leave-active {
    transition: opacity 0.4s;
}
.popup-fade-2-enter-from, .popup-fade-2-leave-to {
    opacity: 0;
}
.popup-fade-2-enter-to, .popup-fade-2-leave-from {
    transition-delay: 0.3s;
    opacity: 1;
}

</style>