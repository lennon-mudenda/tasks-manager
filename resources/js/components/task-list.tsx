import { Task, TaskAction, TaskPage} from "@/types";
import {FormEvent, useEffect, useRef, useState} from "react";
import { useInfiniteQuery, useMutation, useQueryClient} from "@tanstack/react-query";
import {
    closestCenter,
    DndContext,
    DragEndEvent,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors
} from "@dnd-kit/core";
import {SortableContext, sortableKeyboardCoordinates, verticalListSortingStrategy} from "@dnd-kit/sortable";
import axios from "axios";
import { SortableTask } from "./sortable-task";
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Plus, Pencil, Trash2, X, Loader2 } from 'lucide-react';

const http = axios.create({
    headers: {
        Accept: 'application/json',
    },
});

type TaskListProps = {
    projectId: number | null
}

export function TaskList({ projectId }: TaskListProps) {
    const queryClient = useQueryClient();

    const [name, setName] = useState('');
    const [editingId, setEditingId] = useState<number | null>(null);

    const sentinelRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLInputElement>(null);

    const queryKey = ['tasks', projectId];

    const sensors = useSensors(
        useSensor(PointerSensor, {
            activationConstraint: { distance: 5 },
        }),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    // Infinite scrolling
    const query = useInfiniteQuery({
        queryKey,
        initialPageParam: 1,

        queryFn: async ({ pageParam, signal }) => {
            const response = await http.get<TaskPage>('/tasks', {
                params: {
                    page: pageParam,
                    project_id: projectId,
                },
                signal,
            });

            return response.data;
        },

        getNextPageParam: (lastPage) =>
            lastPage.next_page_url
                ? lastPage.current_page + 1
                : undefined,
    });

    const tasks = query.data?.pages.flatMap(
        (page) => page.data,
    ) ?? [];

    const mutation = useMutation({
        mutationFn: async (action: TaskAction) => {
            await http.request(action);
        },

        onSuccess: () =>
            queryClient.invalidateQueries({ queryKey }),
    });

    const busy = mutation.isPending || query.isFetching;

    const {
        hasNextPage,
        fetchNextPage,
    } = query;

    useEffect(() => {
        const element = sentinelRef.current;

        if (!element || !hasNextPage || busy || query.isError) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    void fetchNextPage();
                }
            },
            { rootMargin: '200px' },
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, [hasNextPage, fetchNextPage, busy, query.isError]);

    // Create or update
    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!name.trim() || busy) {
            return;
        }

        mutation.mutate(
            editingId !== null
                ? {
                    method: 'patch',
                    url: `/tasks/${editingId}`,
                    data: { name },
                }
                : {
                    method: 'post',
                    url: '/tasks',
                    data: {
                        name,
                        project_id: projectId,
                    },
                },
            {
                onSuccess: () => {
                    setName('');
                    setEditingId(null);
                },
            },
        );
    }

    function handleEdit(task: Task) {
        setEditingId(task.id);
        setName(task.name);
        inputRef.current?.focus();
    }

    function handleDelete(task: Task) {
        if (!window.confirm(`Delete "${task.name}"?`)) {
            return;
        }

        mutation.mutate(
            {
                method: 'delete',
                url: `/tasks/${task.id}`,
            },
            {
                onSuccess: () => {
                    if (editingId === task.id) {
                        setEditingId(null);
                        setName('');
                    }
                },
            },
        );
    }

    function handleDragEnd({ active, over }: DragEndEvent) {
        if (!over || active.id === over.id || busy) {
            return;
        }

        mutation.mutate({
            method: 'patch',
            url: `/tasks/${active.id}/reorder`,
            data: {
                target_id: over.id,
            },
        });
    }

    return (
        <div className="space-y-4">
            <form
                onSubmit={handleSubmit}
                className="flex flex-wrap gap-2"
            >
                <Input
                    ref={inputRef}
                    type="text"
                    name="name"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    placeholder={editingId !== null ? 'Edit task name' : 'Enter task name'}
                    required
                    maxLength={255}
                    disabled={mutation.isPending}
                    className="flex-1"
                />

                <Button type="submit" disabled={busy}>
                    {mutation.isPending ? (
                        <Loader2 className="animate-spin" />
                    ) : editingId !== null ? (
                        <Pencil />
                    ) : (
                        <Plus />
                    )}

                    {editingId !== null ? 'Update Task' : 'Add Task'}
                </Button>

                {editingId !== null && (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => {
                            setEditingId(null);
                            setName('');
                        }}
                    >
                        <X />
                        Cancel
                    </Button>
                )}
            </form>

            {mutation.isError && (
                <p role="alert" className="text-sm text-red-500">
                    {axios.isAxiosError(mutation.error)
                        ? mutation.error.response?.data?.message
                        ?? mutation.error.message
                        : mutation.error.message}
                </p>
            )}

            <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragEnd={handleDragEnd}
            >
                <SortableContext
                    items={tasks.map((task) => task.id)}
                    strategy={verticalListSortingStrategy}
                >
                    <div className="space-y-2">
                        {tasks.map((task) => (
                            <SortableTask
                                key={task.id}
                                task={task}
                                disabled={busy}
                                onEdit={handleEdit}
                                onDelete={handleDelete}
                            />
                        ))}
                    </div>
                </SortableContext>
            </DndContext>

            <div ref={sentinelRef} className="h-1" />

            {query.isFetching && (
                <p className="py-4 text-center text-sm text-gray-500">
                    Loading tasks...
                </p>
            )}

            {query.isError && (
                <button onClick={() => void query.refetch()}>
                    Failed to load tasks. Retry.
                </button>
            )}

            {!busy && !query.isError && tasks.length === 0 && (
                <p className="py-8 text-center text-gray-500">
                    No tasks yet.
                </p>
            )}
        </div>
    );
}
