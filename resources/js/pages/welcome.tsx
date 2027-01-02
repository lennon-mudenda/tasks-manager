import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login, register } from '@/routes';

const exampleTasks = [
    { title: 'Plan the week', completed: true },
    { title: 'Review project notes', completed: true },
    { title: 'Prepare for the meeting', completed: false },
    { title: 'Update task list', completed: false },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Task Manager" />

            <div className="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
                <header className="mb-6 flex w-full max-w-4xl flex-wrap items-center justify-between gap-3">
                    <span className="flex items-center gap-2 text-sm font-semibold">
                        <span className="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-lg text-white" aria-hidden="true">
                            ✓
                        </span>
                        Task Manager
                    </span>

                    <nav className="flex items-center gap-3 text-sm">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="rounded-md border border-zinc-300 px-4 py-2 font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="rounded-md px-4 py-2 font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                >
                                    Log in
                                </Link>

                                <Link
                                    href={register()}
                                    className="rounded-md border border-zinc-300 px-4 py-2 font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                                >
                                    Register
                                </Link>
                            </>
                        )}
                    </nav>
                </header>

                <main className="w-full max-w-4xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm lg:grid lg:grid-cols-2 dark:border-zinc-800 dark:bg-[#161615]">
                    <section className="flex flex-col justify-center p-8 sm:p-12 lg:p-14">
                        <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                            Get organised. Get things done.
                        </h1>

                        <p className="mt-4 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                            Manage your tasks, stay focused on what matters, and keep track of your progress all
                            in one place.
                        </p>

                        <ul className="mt-6 space-y-3 text-sm">
                            {[
                                'Create and organise your tasks',
                                'Keep track of what needs to be done',
                                'Mark tasks as complete and see your progress',
                            ].map((feature) => (
                                <li key={feature} className="flex items-start gap-3">
                                    <span className="flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400" aria-hidden="true">
                                        ✓
                                    </span>
                                    <span>{feature}</span>
                                </li>
                            ))}
                        </ul>

                        <div className="mt-8">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-600"
                                >
                                    Go to dashboard <span aria-hidden="true">→</span>
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={register()}
                                        className="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-600"
                                    >
                                        Create an account <span aria-hidden="true">→</span>
                                    </Link>

                                    <p className="mt-4 text-sm text-zinc-600 dark:text-zinc-400">
                                        Already have an account?{' '}
                                        <Link
                                            href={login()}
                                            className="font-medium text-emerald-700 underline underline-offset-4 dark:text-emerald-400"
                                        >
                                            Log in
                                        </Link>
                                    </p>
                                </>
                            )}
                        </div>
                    </section>

                    {/* Static illustration of an organised task list. */}
                    <section
                        aria-label="Example task list"
                        className="relative flex items-center justify-center overflow-hidden bg-emerald-50 p-6 sm:p-10 lg:p-8 dark:bg-[#0c251d]"
                    >
                        <div className="pointer-events-none absolute -right-20 -top-20 size-64 rounded-full bg-emerald-200/60 dark:bg-emerald-800/20" />
                        <div className="pointer-events-none absolute -bottom-24 -left-20 size-64 rounded-full bg-emerald-200/70 dark:bg-emerald-800/20" />

                        <div className="relative w-full max-w-sm rounded-2xl border border-emerald-100 bg-white p-5 shadow-xl shadow-emerald-900/10 sm:p-6 dark:border-emerald-900 dark:bg-[#15251f]">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <p className="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                        Example task list
                                    </p>
                                    <h2 className="mt-1 text-xl font-semibold">
                                        My tasks
                                    </h2>
                                </div>

                                <span className="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">
                                    2 of 4 done
                                </span>
                            </div>

                            <div className="mt-4 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div className="h-full w-1/2 rounded-full bg-emerald-500" />
                            </div>

                            <ul className="mt-6 space-y-3">
                                {exampleTasks.map((task) => (
                                    <li
                                        key={task.title}
                                        className="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700"
                                    >
                                        <span
                                            aria-label={task.completed ? 'Completed' : 'Not completed'}
                                            className={
                                                task.completed
                                                    ? 'flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white'
                                                    : 'size-6 shrink-0 rounded-full border-2 border-zinc-300 dark:border-zinc-600'
                                            }
                                        >
                                            {task.completed && '✓'}
                                        </span>

                                        <span className={
                                                  task.completed
                                                      ? 'text-sm text-zinc-500 line-through dark:text-zinc-400'
                                                      : 'text-sm font-medium'
                                              }>
                                            {task.title}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>
                </main>
            </div>
        </>
    );
}
