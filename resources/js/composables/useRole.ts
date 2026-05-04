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
     * Check if user can access orders (developer, operator, manager_operation)
     */
    const canAccessOrders = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'manager_operation']);
    };

    /**
     * Check if user can view orders (developer, operator, finance, sales, manager_operation)
     */
    const canViewOrders = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'finance', 'sales', 'manager_operation']);
    };

    /**
     * Check if user can manage orders (developer, operator, manager_operation)
     */
    const canManageOrders = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'manager_operation']);
    };

    /**
     * Check if user can access invoices (finance, developer)
     */
    const canAccessInvoices = (): boolean => {
        return hasAnyRole(['finance', 'developer']);
    };

    /**
     * Check if user can access master data (developer, operator, finance, sales, manager_operation)
     */
    const canAccessMasterData = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'finance', 'sales', 'manager_operation']);
    };

    /**
     * Check if user can perform CRUD operations on master data (developer, operator, sales, manager_operation)
     */
    const canManageMasterData = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'sales', 'manager_operation']);
    };


    /**
     * Check if user can access content (Dictionary, Experience, News & Articles) - all authenticated users
     */
    const canAccessContent = (): boolean => {
        return !!user.value; // All authenticated users can view content
    };

    /**
     * Check if user can manage content (Dictionary, Experience, News & Articles) - developer, manager_operation
     */
    const canManageContent = (): boolean => {
        return hasAnyRole(['developer', 'manager_operation']);
    };

      /**
     * Check if user can access price lists (all authenticated users)
     */
    const canAccessPriceLists = (): boolean => {
        return !!user.value; // All authenticated users can access
    };

    /**
     * Check if user can view price lists (developer, operator, finance, sales, manager_operation)
     */
    const canViewPriceLists = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'finance', 'sales', 'manager_operation']);
    };

    /**
     * Check if user can manage price lists (developer, operator, sales, manager_operation)
     */
    const canManagePriceLists = (): boolean => {
        return hasAnyRole(['developer', 'operator', 'sales', 'manager_operation']);
    };

    /**
     * Check if user can access vendor order credits (finance, developer)
     */
    const canAccessVendorOrderCredits = (): boolean => {
        return hasAnyRole(['finance', 'developer']);
    };

    /**
     * Check if user can access vendor order credits in finance section (finance, developer)
     */
    const canAccessVendorOrderCreditsFinance = (): boolean => {
        return hasAnyRole(['finance', 'developer']);
    };

    /**
     * Check if user can access overhead management (finance, developer)
     */
    const canAccessOverheads = (): boolean => {
        return hasAnyRole(['finance', 'developer']);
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
        canAccessVendorOrderCredits,
        canAccessVendorOrderCreditsFinance,
        canAccessOverheads,
    };
}
