import {
    BarChart3,
    CheckSquare,
    FileText,
    Folder,
    FolderOpen,
    LayoutDashboard,
    Mail,
    MessageCircle,
    Monitor,
    Users,
    type LucideIcon,
} from 'lucide-vue-next';

export interface TaskworkNavItem {
    title: string;
    routeName: string;
    icon: LucideIcon;
    /** Pushed to the inline-end side of the horizontal nav. */
    secondary?: boolean;
}

/** Main navigation items, in display order (RTL: first item is at the inline start). */
export const NAV_ITEMS: TaskworkNavItem[] = [
    { title: 'داشبورد', routeName: 'dashboard', icon: LayoutDashboard },
    { title: 'گفتگو', routeName: 'chat.index', icon: MessageCircle },
    { title: 'پروژه‌ها', routeName: 'projects.index', icon: Folder },
    { title: 'وظایف', routeName: 'tasks.index', icon: CheckSquare },
    { title: 'نامه‌ها', routeName: 'letters.index', icon: Mail },
    { title: 'پرونده مشتریان', routeName: 'customers.index', icon: FolderOpen },
    { title: 'یادداشت‌های من', routeName: 'notes.index', icon: FileText },
    { title: 'مدیریت میزکار', routeName: 'workspace.settings', icon: Users, secondary: true },
    { title: 'گزارش‌گیری', routeName: 'reports.index', icon: BarChart3, secondary: true },
    { title: 'مانیتورینگ', routeName: 'monitoring.index', icon: Monitor, secondary: true },
];

/** Mobile bottom-nav subset (design mock lines 1012-1021). */
export const MOBILE_NAV_ITEMS: TaskworkNavItem[] = NAV_ITEMS.slice(0, 4);
