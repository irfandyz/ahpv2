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
     * Check if user can access orders (developer, superadmin, operator)
     */
    const canAccessOrders = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
    };

    /**
     * Check if user can view orders (developer, superadmin, operator, finance)
     */
    const canViewOrders = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator', 'finance']);
    };

    /**
     * Check if user can manage orders (developer, superadmin, operator)
     */
    const canManageOrders = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
    };

    /**
     * Check if user can access invoices (finance, developer)
     */
    const canAccessInvoices = (): boolean => {
        return hasAnyRole(['finance', 'developer']);
    };

    /**
     * Check if user can access master data (developer, superadmin, operator, finance)
     */
    const canAccessMasterData = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator', 'finance']);
    };

    /**
     * Check if user can perform CRUD operations on master data (developer, superadmin, operator)
     */
    const canManageMasterData = (): boolean => {
        return hasAnyRole(['developer', 'superadmin', 'operator']);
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

      /**
     * Check if user can access price lists (all authenticated users)
     */
    const canAccessPriceLists = (): boolean => {
        return !!user.value; // All authenticated users can access
    };

    /**
     * Check if user can view price lists (all authenticated users)
     */
    const canViewPriceLists = (): boolean => {
        return !!user.value; // All authenticated users can view
    };

    /**
     * Check if user can manage price lists (all authenticated users)
     */
    const canManagePriceLists = (): boolean => {
        return !!user.value; // All authenticated users can manage
    };

    return {
        user,
        hasRole,
        hasAnyRole,
        isDeveloper,
        isSuperAdmin,
        canAccessOrders,
        canViewOrders,
        canManageOrders,
        canAccessInvoices,
        canAccessMasterData,
        canManageMasterData,
        canAccessContent,
        canManageContent,
        canAccessPriceLists,
        canViewPriceLists,
        canManagePriceLists,
    };
}
