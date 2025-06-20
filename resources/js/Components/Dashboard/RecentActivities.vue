                <span class="text-white col-span-12 md:col-span-3 pr-3">
                    <div class="flex items-center"  :style="{color: getCategoryColors(recentAction.preferredRole).color}">
                        <Avatar :category-id="recentAction.preferredRole" :score="recentAction.totalScore" :size="30" class="mr-3 hidden md:block"/>
                        <Link class="break-all pr-3 leading-none underline sm:no-underline hover:underline" :href="`/profile/${recentAction.userAfns}`">{{ recentAction.userAfns }}{{ recentAction.userAfns.includes('-unreg') ? '' : '.apex' }}</Link>
                    </div>
                </span>
                <span class="col-span-12 md:col-span-5 flex items-center pr-3"> 