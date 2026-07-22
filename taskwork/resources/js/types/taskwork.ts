export interface UserBrief {
    id: number;
    name: string;
    initials: string;
    avatar_color: string | null;
}

export interface TaskRowData {
    id: number;
    title: string;
    description?: string | null;
    has_description: boolean;
    weight: number;
    priority: 'normal' | 'urgent' | 'very_urgent';
    project_id: number | null;
    board_column_id: number | null;
    creator_id: number;
    is_completed: boolean;
    is_delayed: boolean;
    days_delay: number;
    is_recurring: boolean;
    start_date_jalali: string | null;
    due_date_jalali: string | null;
    due_is_today: boolean;
    reminder_at_jalali: string | null;
    reminder_time: string | null;
    reminder_is_today: boolean;
    completed_at_relative: string | null;
    start_date: string | null;
    due_date: string | null;
    reminder_at: string | null;
    project?: { id: number; name: string; color: string } | null;
    assignees?: UserBrief[];
    checklist_total?: number;
    checklist_done?: number;
    comments_count?: number;
    attachments_count?: number;
    last_comment?: { body: string; author: string | null } | null;
    labels?: { id: number; title: string; color: string }[];
    completed_day_label?: string | null;
}

export interface ChecklistItemData {
    id: number;
    title: string;
    is_done: boolean;
    position: number;
}

export interface TaskCommentData {
    id: number;
    body: string;
    reply_to_id: number | null;
    created_at_relative: string | null;
    user: UserBrief | null;
}

export interface AttachmentData {
    id: number;
    original_name: string;
    mime: string;
    size: number;
    url: string;
}

export interface TaskDetailData extends TaskRowData {
    creator?: { id: number; name: string };
    completed_by?: string | null;
    checklist?: ChecklistItemData[];
    comments?: TaskCommentData[];
    attachments?: AttachmentData[];
    completers?: { id: number; name: string }[];
    can?: { update?: boolean; delete?: boolean; complete?: boolean };
}

export interface ProjectOption {
    id: number;
    name: string;
    color: string;
    default_column_id?: number | null;
}

export interface ProjectData {
    id: number;
    name: string;
    color: string;
    avatar_text: string;
    description: string | null;
    is_archived: boolean;
    tasks_total?: number;
    tasks_done?: number;
    last_done_relative?: string | null;
    members?: {
        id: number;
        user_id: number;
        role: 'manager' | 'member';
        name: string | null;
        initials: string | null;
        avatar_color: string | null;
    }[];
    board_columns?: {
        id: number;
        title: string;
        color: string;
        position: number;
        is_default: boolean;
    }[];
}
