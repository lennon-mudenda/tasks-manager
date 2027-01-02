export type Task = {
    id: number;
    name: string;
    priority: number;
    project_id: number | null;
    created_at: string;
    updated_at: string;
};

export type Project = {
    id: number;
    name: string;
};

export type TaskPage = {
    data: Task[];
    current_page: number;
    next_page_url: string | null;
};

export type TaskAction = {
    method: 'post' | 'patch' | 'delete';
    url: string;
    data?: Record<string, unknown>;
};
