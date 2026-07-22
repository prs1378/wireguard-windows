import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export type WorkspaceRole = 'owner' | 'admin' | 'member';

export interface Workspace {
    id: number;
    name: string;
    slug: string;
    logo?: string | null;
    /** Current user's role inside this workspace. */
    role?: WorkspaceRole;
    /** Current user's job title inside this workspace. */
    job_title?: string | null;
}

export interface Coworker {
    id: number;
    name: string;
    avatar_color?: string;
    initials?: string;
    job_title?: string | null;
    status_message?: string | null;
    online?: boolean;
}

export interface WorkspaceMember {
    id: number;
    user_id?: number;
    name: string;
    avatar_color?: string;
    initials?: string;
    job_title?: string | null;
    role?: WorkspaceRole;
    online?: boolean;
    is_self?: boolean;
}

export interface ActiveInvitation {
    url: string;
    expires_at: string;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    currentWorkspace?: Workspace | null;
    workspaces?: Workspace[];
    coworkers?: Coworker[];
    unreadChats?: number;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email?: string;
    mobile?: string;
    avatar?: string | null;
    avatar_color?: string;
    initials?: string;
    email_verified_at?: string | null;
    created_at?: string;
    updated_at?: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
