import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import PageHeader from '../Components/PageHeader';

export default function Dashboard() {
    const { props } = usePage();
    const quickActions = props.quickActions ?? [];

    return (
        <>
            <Head title="Beranda" />
            <AppLayout>
                <PageHeader
                    description="Akses tugas administrasi pasien dan alur rawat jalan sesuai hak akses Anda."
                    title="Operasional rawat jalan"
                />

                <section aria-labelledby="quick-actions-title" className="mt-8">
                    <div className="mb-4">
                        <h2 className="text-lg font-medium text-slate-900" id="quick-actions-title">Mulai tugas</h2>
                        <p className="mt-1 text-sm text-slate-600">Pilih tindakan yang ingin dilakukan</p>
                    </div>
                    {quickActions.length > 0 ? (
                        <ul className="divide-y divide-slate-200 border-y border-slate-200 bg-white">
                            {quickActions.map((action) => (
                                <li key={action.href}>
                                    <Link
                                        className="flex min-h-16 flex-wrap items-center justify-between gap-3 px-4 py-3 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700 sm:px-5"
                                        href={action.href}
                                    >
                                        <span>
                                            <span className="block text-sm font-medium text-slate-900">{action.label}</span>
                                            <span className="mt-1 block text-sm text-slate-600">{action.description}</span>
                                        </span>
                                        <span className="text-sm font-medium text-teal-800">Buka</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="border-y border-slate-200 bg-white px-4 py-5 text-sm text-slate-600">
                            Tidak ada tindakan yang tersedia untuk akun ini.
                        </p>
                    )}
                </section>

            </AppLayout>
        </>
    );
}
