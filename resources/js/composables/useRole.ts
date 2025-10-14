import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { User } from '@/types';

export function useRole() {
    const page = usePage();
    const user = computed(() => page.props.auth.user as User | null);

    /**
     * Check if user has specific role
     */
    const hasRole = (role: string): boolean => {
        return user.value?.role === role;
    };

    /**
     * Check if user has any of the given roles
     */
    const hasAnyRole = (roles: string[]): boolean => {
        return user.value ? roles.includes(user.value.role) : false;
    };

    /**
     * Check if user is developer (full access)
     */
    const isDeveloper = (): boolean => {
        return hasRole('developer');
    };

    /**
     * Check if user is superadmin
     */
    const isSuperAdmin = (): boolean => {
        return hasRole('superadmin');
    };

    /**
     * Check if user can access expeditions (developer, superadmin, operator)
     */
    const canAccessExpeditions = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
    };

    /**
     * Check if user can access master data (developer, superadmin, operator)
     */
    const canAccessMasterData = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
    };

    /**
     * Check if user can perform CRUD operations on master data (developer, superadmin, operator)
     */
    const canManageMasterData = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
    };

    /**
     * Check if user can access analytics (developer, superadmin, operator, finance)
     */
    const canAccessAnalytics = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator', 'finance']);
    };

    /**
     * Check if user can access content (Dictionary, Experience, News & Articles) - all authenticated users
     */
    const canAccessContent = (): boolean => {
        return !!user.value; // All authenticated users can view content
    };

    /**
     * Check if user can manage content (Dictionary, Experience, News & Articles) - only superadmin
     */
    const canManageContent = (): boolean => {
        return hasRole('superadmin');
    };

    const canAccessFinance = (): boolean => {
        return hasAnyRole(['developer', 'finance']);
    };

    return {
        user,
        hasRole,
        hasAnyRole,
        isDeveloper,
        isSuperAdmin,
        canAccessExpeditions,
        canAccessMasterData,
        canManageMasterData,
        canAccessAnalytics,
        canAccessContent,
        canManageContent,
        canAccessFinance,
    };
}
