import { dashboard } from '@/routes';
import { Head } from '@inertiajs/react';
import TaskManager from "@/components/task-manager";

type Project = {
    id: number;
    name: string;
};

export default function Dashboard({ projects}: { projects: Project[] }) {
    return (
        <>
            <Head title="Task Manager" />
            <TaskManager projects={projects} />
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Task Manager',
            href: dashboard(),
        },
    ],
};
