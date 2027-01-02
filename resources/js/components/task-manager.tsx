import { useState } from 'react';
import {
    QueryClient,
    QueryClientProvider,
} from '@tanstack/react-query';
import { Project} from "@/types";
import {TaskList} from "@/components/task-list";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
    SelectGroup,
    SelectLabel,
    SelectSeparator,
} from '@/components/ui/select';
import ProjectCombobox from "./project-combobox";

type TaskManagerProps = {
    projects: Project[];
}

export default function TaskManager({ projects: initialProjects }: TaskManagerProps) {
    const [queryClient] = useState(() => new QueryClient());
    const [projects, setProjects] = useState(initialProjects);
    const [projectId, setProjectId] = useState<number | null>(null);

    function handleProjectCreated(project: Project) {
        setProjects((previous) => {
            if (previous.some((item) => item.id === project.id)) {
                return previous;
            }

            return [...previous, project].sort((a, b) =>
                a.name.localeCompare(b.name),
            );
        });
    }

    return (
        <QueryClientProvider client={queryClient}>
            <div className="mx-auto max-w-3xl space-y-6 p-6 w-full">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-bold">Tasks</h1>

                    <ProjectCombobox
                        projects={projects}
                        value={projectId}
                        onValueChange={setProjectId}
                        onCreate={handleProjectCreated}
                    />
                </div>

                <TaskList
                    key={projectId ?? 'unassigned'}
                    projectId={projectId}
                />
            </div>
        </QueryClientProvider>
    );
}
