<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Mail, Lock, Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const togglePasswordVisibility = () => {
    showPassword.value = !showPassword.value;
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />
    
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-orange-50 dark:from-slate-900 dark:via-slate-800 dark:to-orange-900/20 flex items-center justify-center p-4 relative overflow-hidden">
        <!-- Animated background decorative elements -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute -top-40 -right-40 w-80 h-80 bg-gradient-to-br from-blue-400/20 to-orange-400/20 rounded-full blur-3xl animate-float"></div>
            <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-gradient-to-tr from-orange-400/20 to-blue-600/20 rounded-full blur-3xl animate-float-delayed"></div>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-gradient-to-r from-blue-400/10 to-orange-400/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
        </div>

        <!-- Main login card with entrance animation -->
        <div class="relative w-full max-w-md animate-in fade-in-0 slide-in-from-bottom-4 duration-700">
            <!-- Glass morphism card -->
            <div class="backdrop-blur-xl bg-white/80 dark:bg-slate-800/80 border border-white/20 dark:border-slate-700/50 rounded-2xl shadow-2xl p-8 space-y-8 hover:shadow-3xl transition-all duration-300">
                <!-- Header -->
                <div class="text-center space-y-6 animate-in fade-in-0 slide-in-from-top-4 duration-700 delay-200">
                    <!-- Company Logo -->
                    <div class="flex justify-center">
                        <div class="relative">
                            <img 
                                src="/assets/images/logo/logo.png" 
                                alt="TMS (Transportation Management System)" 
                                class="h-16 w-auto max-w-xs object-contain filter drop-shadow-lg hover:drop-shadow-xl transition-all duration-300 hover:scale-105"
                            />
                        </div>
                    </div>
                    
                    <!-- Welcome Message -->
                    <div class="space-y-2">
                        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Welcome back</h1>
                        <p class="text-slate-600 dark:text-slate-400">Sign in to your TMS (Transportation Management System) account</p>
                    </div>
                </div>

                <!-- Status message -->
                <div v-if="status" class="p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl">
                    <p class="text-sm font-medium text-green-800 dark:text-green-200 text-center">{{ status }}</p>
                </div>

                <!-- Login form -->
                <form @submit.prevent="submit" class="space-y-6 animate-in fade-in-0 slide-in-from-bottom-4 duration-700 delay-300">
                    <!-- Email field -->
                    <div class="space-y-2 group">
                        <Label for="email" class="text-sm font-medium text-slate-700 dark:text-slate-300 group-focus-within:text-blue-600 dark:group-focus-within:text-blue-400 transition-colors duration-200">Email address</Label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none group-focus-within:text-blue-500 transition-colors duration-200">
                                <Mail class="h-5 w-5 text-slate-400 group-focus-within:text-blue-500 transition-colors duration-200" />
                            </div>
                            <Input
                                id="email"
                                type="email"
                                required
                                autofocus
                                :tabindex="1"
                                autocomplete="email"
                                v-model="form.email"
                                placeholder="Enter your email"
                                class="pl-10 h-12 bg-white/50 dark:bg-slate-700/50 border-slate-200 dark:border-slate-600 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl transition-all duration-200 hover:border-slate-300 dark:hover:border-slate-500"
                            />
                        </div>
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password field -->
                    <div class="space-y-2 group">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-sm font-medium text-slate-700 dark:text-slate-300 group-focus-within:text-blue-600 dark:group-focus-within:text-blue-400 transition-colors duration-200">Password</Label>
                            <TextLink 
                                v-if="canResetPassword" 
                                :href="route('password.request')" 
                                class="text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition-colors duration-200 hover:underline" 
                                :tabindex="5"
                            >
                                Forgot password?
                            </TextLink>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none group-focus-within:text-blue-500 transition-colors duration-200">
                                <Lock class="h-5 w-5 text-slate-400 group-focus-within:text-blue-500 transition-colors duration-200" />
                            </div>
                            <Input
                                :id="'password'"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                :tabindex="2"
                                autocomplete="current-password"
                                v-model="form.password"
                                placeholder="Enter your password"
                                class="pl-10 pr-10 h-12 bg-white/50 dark:bg-slate-700/50 border-slate-200 dark:border-slate-600 focus:border-blue-500 focus:ring-blue-500/20 rounded-xl transition-all duration-200 hover:border-slate-300 dark:hover:border-slate-500"
                            />
                            <button
                                type="button"
                                @click="togglePasswordVisibility"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors duration-200 hover:scale-110 transform"
                            >
                                <Eye v-if="!showPassword" class="h-5 w-5" />
                                <EyeOff v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <!-- Remember me -->
                    <div class="flex items-center justify-between animate-in fade-in-0 slide-in-from-bottom-4 duration-700 delay-500">
                        <Label for="remember" class="flex items-center space-x-3 cursor-pointer group">
                            <Checkbox 
                                id="remember" 
                                v-model="form.remember" 
                                :tabindex="3"
                                class="border-slate-300 dark:border-slate-600 data-[state=checked]:bg-blue-600 data-[state=checked]:border-blue-600 transition-all duration-200 group-hover:border-blue-400"
                            />
                            <span class="text-sm text-slate-700 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors duration-200">Remember me</span>
                        </Label>
                    </div>

                    <!-- Submit button -->
                    <Button 
                        type="submit" 
                        class="w-full h-12 bg-gradient-to-r from-blue-600 to-orange-500 hover:from-blue-700 hover:to-orange-600 text-white font-medium rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-200 disabled:opacity-50 disabled:transform-none animate-in fade-in-0 slide-in-from-bottom-4 duration-700 delay-600 group relative overflow-hidden" 
                        :tabindex="4" 
                        :disabled="form.processing"
                    >
                        <div v-if="!form.processing" class="shimmer absolute inset-0"></div>
                        <LoaderCircle v-if="form.processing" class="h-5 w-5 animate-spin mr-2 relative z-10" />
                        <span class="group-hover:scale-105 transition-transform duration-200 relative z-10">
                            {{ form.processing ? 'Signing in...' : 'Sign in' }}
                        </span>
                    </Button>
                </form>

                <!-- Footer -->
                <div class="text-center animate-in fade-in-0 slide-in-from-bottom-4 duration-700 delay-700 space-y-2">
                    <div class="flex items-center justify-center space-x-2">
                        <img 
                            src="/assets/images/logo/logo-square.png" 
                            alt="Arkadaya" 
                            class="h-4 w-4 object-contain"
                        />
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">TMS (Transportation Management System)</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Secure login powered by modern authentication
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
