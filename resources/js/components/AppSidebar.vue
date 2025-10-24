<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type SidebarSection } from '@/types';
import { Link } from '@inertiajs/vue3';
import { 
    BookOpen, 
    Folder, 
    LayoutGrid, 
    Truck, 
    Users, 
    Tag, 
    Building2, 
    Plus,
    Settings,
    FileText,
    UserCheck,
    Newspaper,
    Images,
    ShoppingCart,
    Receipt,
    DollarSign
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import { useRole } from '@/composables/useRole';
import { computed } from 'vue';

const { canAccessOrders, canViewOrders, canAccessInvoices, canAccessMasterData, canAccessContent, isDeveloper } = useRole();

const sidebarSections = computed((): SidebarSection[] => {
    const sections: SidebarSection[] = [
        {
            title: 'Dashboard',
            items: [
                {
                    title: 'Overview',
                    href: '/dashboard',
                    icon: LayoutGrid,
                },
            ],
        },
    ];

    // Add Orders section if user has access (developer, superadmin, operator, finance)
    if (canViewOrders()) {
        const orderItems = [
            {
                title: 'All Orders',
                href: '/orders',
                icon: ShoppingCart,
            }
        ];
        
        // Add Create New button only for users who can manage orders
        if (canAccessOrders()) {
            orderItems.push({
                title: 'Create New',
                href: '/orders/create',
                icon: Plus,
            });
        }
        
        sections.push({
            title: 'Orders',
            items: orderItems,
        });
    }

    // Add Invoice section if user has access (finance, developer)
    if (canAccessInvoices()) {
        sections.push({
            title: 'Invoice',
            items: [
                {
                    title: 'All Invoices',
                    href: '/invoices',
                    icon: Receipt,
                },
                {
                    title: 'Create New',
                    href: '/invoices/create-step1',
                    icon: Plus,
                }
            ],
        });
    }

    // Add Master Data section if user has access (developer, superadmin, operator, finance)
    if (canAccessMasterData()) {
        sections.push({
            title: 'Master Data',
            items: [
                {
                    title: 'Vendors',
                    href: '/vendors',
                    icon: Users,
                },
                {
                    title: 'Consignees',
                    href: '/consignees',
                    icon: Building2,
                },
                {
                    title: 'Customers',
                    href: '/customers',
                    icon: Users,
                },
                {
                    title: 'Fleet Types',
                    href: '/fleet-types',
                    icon: Truck,
                },
                {
                    title: 'Drivers',
                    href: '/drivers',
                    icon: UserCheck,
                },
                {
                    title: 'Fleets',
                    href: '/fleets',
                    icon: Truck,
                },
                {
                    title: 'Industry Sectors',
                    href: '/industry-sectors',
                    icon: Building2,
                },
                {
                    title: 'Price Lists',
                    href: '/price-lists',
                    icon: DollarSign,
                },
            ],
        });

    }


    // Add Terminology section (accessible to all authenticated users)
    if (canAccessContent()) {
        sections.push({
            title: 'Terminology',
            items: [
                {
                    title: 'Dictionary',
                    href: '/terminology',
                    icon: BookOpen,
                }
            ],
        });
    }

    // Add Gallery section (accessible to all authenticated users)
    if (canAccessContent()) {
        sections.push({
            title: 'Gallery',
            items: [
                {
                    title: 'Experiences',
                    href: '/experiences',
                    icon: Images,
                },
                {
                    title: 'News & Articles',
                    href: '/news',
                    icon: Newspaper,
                },
            ],
        });
    }

    return sections;
});

</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="backdrop-blur-sm bg-gradient-to-b from-slate-50/80 to-white/70 border-r border-slate-200/60">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="rounded-lg border border-slate-200/70 bg-white/70 hover:bg-white hover:border-slate-300 shadow-sm transition-all">
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :sections="sidebarSections" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
