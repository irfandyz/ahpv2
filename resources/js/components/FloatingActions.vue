<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowUp, RefreshCcw, Plus } from 'lucide-vue-next'

interface Props {
    createUrl?: string
}

const props = withDefaults(defineProps<Props>(), {
    createUrl: ''
})

const isVisible = ref(false)

const onScroll = () => {
    isVisible.value = window.scrollY > 200
}

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const refreshPage = () => {
    router.reload()
}

onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true })
    onScroll()
})

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll)
})
</script>

<template>
    <div
        class="fixed bottom-6 right-6 z-40"
        aria-hidden="true"
    >
        <div
            class="relative"
        >
            <!-- Action container -->
            <div
                class="group flex items-center gap-3 rounded-full border border-slate-200/70 bg-white/80 backdrop-blur-md shadow-xl shadow-slate-900/5 hover:bg-white transition-colors px-3 py-2"
            >
                <!-- Scroll to top -->
                <button
                    v-show="isVisible"
                    @click="scrollToTop"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200/80 bg-white/80 text-slate-600 hover:text-slate-800 hover:bg-white hover:border-slate-300 transition-all shadow-sm hover:shadow"
                    title="Scroll to top"
                >
                    <ArrowUp class="h-5 w-5" />
                </button>

                <!-- Refresh -->
                <button
                    @click="refreshPage"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-slate-200/80 bg-white/80 text-slate-600 hover:text-slate-800 hover:bg-white hover:border-slate-300 transition-all shadow-sm hover:shadow"
                    title="Refresh"
                >
                    <RefreshCcw class="h-5 w-5" />
                </button>

                <!-- Add -->
                <a
                    v-if="props.createUrl"
                    :href="props.createUrl"
                    class="inline-flex h-11 items-center gap-2 rounded-full border border-slate-900 bg-slate-900 text-white px-4 pr-5 hover:bg-slate-800 hover:border-slate-800 transition-all shadow-sm hover:shadow"
                    title="Add"
                >
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-white/10">
                        <Plus class="h-4 w-4" />
                    </span>
                    <span class="text-sm font-medium">Add</span>
                </a>
            </div>
        </div>
    </div>
    
</template>

<style scoped>
</style>


