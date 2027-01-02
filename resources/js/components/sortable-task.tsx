import {Task} from "@/types";
import { CSS } from '@dnd-kit/utilities';
import {useSortable} from "@dnd-kit/sortable";
import { Button } from '@/components/ui/button';
import { Pencil, Trash2 } from 'lucide-react';

type SortableTaskProps = {
    task: Task;
    disabled: boolean;
    onEdit: (task: Task) => void;
    onDelete: (task: Task) => void;
}

export function SortableTask({ task, disabled, onEdit, onDelete}: SortableTaskProps) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
    } = useSortable({
        id: task.id,
        disabled,
    });

    return (
        <div
            ref={setNodeRef}
            style={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            className="flex items-center gap-4 rounded-lg border p-4"
        >
            <button
                type="button"
                {...attributes}
                {...listeners}
                aria-label={`Reorder ${task.name}`}
                className="cursor-grab touch-none px-2 text-gray-400"
            >
                ⠿
            </button>

            <span className="font-mono text-sm text-gray-500">
                #{task.priority}
            </span>

            <span className="flex-1 font-medium">
                {task.name}
            </span>

            <Button
                type="button"
                variant="ghost"
                size="icon"
                disabled={disabled}
                onClick={() => onEdit(task)}
                aria-label="Edit task"
            >
                <Pencil />
            </Button>

            <Button
                type="button"
                variant="ghost"
                size="icon"
                disabled={disabled}
                onClick={() => onDelete(task)}
                aria-label="Delete task"
                className="text-destructive hover:text-destructive"
            >
                <Trash2 />
            </Button>
        </div>
    );
}
