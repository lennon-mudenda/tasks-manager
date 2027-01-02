import { useState } from 'react';
import axios from 'axios';
import { useMutation } from '@tanstack/react-query';

import {
    Check,
    ChevronsUpDown,
    Plus,
    Loader2,
} from 'lucide-react';

import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';

import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

import {
    Command,
    CommandInput,
    CommandList,
    CommandGroup,
    CommandItem,
    CommandSeparator,
} from '@/components/ui/command';

type Project = {
    id: number;
    name: string;
};

type Props = {
    projects: Project[];
    value: number | null;
    onValueChange: (id: number | null) => void;
    onCreate: (project: Project) => void;
};

export default function ProjectCombobox({ projects, value, onValueChange, onCreate }: Props) {
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');

    const searchTerm = search.trim().toLowerCase();

    const filteredProjects = projects.filter((project) =>
        project.name.toLowerCase().includes(searchTerm),
    );

    const projectExists = projects.some(
        (project) => project.name.toLowerCase() === searchTerm,
    );

    const selectedProject = projects.find(
        (project) => project.id === value,
    );

    const createProject = useMutation({
        mutationFn: async (name: string) => {
            const response = await axios.post<Project>(
                '/projects',
                { name },
                {
                    headers: {
                        Accept: 'application/json',
                    },
                },
            );

            return response.data;
        },

        onSuccess: (project) => {
            onCreate(project);
            onValueChange(project.id);
            setOpen(false);
            setSearch('');
        },
    });

    function selectProject(id: number | null) {
        onValueChange(id);
        setOpen(false);
        setSearch('');
    }

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    role="combobox"
                    aria-expanded={open}
                    className="w-[250px] justify-between"
                >
                    <span className="truncate">
                        {selectedProject?.name ?? 'No project'}
                    </span>

                    <ChevronsUpDown className="opacity-50" />
                </Button>
            </PopoverTrigger>

            <PopoverContent
                className="w-[250px] p-0"
                align="end"
            >
                <Command shouldFilter={false}>
                    <CommandInput
                        placeholder="Search or create project..."
                        value={search}
                        onValueChange={setSearch}
                        disabled={createProject.isPending}
                    />

                    <CommandList>
                        {!searchTerm && (
                            <CommandGroup>
                                <CommandItem
                                    value="unassigned"
                                    onSelect={() => selectProject(null)}
                                    disabled={createProject.isPending}
                                >
                                    <Check
                                        className={cn(
                                            'mr-2',
                                            value === null
                                                ? 'opacity-100'
                                                : 'opacity-0',
                                        )}
                                    />

                                    No project
                                </CommandItem>
                            </CommandGroup>
                        )}

                        {filteredProjects.length > 0 && (
                            <CommandGroup heading="Projects">
                                {filteredProjects.map((project) => (
                                    <CommandItem
                                        key={project.id}
                                        value={`project-${project.id}`}
                                        onSelect={() =>
                                            selectProject(project.id)
                                        }
                                        disabled={createProject.isPending}
                                    >
                                        <Check
                                            className={cn(
                                                'mr-2',
                                                value === project.id
                                                    ? 'opacity-100'
                                                    : 'opacity-0',
                                            )}
                                        />

                                        {project.name}
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        )}

                        {searchTerm && !projectExists && (
                            <>
                                <CommandSeparator />

                                <CommandGroup>
                                    <CommandItem
                                        value="create-project"
                                        disabled={
                                            createProject.isPending ||
                                            search.trim().length > 255
                                        }
                                        onSelect={() =>
                                            createProject.mutate(search.trim())
                                        }
                                    >
                                        {createProject.isPending ? (
                                            <Loader2 className="animate-spin" />
                                        ) : (
                                            <Plus />
                                        )}

                                        Create "{search.trim()}"
                                    </CommandItem>
                                </CommandGroup>
                            </>
                        )}
                    </CommandList>

                    {createProject.isError && (
                        <p className="p-2 text-xs text-destructive">
                            Failed to create project. Please try again.
                        </p>
                    )}
                </Command>
            </PopoverContent>
        </Popover>
    );
}
