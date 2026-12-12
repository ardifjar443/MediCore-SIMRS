import { Link } from '@inertiajs/react';

export default function PageHeader({ title, description, backHref, backLabel, action }) {
    return (
        <div className="flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                {backHref && (
                    <Link
                        className="mb-3 inline-flex min-h-8 items-center text-sm font-medium text-teal-800 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        href={backHref}
                    >
                        {backLabel ?? 'Kembali'}
                    </Link>
                )}
                <h1 className="text-2xl font-semibold leading-8 text-slate-900 sm:text-3xl">{title}</h1>
                {description && <p className="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{description}</p>}
            </div>
            {action && <div className="shrink-0">{action}</div>}
        </div>
    );
}
