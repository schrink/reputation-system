// old logic for page loader, now inside a global vue component

/* import { router } from "@inertiajs/vue3";


function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms < 0 ? 0 : ms));
}

(function () {
    // creating loader 
    const el = document.createElement('div')
    el.classList.add('w-full', 'h-full','flex','items-center','justify-center','absolute','inset-0')
    el.style = "z-index:1000000000000;background:rgba(0,0,0,0.5)"
    el.setAttribute('id','loading-element-added')
    el.innerHTML = "<h1 class='text-xl font-bold'>Loading...</h1>"

    let timerRef;
    let timePassed = 0;
    const ms_before_showing_loader = 400 // "grace period" where we will not show the user a loading screen as there is no need
    const ms_minimum_time_to_show_loader  = 400
    
    const startTimer = () =>{
        return setInterval(function(){
            // console.log(timePassed)
            timePassed+= 50
            
            if(timePassed >= ms_before_showing_loader && !document.querySelector('#loading-element-added')){
                document.querySelector('body').appendChild(el)
            }
        },50)
    }
    
    const stopTimer = () => {
        clearInterval(timerRef)
        timerRef = undefined
        timePassed = 0
    }
    
    // when user starts re-navigating to another screen
    router.on('start',()=> {
        if(!timerRef) timerRef = startTimer()
        })
    
    // when navigating to another screen ends
    router.on('finish',async ()=> {
        if(timePassed >= ms_before_showing_loader){ // if the loader was shown
            const ms_time_loader_was_shown = timePassed - ms_before_showing_loader;

            if(ms_time_loader_was_shown  <  ms_minimum_time_to_show_loader){ // if the loader was shown for less than the minimum duration...
                await sleep(ms_minimum_time_to_show_loader - ms_time_loader_was_shown)
            }
        }
        if(el) el.remove()
        if(timerRef) stopTimer()
    })
}()) */